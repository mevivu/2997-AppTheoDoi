<?php

namespace App\Api\V1\Repositories\Clinic;

use App\Admin\Repositories\Clinic\ClinicRepository as AdminRepository;
use App\Enums\ActiveStatus;


class ClinicRepository extends AdminRepository implements ClinicRepositoryInterface
{
    /**
     * Tìm kiếm phòng khám theo các tiêu chí.
     *
     * @param array $filters
     * @param int $limit
     * @param int $page
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */


    public function search(array $filters, int $limit = 10, int $page = 1)
    {
        $query = $this->model->query()
            ->with(['clinicType', 'province', 'ward'])
            ->where('status', ActiveStatus::Active);

        if (!empty($filters['name'])) {
            $rawKeyword = (string) $filters['name'];
            if (class_exists(\Normalizer::class)) {
                $nfc = \Normalizer::normalize($rawKeyword, \Normalizer::FORM_C);
                if (is_string($nfc)) {
                    $rawKeyword = $nfc;
                }
            }
            $normalizedKeyword = trim((string) preg_replace('/\s+/u', ' ', $rawKeyword));
            if ($normalizedKeyword !== '') {
                $tokens = array_values(array_filter(
                    explode(' ', $normalizedKeyword),
                    static fn (string $token): bool => $token !== ''
                ));

                $query->where(function ($outer) use ($tokens) {
                    foreach ($tokens as $token) {
                        $like = '%' . $token . '%';
                        $outer->where(function ($fieldGroup) use ($like) {
                            $fieldGroup->where('name', 'like', $like)
                                ->orWhere('address', 'like', $like)
                                ->orWhere('hotline', 'like', $like)
                                ->orWhereHas('clinicType', fn ($q) => $q->where('name', 'like', $like))
                                ->orWhereHas('province', fn ($q) => $q->where('name', 'like', $like))
                                ->orWhereHas('ward', fn ($q) => $q->where('name', 'like', $like));
                        });
                    }
                });
            }
        }

        if (!empty($filters['clinic_type_id'])) {
            $query->where('clinic_type_id', (int) $filters['clinic_type_id']);
        }
        if (!empty($filters['province_id'])) {
            $query->where('province_id', (int) $filters['province_id']);
        }
        if (!empty($filters['district_id'])) {
            $query->where('district_id', (int) $filters['district_id']);
        }
        if (!empty($filters['ward_id'])) {
            $query->where('ward_id', (int) $filters['ward_id']);
        }

        if (!empty($filters['opening_time'])) {
            $time = trim((string) $filters['opening_time']);
            if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $time, $matches)) {
                $normalizedTime = sprintf(
                    '%02d:%02d:%02d',
                    (int) $matches[1],
                    (int) $matches[2],
                    isset($matches[3]) ? (int) $matches[3] : 0
                );

                $query->whereNotNull('opening_time')
                    ->whereNotNull('closing_time')
                    ->where(function ($timeQuery) use ($normalizedTime) {
                        $timeQuery->where(function ($normal) use ($normalizedTime) {
                            $normal->whereColumn('opening_time', '<=', 'closing_time')
                                ->where('opening_time', '<=', $normalizedTime)
                                ->where('closing_time', '>=', $normalizedTime);
                        })->orWhere(function ($overnight) use ($normalizedTime) {
                            $overnight->whereColumn('opening_time', '>', 'closing_time')
                                ->where(function ($wrap) use ($normalizedTime) {
                                    $wrap->where('opening_time', '<=', $normalizedTime)
                                        ->orWhere('closing_time', '>=', $normalizedTime);
                                });
                        });
                    });
            }
        }

        $query->orderBy('name', 'asc')->orderBy('id', 'asc');

        return $query->paginate($limit, ['*'], 'page', $page);
    }
}

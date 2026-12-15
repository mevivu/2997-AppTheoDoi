<?php

namespace App\Admin\Http\Controllers\AppFeature;

use App\Admin\Http\Controllers\Controller;
use App\Models\AppFeature;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AppFeatureController extends Controller
{
    public function index(): View
    {
        $features = AppFeature::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $grouped = $features->groupBy('group');
        $adFeatures = $grouped->get(AppFeature::GROUP_ADS, collect())
            ->sortBy(fn (AppFeature $f) => [$f->isAdMaster() ? 0 : 1, $f->sort_order, $f->id])
            ->values();
        $adMaster = $adFeatures->first(fn (AppFeature $f) => $f->isAdMaster());
        $adPlacementFeatures = $adFeatures
            ->filter(fn (AppFeature $f) => array_key_exists($f->code, AppFeature::AD_UNIT_SLOTS))
            ->values();

        $regularGroups = collect(AppFeature::GROUPS)
            ->except(AppFeature::GROUP_ADS)
            ->all();

        // Icon/màu lấy từ catalog thống kê (nếu có) để đồng bộ giao diện admin
        $catalog = \App\Admin\Services\FeatureStatisticsService::getFeatureCatalog();

        return view('admin.settings.app-features', [
            'groups' => $regularGroups,
            'features' => $grouped,
            'adFeatures' => $adFeatures,
            'adMaster' => $adMaster,
            'adPlacementFeatures' => $adPlacementFeatures,
            'adMobAppIds' => AppFeature::ADMOB_APP_IDS,
            'catalog' => $catalog,
            'total' => $features->count(),
        ]);
    }

    /**
     * Cập nhật 1 chức năng (gọi bằng AJAX từ trang quản lý).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $feature = AppFeature::findOrFail($id);

        $data = $request->validate([
            'enabled_android' => ['sometimes', 'boolean'],
            'enabled_ios' => ['sometimes', 'boolean'],
            'enabled_dev' => ['sometimes', 'boolean'],
            'disabled_mode' => ['sometimes', Rule::in([AppFeature::MODE_HIDE, AppFeature::MODE_MAINTENANCE])],
            'disabled_message' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $feature->fill($data);
        if ($feature->isAdFeature()) {
            $feature->disabled_mode = AppFeature::MODE_HIDE;
            $feature->disabled_message = null;
        }
        $old = $feature->getOriginal();
        $dirty = $feature->getDirty();

        if (!empty($dirty)) {
            $feature->updated_by = auth('admin')->id();
            $feature->save();

            // Audit: ai đổi gì (không chứa dữ liệu nhạy cảm)
            Log::info('[AppFeature] updated', [
                'admin_id' => auth('admin')->id(),
                'code' => $feature->code,
                'changes' => collect($dirty)->only(array_keys($data))->map(fn ($new, $key) => [
                    'old' => $old[$key] ?? null,
                    'new' => $new,
                ])->all(),
            ]);
        }

        return response()->json([
            'status' => 200,
            'message' => __('notifySuccess'),
            'data' => [
                'id' => $feature->id,
                'enabled_android' => $feature->enabled_android,
                'enabled_ios' => $feature->enabled_ios,
                'enabled_dev' => $feature->enabled_dev,
                'disabled_mode' => $feature->disabled_mode,
                'disabled_message' => $feature->disabled_message,
                'updated_at' => $feature->updated_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Cập nhật đồng loạt Mã Đơn Vị Quảng Cáo (AdMob Ad Unit IDs) cho Android & iOS.
     */
    public function updateAdUnits(Request $request): JsonResponse
    {
        $adUnitRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null) {
                return;
            }
            $trimmed = trim((string) $value);
            if ($trimmed === '') {
                return;
            }
            if (str_contains($trimmed, '~')) {
                $fail('Đây là App ID (dấu ~). Vui lòng nhập Ad Unit ID có dấu / (ví dụ: ca-app-pub-8355736719031297/6365198291).');
                return;
            }
            if (preg_match(AppFeature::AD_UNIT_ID_REGEX, $trimmed) !== 1) {
                $fail('Mã Ad Unit ID không đúng định dạng Google AdMob (ca-app-pub-xxxxxxxxxxxxxxxx/xxxxxxxxxx).');
            }
        };

        $rules = [
            'ad_units' => ['required', 'array'],
        ];
        foreach (array_keys(AppFeature::AD_UNIT_SLOTS) as $code) {
            $rules["ad_units.{$code}"] = ['sometimes', 'array'];
            $rules["ad_units.{$code}.android"] = ['nullable', 'string', 'max:100', $adUnitRule];
            $rules["ad_units.{$code}.ios"] = ['nullable', 'string', 'max:100', $adUnitRule];
        }

        $validated = $request->validate($rules);
        $adminId = auth('admin')->id();
        $changes = [];

        DB::transaction(function () use ($validated, $adminId, &$changes) {
            $features = AppFeature::query()
                ->whereIn('code', array_keys(AppFeature::AD_UNIT_SLOTS))
                ->get()
                ->keyBy('code');

            foreach ($validated['ad_units'] as $code => $item) {
                /** @var AppFeature|null $feature */
                $feature = $features->get($code);
                if (!$feature || !is_array($item)) {
                    continue;
                }

                $nextAndroid = array_key_exists('android', $item)
                    ? AppFeature::normalizeAdUnitId($item['android'])
                    : $feature->ad_unit_id_android;
                $nextIos = array_key_exists('ios', $item)
                    ? AppFeature::normalizeAdUnitId($item['ios'])
                    : $feature->ad_unit_id_ios;

                $feature->ad_unit_id_android = $nextAndroid;
                $feature->ad_unit_id_ios = $nextIos;

                if ($feature->isDirty(['ad_unit_id_android', 'ad_unit_id_ios'])) {
                    $dirty = $feature->getDirty();
                    $orig = $feature->getOriginal();
                    $changes[$code] = collect($dirty)
                        ->only(['ad_unit_id_android', 'ad_unit_id_ios'])
                        ->map(fn ($new, $key) => ['old' => $orig[$key] ?? null, 'new' => $new])
                        ->all();

                    $feature->updated_by = $adminId;
                    $feature->save();
                }
            }
        });

        if (!empty($changes)) {
            Log::info('[AppFeature] ad_units_updated', [
                'admin_id' => $adminId,
                'changes' => $changes,
            ]);
        }

        AppFeature::flushCache();
        $freshAll = AppFeature::allCached();
        $admob = AppFeature::adMobPayload($freshAll);

        return response()->json([
            'status' => 200,
            'message' => __('Đã lưu cấu hình mã Ad Unit ID'),
            'data' => [
                'admob' => $admob,
                'updated_count' => count($changes),
                'updated_at' => now()->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Cập nhật toàn bộ chức năng (khi submit từ form hoặc bấm nút Lưu trên form-actions).
     */
    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'features' => ['required', 'array'],
            'features.*.enabled_android' => ['nullable'],
            'features.*.enabled_ios' => ['nullable'],
            'features.*.enabled_dev' => ['nullable'],
            'features.*.disabled_mode' => ['nullable', Rule::in([AppFeature::MODE_HIDE, AppFeature::MODE_MAINTENANCE])],
            'features.*.disabled_message' => ['nullable', 'string', 'max:255'],
        ]);

        $adminId = auth('admin')->id();
        $updatedCount = 0;

        foreach ($validated['features'] as $id => $item) {
            $feature = AppFeature::find($id);
            if (!$feature) {
                continue;
            }

            $feature->enabled_android = !empty($item['enabled_android']);
            $feature->enabled_ios = !empty($item['enabled_ios']);
            if (array_key_exists('enabled_dev', $item)) {
                $feature->enabled_dev = !empty($item['enabled_dev']);
            }
            if ($feature->isAdFeature()) {
                $feature->disabled_mode = AppFeature::MODE_HIDE;
                $feature->disabled_message = null;
            } else {
                if (isset($item['disabled_mode'])) {
                    $feature->disabled_mode = $item['disabled_mode'];
                }
                if (array_key_exists('disabled_message', $item)) {
                    $feature->disabled_message = $item['disabled_message'];
                }
            }

            if ($feature->isDirty()) {
                $feature->updated_by = $adminId;
                $feature->save();
                $updatedCount++;
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 200,
                'message' => __('notifySuccess'),
                'updated_count' => $updatedCount,
            ]);
        }

        return redirect()->back()->with('success', __('notifySuccess'));
    }
}

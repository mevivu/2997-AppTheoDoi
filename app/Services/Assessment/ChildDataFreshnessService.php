<?php

namespace App\Services\Assessment;

use App\Enums\Child\BornStatus;
use App\Enums\Question\QuestionType;
use App\Enums\VerifiedStatus;
use App\Models\Child;
use App\Models\ChildEvaluation;
use App\Models\ClassGrade;
use App\Models\Rating;
use App\Models\RatingPQ;
use Carbon\Carbon;

/**
 * Kiểm tra độ mới (Data check) của các chỉ số phát triển theo độ tuổi của bé
 * tính từ lần cập nhật cuối cùng:
 * - Bé <= 6 tuổi:
 *   + PQ (Chiều cao, Cân nặng): 1 tháng
 *   + IQ, EQ, AQ: 12 tháng (1 năm)
 *   + Học bạ (GPA) & PQ (Sức mạnh, Sức bền): không bắt buộc cảnh báo
 * - Bé > 6 tuổi:
 *   + PQ (Chiều cao, Cân nặng, Sức mạnh, Sức bền): 1 tháng
 *   + IQ, EQ, AQ: 12 tháng (1 năm)
 *   + Học bạ (GPA): 8 tháng (đã tính 3 tháng nghỉ hè)
 */
class ChildDataFreshnessService
{
    public const CYCLE_PQ_MONTHS = 1;
    public const CYCLE_GPA_MONTHS = 8;
    public const CYCLE_YEARLY_MONTHS = 12;

    public const STATUS_UP_TO_DATE = 'up_to_date';
    public const STATUS_MISSING = 'missing';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_NOT_APPLICABLE = 'not_applicable';

    public function evaluateByChildId(int $childId, ?Carbon $now = null): array
    {
        $child = Child::find($childId);
        if (!$child) {
            return $this->emptyPayload();
        }

        return $this->evaluateChild($child, $now);
    }

    public function evaluateChild(Child $child, ?Carbon $now = null): array
    {
        $referenceNow = ($now ? $now->copy() : Carbon::now());

        if ($child->is_born instanceof BornStatus && $child->is_born !== BornStatus::Born) {
            return $this->emptyPayload();
        }
        if (is_string($child->is_born) && strtolower($child->is_born) !== BornStatus::Born->value) {
            return $this->emptyPayload();
        }

        $ageYears = $this->resolveAgeYears($child, $referenceNow);
        $isOverSix = $ageYears > 6;

        $items = [
            'PQ' => $this->evaluatePq($child->id, $isOverSix, $referenceNow),
            'IQ' => $this->evaluateIq($child->id, $referenceNow),
            'GPA' => $this->evaluateGpa($child->id, $isOverSix, $referenceNow),
            'EQ' => $this->evaluateEqOrAq($child->id, QuestionType::EQ, 'Cảm xúc (EQ)', $referenceNow),
            'AQ' => $this->evaluateEqOrAq($child->id, QuestionType::AQ, 'Vượt khó (AQ)', $referenceNow),
        ];

        $warningTypes = [];
        foreach ($items as $type => $item) {
            if (!empty($item['needs_warning'])) {
                $warningTypes[] = $type;
            }
        }

        return [
            'age_years' => $ageYears,
            'is_over_six' => $isOverSix,
            'has_warnings' => count($warningTypes) > 0,
            'warning_count' => count($warningTypes),
            'warning_types' => $warningTypes,
            'items' => $items,
        ];
    }

    public function resolveAgeYears(Child $child, ?Carbon $now = null): int
    {
        $referenceNow = ($now ? $now->copy() : Carbon::now())->startOfDay();

        if (!empty($child->birthday)) {
            $birthday = Carbon::parse($child->birthday)->startOfDay();
            if ($birthday->lte($referenceNow)) {
                return (int) $birthday->diffInYears($referenceNow);
            }
            return 0;
        }

        return max(0, (int) floor((float) ($child->age ?? 0)));
    }

    protected function isWithinCycleMonths(Carbon $lastUpdated, int $months, Carbon $now): bool
    {
        $deadline = $lastUpdated->copy()->addMonthsNoOverflow($months)->endOfDay();
        return $now->lte($deadline);
    }

    protected function evaluatePq(int $childId, bool $isOverSix, Carbon $now): array
    {
        $requiredSubs = [
            'height' => 'Chiều cao',
            'weight' => 'Cân nặng',
        ];
        if ($isOverSix) {
            $requiredSubs['strength'] = 'Sức mạnh';
            $requiredSubs['endurance'] = 'Sức bền';
        }

        $records = RatingPQ::where('child_id', $childId)
            ->orderByDesc('assessment_date')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get([
                'id',
                'assessment_date',
                'height',
                'weight',
                'strength',
                'endurance',
                'created_at',
                'updated_at',
            ]);

        $missingSubs = [];
        $overdueSubs = [];
        $latestOverall = null;
        $hasEverAny = false;

        foreach ($requiredSubs as $column => $label) {
            $latestSubTime = null;
            foreach ($records as $row) {
                $val = $row->{$column};
                if ($val !== null && (float) $val > 0) {
                    $latestSubTime = $this->resolvePqRowTimestamp($row);
                    break;
                }
            }

            if ($latestSubTime === null) {
                $missingSubs[] = $label;
            } else {
                $hasEverAny = true;
                if ($latestOverall === null || $latestSubTime->gt($latestOverall)) {
                    $latestOverall = $latestSubTime;
                }
                if (!$this->isWithinCycleMonths($latestSubTime, self::CYCLE_PQ_MONTHS, $now)) {
                    $overdueSubs[] = $label;
                }
            }
        }

        $problemSubs = array_values(array_unique(array_merge($missingSubs, $overdueSubs)));

        if (empty($problemSubs)) {
            return $this->makeItem(
                type: 'PQ',
                label: 'Thể chất',
                applicable: true,
                status: self::STATUS_UP_TO_DATE,
                needsWarning: false,
                cycleMonths: self::CYCLE_PQ_MONTHS,
                cycleLabel: '1 tháng',
                lastUpdatedAt: $latestOverall,
                missingSubItems: [],
                warningText: null,
            );
        }

        $status = $hasEverAny ? self::STATUS_OVERDUE : self::STATUS_MISSING;
        $subListText = implode(', ', $problemSubs);
        $warningText = !$hasEverAny
            ? "Chưa có dữ liệu Thể chất ({$subListText}). Chu kỳ kiểm tra: mỗi tháng."
            : (!empty($missingSubs) && empty($overdueSubs)
                ? "Còn thiếu chỉ số Thể chất: {$subListText} (chu kỳ 1 tháng)."
                : "Quá 1 tháng chưa cập nhật chỉ số Thể chất ({$subListText}).");

        return $this->makeItem(
            type: 'PQ',
            label: 'Thể chất',
            applicable: true,
            status: $status,
            needsWarning: true,
            cycleMonths: self::CYCLE_PQ_MONTHS,
            cycleLabel: '1 tháng',
            lastUpdatedAt: $latestOverall,
            missingSubItems: $problemSubs,
            warningText: $warningText,
        );
    }

    protected function resolvePqRowTimestamp(RatingPQ $row): Carbon
    {
        $candidates = [];
        if (!empty($row->assessment_date)) {
            $candidates[] = Carbon::parse($row->assessment_date);
        }
        if (!empty($row->updated_at)) {
            $candidates[] = Carbon::parse($row->updated_at);
        } elseif (!empty($row->created_at)) {
            $candidates[] = Carbon::parse($row->created_at);
        }

        if (empty($candidates)) {
            return Carbon::now();
        }

        $max = $candidates[0];
        foreach ($candidates as $candidate) {
            if ($candidate->gt($max)) {
                $max = $candidate;
            }
        }
        return $max;
    }

    protected function evaluateIq(int $childId, Carbon $now): array
    {
        $latest = Rating::where('child_id', $childId)
            ->where('type', QuestionType::IQ)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('score')->where('score', '>', 0);
                })->orWhere('status', VerifiedStatus::Active);
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first(['id', 'score', 'status', 'created_at', 'updated_at']);

        return $this->buildPeriodicRatingResult(
            type: 'IQ',
            shortLabel: 'Trí tuệ',
            fullLabel: 'Trí tuệ (IQ)',
            latestTimestamp: $latest ? Carbon::parse($latest->updated_at ?? $latest->created_at) : null,
            cycleMonths: self::CYCLE_YEARLY_MONTHS,
            cycleLabel: '12 tháng',
            now: $now,
        );
    }

    protected function evaluateEqOrAq(
        int $childId,
        QuestionType $questionType,
        string $fullLabel,
        Carbon $now
    ): array {
        $typeCode = $questionType === QuestionType::EQ ? 'EQ' : 'AQ';
        $shortLabel = $questionType === QuestionType::EQ ? 'Cảm xúc' : 'Vượt khó';

        $latest = Rating::where('child_id', $childId)
            ->where('type', $questionType)
            ->whereNotNull('score')
            ->orderByDesc('created_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first(['id', 'score', 'created_at', 'updated_at']);

        $timestamp = null;
        if ($latest) {
            $created = $latest->created_at ? Carbon::parse($latest->created_at) : null;
            $updated = $latest->updated_at ? Carbon::parse($latest->updated_at) : null;
            $timestamp = ($created && $updated)
                ? ($updated->gt($created) ? $updated : $created)
                : ($updated ?? $created);
        }

        return $this->buildPeriodicRatingResult(
            type: $typeCode,
            shortLabel: $shortLabel,
            fullLabel: $fullLabel,
            latestTimestamp: $timestamp,
            cycleMonths: self::CYCLE_YEARLY_MONTHS,
            cycleLabel: '12 tháng',
            now: $now,
        );
    }

    protected function evaluateGpa(int $childId, bool $isOverSix, Carbon $now): array
    {
        if (!$isOverSix) {
            return $this->makeItem(
                type: 'GPA',
                label: 'Học lực',
                applicable: false,
                status: self::STATUS_NOT_APPLICABLE,
                needsWarning: false,
                cycleMonths: self::CYCLE_GPA_MONTHS,
                cycleLabel: '8 tháng',
                lastUpdatedAt: null,
                missingSubItems: [],
                warningText: null,
            );
        }

        $classGrades = ClassGrade::where('child_id', $childId)
            ->get([
                'id',
                'semester1_grade',
                'semester2_grade',
                'full_year_grade',
                'created_at',
                'updated_at',
            ]);

        $latestTimestamp = null;

        foreach ($classGrades as $cg) {
            $hasGrade = $cg->semester1_grade !== null
                || $cg->semester2_grade !== null
                || $cg->full_year_grade !== null;
            if ($hasGrade) {
                $ts = $cg->updated_at ? Carbon::parse($cg->updated_at) : ($cg->created_at ? Carbon::parse($cg->created_at) : null);
                if ($ts && ($latestTimestamp === null || $ts->gt($latestTimestamp))) {
                    $latestTimestamp = $ts;
                }
            }
        }

        if ($classGrades->isNotEmpty()) {
            $classGradeIds = $classGrades->pluck('id')->all();
            $evaluations = ChildEvaluation::whereIn('class_grade_id', $classGradeIds)
                ->withCount('subjectGrades')
                ->get([
                    'id',
                    'class_grade_id',
                    'average_score',
                    'academic_performance',
                    'calculated_academic_performance',
                    'teacher_remark',
                    'calculated_at',
                    'created_at',
                    'updated_at',
                ]);

            foreach ($evaluations as $ev) {
                $hasContent = $ev->average_score !== null
                    || $ev->academic_performance !== null
                    || $ev->calculated_academic_performance !== null
                    || (!empty($ev->teacher_remark) && trim((string) $ev->teacher_remark) !== '')
                    || ((int) ($ev->subject_grades_count ?? 0) > 0);

                if ($hasContent) {
                    $candidates = array_filter([
                        $ev->updated_at ? Carbon::parse($ev->updated_at) : null,
                        $ev->calculated_at ? Carbon::parse($ev->calculated_at) : null,
                        $ev->created_at ? Carbon::parse($ev->created_at) : null,
                    ]);
                    foreach ($candidates as $ts) {
                        if ($latestTimestamp === null || $ts->gt($latestTimestamp)) {
                            $latestTimestamp = $ts;
                        }
                    }
                }
            }
        }

        return $this->buildPeriodicRatingResult(
            type: 'GPA',
            shortLabel: 'Học lực',
            fullLabel: 'Học bạ (GPA)',
            latestTimestamp: $latestTimestamp,
            cycleMonths: self::CYCLE_GPA_MONTHS,
            cycleLabel: '8 tháng',
            now: $now,
        );
    }

    protected function buildPeriodicRatingResult(
        string $type,
        string $shortLabel,
        string $fullLabel,
        ?Carbon $latestTimestamp,
        int $cycleMonths,
        string $cycleLabel,
        Carbon $now
    ): array {
        if ($latestTimestamp === null) {
            return $this->makeItem(
                type: $type,
                label: $shortLabel,
                applicable: true,
                status: self::STATUS_MISSING,
                needsWarning: true,
                cycleMonths: $cycleMonths,
                cycleLabel: $cycleLabel,
                lastUpdatedAt: null,
                missingSubItems: [],
                warningText: "Chưa có dữ liệu đánh giá {$fullLabel} (chu kỳ {$cycleLabel}).",
            );
        }

        if (!$this->isWithinCycleMonths($latestTimestamp, $cycleMonths, $now)) {
            return $this->makeItem(
                type: $type,
                label: $shortLabel,
                applicable: true,
                status: self::STATUS_OVERDUE,
                needsWarning: true,
                cycleMonths: $cycleMonths,
                cycleLabel: $cycleLabel,
                lastUpdatedAt: $latestTimestamp,
                missingSubItems: [],
                warningText: "Quá {$cycleLabel} chưa cập nhật {$fullLabel} (lần cuối: " . $latestTimestamp->format('d/m/Y') . ').',
            );
        }

        return $this->makeItem(
            type: $type,
            label: $shortLabel,
            applicable: true,
            status: self::STATUS_UP_TO_DATE,
            needsWarning: false,
            cycleMonths: $cycleMonths,
            cycleLabel: $cycleLabel,
            lastUpdatedAt: $latestTimestamp,
            missingSubItems: [],
            warningText: null,
        );
    }

    protected function makeItem(
        string $type,
        string $label,
        bool $applicable,
        string $status,
        bool $needsWarning,
        int $cycleMonths,
        string $cycleLabel,
        ?Carbon $lastUpdatedAt,
        array $missingSubItems,
        ?string $warningText
    ): array {
        return [
            'type' => $type,
            'label' => $label,
            'applicable' => $applicable,
            'status' => $status,
            'needs_warning' => $needsWarning,
            'cycle_months' => $cycleMonths,
            'cycle_label' => $cycleLabel,
            'last_updated_at' => $lastUpdatedAt?->toIso8601String(),
            'missing_sub_items' => $missingSubItems,
            'warning_text' => $warningText,
        ];
    }

    protected function emptyPayload(): array
    {
        return [
            'age_years' => 0,
            'is_over_six' => false,
            'has_warnings' => false,
            'warning_count' => 0,
            'warning_types' => [],
            'items' => [],
        ];
    }
}

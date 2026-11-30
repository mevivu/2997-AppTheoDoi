<?php

namespace App\Enums\Feedback;

use App\Admin\Support\Enum;

enum AppFeedbackQuestionType: string
{
    use Enum;

    /** Chấm điểm 1–5 sao */
    case RATING = 'rating';

    /** Trắc nghiệm chọn 1 đáp án (Radio) */
    case SINGLE_CHOICE = 'single_choice';

    /** Trắc nghiệm chọn nhiều đáp án (Checkbox) */
    case MULTIPLE_CHOICE = 'multiple_choice';

    /** Nhập văn bản tự do (Textarea) */
    case TEXT = 'text';

    public function label(): string
    {
        return match ($this) {
            self::RATING => __('Chấm điểm 1–5 sao'),
            self::SINGLE_CHOICE => __('Chọn 1 đáp án'),
            self::MULTIPLE_CHOICE => __('Chọn nhiều đáp án'),
            self::TEXT => __('Nhập văn bản tự do'),
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::RATING => __('Chấm sao'),
            self::SINGLE_CHOICE => __('Chọn 1'),
            self::MULTIPLE_CHOICE => __('Chọn nhiều'),
            self::TEXT => __('Văn bản'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::RATING => 'ti ti-star',
            self::SINGLE_CHOICE => 'ti ti-circle-dot',
            self::MULTIPLE_CHOICE => 'ti ti-checkbox',
            self::TEXT => 'ti ti-align-left',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::RATING => 'bg-warning-lt text-warning',
            self::SINGLE_CHOICE => 'bg-teal-lt text-teal',
            self::MULTIPLE_CHOICE => 'bg-indigo-lt text-indigo',
            self::TEXT => 'bg-blue-lt text-blue',
        };
    }

    public function requiresOptions(): bool
    {
        return in_array($this, [self::SINGLE_CHOICE, self::MULTIPLE_CHOICE], true);
    }

    public static function values(): array
    {
        return array_map(static fn (self $case) => $case->value, self::cases());
    }

    public static function asMetaArray(): array
    {
        return array_map(static fn (self $case) => [
            'value' => $case->value,
            'label' => $case->label(),
            'short_label' => $case->shortLabel(),
            'icon' => $case->icon(),
            'badge_class' => $case->badgeClass(),
            'requires_options' => $case->requiresOptions(),
        ], self::cases());
    }
}

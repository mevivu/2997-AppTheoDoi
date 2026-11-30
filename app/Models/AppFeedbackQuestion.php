<?php

namespace App\Models;

use App\Enums\Feedback\AppFeedbackQuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppFeedbackQuestion extends Model
{
    use HasFactory;

    public const CACHE_KEY_ACTIVE = 'app_feedback_questions_active_v1';

    public const KEY_RATING = 'rating';
    public const KEY_FAVORITE_FEATURE = 'favorite_feature';
    public const KEY_IMPROVEMENT_FEEDBACK = 'improvement_feedback';

    public const DEFAULT_TEXT_MAX_LENGTH = 500;
    public const MIN_TEXT_MAX_LENGTH = 50;
    public const MAX_TEXT_MAX_LENGTH = 2000;

    protected $table = 'app_feedback_questions';

    protected $fillable = [
        'question_key',
        'title',
        'description',
        'type',
        'options',
        'placeholder',
        'max_length',
        'is_required',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'type' => AppFeedbackQuestionType::class,
        'options' => 'array',
        'max_length' => 'integer',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(static function () {
            static::flushCache();
        });

        static::deleted(static function () {
            static::flushCache();
        });
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getNormalizedOptionsAttribute(): array
    {
        $raw = $this->options;
        if (!is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $item) {
            if (!is_string($item) && !is_numeric($item)) {
                continue;
            }
            $trimmed = trim((string) $item);
            if ($trimmed !== '' && !in_array($trimmed, $clean, true)) {
                $clean[] = $trimmed;
            }
        }

        return $clean;
    }

    public function toApiArray(): array
    {
        $typeEnum = $this->type instanceof AppFeedbackQuestionType
            ? $this->type
            : AppFeedbackQuestionType::tryFrom((string) $this->type);

        $typeValue = $typeEnum?->value ?? AppFeedbackQuestionType::TEXT->value;
        $isChoice = $typeEnum?->requiresOptions() ?? false;
        $isText = $typeEnum === AppFeedbackQuestionType::TEXT;

        return [
            'id' => (int) $this->id,
            'question_key' => $this->question_key,
            'title' => (string) $this->title,
            'description' => $this->description !== null && trim((string) $this->description) !== ''
                ? trim((string) $this->description)
                : null,
            'type' => $typeValue,
            'options' => $isChoice ? $this->normalized_options : [],
            'placeholder' => $isText && $this->placeholder !== null && trim((string) $this->placeholder) !== ''
                ? trim((string) $this->placeholder)
                : null,
            'max_length' => $isText
                ? max(self::MIN_TEXT_MAX_LENGTH, min(self::MAX_TEXT_MAX_LENGTH, (int) ($this->max_length ?: self::DEFAULT_TEXT_MAX_LENGTH)))
                : null,
            'is_required' => (bool) $this->is_required,
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}

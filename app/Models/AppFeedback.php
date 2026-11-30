<?php

namespace App\Models;

use App\Enums\Feedback\AppFeedbackStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppFeedback extends Model
{
    use HasFactory;

    public const SETTING_REWARD_PACKAGE_ID = 'feedback_reward_package_id';

    public const TYPE_VIP_SURVEY = 'vip_survey';
    public const TYPE_QUICK_FEEDBACK = 'quick_feedback';
    public const QUICK_FEEDBACK_FEATURE_LABEL = 'Góp ý chưa hài lòng';

    protected $table = 'app_feedbacks';

    protected $fillable = [
        'feedback_type',
        'user_id',
        'email',
        'rating',
        'favorite_feature',
        'improvement_feedback',
        'answers',
        'status',
        'granted_package_id',
        'vip_granted_at',
        'granted_by_admin_id',
    ];

    protected $casts = [
        'rating' => 'integer',
        'answers' => 'array',
        'status' => AppFeedbackStatus::class,
        'vip_granted_at' => 'datetime',
    ];

    /**
     * Trả về danh sách snapshot câu hỏi & đáp án đã chuẩn hóa.
     * Tự động tương thích ngược với các bản ghi cũ chưa có cột `answers`.
     */
    public function getResolvedAnswersAttribute(): array
    {
        if (is_array($this->answers) && count($this->answers) > 0) {
            return array_values(array_filter(array_map(static function ($item) {
                if (!is_array($item)) {
                    return null;
                }
                return [
                    'question_id' => isset($item['question_id']) && is_numeric($item['question_id'])
                        ? (int) $item['question_id']
                        : null,
                    'question_key' => isset($item['question_key']) ? (string) $item['question_key'] : null,
                    'question_title' => (string) ($item['question_title'] ?? ''),
                    'type' => (string) ($item['type'] ?? 'text'),
                    'answer' => $item['answer'] ?? null,
                ];
            }, $this->answers)));
        }

        if ($this->isQuickFeedback()) {
            return [
                [
                    'question_id' => null,
                    'question_key' => 'quick_feedback',
                    'question_title' => 'Góp ý chưa hài lòng',
                    'type' => 'text',
                    'answer' => $this->improvement_feedback,
                ],
            ];
        }

        $legacy = [];
        if ($this->rating !== null && (int) $this->rating > 0) {
            $legacy[] = [
                'question_id' => null,
                'question_key' => AppFeedbackQuestion::KEY_RATING,
                'question_title' => 'Mức độ hài lòng của bạn với Chăm Con 360?',
                'type' => 'rating',
                'answer' => (int) $this->rating,
            ];
        }
        if ($this->favorite_feature !== null && trim((string) $this->favorite_feature) !== '') {
            $legacy[] = [
                'question_id' => null,
                'question_key' => AppFeedbackQuestion::KEY_FAVORITE_FEATURE,
                'question_title' => 'Tính năng nào bạn hài lòng nhất khi sử dụng ứng dụng?',
                'type' => 'single_choice',
                'answer' => (string) $this->favorite_feature,
            ];
        }
        if ($this->improvement_feedback !== null && trim((string) $this->improvement_feedback) !== '') {
            $legacy[] = [
                'question_id' => null,
                'question_key' => AppFeedbackQuestion::KEY_IMPROVEMENT_FEEDBACK,
                'question_title' => 'Bạn mong muốn Chăm Con 360 cải thiện điều gì nhất?',
                'type' => 'text',
                'answer' => (string) $this->improvement_feedback,
            ];
        }

        return $legacy;
    }

    public function isQuickFeedback(): bool
    {
        return $this->feedback_type === self::TYPE_QUICK_FEEDBACK;
    }

    public function scopeVipSurvey($query)
    {
        return $query->where(function ($sub) {
            $sub->whereNull('feedback_type')
                ->orWhere('feedback_type', self::TYPE_VIP_SURVEY);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grantedPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'granted_package_id');
    }

    public function grantedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'granted_by_admin_id');
    }
}

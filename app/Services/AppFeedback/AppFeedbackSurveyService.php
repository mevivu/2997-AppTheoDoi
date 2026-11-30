<?php

namespace App\Services\AppFeedback;

use App\Enums\Feedback\AppFeedbackFeature;
use App\Enums\Feedback\AppFeedbackQuestionType;
use App\Models\AppFeedback;
use App\Models\AppFeedbackQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AppFeedbackSurveyService
{
    public function hasQuestionsTable(): bool
    {
        return Schema::hasTable('app_feedback_questions');
    }

    /**
     * Lấy danh sách câu hỏi đang bật (active) sắp xếp theo thứ tự hiển thị.
     *
     * @return Collection<int, AppFeedbackQuestion>
     */
    public function getActiveQuestions(): Collection
    {
        if (!$this->hasQuestionsTable()) {
            return $this->buildDefaultFallbackModels();
        }

        return AppFeedbackQuestion::query()
            ->active()
            ->ordered()
            ->get();
    }

    /**
     * Lấy toàn bộ câu hỏi (kể cả đang ẩn) cho màn hình quản trị CMS.
     *
     * @return Collection<int, AppFeedbackQuestion>
     */
    public function getAllQuestionsForAdmin(): Collection
    {
        if (!$this->hasQuestionsTable()) {
            return $this->buildDefaultFallbackModels();
        }

        return AppFeedbackQuestion::query()
            ->ordered()
            ->get();
    }

    /**
     * Lấy mảng câu hỏi active chuẩn API (có cache, tự flush khi CMS thay đổi).
     */
    public function getActiveQuestionsForApi(): array
    {
        if (!$this->hasQuestionsTable()) {
            return $this->buildDefaultFallbackModels()
                ->map(static fn (AppFeedbackQuestion $q) => $q->toApiArray())
                ->values()
                ->all();
        }

        return Cache::remember(AppFeedbackQuestion::CACHE_KEY_ACTIVE, 3600, function () {
            return AppFeedbackQuestion::query()
                ->active()
                ->ordered()
                ->get()
                ->map(static fn (AppFeedbackQuestion $q) => $q->toApiArray())
                ->values()
                ->all();
        });
    }

    /**
     * Tương thích ngược: trả về danh sách đáp án cho field legacy `questions.favorite_feature_options`.
     */
    public function getLegacyFavoriteFeatureOptions(?Collection $activeQuestions = null): array
    {
        $questions = $activeQuestions ?? $this->getActiveQuestions();

        /** @var AppFeedbackQuestion|null $choiceQuestion */
        $choiceQuestion = $questions->firstWhere('question_key', AppFeedbackQuestion::KEY_FAVORITE_FEATURE)
            ?: $questions->first(static function (AppFeedbackQuestion $q) {
                $type = $q->type instanceof AppFeedbackQuestionType
                    ? $q->type
                    : AppFeedbackQuestionType::tryFrom((string) $q->type);
                return $type && $type->requiresOptions() && count($q->normalized_options) > 0;
            });

        if ($choiceQuestion && count($choiceQuestion->normalized_options) > 0) {
            return $choiceQuestion->normalized_options;
        }

        return AppFeedbackFeature::options();
    }

    /**
     * Tổng hợp danh sách lựa chọn cho dropdown bộ lọc Admin (gồm cả option mới từ CMS & dữ liệu lịch sử).
     */
    public function getFilterFeatureOptions(): array
    {
        $options = [];

        if ($this->hasQuestionsTable()) {
            $choiceQuestions = AppFeedbackQuestion::query()
                ->whereIn('type', [
                    AppFeedbackQuestionType::SINGLE_CHOICE->value,
                    AppFeedbackQuestionType::MULTIPLE_CHOICE->value,
                ])
                ->ordered()
                ->get();

            foreach ($choiceQuestions as $q) {
                foreach ($q->normalized_options as $opt) {
                    if (!in_array($opt, $options, true)) {
                        $options[] = $opt;
                    }
                }
            }
        }

        foreach (AppFeedbackFeature::options() as $opt) {
            if (!in_array($opt, $options, true)) {
                $options[] = $opt;
            }
        }

        if (Schema::hasTable('app_feedbacks')) {
            $historical = AppFeedback::query()
                ->vipSurvey()
                ->whereNotNull('favorite_feature')
                ->where('favorite_feature', '!=', '')
                ->where('favorite_feature', '!=', AppFeedback::QUICK_FEEDBACK_FEATURE_LABEL)
                ->distinct()
                ->pluck('favorite_feature')
                ->all();

            foreach ($historical as $item) {
                $trimmed = trim((string) $item);
                if ($trimmed !== '' && !in_array($trimmed, $options, true)) {
                    $options[] = $trimmed;
                }
            }
        }

        return $options;
    }

    /**
     * Validate và chuẩn hóa bài nộp khảo sát (hỗ trợ cả payload `answers` động lẫn payload legacy 3 trường).
     *
     * @param  Request  $request
     * @param  Collection<int, AppFeedbackQuestion>  $activeQuestions
     * @return array{
     *     answers: array<int, array<string, mixed>>,
     *     rating: ?int,
     *     favorite_feature: ?string,
     *     improvement_feedback: ?string
     * }
     *
     * @throws ValidationException
     */
    public function validateAndNormalizeSubmission(Request $request, Collection $activeQuestions): array
    {
        if ($activeQuestions->isEmpty()) {
            throw ValidationException::withMessages([
                'answers' => ['Bài khảo sát hiện đang tạm đóng để cập nhật. Bố mẹ vui lòng quay lại sau nhé!'],
            ]);
        }

        $isDynamicPayload = $request->has('answers') && is_array($request->input('answers'));

        if ($isDynamicPayload) {
            $snapshots = $this->validateDynamicAnswers($request->input('answers', []), $activeQuestions);
        } else {
            $snapshots = $this->validateLegacyPayload($request, $activeQuestions);
        }

        $mirrors = $this->extractLegacyMirrors($snapshots);

        return [
            'answers' => $snapshots,
            'rating' => $mirrors['rating'],
            'favorite_feature' => $mirrors['favorite_feature'],
            'improvement_feedback' => $mirrors['improvement_feedback'],
        ];
    }

    /**
     * Validate payload động `answers` dựa trên danh sách câu hỏi đang active trên CMS.
     *
     * @param  array<mixed>  $rawAnswers
     * @param  Collection<int, AppFeedbackQuestion>  $activeQuestions
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    protected function validateDynamicAnswers(array $rawAnswers, Collection $activeQuestions): array
    {
        $submittedById = [];
        $submittedByKey = [];

        foreach ($rawAnswers as $key => $entry) {
            if (is_array($entry) && (array_key_exists('question_id', $entry) || array_key_exists('question_key', $entry))) {
                $val = $entry['answer'] ?? null;
                if (isset($entry['question_id']) && is_numeric($entry['question_id'])) {
                    $submittedById[(int) $entry['question_id']] = $val;
                }
                if (!empty($entry['question_key']) && is_string($entry['question_key'])) {
                    $submittedByKey[(string) $entry['question_key']] = $val;
                }
            } elseif (is_numeric($key)) {
                $submittedById[(int) $key] = $entry;
            } elseif (is_string($key) && $key !== '') {
                $submittedByKey[$key] = $entry;
            }
        }

        $errors = [];
        $snapshots = [];

        foreach ($activeQuestions->values() as $idx => $question) {
            $questionNumber = $idx + 1;
            $qId = (int) $question->id;
            $qKey = $question->question_key;
            $fieldKey = 'answers.' . $qId;

            $hasAnswer = array_key_exists($qId, $submittedById)
                || ($qKey !== null && array_key_exists($qKey, $submittedByKey));

            $rawValue = array_key_exists($qId, $submittedById)
                ? $submittedById[$qId]
                : ($qKey !== null && array_key_exists($qKey, $submittedByKey) ? $submittedByKey[$qKey] : null);

            $type = $question->type instanceof AppFeedbackQuestionType
                ? $question->type
                : (AppFeedbackQuestionType::tryFrom((string) $question->type) ?? AppFeedbackQuestionType::TEXT);

            $isRequired = (bool) $question->is_required;
            $normalizedValue = null;

            switch ($type) {
                case AppFeedbackQuestionType::RATING:
                    if (!$hasAnswer || $rawValue === null || $rawValue === '') {
                        if ($isRequired) {
                            $errors[$fieldKey] = ["Vui lòng chọn mức đánh giá (1–5 sao) cho Câu {$questionNumber}."];
                        }
                        $normalizedValue = null;
                    } elseif (!is_numeric($rawValue) || (int) $rawValue != (float) $rawValue) {
                        $errors[$fieldKey] = ["Giá trị chấm sao ở Câu {$questionNumber} không hợp lệ."];
                    } else {
                        $ratingInt = (int) $rawValue;
                        if ($ratingInt < 1 || $ratingInt > 5) {
                            $errors[$fieldKey] = ["Mức đánh giá ở Câu {$questionNumber} phải từ 1 đến 5 sao."];
                        } else {
                            $normalizedValue = $ratingInt;
                        }
                    }
                    break;

                case AppFeedbackQuestionType::SINGLE_CHOICE:
                    $allowedOptions = $question->normalized_options;
                    $selected = is_string($rawValue) || is_numeric($rawValue) ? trim((string) $rawValue) : '';
                    if ($selected === '') {
                        if ($isRequired) {
                            $errors[$fieldKey] = ["Vui lòng chọn một đáp án cho Câu {$questionNumber}."];
                        }
                        $normalizedValue = null;
                    } elseif (!empty($allowedOptions) && !in_array($selected, $allowedOptions, true)) {
                        $errors[$fieldKey] = ["Đáp án đã chọn cho Câu {$questionNumber} không hợp lệ."];
                    } else {
                        $normalizedValue = $selected;
                    }
                    break;

                case AppFeedbackQuestionType::MULTIPLE_CHOICE:
                    $allowedOptions = $question->normalized_options;
                    $rawList = [];
                    if (is_array($rawValue)) {
                        $rawList = $rawValue;
                    } elseif (is_string($rawValue) && trim($rawValue) !== '') {
                        $rawList = [$rawValue];
                    }

                    $selectedList = [];
                    $invalidChoice = false;
                    foreach ($rawList as $item) {
                        if (!is_string($item) && !is_numeric($item)) {
                            $invalidChoice = true;
                            continue;
                        }
                        $trimmed = trim((string) $item);
                        if ($trimmed === '') {
                            continue;
                        }
                        if (!empty($allowedOptions) && !in_array($trimmed, $allowedOptions, true)) {
                            $invalidChoice = true;
                            continue;
                        }
                        if (!in_array($trimmed, $selectedList, true)) {
                            $selectedList[] = $trimmed;
                        }
                    }

                    if ($invalidChoice) {
                        $errors[$fieldKey] = ["Có đáp án không hợp lệ ở Câu {$questionNumber}."];
                    } elseif (count($selectedList) === 0) {
                        if ($isRequired) {
                            $errors[$fieldKey] = ["Vui lòng chọn ít nhất một đáp án cho Câu {$questionNumber}."];
                        }
                        $normalizedValue = [];
                    } else {
                        $normalizedValue = $selectedList;
                    }
                    break;

                case AppFeedbackQuestionType::TEXT:
                    $maxLen = max(
                        AppFeedbackQuestion::MIN_TEXT_MAX_LENGTH,
                        min(AppFeedbackQuestion::MAX_TEXT_MAX_LENGTH, (int) ($question->max_length ?: AppFeedbackQuestion::DEFAULT_TEXT_MAX_LENGTH))
                    );
                    $text = is_string($rawValue) || is_numeric($rawValue) ? trim((string) $rawValue) : '';
                    if ($text === '') {
                        if ($isRequired) {
                            $errors[$fieldKey] = ["Vui lòng nhập nội dung trả lời cho Câu {$questionNumber}."];
                        }
                        $normalizedValue = null;
                    } elseif (mb_strlen($text, 'UTF-8') > $maxLen) {
                        $errors[$fieldKey] = ["Nội dung Câu {$questionNumber} tối đa {$maxLen} ký tự."];
                    } else {
                        $normalizedValue = $text;
                    }
                    break;
            }

            $snapshots[] = [
                'question_id' => $qId > 0 ? $qId : null,
                'question_key' => $qKey,
                'question_title' => (string) $question->title,
                'type' => $type->value,
                'answer' => $normalizedValue,
            ];
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return $snapshots;
    }

    /**
     * Validate tương thích ngược cho phiên bản App cũ chỉ gửi 3 field:
     * `rating`, `favorite_feature`, `improvement_feedback`.
     *
     * @param  Request  $request
     * @param  Collection<int, AppFeedbackQuestion>  $activeQuestions
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    protected function validateLegacyPayload(Request $request, Collection $activeQuestions): array
    {
        $ratingQuestion = $activeQuestions->firstWhere('question_key', AppFeedbackQuestion::KEY_RATING)
            ?: $activeQuestions->first(static fn (AppFeedbackQuestion $q) => $q->type === AppFeedbackQuestionType::RATING);

        $featureQuestion = $activeQuestions->firstWhere('question_key', AppFeedbackQuestion::KEY_FAVORITE_FEATURE)
            ?: $activeQuestions->first(static fn (AppFeedbackQuestion $q) => $q->type?->requiresOptions() === true);

        $textQuestion = $activeQuestions->firstWhere('question_key', AppFeedbackQuestion::KEY_IMPROVEMENT_FEEDBACK)
            ?: $activeQuestions->first(static fn (AppFeedbackQuestion $q) => $q->type === AppFeedbackQuestionType::TEXT);

        $errors = [];

        $rawRating = $request->input('rating');
        $ratingInt = null;
        if ($rawRating === null || $rawRating === '') {
            $errors['rating'] = ['Vui lòng chọn mức độ hài lòng từ 1 đến 5 sao.'];
        } elseif (!is_numeric($rawRating) || (int) $rawRating != (float) $rawRating || (int) $rawRating < 1 || (int) $rawRating > 5) {
            $errors['rating'] = ['Mức độ hài lòng phải từ 1 đến 5 sao.'];
        } else {
            $ratingInt = (int) $rawRating;
        }

        $allowedFeatures = array_values(array_unique(array_merge(
            $featureQuestion ? $featureQuestion->normalized_options : [],
            AppFeedbackFeature::options()
        )));
        $rawFeature = trim((string) $request->input('favorite_feature', ''));
        if ($rawFeature === '') {
            $errors['favorite_feature'] = ['Vui lòng chọn tính năng bạn hài lòng nhất.'];
        } elseif (!in_array($rawFeature, $allowedFeatures, true)) {
            $errors['favorite_feature'] = ['Tính năng lựa chọn không hợp lệ.'];
        }

        $maxLen = $textQuestion
            ? max(
                AppFeedbackQuestion::MIN_TEXT_MAX_LENGTH,
                min(AppFeedbackQuestion::MAX_TEXT_MAX_LENGTH, (int) ($textQuestion->max_length ?: AppFeedbackQuestion::DEFAULT_TEXT_MAX_LENGTH))
            )
            : AppFeedbackQuestion::DEFAULT_TEXT_MAX_LENGTH;

        $rawText = trim((string) $request->input('improvement_feedback', ''));
        if ($rawText === '') {
            $errors['improvement_feedback'] = ['Vui lòng nhập nội dung mong muốn Chăm Con 360 cải thiện.'];
        } elseif (mb_strlen($rawText, 'UTF-8') > $maxLen) {
            $errors['improvement_feedback'] = ["Nội dung góp ý tối đa {$maxLen} ký tự."];
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return [
            [
                'question_id' => ($ratingQuestion && (int) $ratingQuestion->id > 0) ? (int) $ratingQuestion->id : null,
                'question_key' => $ratingQuestion?->question_key ?? AppFeedbackQuestion::KEY_RATING,
                'question_title' => $ratingQuestion?->title ?? 'Mức độ hài lòng của bạn với Chăm Con 360?',
                'type' => AppFeedbackQuestionType::RATING->value,
                'answer' => $ratingInt,
            ],
            [
                'question_id' => ($featureQuestion && (int) $featureQuestion->id > 0) ? (int) $featureQuestion->id : null,
                'question_key' => $featureQuestion?->question_key ?? AppFeedbackQuestion::KEY_FAVORITE_FEATURE,
                'question_title' => $featureQuestion?->title ?? 'Tính năng nào bạn hài lòng nhất khi sử dụng ứng dụng?',
                'type' => AppFeedbackQuestionType::SINGLE_CHOICE->value,
                'answer' => $rawFeature,
            ],
            [
                'question_id' => ($textQuestion && (int) $textQuestion->id > 0) ? (int) $textQuestion->id : null,
                'question_key' => $textQuestion?->question_key ?? AppFeedbackQuestion::KEY_IMPROVEMENT_FEEDBACK,
                'question_title' => $textQuestion?->title ?? 'Bạn mong muốn Chăm Con 360 cải thiện điều gì nhất?',
                'type' => AppFeedbackQuestionType::TEXT->value,
                'answer' => $rawText,
            ],
        ];
    }

    /**
     * Đồng bộ giá trị mirror vào 3 cột legacy (`rating`, `favorite_feature`, `improvement_feedback`)
     * giúp KPI, bộ lọc và modal Cấp VIP hoạt động mượt dù câu hỏi được thay đổi.
     *
     * @param  array<int, array<string, mixed>>  $snapshots
     * @return array{rating: ?int, favorite_feature: ?string, improvement_feedback: ?string}
     */
    protected function extractLegacyMirrors(array $snapshots): array
    {
        $rating = null;
        $favoriteFeature = null;
        $improvementFeedback = null;

        // Ưu tiên khớp đúng question_key gốc trước
        foreach ($snapshots as $item) {
            $key = $item['question_key'] ?? null;
            $type = $item['type'] ?? null;
            $answer = $item['answer'] ?? null;

            if ($key === AppFeedbackQuestion::KEY_RATING && is_numeric($answer) && (int) $answer >= 1 && (int) $answer <= 5) {
                $rating = (int) $answer;
            }
            if ($key === AppFeedbackQuestion::KEY_FAVORITE_FEATURE) {
                $favoriteFeature = $this->formatChoiceMirror($answer);
            }
            if ($key === AppFeedbackQuestion::KEY_IMPROVEMENT_FEEDBACK && is_string($answer) && trim($answer) !== '') {
                $improvementFeedback = trim($answer);
            }

            // Fallback theo type cho trường hợp câu gốc bị xóa và thay bằng câu mới
            if ($rating === null && $type === AppFeedbackQuestionType::RATING->value && is_numeric($answer) && (int) $answer >= 1 && (int) $answer <= 5) {
                $rating = (int) $answer;
            }
            if ($favoriteFeature === null && in_array($type, [AppFeedbackQuestionType::SINGLE_CHOICE->value, AppFeedbackQuestionType::MULTIPLE_CHOICE->value], true)) {
                $favoriteFeature = $this->formatChoiceMirror($answer);
            }
            if ($improvementFeedback === null && $type === AppFeedbackQuestionType::TEXT->value && is_string($answer) && trim($answer) !== '') {
                $improvementFeedback = trim($answer);
            }
        }

        return [
            'rating' => $rating,
            'favorite_feature' => $favoriteFeature,
            'improvement_feedback' => $improvementFeedback,
        ];
    }

    protected function formatChoiceMirror(mixed $answer): ?string
    {
        if (is_array($answer)) {
            $parts = array_values(array_filter(array_map(
                static fn ($v) => trim((string) $v),
                $answer
            ), static fn ($v) => $v !== ''));
            if (empty($parts)) {
                return null;
            }
            return mb_strimwidth(implode(', ', $parts), 0, 255, '...', 'UTF-8');
        }

        if (is_string($answer) && trim($answer) !== '') {
            return mb_strimwidth(trim($answer), 0, 255, '...', 'UTF-8');
        }

        return null;
    }

    /**
     * Fallback 3 câu mặc định khi bảng chưa được migrate (chống crash khi rolling deploy).
     *
     * @return Collection<int, AppFeedbackQuestion>
     */
    protected function buildDefaultFallbackModels(): Collection
    {
        $defs = [
            [
                'id' => -1,
                'question_key' => AppFeedbackQuestion::KEY_RATING,
                'title' => 'Mức độ hài lòng của bạn với Chăm Con 360?',
                'description' => null,
                'type' => AppFeedbackQuestionType::RATING,
                'options' => null,
                'placeholder' => null,
                'max_length' => null,
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'id' => -2,
                'question_key' => AppFeedbackQuestion::KEY_FAVORITE_FEATURE,
                'title' => 'Tính năng nào bạn hài lòng nhất khi sử dụng ứng dụng?',
                'description' => null,
                'type' => AppFeedbackQuestionType::SINGLE_CHOICE,
                'options' => AppFeedbackFeature::options(),
                'placeholder' => null,
                'max_length' => null,
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'id' => -3,
                'question_key' => AppFeedbackQuestion::KEY_IMPROVEMENT_FEEDBACK,
                'title' => 'Bạn mong muốn Chăm Con 360 cải thiện điều gì nhất?',
                'description' => null,
                'type' => AppFeedbackQuestionType::TEXT,
                'options' => null,
                'placeholder' => 'Nhập góp ý hoặc mong muốn cải thiện của bạn (tối đa 500 ký tự)...',
                'max_length' => 500,
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        return collect($defs)->map(static function (array $attrs) {
            $model = new AppFeedbackQuestion();
            $model->forceFill($attrs);
            return $model;
        });
    }
}

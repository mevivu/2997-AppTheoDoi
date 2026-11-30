<?php

namespace App\Api\V1\Http\Controllers\AppFeedback;

use App\Admin\Http\Controllers\Controller;
use App\Api\V1\Http\Requests\AppFeedback\StoreAppFeedbackRequest;
use App\Api\V1\Http\Requests\AppFeedback\StoreQuickFeedbackRequest;
use App\Api\V1\Repositories\AppVersion\AppVersionRepositoryInterface;
use App\Api\V1\Support\Response;
use App\Api\V1\Support\UseLog;
use App\Enums\Feedback\AppFeedbackStatus;
use App\Enums\Package\PackageStatus;
use App\Enums\Package\PackageType;
use App\Models\AppFeedback;
use App\Models\Package;
use App\Models\Setting;
use App\Services\AppFeedback\AppFeedbackSurveyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * @group Form Đánh Giá Chăm Con 360
 */
class AppFeedbackController extends Controller
{
    use Response, UseLog;

    protected AppVersionRepositoryInterface $appVersionRepository;
    protected AppFeedbackSurveyService $surveyService;

    public function __construct(
        AppVersionRepositoryInterface $appVersionRepository,
        AppFeedbackSurveyService $surveyService
    ) {
        $this->middleware('auth:api')->only(['myStatus', 'store']);
        $this->appVersionRepository = $appVersionRepository;
        $this->surveyService = $surveyService;
    }

    /**
     * Lấy thông tin cấu hình form đánh giá (câu hỏi động từ CMS), trạng thái hiện tại của người dùng và link cửa hàng
     */
    public function myStatus(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $rewardPackage = $this->resolveRewardPackage();
            $surveyQuestions = $this->surveyService->getActiveQuestionsForApi();
            $legacyFeatureOptions = $this->surveyService->getLegacyFavoriteFeatureOptions();

            $androidVersion = $this->appVersionRepository->findActiveVersion('user', 'android');
            $iosVersion = $this->appVersionRepository->findActiveVersion('user', 'ios');

            $feedback = AppFeedback::with('grantedPackage')
                ->vipSurvey()
                ->where('user_id', $user->id)
                ->latest('id')
                ->first();

            return $this->jsonResponseSuccess([
                'user_id' => $user->id,
                'email' => $user->decrypted_email,
                'survey_questions' => $surveyQuestions,
                'questions' => [
                    'favorite_feature_options' => $legacyFeatureOptions,
                ],
                'reward_package' => $rewardPackage ? [
                    'id' => $rewardPackage->id,
                    'name' => $rewardPackage->name,
                    'price' => (float) $rewardPackage->price,
                    'days' => (int) $rewardPackage->days,
                ] : null,
                'store_links' => [
                    'google_play_url' => $androidVersion?->update_url,
                    'app_store_url' => $iosVersion?->update_url,
                ],
                'feedback' => $feedback ? $this->formatFeedback($feedback) : null,
            ]);
        } catch (Throwable $e) {
            $this->logError('Get app feedback status failed:', $e);
            return $this->jsonResponseError($e->getMessage(), 500);
        }
    }

    /**
     * Gửi đánh giá Chăm Con 360 (hỗ trợ cả câu hỏi động `answers` và tương thích ngược bản App cũ)
     */
    public function store(StoreAppFeedbackRequest $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Kiểm tra nếu đã được cấp VIP từ chương trình này
            $alreadyGranted = AppFeedback::vipSurvey()
                ->where('user_id', $user->id)
                ->where('status', AppFeedbackStatus::VIP_GRANTED->value)
                ->exists();

            if ($alreadyGranted) {
                return $this->jsonResponseError('Tài khoản của bạn đã nhận ưu đãi gói VIP từ chương trình đánh giá.', 400);
            }

            $activeQuestions = $this->surveyService->getActiveQuestions();
            $normalized = $this->surveyService->validateAndNormalizeSubmission($request, $activeQuestions);

            $existingPending = AppFeedback::vipSurvey()
                ->where('user_id', $user->id)
                ->where('status', AppFeedbackStatus::PENDING->value)
                ->latest('id')
                ->first();

            $payload = [
                'feedback_type' => AppFeedback::TYPE_VIP_SURVEY,
                'email' => $user->decrypted_email,
                'rating' => $normalized['rating'],
                'favorite_feature' => $normalized['favorite_feature'],
                'improvement_feedback' => $normalized['improvement_feedback'],
                'answers' => $normalized['answers'],
            ];

            if ($existingPending) {
                $existingPending->update($payload);
                $feedback = $existingPending->fresh();
            } else {
                $feedback = AppFeedback::create(array_merge($payload, [
                    'user_id' => $user->id,
                    'status' => AppFeedbackStatus::PENDING->value,
                ]));
            }

            return $this->jsonResponseSuccess(
                $this->formatFeedback($feedback),
                __('Gửi đánh giá thành công! Cảm ơn bạn đã chia sẻ trải nghiệm cùng Chăm Con 360.')
            );
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $firstMessage = collect($errors)->flatten()->first() ?: __('Vui lòng hoàn thành đầy đủ câu hỏi khảo sát.');

            return response()->json([
                'status' => 422,
                'message' => $firstMessage,
                'message_validate' => $errors,
                'errors' => $errors,
            ], 422);
        } catch (Throwable $e) {
            $this->logError('Store app feedback failed:', $e);
            return $this->jsonResponseError($e->getMessage(), 500);
        }
    }

    /**
     * Gửi góp ý nhanh (Nhánh 1: "Chưa hài lòng" trong popup phản hồi 2 nhánh).
     * Hỗ trợ cả người dùng đã đăng nhập và khách chưa đăng nhập; không xét cấp VIP.
     */
    public function storeQuick(StoreQuickFeedbackRequest $request): JsonResponse
    {
        try {
            $user = $request->user('api');

            $feedback = AppFeedback::create([
                'feedback_type' => AppFeedback::TYPE_QUICK_FEEDBACK,
                'user_id' => $user?->id,
                'email' => $user?->decrypted_email,
                'rating' => 1,
                'favorite_feature' => AppFeedback::QUICK_FEEDBACK_FEATURE_LABEL,
                'improvement_feedback' => trim((string) $request->input('improvement_feedback')),
                'status' => AppFeedbackStatus::PENDING->value,
            ]);

            return $this->jsonResponseSuccess(
                [
                    'id' => $feedback->id,
                    'feedback_type' => $feedback->feedback_type,
                    'submitted_at' => $feedback->created_at?->toIso8601String(),
                ],
                __('Cảm ơn bố mẹ đã góp ý! Chăm Con 360 đã ghi nhận để nâng cấp ứng dụng.')
            );
        } catch (Throwable $e) {
            $this->logError('Store quick app feedback failed:', $e);
            return $this->jsonResponseError($e->getMessage(), 500);
        }
    }

    protected function resolveRewardPackage(): ?Package
    {
        $configuredId = Setting::where('setting_key', AppFeedback::SETTING_REWARD_PACKAGE_ID)->value('plain_value');

        if ($configuredId) {
            $pkg = Package::where('status', PackageStatus::Active)->find($configuredId);
            if ($pkg) {
                return $pkg;
            }
        }

        return Package::where('status', PackageStatus::Active)
            ->where('type', PackageType::OneYear)
            ->where('is_sale', false)
            ->first()
            ?: Package::where('status', PackageStatus::Active)->orderByDesc('days')->first();
    }

    protected function formatFeedback(AppFeedback $feedback): array
    {
        return [
            'id' => $feedback->id,
            'user_id' => $feedback->user_id,
            'email' => $feedback->email,
            'rating' => $feedback->rating !== null ? (int) $feedback->rating : null,
            'favorite_feature' => $feedback->favorite_feature,
            'improvement_feedback' => $feedback->improvement_feedback,
            'answers' => $feedback->resolved_answers,
            'status' => $feedback->status?->value ?? AppFeedbackStatus::PENDING->value,
            'status_label' => $feedback->status?->label() ?? __('Chờ duyệt'),
            'granted_package' => $feedback->grantedPackage ? [
                'id' => $feedback->grantedPackage->id,
                'name' => $feedback->grantedPackage->name,
                'price' => (float) $feedback->grantedPackage->price,
                'days' => (int) $feedback->grantedPackage->days,
            ] : null,
            'vip_granted_at' => $feedback->vip_granted_at?->toIso8601String(),
            'submitted_at' => $feedback->created_at?->toIso8601String(),
        ];
    }
}

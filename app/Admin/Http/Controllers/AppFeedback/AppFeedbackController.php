<?php

namespace App\Admin\Http\Controllers\AppFeedback;

use App\Admin\DataTables\AppFeedback\AppFeedbackDatatable;
use App\Admin\Http\Controllers\Controller;
use App\Admin\Repositories\Notification\NotificationRepositoryInterface;
use App\Api\V1\Repositories\AppVersion\AppVersionRepositoryInterface;
use App\Enums\Feedback\AppFeedbackQuestionType;
use App\Enums\Feedback\AppFeedbackStatus;
use App\Enums\Notification\MessageType;
use App\Enums\Notification\NotificationStatus;
use App\Enums\Package\PackageStatus;
use App\Enums\Package\PackageType;
use App\Enums\Package\PackageUserStatus;
use App\Enums\Setting\SettingGroup;
use App\Enums\Setting\SettingTypeInput;
use App\Models\AppFeedback;
use App\Models\AppFeedbackQuestion;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\AppFeedback\AppFeedbackSurveyService;
use App\Traits\NotifiesViaFirebase;
use App\Traits\ResponseController;
use App\Traits\RouteAdminSystem;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AppFeedbackController extends Controller
{
    use ResponseController, NotifiesViaFirebase;

    protected AppFeedbackSurveyService $surveyService;

    public function __construct(AppFeedbackSurveyService $surveyService)
    {
        parent::__construct();
        $this->surveyService = $surveyService;
    }

    public function getView(): array
    {
        return [
            'index' => 'admin.app_feedback.index',
        ];
    }

    public function getRoute(): array
    {
        return [
            'index' => RouteAdminSystem::APP_FEEDBACK_INDEX,
        ];
    }

    /**
     * Danh sách đánh giá Chăm Con 360 & Cấu hình gói VIP thưởng
     */
    public function index(AppFeedbackDatatable $dataTable, AppVersionRepositoryInterface $appVersionRepository)
    {
        $totalCount = AppFeedback::count();
        $pendingCount = AppFeedback::where('status', AppFeedbackStatus::PENDING->value)->count();
        $approvedCount = AppFeedback::where('status', AppFeedbackStatus::APPROVED->value)->count();
        $vipGrantedCount = AppFeedback::where('status', AppFeedbackStatus::VIP_GRANTED->value)->count();
        $rejectedCount = AppFeedback::where('status', AppFeedbackStatus::REJECTED->value)->count();

        // Danh sách các gói đang hoạt động để chọn trên CMS Admin
        $activePackages = Package::where('status', PackageStatus::Active)
            ->orderByDesc('days')
            ->orderBy('id')
            ->get();

        $configuredPackageId = Setting::where('setting_key', AppFeedback::SETTING_REWARD_PACKAGE_ID)->value('plain_value');
        $selectedRewardPackage = null;

        if ($configuredPackageId) {
            $selectedRewardPackage = $activePackages->firstWhere('id', (int) $configuredPackageId);
        }

        if (!$selectedRewardPackage) {
            $selectedRewardPackage = $activePackages->first(function (Package $pkg) {
                return $pkg->type === PackageType::OneYear && !$pkg->is_sale;
            }) ?: $activePackages->first();
        }

        // Lấy link cửa hàng từ Quản lý phiên bản
        $androidVersion = $appVersionRepository->findActiveVersion('user', 'android');
        $iosVersion = $appVersionRepository->findActiveVersion('user', 'ios');

        // Lấy danh sách câu hỏi khảo sát động & bộ lọc tính năng
        $surveyQuestions = $this->surveyService->getAllQuestionsForAdmin()
            ->map(static fn (AppFeedbackQuestion $q) => $q->toApiArray())
            ->values()
            ->all();
        $activeQuestionCount = count(array_filter($surveyQuestions, static fn (array $q) => !empty($q['is_active'])));
        $featureFilterOptions = $this->surveyService->getFilterFeatureOptions();

        return $dataTable->render(
            $this->view['index'],
            [
                'breadcrumbs' => $this->crums->add(__('Form Đánh Giá Chăm Con 360')),
                'totalCount' => $totalCount,
                'pendingCount' => $pendingCount,
                'approvedCount' => $approvedCount,
                'vipGrantedCount' => $vipGrantedCount,
                'rejectedCount' => $rejectedCount,
                'currentStatus' => request('feedback_status') ?: request('status') ?: 'all',
                'activePackages' => $activePackages,
                'selectedRewardPackage' => $selectedRewardPackage,
                'googlePlayUrl' => $androidVersion?->update_url,
                'appStoreUrl' => $iosVersion?->update_url,
                'surveyQuestions' => $surveyQuestions,
                'activeQuestionCount' => $activeQuestionCount,
                'questionTypes' => AppFeedbackQuestionType::asMetaArray(),
                'featureFilterOptions' => $featureFilterOptions,
            ]
        );
    }

    /**
     * Xem chi tiết toàn bộ câu hỏi & đáp án của 1 bài phản hồi (Modal CMS)
     */
    public function showDetail(int $id): JsonResponse
    {
        try {
            $feedback = AppFeedback::with(['user', 'grantedPackage', 'grantedByAdmin'])->findOrFail($id);

            return response()->json([
                'status' => 200,
                'success' => true,
                'data' => [
                    'id' => $feedback->id,
                    'feedback_type' => $feedback->feedback_type ?? AppFeedback::TYPE_VIP_SURVEY,
                    'is_quick_feedback' => $feedback->isQuickFeedback(),
                    'user_id' => $feedback->user_id,
                    'fullname' => $feedback->user?->fullname ?? ($feedback->user_id ? ('User #' . $feedback->user_id) : 'Khách'),
                    'email' => $feedback->email ?: ($feedback->user?->decrypted_email ?? '-'),
                    'rating' => $feedback->rating !== null ? (int) $feedback->rating : null,
                    'status' => $feedback->status?->value ?? AppFeedbackStatus::PENDING->value,
                    'status_label' => $feedback->status?->label() ?? __('Chờ duyệt'),
                    'granted_package_name' => $feedback->grantedPackage?->name,
                    'vip_granted_at' => $feedback->vip_granted_at ? format_datetime($feedback->vip_granted_at) : null,
                    'created_at' => $feedback->created_at ? format_datetime($feedback->created_at) : '-',
                    'answers' => $feedback->resolved_answers,
                ],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 404,
                'success' => false,
                'message' => __('Không tìm thấy phản hồi này.'),
            ], 404);
        }
    }

    /**
     * Lấy danh sách toàn bộ câu hỏi khảo sát trên CMS (JSON)
     */
    public function listQuestions(): JsonResponse
    {
        $questions = $this->surveyService->getAllQuestionsForAdmin()
            ->map(static fn (AppFeedbackQuestion $q) => $q->toApiArray())
            ->values()
            ->all();

        return response()->json([
            'status' => 200,
            'success' => true,
            'data' => $questions,
        ]);
    }

    /**
     * Thêm mới câu hỏi khảo sát trên CMS
     */
    public function storeQuestion(Request $request): JsonResponse
    {
        try {
            $validated = $this->validateQuestionPayload($request);
            $nextOrder = ((int) AppFeedbackQuestion::max('sort_order')) + 1;

            $question = AppFeedbackQuestion::create([
                'question_key' => null,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'type' => $validated['type'],
                'options' => $validated['options'],
                'placeholder' => $validated['placeholder'],
                'max_length' => $validated['max_length'],
                'is_required' => $validated['is_required'],
                'is_active' => $validated['is_active'],
                'sort_order' => $nextOrder,
            ]);

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => __('Đã thêm câu hỏi khảo sát mới thành công!'),
                'data' => $question->toApiArray(),
            ]);
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?: __('Dữ liệu câu hỏi không hợp lệ.');
            return response()->json([
                'status' => 422,
                'success' => false,
                'message' => $firstError,
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 400,
                'success' => false,
                'message' => $e->getMessage() ?: __('Không thể thêm câu hỏi khảo sát.'),
            ], 400);
        }
    }

    /**
     * Chỉnh sửa câu hỏi khảo sát trên CMS
     */
    public function updateQuestion(Request $request, int $id): JsonResponse
    {
        try {
            $question = AppFeedbackQuestion::findOrFail($id);
            $validated = $this->validateQuestionPayload($request);

            $question->update([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'type' => $validated['type'],
                'options' => $validated['options'],
                'placeholder' => $validated['placeholder'],
                'max_length' => $validated['max_length'],
                'is_required' => $validated['is_required'],
                'is_active' => $validated['is_active'],
            ]);

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => __('Đã cập nhật câu hỏi khảo sát thành công!'),
                'data' => $question->fresh()->toApiArray(),
            ]);
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?: __('Dữ liệu câu hỏi không hợp lệ.');
            return response()->json([
                'status' => 422,
                'success' => false,
                'message' => $firstError,
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 400,
                'success' => false,
                'message' => $e->getMessage() ?: __('Không thể cập nhật câu hỏi khảo sát.'),
            ], 400);
        }
    }

    /**
     * Xóa câu hỏi khảo sát trên CMS (không làm mất lịch sử câu trả lời snapshot đã lưu)
     */
    public function destroyQuestion(int $id): JsonResponse
    {
        try {
            $question = AppFeedbackQuestion::findOrFail($id);
            $question->delete();

            // Chuẩn hóa lại sort_order liên tục 1..N
            $this->normalizeQuestionSortOrders();

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => __('Đã xóa câu hỏi khảo sát. Dữ liệu phản hồi người dùng đã nộp trước đó vẫn được bảo toàn.'),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 400,
                'success' => false,
                'message' => $e->getMessage() ?: __('Không thể xóa câu hỏi khảo sát.'),
            ], 400);
        }
    }

    /**
     * Bật / Tắt hiển thị nhanh 1 câu hỏi khảo sát trên App
     */
    public function toggleQuestion(Request $request, int $id): JsonResponse
    {
        try {
            $question = AppFeedbackQuestion::findOrFail($id);
            $nextActive = $request->has('is_active')
                ? filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN)
                : !$question->is_active;

            $question->update(['is_active' => $nextActive]);

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => $nextActive
                    ? __('Đã bật hiển thị câu hỏi trên App.')
                    : __('Đã tạm ẩn câu hỏi khỏi bài khảo sát trên App.'),
                'data' => $question->fresh()->toApiArray(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 400,
                'success' => false,
                'message' => $e->getMessage() ?: __('Không thể đổi trạng thái hiển thị.'),
            ], 400);
        }
    }

    /**
     * Lưu thứ tự hiển thị mới cho danh sách câu hỏi khảo sát
     */
    public function reorderQuestions(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer'],
            ]);

            $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));

            DB::transaction(function () use ($ids) {
                $order = 1;
                foreach ($ids as $qId) {
                    AppFeedbackQuestion::where('id', $qId)->update(['sort_order' => $order]);
                    $order++;
                }

                // Các câu không nằm trong payload (nếu có) xếp nối tiếp phía sau
                $remaining = AppFeedbackQuestion::whereNotIn('id', $ids)->ordered()->pluck('id');
                foreach ($remaining as $remId) {
                    AppFeedbackQuestion::where('id', $remId)->update(['sort_order' => $order]);
                    $order++;
                }
            });

            AppFeedbackQuestion::flushCache();

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => __('Đã cập nhật thứ tự câu hỏi khảo sát!'),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 400,
                'success' => false,
                'message' => $e->getMessage() ?: __('Không thể lưu thứ tự câu hỏi.'),
            ], 400);
        }
    }

    /**
     * Validate & chuẩn hóa payload Thêm/Sửa câu hỏi khảo sát từ CMS.
     *
     * @throws ValidationException
     */
    protected function validateQuestionPayload(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:500'],
            'type' => ['required', 'string', Rule::in(AppFeedbackQuestionType::values())],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:255'],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'max_length' => [
                'nullable',
                'integer',
                'min:' . AppFeedbackQuestion::MIN_TEXT_MAX_LENGTH,
                'max:' . AppFeedbackQuestion::MAX_TEXT_MAX_LENGTH,
            ],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'title.required' => __('Vui lòng nhập nội dung câu hỏi.'),
            'title.max' => __('Nội dung câu hỏi tối đa 500 ký tự.'),
            'type.required' => __('Vui lòng chọn loại câu hỏi.'),
            'type.in' => __('Loại câu hỏi không hợp lệ.'),
            'max_length.min' => __('Giới hạn ký tự tối thiểu là :min.', ['min' => AppFeedbackQuestion::MIN_TEXT_MAX_LENGTH]),
            'max_length.max' => __('Giới hạn ký tự tối đa là :max.', ['max' => AppFeedbackQuestion::MAX_TEXT_MAX_LENGTH]),
        ]);

        $typeEnum = AppFeedbackQuestionType::from($validated['type']);
        $cleanOptions = null;

        if ($typeEnum->requiresOptions()) {
            $rawOptions = $validated['options'] ?? [];
            $cleanOptions = [];
            foreach ($rawOptions as $opt) {
                $trimmed = trim((string) $opt);
                if ($trimmed !== '' && !in_array($trimmed, $cleanOptions, true)) {
                    $cleanOptions[] = $trimmed;
                }
            }

            if (count($cleanOptions) < 2) {
                throw ValidationException::withMessages([
                    'options' => [__('Câu hỏi trắc nghiệm cần tối thiểu 2 đáp án không trùng lặp.')],
                ]);
            }
        }

        $isText = $typeEnum === AppFeedbackQuestionType::TEXT;

        return [
            'title' => trim((string) $validated['title']),
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            'type' => $typeEnum->value,
            'options' => $cleanOptions,
            'placeholder' => $isText && isset($validated['placeholder']) && trim((string) $validated['placeholder']) !== ''
                ? trim((string) $validated['placeholder'])
                : null,
            'max_length' => $isText
                ? (int) ($validated['max_length'] ?? AppFeedbackQuestion::DEFAULT_TEXT_MAX_LENGTH)
                : null,
            'is_required' => array_key_exists('is_required', $validated)
                ? (bool) $validated['is_required']
                : true,
            'is_active' => array_key_exists('is_active', $validated)
                ? (bool) $validated['is_active']
                : true,
        ];
    }

    protected function normalizeQuestionSortOrders(): void
    {
        $questions = AppFeedbackQuestion::ordered()->get(['id', 'sort_order']);
        $order = 1;
        foreach ($questions as $q) {
            if ((int) $q->sort_order !== $order) {
                AppFeedbackQuestion::where('id', $q->id)->update(['sort_order' => $order]);
            }
            $order++;
        }
        AppFeedbackQuestion::flushCache();
    }

    /**
     * Lưu cấu hình gói VIP thưởng mặc định từ danh sách gói hoạt động trên CMS Admin
     */
    public function updateRewardPackage(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'package_id' => ['required', 'integer'],
            ]);

            $package = Package::where('status', PackageStatus::Active)
                ->findOrFail((int) $request->input('package_id'));

            Setting::updateOrCreate(
                ['setting_key' => AppFeedback::SETTING_REWARD_PACKAGE_ID],
                [
                    'setting_name' => 'Gói VIP thưởng chương trình Đánh giá Chăm Con 360',
                    'plain_value' => (string) $package->id,
                    'type_input' => SettingTypeInput::Number,
                    'group' => SettingGroup::General,
                ]
            );

            Cache::forget(Setting::CACHE_KEY_GET_ALL);

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => __('Đã cập nhật gói thưởng chương trình: :name (:priceđ - :days ngày)', [
                    'name' => $package->name,
                    'price' => number_format((float) $package->price, 0, ',', '.'),
                    'days' => (int) $package->days,
                ]),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 400,
                'success' => false,
                'message' => $e->getMessage() ?: __('Không thể lưu cấu hình gói thưởng.'),
            ], 400);
        }
    }

    /**
     * Duyệt & Cấp gói VIP (chọn từ danh sách gói đang hoạt động) cho đúng User ID
     */
    public function grantVip(Request $request, int $id): JsonResponse
    {
        try {
            $request->validate([
                'package_id' => ['required', 'integer'],
            ]);

            $package = Package::where('status', PackageStatus::Active)
                ->findOrFail((int) $request->input('package_id'));

            $result = DB::transaction(function () use ($id, $package) {
                /** @var AppFeedback $feedback */
                $feedback = AppFeedback::where('id', $id)->lockForUpdate()->firstOrFail();

                if ($feedback->isQuickFeedback() || !$feedback->user_id) {
                    throw new Exception(__('Góp ý chưa hài lòng từ popup nhanh không thuộc diện cấp gói VIP thưởng.'));
                }

                // Kiểm tra chống cấp trùng VIP cho cùng User ID
                $alreadyGranted = AppFeedback::vipSurvey()
                    ->where('user_id', $feedback->user_id)
                    ->where(function ($q) {
                        $q->where('status', AppFeedbackStatus::VIP_GRANTED->value)
                            ->orWhereNotNull('vip_granted_at');
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyGranted) {
                    throw new Exception(__('Tài khoản User ID #:id đã được cấp gói VIP từ chương trình đánh giá trước đó. Hệ thống chặn cấp trùng!', [
                        'id' => $feedback->user_id,
                    ]));
                }

                $user = User::findOrFail($feedback->user_id);
                $daysToAdd = max(1, (int) ($package->days ?: 365));

                // Gia hạn / Kích hoạt gói trong bảng user_packages cho đúng User ID
                $currentUserPackage = UserPackage::where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                $remainingDays = 0;
                $now = Carbon::now();

                if (
                    $currentUserPackage
                    && $currentUserPackage->status === PackageUserStatus::Active
                    && $currentUserPackage->end_date
                    && $now->lt(Carbon::parse($currentUserPackage->end_date))
                ) {
                    $remainingDays = (int) $now->diffInDays(Carbon::parse($currentUserPackage->end_date));
                }

                $totalDays = $remainingDays + $daysToAdd;
                $startDate = $now;
                $endDate = $now->copy()->addDays($totalDays);

                if ($currentUserPackage) {
                    $currentUserPackage->update([
                        'package_id' => $package->id,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'status' => PackageUserStatus::Active,
                        'current_type' => $package->type,
                    ]);
                } else {
                    UserPackage::create([
                        'user_id' => $user->id,
                        'package_id' => $package->id,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'status' => PackageUserStatus::Active,
                        'current_type' => $package->type,
                    ]);
                }

                // Lưu lịch sử cấp thưởng
                $feedback->update([
                    'status' => AppFeedbackStatus::VIP_GRANTED->value,
                    'granted_package_id' => $package->id,
                    'vip_granted_at' => Carbon::now(),
                    'granted_by_admin_id' => auth('admin')->id(),
                ]);

                return [
                    'feedback' => $feedback,
                    'user' => $user,
                    'endDate' => $endDate,
                ];
            });

            // Gửi thông báo kết quả cho người dùng
            $this->notifyUserResult(
                $result['user'],
                $package,
                AppFeedbackStatus::VIP_GRANTED,
                $result['endDate']
            );

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => __('Đã duyệt và cấp gói ":pkg" thành công cho User ID #:uid!', [
                    'pkg' => $package->name,
                    'uid' => $result['user']->id,
                ]),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 400,
                'success' => false,
                'message' => $e->getMessage() ?: __('Cấp gói VIP thất bại. Vui lòng thử lại.'),
            ], 400);
        }
    }

    /**
     * Cập nhật trạng thái Đã duyệt (approved) hoặc Từ chối (rejected) và thông báo cho người dùng
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        try {
            $request->validate([
                'status' => ['required', 'string', Rule::in([
                    AppFeedbackStatus::APPROVED->value,
                    AppFeedbackStatus::REJECTED->value,
                ])],
            ]);

            $newStatus = AppFeedbackStatus::from($request->input('status'));
            $feedback = AppFeedback::findOrFail($id);

            if ($feedback->status === AppFeedbackStatus::VIP_GRANTED) {
                return response()->json([
                    'status' => 400,
                    'success' => false,
                    'message' => __('Đánh giá này đã được cấp VIP, không thể đổi lại trạng thái.'),
                ], 400);
            }

            $feedback->update([
                'status' => $newStatus->value,
                'granted_by_admin_id' => auth('admin')->id(),
            ]);

            if ($feedback->user && !$feedback->isQuickFeedback()) {
                $this->notifyUserResult($feedback->user, null, $newStatus, null);
            }

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => $feedback->user_id
                    ? __('Đã cập nhật trạng thái phản hồi thành ":status" cho User ID #:uid!', [
                        'status' => $newStatus->label(),
                        'uid' => $feedback->user_id,
                    ])
                    : __('Đã cập nhật trạng thái phản hồi thành ":status"!', [
                        'status' => $newStatus->label(),
                    ]),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 400,
                'success' => false,
                'message' => $e->getMessage() ?: __('Cập nhật trạng thái thất bại.'),
            ], 400);
        }
    }

    /**
     * Lưu thông báo In-App và đẩy thông báo Firebase kết quả duyệt đánh giá cho người dùng
     */
    protected function notifyUserResult(
        User $user,
        ?Package $package,
        AppFeedbackStatus $status,
        ?Carbon $endDate
    ): void {
        try {
            if ($status === AppFeedbackStatus::VIP_GRANTED && $package) {
                $title = 'Chúc mừng! Bạn đã nhận được ưu đãi Gói VIP';
                $priceFormatted = number_format((float) $package->price, 0, ',', '.');
                $endFormatted = $endDate ? $endDate->format('d/m/Y') : '';
                $body = "Cảm ơn bạn đã chia sẻ trải nghiệm cùng Chăm Con 360. Tài khoản ID #{$user->id} đã được cấp {$package->name} (trị giá {$priceFormatted}đ), hiệu lực đến ngày {$endFormatted}.";
            } elseif ($status === AppFeedbackStatus::APPROVED) {
                $title = 'Đánh giá Chăm Con 360 đã được duyệt';
                $body = "Cảm ơn bạn đã gửi góp ý cho Chăm Con 360. Phản hồi của bạn đã được Admin ghi nhận và phê duyệt.";
            } else {
                $title = 'Thông báo kết quả đánh giá Chăm Con 360';
                $body = "Cảm ơn bạn đã gửi phản hồi cho Chăm Con 360. Đánh giá của bạn hiện chưa đủ điều kiện nhận ưu đãi theo thể lệ chương trình góp ý.";
            }

            $deviceTokens = collect([$user->device_token])
                ->merge($user->devices()->whereNotNull('device_token')->pluck('device_token'))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $notificationRepository = app(NotificationRepositoryInterface::class);
            $notification = $notificationRepository->create([
                'user_id' => $user->id,
                'package_id' => $package?->id,
                'title' => $title,
                'message' => $body,
                'type' => MessageType::PAYMENT,
                'status' => NotificationStatus::NOT_READ,
                'is_pushed' => !empty($deviceTokens),
            ]);

            if (!empty($deviceTokens)) {
                $this->sendFirebaseNotification(
                    $deviceTokens,
                    null,
                    $title,
                    $body,
                    $notification->id,
                    [
                        'type' => 'app_feedback_result',
                        'feedback_status' => $status->value,
                    ]
                );
            }
        } catch (Throwable $e) {
            Log::error('Lỗi gửi thông báo kết quả đánh giá Chăm Con 360: ' . $e->getMessage(), [
                'user_id' => $user->id,
            ]);
        }
    }
}

<?php

namespace App\Admin\DataTables\AppFeedback;

use App\Admin\DataTables\BaseDataTable;
use App\Admin\Traits\Roles;
use App\Enums\Feedback\AppFeedbackStatus;
use App\Models\AppFeedback;
use Illuminate\Database\Eloquent\Builder;

class AppFeedbackDatatable extends BaseDataTable
{
    use Roles;

    protected $nameTable = 'AppFeedbackTable';

    protected array $actions = ['reload', 'pageLength'];

    public function setView(): void
    {
        $this->view = [
            'user' => 'admin.app_feedback.datatable.user',
            'status' => 'admin.app_feedback.datatable.status',
            'action' => 'admin.app_feedback.datatable.action',
        ];
    }

    public function setColumnSearch(): void
    {
        // Đã sử dụng Thanh Bộ Lọc Tập Trung (Unified Filter Bar) phía trên bảng
        $this->columnAllSearch = [];
        $this->columnSearchDate = [];
        $this->columnSearchSelect = [];
    }

    public function query(): Builder
    {
        $query = AppFeedback::query()->with(['user', 'grantedPackage', 'grantedByAdmin']);

        // 1. Lọc theo Trạng thái
        $status = request('feedback_status') ?: request('status');
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        // 2. Lọc theo Câu 1: Số sao (1-5) -> chỉ áp dụng cho Khảo sát có chấm sao
        $rating = request('filter_rating');
        if ($rating !== null && $rating !== '' && $rating !== 'all') {
            $query->vipSurvey()->where('rating', (int) $rating);
        }

        // 3. Lọc theo Câu 2: Tính năng hài lòng nhất hoặc loại góp ý nhanh
        $feature = request('filter_feature');
        if ($feature !== null && $feature !== '' && $feature !== 'all') {
            if ($feature === AppFeedback::TYPE_QUICK_FEEDBACK) {
                $query->where('feedback_type', AppFeedback::TYPE_QUICK_FEEDBACK);
            } else {
                $query->where('favorite_feature', $feature);
            }
        }

        // 4. Lọc theo Từ khóa (User ID, Email, Họ tên, Nội dung góp ý hoặc Câu trả lời động)
        $keyword = trim((string) request('filter_keyword', ''));
        if ($keyword !== '') {
            $cleanId = ltrim($keyword, '#');
            $query->where(function ($sub) use ($keyword, $cleanId) {
                if (is_numeric($cleanId)) {
                    $sub->orWhere('user_id', (int) $cleanId);
                }
                $sub->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('improvement_feedback', 'like', "%{$keyword}%")
                    ->orWhere('favorite_feature', 'like', "%{$keyword}%")
                    ->orWhere('answers', 'like', "%{$keyword}%")
                    ->orWhereHas('user', function ($uQuery) use ($keyword) {
                        $uQuery->where('fullname', 'like', "%{$keyword}%");
                    });
            });
        }

        $query->orderByRaw("
            CASE 
                WHEN status = '" . AppFeedbackStatus::PENDING->value . "' THEN 0 
                WHEN status = '" . AppFeedbackStatus::APPROVED->value . "' THEN 1 
                WHEN status = '" . AppFeedbackStatus::VIP_GRANTED->value . "' THEN 2 
                WHEN status = '" . AppFeedbackStatus::REJECTED->value . "' THEN 3 
                ELSE 4 
            END ASC
        ")->orderByDesc('created_at');

        return $query;
    }

    protected function setCustomColumns(): void
    {
        $this->customColumns = config('datatables_columns.app_feedbacks', []);
    }

    protected function setCustomEditColumns(): void
    {
        $this->customEditColumns = [
            'rating' => function (AppFeedback $feedback) {
                if ($feedback->isQuickFeedback()) {
                    return '<span class="badge bg-red-lt text-red fw-bold fs-11 px-2 py-1 d-inline-flex align-items-center gap-1">'
                        . '<i class="ti ti-mood-sad fs-14"></i>' . __('Chưa hài lòng')
                        . '</span>';
                }
                if ($feedback->rating === null || (int) $feedback->rating < 1) {
                    return '<span class="badge bg-secondary-lt text-muted fw-semibold fs-11 px-2 py-1">'
                        . __('Không chấm sao')
                        . '</span>';
                }
                $rating = max(1, min(5, (int) $feedback->rating));
                $starsHtml = '';
                for ($i = 1; $i <= 5; $i++) {
                    $colorClass = $i <= $rating ? 'text-warning' : 'text-muted opacity-25';
                    $starsHtml .= '<i class="ti ti-star-filled fs-15 ' . $colorClass . '"></i>';
                }
                return '<div class="d-inline-flex flex-column align-items-center gap-1">'
                    . '<div class="d-flex align-items-center gap-0.5">' . $starsHtml . '</div>'
                    . '<span class="badge bg-warning-lt text-warning fw-bold fs-11">' . $rating . '/5 sao</span>'
                    . '</div>';
            },
            'favorite_feature' => function (AppFeedback $feedback) {
                if ($feedback->isQuickFeedback()) {
                    return '<span class="badge bg-orange-lt text-orange fw-semibold px-2.5 py-1.5 fs-12 text-wrap text-start" style="line-height: 1.4;">'
                        . '<i class="ti ti-message-report me-1"></i>' . __('Góp ý chưa hài lòng')
                        . '</span>';
                }
                if ($feedback->favorite_feature === null || trim((string) $feedback->favorite_feature) === '') {
                    return '<span class="text-muted fs-12">—</span>';
                }
                return '<span class="badge bg-teal-lt text-teal fw-semibold px-2.5 py-1.5 fs-12 text-wrap text-start" style="line-height: 1.4;">'
                    . '<i class="ti ti-check me-1"></i>' . e($feedback->favorite_feature)
                    . '</span>';
            },
            'improvement_feedback' => function (AppFeedback $feedback) {
                $answers = $feedback->resolved_answers;
                $totalAnswers = count($answers);
                $text = $feedback->improvement_feedback !== null && trim((string) $feedback->improvement_feedback) !== ''
                    ? e($feedback->improvement_feedback)
                    : '<span class="text-muted fst-italic fs-12">' . __('(Xem chi tiết các câu trả lời)') . '</span>';

                $extraBadge = '';
                if (!$feedback->isQuickFeedback() && $totalAnswers > 0) {
                    $hasDynamicExtras = $totalAnswers > 3 || ($feedback->rating === null) || ($feedback->favorite_feature === null);
                    if ($hasDynamicExtras) {
                        $extraCount = max(0, $totalAnswers - 3);
                        $label = $extraCount > 0
                            ? __('+:count câu khác (Tổng :total câu)', ['count' => $extraCount, 'total' => $totalAnswers])
                            : __('Xem đủ :total câu hỏi', ['total' => $totalAnswers]);
                        $extraBadge = '<div class="mt-1.5">'
                            . '<button type="button" class="btn btn-sm py-0.5 px-2 fs-11 fw-semibold bg-indigo-lt text-indigo border-0 rounded-2" '
                            . 'onclick="openFeedbackDetailModal(' . (int) $feedback->id . ')">'
                            . '<i class="ti ti-list-details me-1"></i>' . e($label)
                            . '</button></div>';
                    }
                }

                return '<div class="text-dark fs-13" style="max-width: 340px; white-space: pre-wrap; word-break: break-word; line-height: 1.45;">'
                    . $text
                    . $extraBadge
                    . '</div>';
            },
            'created_at' => function (AppFeedback $feedback) {
                if (!$feedback->created_at) {
                    return '<span class="text-muted fs-12">-</span>';
                }
                return '<div class="text-center text-nowrap fs-12 text-muted" style="line-height: 1.4;">'
                    . '<i class="ti ti-clock me-1"></i>' . format_datetime($feedback->created_at)
                    . '</div>';
            },
            'status' => function (AppFeedback $feedback) {
                return view($this->view['status'], [
                    'feedback' => $feedback,
                ])->render();
            },
        ];
    }

    protected function setCustomAddColumns(): void
    {
        $this->customAddColumns = [
            'user' => function (AppFeedback $feedback) {
                return view($this->view['user'], [
                    'feedback' => $feedback,
                ])->render();
            },
            'action' => function (AppFeedback $feedback) {
                return view($this->view['action'], [
                    'feedback' => $feedback,
                ])->render();
            },
        ];
    }

    protected function setCustomRawColumns(): void
    {
        $this->customRawColumns = [
            'user',
            'rating',
            'favorite_feature',
            'improvement_feedback',
            'created_at',
            'status',
            'action',
        ];
    }
}

@php
    use App\Enums\Feedback\AppFeedbackStatus;
    $status = $feedback->status ?? AppFeedbackStatus::PENDING;
    $fullname = $feedback->user?->fullname ?? ('User #' . $feedback->user_id);
    $email = $feedback->email ?: ($feedback->user?->decrypted_email ?? '-');
    $answerCount = count($feedback->resolved_answers);
@endphp

<div class="dt-action-feedback-group">
    {{-- Nút Xem chi tiết toàn bộ câu hỏi & câu trả lời --}}
    <button type="button"
            class="btn-action-fb btn-action-detail"
            onclick="openFeedbackDetailModal({{ $feedback->id }})"
            title="{{ __('Xem chi tiết toàn bộ bài khảo sát (:count câu)', ['count' => $answerCount]) }}">
        <i class="ti ti-eye"></i>
        <span>{{ __('Chi tiết') }}</span>
    </button>

    @if ($status !== AppFeedbackStatus::VIP_GRANTED)
        @if (!$feedback->isQuickFeedback() && $feedback->user_id)
            {{-- Nút Duyệt & Cấp VIP (chỉ áp dụng cho Khảo sát VIP, không áp dụng cho Góp ý chưa hài lòng) --}}
            <button type="button"
                    class="btn-action-fb btn-action-vip"
                    data-id="{{ $feedback->id }}"
                    data-userid="{{ $feedback->user_id }}"
                    data-fullname="{{ $fullname }}"
                    data-email="{{ $email }}"
                    data-rating="{{ $feedback->rating ?? '' }}"
                    data-answers-count="{{ $answerCount }}"
                    data-feature="{{ $feedback->favorite_feature }}"
                    onclick="openGrantVipModal(this)"
                    title="{{ __('Duyệt & Cấp gói VIP cho User ID này') }}">
                <i class="ti ti-crown"></i>
                <span>{{ __('Cấp VIP') }}</span>
            </button>
        @endif

        @if ($status !== AppFeedbackStatus::APPROVED)
            {{-- Nút Đã duyệt / Đã tiếp nhận --}}
            <button type="button"
                    class="btn-action-fb btn-action-approve"
                    onclick="updateFeedbackStatus({{ $feedback->id }}, 'approved', {{ $feedback->user_id ?: 0 }})"
                    title="{{ __('Chuyển trạng thái sang Đã duyệt') }}">
                <i class="ti ti-check"></i>
                <span>{{ $feedback->isQuickFeedback() ? __('Đã tiếp nhận') : __('Duyệt') }}</span>
            </button>
        @endif

        @if ($status !== AppFeedbackStatus::REJECTED)
            {{-- Nút Từ chối / Đóng --}}
            <button type="button"
                    class="btn-action-fb btn-action-reject"
                    onclick="updateFeedbackStatus({{ $feedback->id }}, 'rejected', {{ $feedback->user_id ?: 0 }})"
                    title="{{ __('Từ chối đánh giá này') }}">
                <i class="ti ti-x"></i>
                <span>{{ $feedback->isQuickFeedback() ? __('Đóng') : __('Từ chối') }}</span>
            </button>
        @endif
    @else
        <span class="badge bg-success-lt text-success px-2.5 py-1 fs-11 fw-semibold d-inline-flex align-items-center gap-1">
            <i class="ti ti-circle-check"></i> {{ __('Hoàn tất cấp VIP') }}
        </span>
    @endif
</div>

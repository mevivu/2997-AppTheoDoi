<div class="fw-medium text-dark">{{ $title }}</div>
@if (!empty($role))
    <div class="text-muted small mt-1">
        <span class="badge bg-teal-lt me-1">{{ __('Vai trò') }}</span>{{ $role }}
    </div>
@else
    <div class="text-muted small fst-italic mt-1">{{ __('Chưa cập nhật vai trò') }}</div>
@endif

{{-- Mô phỏng trực tiếp giao diện thẻ gói & Đặc quyền trên App Mobile --}}
<div class="pkg-section-card mb-4">
    <div class="pkg-section-header">
        <div class="pkg-section-title-wrap">
            <span class="pkg-section-icon pkg-section-icon--teal" aria-hidden="true">
                <i class="ti ti-device-mobile"></i>
            </span>
            <div>
                <h5 class="pkg-section-title">@lang('Xem trước trên App')</h5>
                <p class="pkg-section-subtitle">@lang('Cập nhật tức thời theo dữ liệu đang nhập')</p>
            </div>
        </div>
        <span class="badge bg-teal-lt text-teal fw-semibold">Live</span>
    </div>

    <div class="pkg-section-body p-3">
        <div class="pkg-app-preview-shell">
            <div class="pkg-app-card" id="app_preview_card">
                <span class="pkg-app-badge" id="app_preview_badge" style="display: none;"></span>

                <div class="pkg-app-card-top">
                    <div class="pkg-app-logo" aria-hidden="true">
                        <i class="ti ti-crown"></i>
                    </div>

                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-bold text-truncate" id="app_preview_name" style="color: #0f3a3d; font-size: 0.96rem;">
                            Gói VIP 1 năm
                        </div>
                        <div class="fw-semibold" id="app_preview_subtitle" style="color: #4f6f70; font-size: 0.78rem;">
                            Tự động gia hạn
                        </div>
                        <div class="d-flex align-items-baseline flex-wrap gap-2 mt-1">
                            <span class="fw-bolder" id="app_preview_final_price" style="color: #135d62; font-size: 1.08rem;">
                                0 đ
                            </span>
                            <span class="text-decoration-line-through fw-semibold" id="app_preview_strike_price" style="color: #7b9392; font-size: 0.78rem; display: none;">
                                0 đ
                            </span>
                        </div>
                    </div>

                    <div class="pkg-app-radio" aria-hidden="true"></div>
                </div>

                <div class="pkg-app-daily-banner" id="app_preview_value_message_box"></div>
            </div>

            <div class="pkg-app-benefits-card">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-2" style="width: 24px; height: 24px; background: #dff2f3; color: #135d62;">
                        <i class="ti ti-star-filled" style="font-size: 0.85rem;"></i>
                    </span>
                    <span class="fw-bold" id="app_preview_benefits_title" style="color: #135d62; font-size: 0.86rem;">
                        Đặc quyền gói VIP
                    </span>
                </div>
                <div id="app_preview_benefits_list"></div>
            </div>
        </div>
    </div>
</div>

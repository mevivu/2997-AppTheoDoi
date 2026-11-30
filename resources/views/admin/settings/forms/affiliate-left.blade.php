@php
    $settingsByKey = $settings->keyBy('setting_key');
    $parseNum = static fn (string $key, float $fallback, bool $allowDecimal = false): float =>
        \App\Services\Affiliate\AffiliateService::parseNumericSetting(
            $settingsByKey->get($key)?->plain_value,
            $fallback,
            $allowDecimal
        );
    $fmtInt = static fn (float $v): string => number_format($v, 0, ',', '.');
    $fmtPct = static fn (float $v): string => (abs($v - round($v)) < 0.0001)
        ? ((int) round($v)) . '%'
        : rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') . '%';

    $payoutDayDisplay = trim((string) ($settingsByKey->get('affiliate_withdraw_payout_day')?->plain_value ?? '')) ?: __('Thứ 5 hàng tuần');
    $goldUsersDisplay = $fmtInt($parseNum('affiliate_users_silver', 6000));
    $goldSalesDisplay = $fmtInt($parseNum('affiliate_sales_silver', 10000000)) . 'đ';
    $platinumUsersDisplay = $fmtInt($parseNum('affiliate_users_gold', 8000));
    $platinumSalesDisplay = $fmtInt($parseNum('affiliate_sales_gold', 15000000)) . 'đ';
    $diamondUsersDisplay = $fmtInt($parseNum('affiliate_users_diamond', 10000));
    $diamondSalesDisplay = $fmtInt($parseNum('affiliate_sales_diamond', 20000000)) . 'đ';
    $diamondCommDisplay = $fmtPct($parseNum('affiliate_commission_diamond', 50, true));
@endphp

<div class="card custom-shadow">
    <div class="card-header border-bottom-0 pb-0">
        <ul class="nav nav-tabs card-header-tabs" id="affiliateTabs" role="tablist">
            {{-- Tab Cài đặt chung --}}
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold" id="general-tab" data-bs-toggle="tab" data-bs-target="#tab-general" type="button" role="tab" aria-controls="tab-general" aria-selected="true">
                    <i class="ti ti-settings text-muted me-1"></i>
                    {{ __('Cài đặt chung') }}
                </button>
            </li>

            {{-- Tab Bạc --}}
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="bronze-tab" data-bs-toggle="tab" data-bs-target="#tab-bronze" type="button" role="tab" aria-controls="tab-bronze" aria-selected="false">
                    <i class="ti ti-medal me-1" style="color: #8A9BA8;"></i>
                    <span style="color: #8A9BA8;">{{ __('Bạc') }}</span>
                    <span class="badge bg-secondary-lt ms-1">Cấp 1</span>
                </button>
            </li>

            {{-- Tab Vàng --}}
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="silver-tab" data-bs-toggle="tab" data-bs-target="#tab-silver" type="button" role="tab" aria-controls="tab-silver" aria-selected="false">
                    <i class="ti ti-award me-1" style="color: #E6A100;"></i>
                    <span style="color: #E6A100;">{{ __('Vàng') }}</span>
                    <span class="badge bg-yellow-lt ms-1">Cấp 2</span>
                </button>
            </li>

            {{-- Tab Bạch Kim --}}
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="gold-tab" data-bs-toggle="tab" data-bs-target="#tab-gold" type="button" role="tab" aria-controls="tab-gold" aria-selected="false">
                    <i class="ti ti-crown me-1" style="color: #6366F1;"></i>
                    <span style="color: #6366F1;">{{ __('Bạch Kim') }}</span>
                    <span class="badge bg-indigo-lt ms-1">Cấp 3</span>
                </button>
            </li>

            {{-- Tab Kim Cương --}}
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="diamond-tab" data-bs-toggle="tab" data-bs-target="#tab-diamond" type="button" role="tab" aria-controls="tab-diamond" aria-selected="false">
                    <i class="ti ti-diamond me-1" style="color: #00B4D8;"></i>
                    <span style="color: #00B4D8;">{{ __('Kim Cương') }}</span>
                    <span class="badge bg-cyan-lt ms-1">Cấp 4</span>
                </button>
            </li>

            {{-- Tab Quy định tham gia --}}
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="terms-tab" data-bs-toggle="tab" data-bs-target="#tab-terms" type="button" role="tab" aria-controls="tab-terms" aria-selected="false">
                    <i class="ti ti-file-text me-1 text-primary"></i>
                    <span class="text-primary">{{ __('Quy định tham gia') }}</span>
                    <span class="badge bg-primary-lt ms-1">Chính sách</span>
                </button>
            </li>

            {{-- Tab Bài viết hướng dẫn --}}
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="guide-tab" data-bs-toggle="tab" data-bs-target="#tab-guide" type="button" role="tab" aria-controls="tab-guide" aria-selected="false">
                    <i class="ti ti-book-2 me-1 text-teal"></i>
                    <span class="text-teal">{{ __('Bài viết hướng dẫn') }}</span>
                    <span class="badge bg-teal-lt ms-1">Hướng dẫn</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body pt-4">
        <div class="tab-content" id="affiliateTabContent">
            {{-- ========================================================================= --}}
            {{-- TAB 1: CÀI ĐẶT CHUNG --}}
            {{-- ========================================================================= --}}
            <div class="tab-pane fade show active" id="tab-general" role="tabpanel" aria-labelledby="general-tab">
                <div class="d-flex align-items-center mb-3">
                    <span class="avatar avatar-sm bg-primary-lt rounded-circle me-2">
                        <i class="ti ti-adjustments-alt fs-3"></i>
                    </span>
                    <div>
                        <h3 class="card-title mb-0">{{ __('Cấu hình chung hệ thống Affiliate') }}</h3>
                        <div class="text-muted small">{{ __('Thiết lập kích hoạt chương trình và mức thưởng cho người mới tham gia') }}</div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        @include('admin.settings.forms.partials.setting-field', [
                            'setting' => $settingsByKey->get('affiliate_active'),
                            'label' => __('Bật / Tắt chương trình tiếp thị liên kết (Affiliate)'),
                            'hint' => __('Bật để cho phép người dùng nhận thưởng khi giới thiệu thành viên mới.')
                        ])
                    </div>

                    <div class="col-12 col-md-6">
                        @include('admin.settings.forms.partials.setting-field', [
                            'setting' => $settingsByKey->get('affiliate_reward_referee'),
                            'label' => __('Thưởng chào mừng người mới đăng ký (VNĐ)'),
                            'hint' => __('Số tiền cộng ngay vào ví của người mới khi đăng ký qua mã giới thiệu hợp lệ.')
                        ])
                    </div>

                    <div class="col-12 col-md-6">
                        @include('admin.settings.forms.partials.setting-field', [
                            'setting' => $settingsByKey->get('affiliate_reward_referrer'),
                            'label' => __('Thưởng người giới thiệu mặc định dự phòng (VNĐ)'),
                            'hint' => __('Định mức dự phòng khi không xác định được cấp bậc.')
                        ])
                    </div>

                    {{-- Khối Cấu hình Rút tiền & Lịch chi trả Thứ 5 --}}
                    <div class="col-12 mt-4">
                        <div class="card p-3 shadow-none" style="background-color: #F8FCF9; border: 1px solid #C3E6CB; border-radius: 12px;">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom border-success-subtle">
                                <div class="d-flex align-items-center">
                                    <span class="avatar avatar-md rounded-circle me-3" style="background-color: #D1E7DD; color: #0F5132;">
                                        <i class="ti ti-cash fs-2"></i>
                                    </span>
                                    <div>
                                        <h3 class="card-title mb-0 text-success fw-bold">{{ __('Cấu hình rút tiền hoa hồng & Lịch chi trả') }}</h3>
                                        <div class="text-muted small">{{ __('Thiết lập số dư ví tối thiểu, bội số rút tiền và quy định ngày chi trả hàng tuần') }}</div>
                                    </div>
                                </div>
                                <span class="badge bg-success text-white fs-6 px-3 py-2 shadow-sm">
                                    <i class="ti ti-calendar-event me-1"></i>{{ __('Định kỳ:') }} {{ $payoutDayDisplay }}
                                </span>
                            </div>

                            <div class="alert alert-success bg-white border-success-subtle py-2 mb-3" role="alert">
                                <div class="d-flex align-items-center">
                                    <i class="ti ti-info-circle fs-3 text-success me-2"></i>
                                    <span class="text-dark small">
                                        {{ __('Đối tác có thể gửi yêu cầu rút tiền 24/7 bất cứ lúc nào khi đạt đủ điều kiện. Ban quản trị sẽ tổng hợp, đối soát và thực hiện chi trả chuyển khoản vào ') }}
                                        <strong>{{ $payoutDayDisplay }}</strong>.
                                    </span>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    @include('admin.settings.forms.partials.setting-field', [
                                        'setting' => $settingsByKey->get('affiliate_withdraw_min_balance'),
                                        'label' => __('Số dư ví tối thiểu để được rút tiền (VNĐ)'),
                                        'hint' => __('Số dư tích lũy khả dụng tối thiểu để mở khóa tính năng rút tiền (Mặc định: 1.000.000đ).')
                                    ])
                                </div>

                                <div class="col-12 col-md-6">
                                    @include('admin.settings.forms.partials.setting-field', [
                                        'setting' => $settingsByKey->get('affiliate_withdraw_step_multiple'),
                                        'label' => __('Bội số số tiền rút mỗi lần (VNĐ)'),
                                        'hint' => __('Số tiền rút bắt buộc phải là bội số của giá trị này (VD: 1.000.000, 2.000.000, 3.000.000,...).')
                                    ])
                                </div>

                                <div class="col-12 col-md-6">
                                    @include('admin.settings.forms.partials.setting-field', [
                                        'setting' => $settingsByKey->get('affiliate_withdraw_payout_day'),
                                        'label' => __('Ngày xử lý chi trả trong tuần'),
                                        'hint' => __('Lịch hệ thống tổng hợp và chuyển khoản định kỳ (Mặc định: Thứ 5 hàng tuần).')
                                    ])
                                </div>

                                <div class="col-12 col-md-6">
                                    @include('admin.settings.forms.partials.setting-field', [
                                        'setting' => $settingsByKey->get('affiliate_withdraw_payout_note'),
                                        'label' => __('Thông điệp / Lưu ý hiển thị cho đối tác'),
                                        'hint' => __('Nội dung hướng dẫn chính sách chi trả hiển thị trên ứng dụng.')
                                    ])
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Render các cài đặt khác trong nhóm Affiliate chưa được phân loại --}}
                    @php
                        $knownKeys = [
                            'affiliate_active', 'affiliate_reward_referee', 'affiliate_reward_referrer',
                            'affiliate_withdraw_min_balance', 'affiliate_withdraw_step_multiple',
                            'affiliate_withdraw_payout_day', 'affiliate_withdraw_payout_note',
                            'affiliate_sales_bronze', 'affiliate_sales_silver', 'affiliate_sales_gold', 'affiliate_sales_diamond',
                            'affiliate_users_bronze', 'affiliate_users_silver', 'affiliate_users_gold', 'affiliate_users_diamond',
                            'affiliate_commission_bronze', 'affiliate_commission_silver', 'affiliate_commission_gold', 'affiliate_commission_diamond',
                            'affiliate_reward_user_bronze', 'affiliate_reward_user_silver', 'affiliate_reward_user_gold', 'affiliate_reward_user_diamond',
                            'affiliate_terms', 'affiliate_guide',
                        ];
                        $otherSettings = $settings->whereNotIn('setting_key', $knownKeys);
                    @endphp

                    @if($otherSettings->isNotEmpty())
                        <div class="col-12"><hr class="my-2"></div>
                        @foreach($otherSettings as $otherSetting)
                            <div class="col-12 col-md-6">
                                @include('admin.settings.forms.partials.setting-field', ['setting' => $otherSetting])
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            {{-- ========================================================================= --}}
            {{-- TAB 2: BẠC (SILVER - CẤP 1) --}}
            {{-- ========================================================================= --}}
            <div class="tab-pane fade" id="tab-bronze" role="tabpanel" aria-labelledby="bronze-tab">
                <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-md rounded-circle me-3" style="background-color: #E2E8F0; color: #64748B;">
                            <i class="ti ti-medal fs-2"></i>
                        </span>
                        <div>
                            <h3 class="card-title mb-0" style="color: #475569;">{{ __('Cấp 1: Bạc') }}</h3>
                            <div class="text-muted small">{{ __('Cấp bậc mặc định khi thành viên bắt đầu tham gia tiếp thị liên kết') }}</div>
                        </div>
                    </div>
                    <span class="badge bg-secondary text-white fs-6 px-3 py-2">{{ __('Cấp Mặc Định') }}</span>
                </div>

                <div class="alert alert-info py-2 mb-3" role="alert">
                    <i class="ti ti-info-circle me-1"></i>
                    {{ __('Bạc là cấp khởi đầu (Cấp 1). Tất cả người dùng mới đều bắt đầu ở cấp này với mốc điều kiện còn lại (từ 0đ và 0 user).') }}
                </div>

                <div class="row g-4">
                    {{-- Khối 1: Chính sách quyền lợi --}}
                    <div class="col-12 col-md-6">
                        <div class="card h-100 affiliate-tier-card">
                            <div class="card-header py-2">
                                <h4 class="card-title mb-0">
                                     <i class="ti ti-gift text-primary me-1"></i> {{ __('🎁 Chính Sách Trả Thưởng & Hoa Hồng') }}
                                </h4>
                            </div>
                            <div class="card-body">
                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_reward_user_bronze'),
                                    'label' => __('Thưởng F1 mới đăng ký: Bạc (VNĐ)'),
                                    'hint' => __('Tiền thưởng cộng vào ví khi có F1 mới tạo tài khoản (Mặc định: 1.000đ).')
                                ])

                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_commission_bronze'),
                                    'label' => __('Tỷ lệ hoa hồng mua gói: Bạc (%)'),
                                    'hint' => __('Tỷ lệ % chiết khấu nhận được khi F1 thanh toán mua gói VIP (Mặc định: 10%).')
                                ])
                            </div>
                        </div>
                    </div>

                    {{-- Khối 2: Điều kiện nâng hạng --}}
                    <div class="col-12 col-md-6">
                        <div class="card h-100 affiliate-tier-card">
                            <div class="card-header py-2">
                                <h4 class="card-title mb-0">
                                    <i class="ti ti-target text-success me-1"></i> {{ __('🎯 Điều Kiện Đạt Cấp (HOẶC)') }}
                                </h4>
                            </div>
                            <div class="card-body">
                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_users_bronze'),
                                    'label' => __('Số lượng User F1 tối thiểu (Người)'),
                                    'hint' => __('Mốc 0 user (cấp mặc định cho người mới).')
                                ])

                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_sales_bronze'),
                                    'label' => __('Doanh số F1 tích lũy tối thiểu (VNĐ)'),
                                    'hint' => __('Mốc 0đ (cấp mặc định cho người mới).')
                                ])
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ========================================================================= --}}
            {{-- TAB 3: VÀNG (GOLD - CẤP 2) --}}
            {{-- ========================================================================= --}}
            <div class="tab-pane fade" id="tab-silver" role="tabpanel" aria-labelledby="silver-tab">
                <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded" style="background-color: #FFF9DB; border: 1px solid #FFE066;">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-md rounded-circle me-3" style="background-color: #FFF3BF; color: #E6A100;">
                            <i class="ti ti-award fs-2"></i>
                        </span>
                        <div>
                            <h3 class="card-title mb-0" style="color: #E6A100;">{{ __('Cấp 2: Vàng') }}</h3>
                            <div class="text-muted small">{{ __('Cấp bậc trung cấp khi đạt mốc giới thiệu đầu tiên') }}</div>
                        </div>
                    </div>
                    <span class="badge bg-warning text-dark fs-6 px-3 py-2">{{ __('Cấp 2') }}</span>
                </div>

                <div class="alert alert-success py-2 mb-3" role="alert">
                    <i class="ti ti-bulb me-1"></i>
                    {{ __('Quy tắc HOẶC: Người dùng đạt :users User F1 HOẶC đạt :sales Doanh số F1 sẽ tự động được thăng hạng lên Vàng.', ['users' => $goldUsersDisplay, 'sales' => $goldSalesDisplay]) }}
                </div>

                <div class="row g-4">
                    {{-- Khối 1: Chính sách quyền lợi --}}
                    <div class="col-12 col-md-6">
                        <div class="card h-100 affiliate-tier-card">
                            <div class="card-header py-2">
                                <h4 class="card-title mb-0">
                                    <i class="ti ti-gift text-primary me-1"></i> {{ __('🎁 Chính Sách Trả Thưởng & Hoa Hồng') }}
                                </h4>
                            </div>
                            <div class="card-body">
                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_reward_user_silver'),
                                    'label' => __('Thưởng F1 mới đăng ký: Vàng (VNĐ)'),
                                    'hint' => __('Tiền thưởng cộng vào ví khi có F1 mới tạo tài khoản (Khuyến nghị: 3.000đ).')
                                ])

                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_commission_silver'),
                                    'label' => __('Tỷ lệ hoa hồng mua gói: Vàng (%)'),
                                    'hint' => __('Tỷ lệ % chiết khấu nhận được khi F1 thanh toán mua gói VIP (Khuyến nghị: 30%).')
                                ])
                            </div>
                        </div>
                    </div>

                    {{-- Khối 2: Điều kiện nâng hạng --}}
                    <div class="col-12 col-md-6">
                        <div class="card h-100 affiliate-tier-card">
                            <div class="card-header py-2">
                                <h4 class="card-title mb-0">
                                    <i class="ti ti-target text-success me-1"></i> {{ __('🎯 Điều Kiện Nâng Hạng (Quy tắc HOẶC)') }}
                                </h4>
                            </div>
                            <div class="card-body">
                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_users_silver'),
                                    'label' => __('Số lượng User F1 tối thiểu (Người)'),
                                    'hint' => __('Nhánh 1: Giới thiệu đủ mốc user này sẽ được thăng cấp (Khuyến nghị: 6.000 user).')
                                ])

                                <div class="affiliate-or-divider">
                                    <span class="affiliate-or-badge">{{ __('HOẶC') }}</span>
                                </div>

                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_sales_silver'),
                                    'label' => __('Doanh số F1 tích lũy tối thiểu (VNĐ)'),
                                    'hint' => __('Nhánh 2: F1 mua gói đạt mốc doanh số này sẽ được thăng cấp (Khuyến nghị: 10.000.000đ).')
                                ])
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ========================================================================= --}}
            {{-- TAB 4: BẠCH KIM (PLATINUM - CẤP 3) --}}
            {{-- ========================================================================= --}}
            <div class="tab-pane fade" id="tab-gold" role="tabpanel" aria-labelledby="gold-tab">
                <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded" style="background-color: #EEF2FF; border: 1px solid #C7D2FE;">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-md rounded-circle me-3" style="background-color: #E0E7FF; color: #6366F1;">
                            <i class="ti ti-crown fs-2"></i>
                        </span>
                        <div>
                            <h3 class="card-title mb-0" style="color: #6366F1;">{{ __('Cấp 3: Bạch Kim') }}</h3>
                            <div class="text-muted small">{{ __('Cấp bậc cao cấp với chính sách hoa hồng và thưởng vượt trội') }}</div>
                        </div>
                    </div>
                    <span class="badge bg-indigo text-white fs-6 px-3 py-2">{{ __('Cấp 3') }}</span>
                </div>

                <div class="alert alert-success py-2 mb-3" role="alert">
                    <i class="ti ti-bulb me-1"></i>
                    {{ __('Quy tắc HOẶC: Người dùng đạt :users User F1 HOẶC đạt :sales Doanh số F1 sẽ tự động được thăng hạng lên Bạch Kim.', ['users' => $platinumUsersDisplay, 'sales' => $platinumSalesDisplay]) }}
                </div>

                <div class="row g-4">
                    {{-- Khối 1: Chính sách quyền lợi --}}
                    <div class="col-12 col-md-6">
                        <div class="card h-100 affiliate-tier-card">
                            <div class="card-header py-2">
                                <h4 class="card-title mb-0">
                                    <i class="ti ti-gift text-primary me-1"></i> {{ __('🎁 Chính Sách Trả Thưởng & Hoa Hồng') }}
                                </h4>
                            </div>
                            <div class="card-body">
                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_reward_user_gold'),
                                    'label' => __('Thưởng F1 mới đăng ký: Bạch Kim (VNĐ)'),
                                    'hint' => __('Tiền thưởng cộng vào ví khi có F1 mới tạo tài khoản (Khuyến nghị: 4.000đ).')
                                ])

                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_commission_gold'),
                                    'label' => __('Tỷ lệ hoa hồng mua gói: Bạch Kim (%)'),
                                    'hint' => __('Tỷ lệ % chiết khấu nhận được khi F1 thanh toán mua gói VIP (Khuyến nghị: 40%).')
                                ])
                            </div>
                        </div>
                    </div>

                    {{-- Khối 2: Điều kiện nâng hạng --}}
                    <div class="col-12 col-md-6">
                        <div class="card h-100 affiliate-tier-card">
                            <div class="card-header py-2">
                                <h4 class="card-title mb-0">
                                    <i class="ti ti-target text-success me-1"></i> {{ __('🎯 Điều Kiện Nâng Hạng (Quy tắc HOẶC)') }}
                                </h4>
                            </div>
                            <div class="card-body">
                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_users_gold'),
                                    'label' => __('Số lượng User F1 tối thiểu (Người)'),
                                    'hint' => __('Nhánh 1: Giới thiệu đủ mốc user này sẽ được thăng cấp (Khuyến nghị: 8.000 user).')
                                ])

                                <div class="affiliate-or-divider">
                                    <span class="affiliate-or-badge">{{ __('HOẶC') }}</span>
                                </div>

                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_sales_gold'),
                                    'label' => __('Doanh số F1 tích lũy tối thiểu (VNĐ)'),
                                    'hint' => __('Nhánh 2: F1 mua gói đạt mốc doanh số này sẽ được thăng cấp (Khuyến nghị: 15.000.000đ).')
                                ])
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ========================================================================= --}}
            {{-- TAB 5: KIM CƯƠNG (DIAMOND - CẤP 4) --}}
            {{-- ========================================================================= --}}
            <div class="tab-pane fade" id="tab-diamond" role="tabpanel" aria-labelledby="diamond-tab">
                <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded" style="background-color: #E3FAFC; border: 1px solid #99E9F2;">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-md rounded-circle me-3" style="background-color: #C5F6FA; color: #00B4D8;">
                            <i class="ti ti-diamond fs-2"></i>
                        </span>
                        <div>
                            <h3 class="card-title mb-0" style="color: #00B4D8;">{{ __('Cấp 4: Kim Cương') }}</h3>
                            <div class="text-muted small">{{ __('Cấp bậc danh giá cao nhất với đặc quyền hoa hồng tối đa :comm', ['comm' => $diamondCommDisplay]) }}</div>
                        </div>
                    </div>
                    <span class="badge bg-cyan text-white fs-6 px-3 py-2">{{ __('Cấp Cao Nhất') }}</span>
                </div>

                <div class="alert alert-success py-2 mb-3" role="alert">
                    <i class="ti ti-bulb me-1"></i>
                    {{ __('Quy tắc HOẶC: Người dùng đạt :users User F1 HOẶC đạt :sales Doanh số F1 sẽ tự động được thăng hạng lên Kim Cương.', ['users' => $diamondUsersDisplay, 'sales' => $diamondSalesDisplay]) }}
                </div>

                <div class="row g-4">
                    {{-- Khối 1: Chính sách quyền lợi --}}
                    <div class="col-12 col-md-6">
                        <div class="card h-100 affiliate-tier-card">
                            <div class="card-header py-2">
                                <h4 class="card-title mb-0">
                                    <i class="ti ti-gift text-primary me-1"></i> {{ __('🎁 Chính Sách Trả Thưởng & Hoa Hồng') }}
                                </h4>
                            </div>
                            <div class="card-body">
                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_reward_user_diamond'),
                                    'label' => __('Thưởng F1 mới đăng ký: Kim Cương (VNĐ)'),
                                    'hint' => __('Tiền thưởng cộng vào ví khi có F1 mới tạo tài khoản (Khuyến nghị: 5.000đ).')
                                ])

                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_commission_diamond'),
                                    'label' => __('Tỷ lệ hoa hồng mua gói: Kim Cương (%)'),
                                    'hint' => __('Tỷ lệ % chiết khấu nhận được khi F1 thanh toán mua gói VIP (Khuyến nghị: 50%).')
                                ])
                            </div>
                        </div>
                    </div>

                    {{-- Khối 2: Điều kiện nâng hạng --}}
                    <div class="col-12 col-md-6">
                        <div class="card h-100 affiliate-tier-card">
                            <div class="card-header py-2">
                                <h4 class="card-title mb-0">
                                    <i class="ti ti-target text-success me-1"></i> {{ __('🎯 Điều Kiện Nâng Hạng (Quy tắc HOẶC)') }}
                                </h4>
                            </div>
                            <div class="card-body">
                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_users_diamond'),
                                    'label' => __('Số lượng User F1 tối thiểu (Người)'),
                                    'hint' => __('Nhánh 1: Giới thiệu đủ mốc user này sẽ được thăng cấp (Khuyến nghị: 10.000 user).')
                                ])

                                <div class="affiliate-or-divider">
                                    <span class="affiliate-or-badge">{{ __('HOẶC') }}</span>
                                </div>

                                @include('admin.settings.forms.partials.setting-field', [
                                    'setting' => $settingsByKey->get('affiliate_sales_diamond'),
                                    'label' => __('Doanh số F1 tích lũy tối thiểu (VNĐ)'),
                                    'hint' => __('Nhánh 2: F1 mua gói đạt mốc doanh số này sẽ được thăng cấp (Khuyến nghị: 20.000.000đ).')
                                ])
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ========================================================================= --}}
            {{-- TAB 6: QUY ĐỊNH THAM GIA AFFILIATE --}}
            {{-- ========================================================================= --}}
            <div class="tab-pane fade" id="tab-terms" role="tabpanel" aria-labelledby="terms-tab">
                <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded" style="background-color: #F0F6FF; border: 1px solid #D0E1FD;">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-md rounded-circle me-3" style="background-color: #DBEAFE; color: #1D4ED8;">
                            <i class="ti ti-file-text fs-2"></i>
                        </span>
                        <div>
                            <h3 class="card-title mb-0 text-primary fw-bold">{{ __('Quy định & Điều khoản tham gia chương trình Affiliate') }}</h3>
                            <div class="text-muted small">{{ __('Soạn thảo chính sách đối tác, cơ chế hoa hồng, điều kiện rút tiền và điều khoản phòng chống gian lận hiển thị trên ứng dụng') }}</div>
                        </div>
                    </div>
                    <span class="badge bg-primary text-white fs-6 px-3 py-2 shadow-sm">
                        <i class="ti ti-device-mobile me-1"></i>{{ __('Hiển thị trên Mobile App') }}
                    </span>
                </div>

                <div class="alert alert-primary bg-white border-primary-subtle py-2 mb-3" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="ti ti-info-circle fs-3 text-primary me-2"></i>
                        <span class="text-dark small">
                            {{ __('Nội dung dưới đây hỗ trợ định dạng văn bản nâng cao (Tiêu đề H2/H3, In đậm, Bảng biểu, Gạch đầu dòng, Đường link,...). Khi lưu, các con số trong bảng 4 cấp bậc, thưởng F1, % hoa hồng và hạn mức rút tiền sẽ tự động đồng bộ live với các tab cấu hình CMS khi hiển thị trên Mobile App.') }}
                        </span>
                    </div>
                </div>

                <div class="card affiliate-tier-card shadow-sm">
                    <div class="card-body">
                        @include('admin.settings.forms.partials.setting-field', [
                            'setting' => $settingsByKey->get('affiliate_terms'),
                            'label' => __('Soạn thảo nội dung Quy định tham gia Affiliate'),
                            'hint' => __('Hỗ trợ thanh công cụ CKEditor đầy đủ. Bạn có thể chèn tiêu đề H2, H3, bảng biểu so sánh cấp bậc, danh sách gạch đầu dòng và lưu ý cho đối tác.')
                        ])
                    </div>
                </div>
            </div>

            {{-- ========================================================================= --}}
            {{-- TAB 7: BÀI VIẾT HƯỚNG DẪN AFFILIATE --}}
            {{-- ========================================================================= --}}
            <div class="tab-pane fade" id="tab-guide" role="tabpanel" aria-labelledby="guide-tab">
                <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded" style="background-color: #F0FDFA; border: 1px solid #99F6E4;">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-md rounded-circle me-3" style="background-color: #CCFBF1; color: #0F766E;">
                            <i class="ti ti-book-2 fs-2"></i>
                        </span>
                        <div>
                            <h3 class="card-title mb-0 fw-bold" style="color: #0F766E;">{{ __('Bài viết hướng dẫn tham gia & kiếm tiền Affiliate') }}</h3>
                            <div class="text-muted small">{{ __('Soạn thảo hướng dẫn từng bước cách chia sẻ mã giới thiệu, mẹo tăng thu nhập và quy trình rút tiền hoa hồng cho đối tác') }}</div>
                        </div>
                    </div>
                    <span class="badge bg-teal text-white fs-6 px-3 py-2 shadow-sm">
                        <i class="ti ti-device-mobile me-1"></i>{{ __('Hiển thị trên Mobile App') }}
                    </span>
                </div>

                <div class="alert bg-white py-2 mb-3" style="border: 1px solid #99F6E4;" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="ti ti-bulb fs-3 text-teal me-2"></i>
                        <span class="text-dark small">
                            {{ __('Bài viết hướng dẫn này giúp đối tác nắm rõ quy trình 4 bước giới thiệu bạn bè, cách tính thưởng theo cấp bậc và mẹo chia sẻ hiệu quả. Khoảng thưởng F1, tỷ lệ % hoa hồng và điều kiện rút tiền trong bài viết sẽ tự động đồng bộ live theo các tab cấu hình CMS trên Mobile App.') }}
                        </span>
                    </div>
                </div>

                <div class="card affiliate-tier-card shadow-sm">
                    <div class="card-body">
                        @include('admin.settings.forms.partials.setting-field', [
                            'setting' => $settingsByKey->get('affiliate_guide'),
                            'label' => __('Soạn thảo nội dung Bài viết hướng dẫn Affiliate'),
                            'hint' => __('Sử dụng trình soạn thảo CKEditor để trình bày các bước hướng dẫn trực quan, dễ hiểu cho người dùng trên ứng dụng di động.')
                        ])
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

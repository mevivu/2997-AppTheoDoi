@php
    $currentDiscountType = old('discount_type', $instance->discount_type?->value ?? 'none');
    $currentDiscountVal = old('discount_value', $instance->discount_value ?? 0);
    $currentDiscountCode = old('discount_code', $instance->discount_code ?? '');
    $isSaleSelected = (int) old('is_sale', (int) ($instance->is_sale ? 1 : 0)) === 1;
    $currentSaleTitle = old('sale_title', $instance->sale_title ?? '');
    $currentSaleStart = old('sale_start_at', $instance->sale_start_at ? $instance->sale_start_at->format('Y-m-d\TH:i') : '');
    $currentSaleEnd = old('sale_end_at', $instance->sale_end_at ? $instance->sale_end_at->format('Y-m-d\TH:i') : '');
    $currentValueMessage = old('value_message', $instance->value_message ?? '');
    $rawDescriptions = old('description', json_decode((string) $instance->description, true));
    $descriptionItems = is_array($rawDescriptions) && count($rawDescriptions) > 0 ? array_values($rawDescriptions) : [''];
@endphp

<div class="col-12 col-lg-8">

    {{-- SECTION 1: Thông tin cơ bản & Cấu hình Store --}}
    <div class="pkg-section-card">
        <div class="pkg-section-header">
            <div class="pkg-section-title-wrap">
                <span class="pkg-section-icon pkg-section-icon--blue" aria-hidden="true">
                    <i class="ti ti-package"></i>
                </span>
                <div>
                    <h5 class="pkg-section-title">@lang('1. Thông tin cơ bản & Cấu hình Store')</h5>
                    <p class="pkg-section-subtitle">@lang('Tên gói, Product ID khớp Google Play / App Store, chu kỳ và hạn mức thiết bị')</p>
                </div>
            </div>
        </div>
        <div class="pkg-section-body">
            <div class="row g-3">
                <!-- Name -->
                <div class="col-md-6 col-12">
                    <label class="pkg-field-label">@lang('Tên gói') <span class="text-danger">*</span></label>
                    <x-input type="text" name="name" :value="old('name', $instance->name)" :required="true" :placeholder="__('Ví dụ: Gói VIP 1 năm')" />
                </div>

                <!-- Code -->
                <div class="col-md-6 col-12">
                    <label class="pkg-field-label">@lang('Mã gói (Store Product ID)') <span class="text-danger">*</span></label>
                    <x-input type="text" name="code" :value="old('code', $instance->code)" :required="true" :placeholder="__('Ví dụ: vip_annual')" />
                </div>

                <div class="col-12">
                    <div class="pkg-store-notice" role="alert">
                        <i class="ti ti-alert-triangle fs-4 mt-0 flex-shrink-0" aria-hidden="true"></i>
                        <div>
                            <strong>@lang('Lưu ý đồng bộ cửa hàng:')</strong>
                            @lang('Mã gói phải khớp chính xác với Product ID trên Google Play Console và App Store Connect. Giá hiển thị trên ứng dụng sẽ tự động ưu tiên theo giá cấu hình của Store.')
                        </div>
                    </div>
                </div>

                <!-- Type -->
                <div class="col-md-4 col-12">
                    <label class="pkg-field-label">@lang('Loại gói (Chu kỳ)') <span class="text-danger">*</span></label>
                    <x-select name="type" :required="true">
                        @foreach ($type as $key => $value)
                            <x-select-option :value="$key" :title="$value" :selected="old('type', $instance->type->value) == $key" />
                        @endforeach
                    </x-select>
                </div>

                <!-- Days -->
                <div class="col-md-4 col-12">
                    <label class="pkg-field-label">@lang('Số ngày sử dụng') <span class="text-danger">*</span></label>
                    <x-input name="days"
                             type="number"
                             min="1"
                             :value="old('days', $instance->days)"
                             :required="true"
                             :placeholder="__('Ví dụ: 30 hoặc 365')" />
                </div>

                <!-- Auto Renew -->
                <div class="col-md-4 col-12">
                    <label class="pkg-field-label">@lang('Hình thức gia hạn') <span class="text-danger">*</span></label>
                    <select name="is_auto_renew" class="form-select" required>
                        <option value="0" {{ old('is_auto_renew', (int) ($instance->is_auto_renew ? 1 : 0)) == 0 ? 'selected' : '' }}>
                            @lang('Mua 1 lần (Không gia hạn)')
                        </option>
                        <option value="1" {{ old('is_auto_renew', (int) ($instance->is_auto_renew ? 1 : 0)) == 1 ? 'selected' : '' }}>
                            @lang('Tự động gia hạn (Subscription)')
                        </option>
                    </select>
                </div>

                <!-- Max Devices -->
                <div class="col-12 pt-1">
                    <label class="pkg-field-label">@lang('Số thiết bị đăng nhập tối đa') <span class="text-danger">*</span></label>
                    <div class="row g-2 align-items-center">
                        <div class="col-sm-4 col-12">
                            <x-input name="max_devices"
                                     id="max_devices_input"
                                     type="number"
                                     min="1"
                                     :value="old('max_devices', $instance->max_devices ?? 1)"
                                     :required="true"
                                     :placeholder="__('Số thiết bị')" />
                        </div>
                        <div class="col-sm-8 col-12">
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span class="text-muted small me-1"><i class="ti ti-hand-click"></i> @lang('Chọn nhanh:')</span>
                                <button type="button" class="btn btn-sm btn-outline-primary pkg-preset-chip btn-preset-devices" data-value="1">1 máy</button>
                                <button type="button" class="btn btn-sm btn-outline-primary pkg-preset-chip btn-preset-devices" data-value="2">2 máy</button>
                                <button type="button" class="btn btn-sm btn-outline-primary pkg-preset-chip btn-preset-devices" data-value="3">3 máy</button>
                                <button type="button" class="btn btn-sm btn-outline-primary pkg-preset-chip btn-preset-devices" data-value="5">5 máy</button>
                                <button type="button" class="btn btn-sm btn-outline-primary pkg-preset-chip btn-preset-devices" data-value="10">10 máy</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary pkg-preset-chip btn-preset-devices" data-value="999">Không giới hạn</button>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-1">
                        <i class="ti ti-info-circle"></i> @lang('Chính sách hệ thống: Gói Free tối đa 01 thiết bị, VIP 1 năm tối đa 05 thiết bị.')
                    </small>
                </div>
            </div>
        </div>
    </div>

    {{-- SECTION 2: Giá bán, Giảm giá & Flash Sale --}}
    <div class="pkg-section-card">
        <div class="pkg-section-header">
            <div class="pkg-section-title-wrap">
                <span class="pkg-section-icon pkg-section-icon--amber" aria-hidden="true">
                    <i class="ti ti-discount-2"></i>
                </span>
                <div>
                    <h5 class="pkg-section-title">@lang('2. Giá bán, Giảm giá & Chiến dịch Flash Sale')</h5>
                    <p class="pkg-section-subtitle">@lang('Thiết lập giá niêm yết, mức ưu đãi và thời gian chạy Flash Sale')</p>
                </div>
            </div>
        </div>
        <div class="pkg-section-body">
            <div class="row g-3">
                <!-- Price -->
                <div class="col-md-6 col-12">
                    <label class="pkg-field-label">@lang('Giá niêm yết (VNĐ)') <span class="text-danger">*</span></label>
                    <x-input-price name="price" :value="old('price', $instance->price)" :required="true" :placeholder="__('Ví dụ: 360.000')" />
                </div>

                <!-- Discount Code -->
                <div class="col-md-6 col-12">
                    <label class="pkg-field-label">
                        @lang('Mã khuyến mãi / Voucher') <span class="text-muted fw-normal">(@lang('Tùy chọn'))</span>
                    </label>
                    <input type="text"
                           name="discount_code"
                           id="package_discount_code"
                           class="form-control text-uppercase"
                           value="{{ $currentDiscountCode }}"
                           placeholder="Ví dụ: SALE2026, VIPNEW"
                           maxlength="50">
                </div>

                <!-- Discount Type -->
                <div class="col-md-6 col-12">
                    <label class="pkg-field-label">@lang('Loại giảm giá')</label>
                    <select name="discount_type" id="package_discount_type" class="form-select">
                        @foreach ($discount_types as $key => $title)
                            <option value="{{ $key }}" {{ $currentDiscountType === $key ? 'selected' : '' }}>
                                {{ $title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Discount Value -->
                <div class="col-md-6 col-12" id="discount_value_wrapper">
                    <label class="pkg-field-label" id="discount_value_label">@lang('Mức giảm giá')</label>
                    <div class="input-group" id="discount_percent_group" style="display: none;">
                        <input type="number"
                               name="discount_value_percent"
                               id="package_discount_percent_input"
                               class="form-control"
                               min="0"
                               max="100"
                               step="1"
                               value="{{ $currentDiscountType === 'percent' ? $currentDiscountVal : '' }}"
                               placeholder="Ví dụ: 50">
                        <span class="input-group-text fw-bold text-primary">%</span>
                    </div>
                    <div id="discount_fixed_group" style="display: none;">
                        <input type="text"
                               id="package_discount_fixed_display"
                               class="form-control"
                               value="{{ $currentDiscountType === 'fixed' ? $currentDiscountVal : '' }}"
                               placeholder="Ví dụ: 180.000">
                        <span class="text-muted small d-block mt-1">@lang('Đơn vị: VNĐ')</span>
                    </div>
                    <input type="hidden" name="discount_value" id="package_discount_value_hidden" value="{{ $currentDiscountVal }}">
                </div>

                <!-- Live 4-Metric Price Summary Strip -->
                <div class="col-12" id="price_preview_card">
                    <div class="pkg-price-strip">
                        <div class="pkg-price-metric">
                            <span class="pkg-price-metric-label">@lang('Giá niêm yết')</span>
                            <span class="pkg-price-metric-val" id="preview_original_price">{{ format_price($instance->price) }}</span>
                        </div>
                        <div class="pkg-price-metric" id="preview_discount_badge_wrap" style="{{ $instance->has_discount ? '' : 'display: none;' }}">
                            <span class="pkg-price-metric-label">@lang('Mức giảm')</span>
                            <div>
                                <span class="badge bg-danger-lt text-danger fs-6 fw-bold" id="preview_discount_text">{{ $instance->discount_display }}</span>
                            </div>
                        </div>
                        <div class="pkg-price-metric">
                            <span class="pkg-price-metric-label">@lang('Giá thực tế')</span>
                            <span class="pkg-price-metric-val pkg-price-metric-val--final" id="preview_final_price">{{ format_price($instance->final_price) }}</span>
                        </div>
                        <div class="pkg-price-metric">
                            <span class="pkg-price-metric-label">@lang('Quy đổi / ngày')</span>
                            <span class="pkg-price-metric-val pkg-price-metric-val--daily" id="preview_daily_price">—</span>
                        </div>
                    </div>
                </div>

                <!-- Package Classification (Normal vs Sale) -->
                <div class="col-md-6 col-12">
                    <label class="pkg-field-label">@lang('Phân loại gói') <span class="text-danger">*</span></label>
                    <select name="is_sale" class="form-select" required>
                        <option value="0" {{ !$isSaleSelected ? 'selected' : '' }}>
                            @lang('Gói thường (Tiêu chuẩn)')
                        </option>
                        <option value="1" {{ $isSaleSelected ? 'selected' : '' }}>
                            @lang('Gói Flash Sale (Ưu đãi có thời hạn)')
                        </option>
                    </select>
                    <small class="text-muted d-block mt-1">
                        <i class="ti ti-info-circle"></i> @lang('Gói Flash Sale đang trong khung giờ sẽ hiển thị nổi bật với nhãn đỏ trên App.')
                    </small>
                </div>

                <!-- Sale Date Range & Title -->
                <div class="col-12" id="sale_dates_wrapper" style="{{ $isSaleSelected ? '' : 'display: none;' }}">
                    <div class="pkg-sale-panel">
                        <h6 class="fw-bold text-success mb-1 d-flex align-items-center gap-2">
                            <i class="ti ti-bolt fs-4" aria-hidden="true"></i> @lang('Cấu hình Khuyến mãi & Flash Sale')
                        </h6>
                        <p class="text-muted small mb-3">@lang('Chỉ định khẩu hiệu nổi bật và khung giờ áp dụng chương trình Flash Sale.')</p>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="pkg-field-label">@lang('Tiêu đề phụ / Slogan Flash Sale')</label>
                                <input type="text"
                                       name="sale_title"
                                       id="sale_title"
                                       class="form-control @error('sale_title') is-invalid @enderror"
                                       value="{{ $currentSaleTitle }}"
                                       maxlength="255"
                                       placeholder="Ví dụ: CƠ HỘI DUY NHẤT TRONG NGÀY hoặc ƯU ĐÃI ĐẶC BIỆT">
                                @error('sale_title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 col-12">
                                <label class="pkg-field-label">@lang('Sale từ ngày') <span class="text-danger">*</span></label>
                                <input type="datetime-local"
                                       name="sale_start_at"
                                       id="sale_start_at"
                                       class="form-control @error('sale_start_at') is-invalid @enderror"
                                       value="{{ $currentSaleStart }}">
                                @error('sale_start_at')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 col-12">
                                <label class="pkg-field-label">@lang('Sale đến ngày') <span class="text-danger">*</span></label>
                                <input type="datetime-local"
                                       name="sale_end_at"
                                       id="sale_end_at"
                                       class="form-control @error('sale_end_at') is-invalid @enderror"
                                       value="{{ $currentSaleEnd }}">
                                @error('sale_end_at')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- SECTION 3: Thông điệp hiển thị trên thẻ gói --}}
    <div class="pkg-section-card">
        <div class="pkg-section-header">
            <div class="pkg-section-title-wrap">
                <span class="pkg-section-icon pkg-section-icon--teal" aria-hidden="true">
                    <i class="ti ti-sparkles"></i>
                </span>
                <div>
                    <h5 class="pkg-section-title">@lang('3. Thông điệp hiển thị trên thẻ gói')</h5>
                    <p class="pkg-section-subtitle">@lang('Câu thông điệp giá/ngày hiển thị nổi bật ngay bên dưới mỗi gói trên App')</p>
                </div>
            </div>
            <span class="badge bg-teal-lt text-teal fw-semibold" id="value_message_char_count">
                {{ mb_strlen((string) $currentValueMessage) }} / 500
            </span>
        </div>
        <div class="pkg-section-body">
            <div class="pkg-vm-toolbar">
                <button type="button" class="btn btn-sm btn-primary pkg-vm-btn" id="btn_generate_value_message">
                    <i class="ti ti-wand" aria-hidden="true"></i> @lang('Tự tạo theo giá gói')
                </button>
                <button type="button" class="btn btn-sm btn-outline-teal pkg-vm-btn" id="btn_insert_daily_price_token">
                    <i class="ti ti-code" aria-hidden="true"></i> @lang('Chèn biến {daily_price}')
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary pkg-vm-btn" id="btn_clear_value_message">
                    <i class="ti ti-eraser" aria-hidden="true"></i> @lang('Xóa trống (Ẩn trên App)')
                </button>
            </div>

            <textarea name="value_message"
                      id="package_value_message"
                      class="form-control @error('value_message') is-invalid @enderror"
                      rows="3"
                      maxlength="500"
                      placeholder="Ví dụ: Chỉ 1.000 đ/ngày - Giúp cha mẹ đồng hành cùng con phát triển toàn diện Thân – Tâm – Trí, khám phá tiềm năng và định hướng nghề nghiệp tương lai.">{{ $currentValueMessage }}</textarea>
            @error('value_message')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <small class="text-muted d-block mt-2">
                <i class="ti ti-info-circle"></i>
                @lang('Có thể nhập chữ cố định hoặc dùng biến') <code>{daily_price}</code>
                @lang('để App tự động tính đơn giá/ngày theo giá bán thực tế. Để trống hoàn toàn nếu muốn ẩn khung thông điệp cho gói này.')
            </small>

            <div class="pkg-vm-preview-inline fst-italic" id="value_message_preview_box">
                <span class="text-muted small d-block fst-normal mb-1">@lang('Hiển thị trên thẻ gói:')</span>
                <div id="value_message_preview_text"></div>
            </div>
        </div>
    </div>

    {{-- SECTION 4: Danh sách Đặc quyền gói VIP --}}
    <div class="pkg-section-card">
        <div class="pkg-section-header">
            <div class="pkg-section-title-wrap">
                <span class="pkg-section-icon pkg-section-icon--emerald" aria-hidden="true">
                    <i class="ti ti-list-check"></i>
                </span>
                <div>
                    <h5 class="pkg-section-title">@lang('4. Danh sách Đặc quyền gói VIP')</h5>
                    <p class="pkg-section-subtitle">@lang('Mỗi dòng tương ứng 1 dấu tick xanh đồng bộ trực tiếp sang App')</p>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" id="add-description">
                <i class="ti ti-plus me-1" aria-hidden="true"></i> @lang('Thêm đặc quyền')
            </button>
        </div>
        <div class="pkg-section-body">
            <div class="d-flex flex-column gap-2" id="description-container">
                @foreach ($descriptionItems as $item)
                    <div class="pkg-benefit-row">
                        <span class="pkg-benefit-badge" aria-hidden="true">
                            <i class="ti ti-check"></i>
                        </span>
                        <textarea name="description[]"
                                  class="form-control pkg-description-input"
                                  rows="2"
                                  placeholder="{{ __('Ví dụ: Truy cập đầy đủ chức năng như dự đoán chiều cao, đánh giá PQ, IQ, EQ, AQ...') }}">{{ is_string($item) ? $item : '' }}</textarea>
                        @if (!$loop->first)
                            <button type="button" class="btn btn-outline-danger btn-icon remove-description flex-shrink-0" title="@lang('Xóa dòng này')" aria-label="@lang('Xóa dòng đặc quyền')">
                                <i class="ti ti-trash"></i>
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

</div>

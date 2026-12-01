<script>
    $(document).ready(function() {
        // ==========================================
        // 1. Khai báo tập trung toàn bộ DOM elements (tránh lỗi TDZ)
        // ==========================================
        const DEFAULT_VALUE_SUFFIX = 'Giúp cha mẹ đồng hành cùng con phát triển toàn diện Thân – Tâm – Trí, khám phá tiềm năng và định hướng nghề nghiệp tương lai.';

        const $nameInput = $('input[name="name"]');
        const $typeSelect = $('select[name="type"]');
        const $daysInput = $('input[name="days"]');
        const $autoRenewSelect = $('select[name="is_auto_renew"]');
        const $isSaleSelect = $('select[name="is_sale"]');
        const $saleDatesWrapper = $('#sale_dates_wrapper');

        const $discountType = $('#package_discount_type');
        const $valueWrapper = $('#discount_value_wrapper');
        const $percentGroup = $('#discount_percent_group');
        const $fixedGroup = $('#discount_fixed_group');
        const $percentInput = $('#package_discount_percent_input');
        const $fixedDisplay = $('#package_discount_fixed_display');
        const $valueHidden = $('#package_discount_value_hidden');

        const $previewOriginal = $('#preview_original_price');
        const $previewBadgeWrap = $('#preview_discount_badge_wrap');
        const $previewDiscountText = $('#preview_discount_text');
        const $previewFinal = $('#preview_final_price');
        const $previewDaily = $('#preview_daily_price');

        const $maxDevicesInput = $('input[name="max_devices"]');
        const $devicePresetButtons = $('.btn-preset-devices');

        const $valueMessageInput = $('#package_value_message');
        const $valueMessageCounter = $('#value_message_char_count');
        const $valueMessagePreviewText = $('#value_message_preview_text');

        const $descriptionContainer = $('#description-container');

        // Right-sidebar Mobile App Preview elements
        const $appPreviewCard = $('#app_preview_card');
        const $appPreviewBadge = $('#app_preview_badge');
        const $appPreviewName = $('#app_preview_name');
        const $appPreviewSubtitle = $('#app_preview_subtitle');
        const $appPreviewFinalPrice = $('#app_preview_final_price');
        const $appPreviewStrikePrice = $('#app_preview_strike_price');
        const $appPreviewValueMsgBox = $('#app_preview_value_message_box');
        const $appPreviewBenefitsTitle = $('#app_preview_benefits_title');
        const $appPreviewBenefitsList = $('#app_preview_benefits_list');

        // ==========================================
        // 2. Helpers thuần (format & tính toán)
        // ==========================================
        function escapeHtml(text) {
            return String(text ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatCurrency(amount) {
            const safe = Number.isFinite(amount) ? Math.max(0, Math.round(amount)) : 0;
            return new Intl.NumberFormat('vi-VN').format(safe) + ' đ';
        }

        function getOriginalPrice() {
            const hiddenVal = $('#price-hidden').val();
            if (hiddenVal !== undefined && hiddenVal !== null && hiddenVal !== '' && !isNaN(hiddenVal)) {
                return parseFloat(hiddenVal);
            }
            const displayVal = $('input[data-format="price"]').val() || $('input[name="price"]').val() || '0';
            const cleanVal = String(displayVal).replace(/[^0-9]/g, '');
            return parseFloat(cleanVal) || 0;
        }

        function computePricingState() {
            const type = String($discountType.val() || 'none');
            const originalPrice = getOriginalPrice();
            let discountValue = parseFloat($valueHidden.val()) || 0;
            let finalPrice = originalPrice;
            let discountBadge = '';
            let hasDiscount = false;

            if (type === 'percent' && discountValue > 0) {
                if (discountValue > 100) {
                    discountValue = 100;
                    $percentInput.val(100);
                    $valueHidden.val(100);
                }
                const discountAmount = originalPrice * (discountValue / 100);
                finalPrice = Math.max(0, Math.round(originalPrice - discountAmount));
                discountBadge = '-' + Math.round(discountValue) + '%';
                hasDiscount = true;
            } else if (type === 'fixed' && discountValue > 0) {
                finalPrice = Math.max(0, Math.round(originalPrice - discountValue));
                if (originalPrice > 0 && discountValue <= originalPrice) {
                    const pct = Math.round((discountValue / originalPrice) * 100);
                    discountBadge = pct > 0 ? ('-' + pct + '%') : ('-' + formatCurrency(discountValue));
                } else {
                    discountBadge = '-' + formatCurrency(discountValue);
                }
                hasDiscount = true;
            }

            const typeVal = String($typeSelect.val() || '').trim();
            const months = /^\d+$/.test(typeVal) ? parseInt(typeVal, 10) : 0;
            const days = months > 0 ? months * 30 : (parseInt($daysInput.val(), 10) || 0);
            const dailyAmount = (days > 0 && finalPrice > 0) ? Math.round(finalPrice / days) : 0;
            const dailyLabel = dailyAmount > 0
                ? ('Chỉ ' + new Intl.NumberFormat('vi-VN').format(dailyAmount) + ' đ/ngày')
                : '';

            return {
                originalPrice: originalPrice,
                finalPrice: finalPrice,
                hasDiscount: hasDiscount,
                discountBadge: discountBadge,
                dailyAmount: dailyAmount,
                dailyLabel: dailyLabel,
                months: months
            };
        }

        function formatValueMessageHtml(rawText, dailyLabel) {
            const trimmed = String(rawText || '').trim();
            if (!trimmed) {
                return '';
            }
            const fallbackDaily = dailyLabel || 'Chỉ 1.000 đ/ngày';
            const resolved = trimmed
                .replace(/\{daily_price\}/gi, fallbackDaily)
                .replace(/^\s*[-–]\s*/, '')
                .replace(/\s{2,}/g, ' ')
                .trim();

            if (!resolved) {
                return '';
            }

            const sepMatch = resolved.match(/\s+[-–]\s+/);
            if (sepMatch && sepMatch.index > 0) {
                const head = resolved.slice(0, sepMatch.index);
                const tail = resolved.slice(sepMatch.index + sepMatch[0].length);
                return '<strong style="color:#135d62;">' + escapeHtml(head) + '</strong> - ' + escapeHtml(tail);
            }
            return escapeHtml(resolved);
        }

        // ==========================================
        // 3. Đồng bộ toàn bộ Live Previews
        // ==========================================
        function syncAllPreviews() {
            const pricing = computePricingState();

            // 3.1. Price Summary Strip (4 metrics)
            $previewOriginal.text(formatCurrency(pricing.originalPrice));
            $previewFinal.text(formatCurrency(pricing.finalPrice));
            $previewDaily.text(pricing.dailyAmount > 0 ? (new Intl.NumberFormat('vi-VN').format(pricing.dailyAmount) + ' đ/ngày') : '—');
            if (pricing.hasDiscount && pricing.discountBadge) {
                $previewBadgeWrap.show();
                $previewDiscountText.text(pricing.discountBadge);
            } else {
                $previewBadgeWrap.hide();
            }

            // 3.2. Inline Value Message Preview & Counter
            const rawVm = $valueMessageInput.length ? String($valueMessageInput.val() || '') : '';
            if ($valueMessageCounter.length) {
                $valueMessageCounter.text(rawVm.length + ' / 500');
            }
            const vmHtml = formatValueMessageHtml(rawVm, pricing.dailyLabel);
            if ($valueMessagePreviewText.length) {
                if (vmHtml) {
                    $valueMessagePreviewText.html(vmHtml);
                } else {
                    $valueMessagePreviewText.html('<span class="text-muted fst-normal">Đang để trống — khung thông điệp sẽ ẩn trên thẻ gói này.</span>');
                }
            }

            // 3.3. Right-Sidebar Live Mobile App Preview
            if (!$appPreviewCard.length) {
                return;
            }

            const pkgName = String($nameInput.val() || '').trim() || 'Gói VIP';
            const isSale = String($isSaleSelect.val()) === '1';
            const isAutoRenew = String($autoRenewSelect.val()) === '1';
            const isRecommended = !isSale && pricing.months >= 12;

            $appPreviewName.text(pkgName);
            $appPreviewSubtitle.text(
                isRecommended ? 'Giá tiết kiệm nhất' : (isAutoRenew ? 'Tự động gia hạn' : 'Thanh toán một lần')
            );
            $appPreviewFinalPrice.text(formatCurrency(pricing.finalPrice));

            if (pricing.hasDiscount && pricing.originalPrice > pricing.finalPrice) {
                $appPreviewStrikePrice
                    .text(formatCurrency(pricing.originalPrice))
                    .css('color', isSale ? '#d32f2f' : '#7b9392')
                    .show();
            } else {
                $appPreviewStrikePrice.hide();
            }

            // Badge góc trên-phải (Flash sale đỏ hoặc Khuyến nghị cam)
            let appBadgeText = '';
            if (isSale) {
                appBadgeText = pricing.discountBadge ? ('Flash sale ' + pricing.discountBadge) : 'Flash sale';
            } else if (isRecommended && pricing.discountBadge) {
                appBadgeText = 'Khuyến nghị · ' + pricing.discountBadge;
            } else if (isRecommended) {
                appBadgeText = 'Khuyến nghị';
            } else if (pricing.discountBadge) {
                appBadgeText = pricing.discountBadge;
            }

            $appPreviewCard.toggleClass('pkg-app-card--sale', isSale);
            $appPreviewBadge.toggleClass('pkg-app-badge--sale', isSale);
            if (appBadgeText) {
                $appPreviewBadge.text(appBadgeText).show();
            } else {
                $appPreviewBadge.hide();
            }

            if (vmHtml) {
                $appPreviewValueMsgBox.html(vmHtml).show();
            } else {
                $appPreviewValueMsgBox.hide();
            }

            // Tiêu đề & danh sách đặc quyền
            const lowerName = pkgName.toLowerCase();
            const benefitTitle = (lowerName === 'gói' || lowerName.startsWith('gói '))
                ? ('Đặc quyền ' + pkgName)
                : ('Đặc quyền gói ' + pkgName);
            $appPreviewBenefitsTitle.text(benefitTitle);

            const benefits = [];
            $descriptionContainer.find('textarea[name="description[]"]').each(function() {
                const txt = String($(this).val() || '').trim();
                if (txt) {
                    benefits.push(txt);
                }
            });

            const maxDev = parseInt($maxDevicesInput.val(), 10) || 5;
            const displayBenefits = benefits.length > 0
                ? benefits
                : [
                    'Truy cập đầy đủ chức năng',
                    'Không quảng cáo',
                    'Đăng nhập được trên ' + maxDev + ' thiết bị'
                ];

            const benefitsHtml = displayBenefits.map(function(item) {
                return '<div class="pkg-app-benefit-item">'
                    + '<span class="pkg-app-benefit-dot" aria-hidden="true"><i class="ti ti-check"></i></span>'
                    + '<span>' + escapeHtml(item) + '</span>'
                    + '</div>';
            }).join('');
            $appPreviewBenefitsList.html(benefitsHtml);
        }

        // ==========================================
        // 4. Discount UI Logic
        // ==========================================
        function updateDiscountUI() {
            const type = String($discountType.val() || 'none');

            if (type === 'percent') {
                $valueWrapper.show();
                $percentGroup.show();
                $fixedGroup.hide();
                $valueHidden.val($percentInput.val() || 0);
            } else if (type === 'fixed') {
                $valueWrapper.show();
                $percentGroup.hide();
                $fixedGroup.show();
                $valueHidden.val($valueHidden.val() || 0);
            } else {
                $valueWrapper.hide();
                $percentGroup.hide();
                $fixedGroup.hide();
                $valueHidden.val(0);
            }

            syncAllPreviews();
        }

        $discountType.on('change', updateDiscountUI);

        $percentInput.on('input change', function() {
            let val = parseFloat($(this).val()) || 0;
            if (val > 100) val = 100;
            if (val < 0) val = 0;
            $valueHidden.val(val);
            syncAllPreviews();
        });

        $fixedDisplay.on('input change', function() {
            const rawVal = String($(this).val() || '').replace(/[^0-9]/g, '');
            const num = parseFloat(rawVal) || 0;
            $valueHidden.val(num);
            $(this).val(rawVal ? new Intl.NumberFormat('vi-VN').format(num) : '');
            syncAllPreviews();
        });

        $(document).on('input change', 'input[data-format="price"], input[name="price"], #price-hidden', function() {
            setTimeout(syncAllPreviews, 50);
        });

        const initFixedVal = parseFloat($valueHidden.val()) || 0;
        if (initFixedVal > 0 && String($discountType.val()) === 'fixed') {
            $fixedDisplay.val(new Intl.NumberFormat('vi-VN').format(initFixedVal));
        }

        // ==========================================
        // 5. Description (Đặc quyền) Repeater
        // ==========================================
        $('#add-description').on('click', function() {
            const newRow = `
            <div class="pkg-benefit-row">
                <span class="pkg-benefit-badge" aria-hidden="true">
                    <i class="ti ti-check"></i>
                </span>
                <textarea name="description[]"
                          class="form-control pkg-description-input"
                          rows="2"
                          placeholder="{{ __('Nhập mô tả quyền lợi gói VIP...') }}"></textarea>
                <button type="button" class="btn btn-outline-danger btn-icon remove-description flex-shrink-0" title="@lang('Xóa dòng này')" aria-label="@lang('Xóa dòng đặc quyền')">
                    <i class="ti ti-trash"></i>
                </button>
            </div>`;

            const $added = $(newRow);
            $descriptionContainer.append($added);
            $added.find('textarea').trigger('focus');
            syncAllPreviews();
        });

        $descriptionContainer.on('click', '.remove-description', function() {
            $(this).closest('.pkg-benefit-row').remove();
            syncAllPreviews();
        });

        $descriptionContainer.on('input change', 'textarea[name="description[]"]', syncAllPreviews);

        // ==========================================
        // 6. Max Devices Quick Presets
        // ==========================================
        function updateActiveDevicePreset() {
            const currentVal = String($maxDevicesInput.val() || '').trim();
            $devicePresetButtons.each(function() {
                const presetVal = String($(this).attr('data-value')).trim();
                if (presetVal === currentVal) {
                    $(this).removeClass('btn-outline-primary btn-outline-secondary')
                        .addClass('btn-primary active text-white');
                } else {
                    $(this).removeClass('btn-primary active text-white')
                        .addClass(presetVal === '999' ? 'btn-outline-secondary' : 'btn-outline-primary');
                }
            });
        }

        $devicePresetButtons.on('click', function(e) {
            e.preventDefault();
            const val = $(this).attr('data-value');
            $maxDevicesInput.val(val).trigger('change');
            updateActiveDevicePreset();
            syncAllPreviews();
        });

        $maxDevicesInput.on('input change', function() {
            updateActiveDevicePreset();
            syncAllPreviews();
        });

        // ==========================================
        // 7. Sale Toggle & Auto-Days Hint
        // ==========================================
        function toggleSaleDates() {
            const isSale = String($isSaleSelect.val()) === '1';
            if (isSale) {
                $saleDatesWrapper.slideDown(200);
            } else {
                $saleDatesWrapper.slideUp(200);
            }
            syncAllPreviews();
        }

        $isSaleSelect.on('change', toggleSaleDates);

        $typeSelect.on('change', function() {
            const currentDays = String($daysInput.val() || '').trim();
            if (!currentDays) {
                const typeMap = { '0': 14, '1': 30, '3': 90, '6': 180, '12': 365, '24': 730 };
                const suggested = typeMap[String($(this).val() || '').trim()];
                if (suggested) {
                    $daysInput.val(suggested);
                }
            }
            syncAllPreviews();
        });

        // ==========================================
        // 8. Value Message Action Buttons
        // ==========================================
        $('#btn_generate_value_message').on('click', function() {
            const pricing = computePricingState();
            const prefix = pricing.dailyLabel || 'Chỉ 1.000 đ/ngày';
            $valueMessageInput.val(prefix + ' - ' + DEFAULT_VALUE_SUFFIX).trigger('input');
        });

        $('#btn_insert_daily_price_token').on('click', function() {
            const el = $valueMessageInput.get(0);
            if (!el) return;
            const token = '{daily_price}';
            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? el.value.length;
            const nextVal = el.value.slice(0, start) + token + el.value.slice(end);
            $valueMessageInput.val(nextVal.slice(0, 500)).trigger('input');
            el.focus();
            const cursorPos = Math.min(500, start + token.length);
            if (typeof el.setSelectionRange === 'function') {
                el.setSelectionRange(cursorPos, cursorPos);
            }
        });

        $('#btn_clear_value_message').on('click', function() {
            $valueMessageInput.val('').trigger('input');
        });

        $valueMessageInput.on('input change', syncAllPreviews);
        $nameInput.on('input change', syncAllPreviews);
        $daysInput.on('input change', syncAllPreviews);
        $autoRenewSelect.on('change', syncAllPreviews);

        // ==========================================
        // 9. Khởi tạo trạng thái ban đầu (sau khi mọi biến đã sẵn sàng)
        // ==========================================
        updateActiveDevicePreset();
        updateDiscountUI();
    });
</script>

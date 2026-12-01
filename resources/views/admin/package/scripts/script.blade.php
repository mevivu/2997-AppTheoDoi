<script>
    $(document).ready(function() {
        // Description dynamic repeater
        $('#add-description').on('click', function() {
            const newDescription = `
            <div class="d-flex align-items-strech gap-1">
                <textarea name="description[]" class="form-control" rows="2" placeholder="{{ __('description') }}"></textarea>
                <button type="button" class="btn btn-danger remove-description">
                    <i class="ti ti-x fs-1"></i>
                </button>
            </div>`;

            $('#description-container').append(newDescription);
        });

        $('#description-container').on('click', '.remove-description', function() {
            $(this).parent().remove();
        });

        // ==========================================
        // Discount & Live Price Preview Logic
        // ==========================================
        const $discountType = $('#package_discount_type');
        const $valueWrapper = $('#discount_value_wrapper');
        const $percentGroup = $('#discount_percent_group');
        const $fixedGroup = $('#discount_fixed_group');
        const $percentInput = $('#package_discount_percent_input');
        const $fixedDisplay = $('#package_discount_fixed_display');
        const $valueHidden = $('#package_discount_value_hidden');

        const $previewCard = $('#price_preview_card');
        const $previewOriginal = $('#preview_original_price');
        const $previewBadgeWrap = $('#preview_discount_badge_wrap');
        const $previewDiscountText = $('#preview_discount_text');
        const $previewFinal = $('#preview_final_price');

        function formatCurrency(amount) {
            return new Intl.NumberFormat('vi-VN').format(Math.round(amount)) + ' đ';
        }

        function getOriginalPrice() {
            const hiddenVal = $('#price-hidden').val();
            if (hiddenVal && !isNaN(hiddenVal)) {
                return parseFloat(hiddenVal);
            }
            const displayVal = $('input[data-format="price"]').val() || $('input[name="price"]').val() || '0';
            const cleanVal = displayVal.toString().replace(/[^0-9]/g, '');
            return parseFloat(cleanVal) || 0;
        }

        function updateDiscountUI() {
            const type = $discountType.val();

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
                // none
                $valueWrapper.hide();
                $percentGroup.hide();
                $fixedGroup.hide();
                $valueHidden.val(0);
            }

            calculatePrice();
        }

        function calculatePrice() {
            const type = $discountType.val();
            const originalPrice = getOriginalPrice();
            let discountValue = parseFloat($valueHidden.val()) || 0;
            let finalPrice = originalPrice;
            let discountAmount = 0;

            if (type === 'percent' && discountValue > 0) {
                if (discountValue > 100) {
                    discountValue = 100;
                    $percentInput.val(100);
                    $valueHidden.val(100);
                }
                discountAmount = originalPrice * (discountValue / 100);
                finalPrice = Math.max(0, originalPrice - discountAmount);

                $previewBadgeWrap.show();
                $previewDiscountText.text('-' + Math.round(discountValue) + '%');
            } else if (type === 'fixed' && discountValue > 0) {
                discountAmount = discountValue;
                finalPrice = Math.max(0, originalPrice - discountAmount);

                $previewBadgeWrap.show();
                $previewDiscountText.text('-' + formatCurrency(discountAmount));
            } else {
                $previewBadgeWrap.hide();
            }

            $previewOriginal.text(formatCurrency(originalPrice));
            $previewFinal.text(formatCurrency(finalPrice));
            if (typeof updateValueMessagePreview === 'function') {
                updateValueMessagePreview();
            }
        }

        // Event listeners
        $discountType.on('change', updateDiscountUI);

        $percentInput.on('input change', function() {
            let val = parseFloat($(this).val()) || 0;
            if (val > 100) val = 100;
            if (val < 0) val = 0;
            $valueHidden.val(val);
            calculatePrice();
        });

        $fixedDisplay.on('input change', function() {
            const rawVal = $(this).val().replace(/[^0-9]/g, '');
            const num = parseFloat(rawVal) || 0;
            $valueHidden.val(num);
            if (rawVal) {
                $(this).val(new Intl.NumberFormat('vi-VN').format(num));
            } else {
                $(this).val('');
            }
            calculatePrice();
        });

        // Listen on price input change
        $(document).on('input change', 'input[data-format="price"], input[name="price"], #price-hidden', function() {
            setTimeout(calculatePrice, 50);
        });

        // Initialize display value for fixed discount if already set
        const initVal = parseFloat($valueHidden.val()) || 0;
        if (initVal > 0) {
            $fixedDisplay.val(new Intl.NumberFormat('vi-VN').format(initVal));
        }

        // Trigger on load
        updateDiscountUI();

        // ==========================================
        // Max Devices Quick Presets Logic
        // ==========================================
        const $maxDevicesInput = $('input[name="max_devices"]');
        const $devicePresetButtons = $('.btn-preset-devices');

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
        });

        $maxDevicesInput.on('input change', function() {
            updateActiveDevicePreset();
        });

        updateActiveDevicePreset();

        // ==========================================
        // Sale Date Range Toggle Logic
        // ==========================================
        const $isSaleSelect = $('select[name="is_sale"]');
        const $saleDatesWrapper = $('#sale_dates_wrapper');

        function toggleSaleDates() {
            const isSale = String($isSaleSelect.val()) === '1';
            if (isSale) {
                $saleDatesWrapper.slideDown(200);
            } else {
                $saleDatesWrapper.slideUp(200);
            }
        }

        $isSaleSelect.on('change', toggleSaleDates);

        // ==========================================
        // Value Message (Thông điệp thẻ gói) Logic
        // ==========================================
        const DEFAULT_VALUE_SUFFIX = 'Giúp cha mẹ đồng hành cùng con phát triển toàn diện Thân – Tâm – Trí, khám phá tiềm năng và định hướng nghề nghiệp tương lai.';
        const $valueMessageInput = $('#package_value_message');
        const $valueMessageCounter = $('#value_message_char_count');
        const $valueMessagePreviewText = $('#value_message_preview_text');
        const $typeSelect = $('select[name="type"]');
        const $daysInput = $('input[name="days"]');

        function escapeHtml(text) {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function computeCurrentFinalPrice() {
            const type = $discountType.val();
            const originalPrice = getOriginalPrice();
            const discountValue = parseFloat($valueHidden.val()) || 0;
            if (type === 'percent' && discountValue > 0) {
                const clamped = Math.min(100, Math.max(0, discountValue));
                return Math.max(0, Math.round(originalPrice - (originalPrice * (clamped / 100))));
            }
            if (type === 'fixed' && discountValue > 0) {
                return Math.max(0, Math.round(originalPrice - discountValue));
            }
            return originalPrice;
        }

        function computeDailyPriceLabel() {
            const finalPrice = computeCurrentFinalPrice();
            const typeVal = String($typeSelect.val() || '').trim();
            const months = /^\d+$/.test(typeVal) ? parseInt(typeVal, 10) : 0;
            let days = months > 0 ? months * 30 : (parseInt($daysInput.val(), 10) || 0);
            if (days <= 0 || finalPrice <= 0) {
                return 'Chỉ 1.000 đ/ngày';
            }
            const daily = Math.round(finalPrice / days);
            if (daily <= 0) {
                return 'Chỉ 1.000 đ/ngày';
            }
            return 'Chỉ ' + new Intl.NumberFormat('vi-VN').format(daily) + ' đ/ngày';
        }

        function updateValueMessagePreview() {
            if (!$valueMessageInput.length) return;
            const raw = String($valueMessageInput.val() || '');
            $valueMessageCounter.text(raw.length + ' / 500');

            const trimmed = raw.trim();
            if (!trimmed) {
                $valueMessagePreviewText.html('<span class="text-muted fst-normal">Đang để trống — khung thông điệp sẽ ẩn trên thẻ gói này.</span>');
                return;
            }

            const resolved = trimmed.replace(/\{daily_price\}/gi, computeDailyPriceLabel());
            const sepMatch = resolved.match(/\s+[-–]\s+/);
            if (sepMatch && sepMatch.index > 0) {
                const head = resolved.slice(0, sepMatch.index);
                const tail = resolved.slice(sepMatch.index + sepMatch[0].length);
                $valueMessagePreviewText.html(
                    '<strong style="color:#135D62;">' + escapeHtml(head) + '</strong>' +
                    ' - ' + escapeHtml(tail)
                );
            } else {
                $valueMessagePreviewText.text(resolved);
            }
        }

        $('#btn_generate_value_message').on('click', function() {
            const generated = computeDailyPriceLabel() + ' - ' + DEFAULT_VALUE_SUFFIX;
            $valueMessageInput.val(generated).trigger('input');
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

        $valueMessageInput.on('input change', updateValueMessagePreview);
        $typeSelect.on('change', updateValueMessagePreview);
        $daysInput.on('input change', updateValueMessagePreview);
        updateValueMessagePreview();
    });
</script>

{{-- Modal Xem chi tiết bài khảo sát (Full Q&A Snapshot) --}}
<div class="modal fade" id="modalFeedbackDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content sq-modal-content">
            <div class="sq-modal-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="sq-modal-header-icon">
                        <i class="ti ti-list-details"></i>
                    </span>
                    <div>
                        <h5 class="modal-title mb-0 fw-bold text-white" style="font-size: 16.5px;">
                            {{ __('Chi tiết bài khảo sát người dùng') }}
                        </h5>
                        <div class="sq-modal-subtitle">{{ __('Toàn bộ câu hỏi và đáp án đã lưu tại thời điểm người dùng gửi bài') }}</div>
                    </div>
                </div>
                <button type="button" class="sq-modal-close-btn" data-bs-dismiss="modal" aria-label="Close">
                    <i class="ti ti-x"></i>
                </button>
            </div>
            <div class="modal-body sq-modal-body" id="feedbackDetailBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-teal mb-2" role="status"></div>
                    <div style="font-size: 13px;">{{ __('Đang tải chi tiết bài khảo sát...') }}</div>
                </div>
            </div>
            <div class="sq-modal-footer">
                <button type="button" class="btn-fb-cancel" data-bs-dismiss="modal">{{ __('Đóng') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Thêm / Chỉnh sửa Câu hỏi Khảo sát --}}
<div class="modal fade" id="modalSurveyQuestion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content sq-modal-content">
            <div class="sq-modal-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="sq-modal-header-icon" id="surveyQuestionModalIcon">
                        <i class="ti ti-clipboard-plus"></i>
                    </span>
                    <div>
                        <h5 class="modal-title mb-0 fw-bold text-white" style="font-size: 16.5px;" id="surveyQuestionModalTitle">
                            {{ __('Thêm câu hỏi khảo sát mới') }}
                        </h5>
                        <div class="sq-modal-subtitle" id="surveyQuestionModalSub">
                            {{ __('Cấu hình nội dung và kiểu hiển thị của câu hỏi trên ứng dụng Chăm Con 360') }}
                        </div>
                    </div>
                </div>
                <button type="button" class="sq-modal-close-btn" data-bs-dismiss="modal" aria-label="Close">
                    <i class="ti ti-x"></i>
                </button>
            </div>

            <div class="modal-body sq-modal-body">
                <input type="hidden" id="sqId">

                <div id="sqErrorBox" class="alert alert-danger d-none mb-3 rounded-3" style="padding: 10px 14px; font-size: 13px;"></div>

                {{-- 1. Chọn loại câu hỏi --}}
                <div class="sq-form-section">
                    <label class="sq-field-label">
                        <span>{{ __('Loại câu hỏi') }}</span>
                        <span class="text-danger">*</span>
                    </label>
                    <div class="sq-type-grid" id="sqTypeGrid">
                        <button type="button" class="sq-type-card" data-type="rating" onclick="selectSurveyQuestionType('rating')">
                            <span class="sq-type-check"><i class="ti ti-check"></i></span>
                            <span class="sq-type-icon is-amber"><i class="ti ti-star"></i></span>
                            <span class="sq-type-name">{{ __('Chấm 1–5 sao') }}</span>
                            <span class="sq-type-sub">{{ __('Thang điểm hài lòng') }}</span>
                        </button>

                        <button type="button" class="sq-type-card" data-type="single_choice" onclick="selectSurveyQuestionType('single_choice')">
                            <span class="sq-type-check"><i class="ti ti-check"></i></span>
                            <span class="sq-type-icon is-teal"><i class="ti ti-circle-dot"></i></span>
                            <span class="sq-type-name">{{ __('Chọn 1 đáp án') }}</span>
                            <span class="sq-type-sub">{{ __('Trắc nghiệm Radio') }}</span>
                        </button>

                        <button type="button" class="sq-type-card" data-type="multiple_choice" onclick="selectSurveyQuestionType('multiple_choice')">
                            <span class="sq-type-check"><i class="ti ti-check"></i></span>
                            <span class="sq-type-icon is-indigo"><i class="ti ti-checkbox"></i></span>
                            <span class="sq-type-name">{{ __('Chọn nhiều đáp án') }}</span>
                            <span class="sq-type-sub">{{ __('Trắc nghiệm Checkbox') }}</span>
                        </button>

                        <button type="button" class="sq-type-card" data-type="text" onclick="selectSurveyQuestionType('text')">
                            <span class="sq-type-check"><i class="ti ti-check"></i></span>
                            <span class="sq-type-icon is-blue"><i class="ti ti-align-left"></i></span>
                            <span class="sq-type-name">{{ __('Nhập văn bản') }}</span>
                            <span class="sq-type-sub">{{ __('Góp ý tự do') }}</span>
                        </button>
                    </div>
                    <input type="hidden" id="sqType" value="single_choice">
                </div>

                {{-- 2. Nội dung câu hỏi --}}
                <div class="sq-form-section">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="sqTitle" class="sq-field-label mb-0">
                            <span>{{ __('Nội dung câu hỏi') }}</span>
                            <span class="text-danger">*</span>
                        </label>
                        <span class="sq-char-badge" id="sqTitleCounter">0/500</span>
                    </div>
                    <input type="text"
                           id="sqTitle"
                           maxlength="500"
                           class="form-control sq-input"
                           placeholder="{{ __('Ví dụ: Bạn biết đến Chăm Con 360 qua kênh nào?') }}">
                    <div class="sq-help-text">
                        <i class="ti ti-info-circle"></i>
                        <span>{{ __('Hệ thống tự đánh số "Câu 1.", "Câu 2." trên App theo thứ tự hiển thị — không cần gõ sẵn chữ "Câu 1." vào tiêu đề.') }}</span>
                    </div>
                </div>

                {{-- 3. Mô tả / Gợi ý phụ --}}
                <div class="sq-form-section">
                    <label for="sqDescription" class="sq-field-label">
                        <span>{{ __('Mô tả / Hướng dẫn ngắn') }}</span>
                        <span class="sq-optional-tag">{{ __('Tùy chọn') }}</span>
                    </label>
                    <input type="text"
                           id="sqDescription"
                           maxlength="500"
                           class="form-control sq-input"
                           placeholder="{{ __('Ví dụ: Có thể chọn nhiều mục bạn đang sử dụng thường xuyên...') }}">
                </div>

                {{-- 4A. Cấu hình đáp án (single_choice / multiple_choice) --}}
                <div id="sqOptionsSection" class="sq-config-panel d-none">
                    <div class="sq-config-panel-head">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sq-mini-icon is-teal"><i class="ti ti-list-check"></i></span>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                    {{ __('Danh sách đáp án lựa chọn') }} <span class="text-danger">*</span>
                                </div>
                                <div style="font-size: 11.5px; color: #64748b;">
                                    {{ __('Tối thiểu 2 đáp án không trùng lặp — nhấn Enter để thêm nhanh dòng mới') }}
                                </div>
                            </div>
                        </div>
                        <button type="button"
                                class="btn-fb-outline-teal"
                                style="height: 34px; padding: 0 13px; font-size: 12.5px; border-radius: 9px;"
                                onclick="addSurveyOptionRow('')">
                            <i class="ti ti-plus" style="font-size: 15px;"></i>
                            <span>{{ __('Thêm đáp án') }}</span>
                        </button>
                    </div>
                    <div id="sqOptionsList" class="sq-options-stack"></div>
                </div>

                {{-- 4B. Cấu hình câu nhập văn bản (text) --}}
                <div id="sqTextSection" class="sq-config-panel d-none">
                    <div class="sq-config-panel-head mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sq-mini-icon is-blue"><i class="ti ti-align-left"></i></span>
                            <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                {{ __('Cấu hình ô nhập văn bản tự do') }}
                            </div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label for="sqPlaceholder" class="sq-field-label" style="font-size: 12.5px;">
                                {{ __('Gợi ý trong ô nhập (Placeholder)') }}
                            </label>
                            <input type="text"
                                   id="sqPlaceholder"
                                   maxlength="255"
                                   class="form-control sq-input"
                                   placeholder="{{ __('Ví dụ: Nhập góp ý hoặc mong muốn cải thiện của bạn...') }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="sqMaxLength" class="sq-field-label" style="font-size: 12.5px;">
                                {{ __('Giới hạn ký tự tối đa') }}
                            </label>
                            <div class="input-group">
                                <input type="number"
                                       id="sqMaxLength"
                                       min="50"
                                       max="2000"
                                       step="50"
                                       value="500"
                                       class="form-control sq-input"
                                       style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                <span class="input-group-text bg-white text-muted" style="font-size: 12.5px; border-color: #cbd5e1; border-radius: 0 10px 10px 0;">{{ __('ký tự') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4C. Thông tin câu chấm sao (rating) --}}
                <div id="sqRatingSection" class="sq-rating-callout d-none">
                    <span class="sq-mini-icon is-amber" style="width: 36px; height: 36px; font-size: 18px;">
                        <i class="ti ti-stars"></i>
                    </span>
                    <div style="font-size: 12.5px; color: #78350f; line-height: 1.5;">
                        <strong class="d-block mb-0.5" style="font-size: 13px; color: #92400e;">{{ __('Thang điểm 1–5 sao chuẩn') }}</strong>
                        {{ __('Người dùng chọn từ 1 sao (Chưa hài lòng) đến 5 sao (Rất hài lòng). Khi đạt 4–5 sao, App sẽ tự động gợi ý đánh giá thêm trên App Store / Google Play.') }}
                    </div>
                </div>

                {{-- 5. Cài đặt Bắt buộc & Trạng thái hiển thị --}}
                <div class="sq-switch-grid">
                    <label class="form-check form-switch sq-switch-card" for="sqIsRequired">
                        <div class="sq-switch-card-left">
                            <span class="sq-mini-icon is-rose"><i class="ti ti-asterisk"></i></span>
                            <div>
                                <div class="sq-switch-title">{{ __('Bắt buộc trả lời') }}</div>
                                <div class="sq-switch-desc">{{ __('Phải hoàn thành câu này mới gửi được bài') }}</div>
                            </div>
                        </div>
                        <input class="form-check-input sq-switch-input" type="checkbox" id="sqIsRequired" checked>
                    </label>

                    <label class="form-check form-switch sq-switch-card" for="sqIsActive">
                        <div class="sq-switch-card-left">
                            <span class="sq-mini-icon is-teal"><i class="ti ti-eye"></i></span>
                            <div>
                                <div class="sq-switch-title">{{ __('Hiển thị trên App') }}</div>
                                <div class="sq-switch-desc">{{ __('Bật để người dùng thấy câu hỏi ngay') }}</div>
                            </div>
                        </div>
                        <input class="form-check-input sq-switch-input" type="checkbox" id="sqIsActive" checked>
                    </label>
                </div>
            </div>

            <div class="sq-modal-footer">
                <button type="button" class="btn-fb-cancel" data-bs-dismiss="modal">{{ __('Hủy') }}</button>
                <button type="button"
                        id="btnSaveSurveyQuestion"
                        class="btn-fb-primary-teal"
                        style="height: 40px; padding: 0 20px;">
                    <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    <i class="ti ti-device-floppy" style="font-size: 16px;"></i>
                    <span id="btnSaveSurveyQuestionText">{{ __('Lưu câu hỏi') }}</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Xem trước giao diện bài khảo sát trên App --}}
<div class="modal fade" id="modalSurveyPreview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 440px;">
        <div class="modal-content sq-modal-content" style="border-radius: 22px;">
            <div class="sq-modal-header" style="padding: 16px 20px;">
                <div class="d-flex align-items-center gap-2">
                    <span class="sq-modal-header-icon" style="width: 34px; height: 34px; font-size: 18px;">
                        <i class="ti ti-device-mobile"></i>
                    </span>
                    <h5 class="modal-title mb-0 fw-bold text-white" style="font-size: 15px;">
                        {{ __('Xem trước bài khảo sát trên App') }}
                    </h5>
                </div>
                <button type="button" class="sq-modal-close-btn" data-bs-dismiss="modal" aria-label="Close">
                    <i class="ti ti-x"></i>
                </button>
            </div>
            <div class="modal-body p-3" style="background-color: #f4f8f9;" id="surveyPreviewBody"></div>
            <div class="sq-modal-footer" style="padding: 12px 18px;">
                <button type="button" class="btn-fb-cancel" data-bs-dismiss="modal">{{ __('Đóng xem trước') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Xem chi tiết bài khảo sát (Full Q&A Snapshot) --}}
<div class="modal fade" id="modalFeedbackDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header text-white py-3 px-3.5" style="background-color: #1F7A80;">
                <h5 class="modal-title d-flex align-items-center mb-0 fw-bold fs-16">
                    <i class="ti ti-list-details fs-2 me-2"></i>
                    <span>{{ __('Chi tiết bài khảo sát người dùng') }}</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3.5" id="feedbackDetailBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-teal mb-2" role="status"></div>
                    <div class="fs-13">{{ __('Đang tải chi tiết bài khảo sát...') }}</div>
                </div>
            </div>
            <div class="modal-footer py-2.5 px-3.5 bg-light border-top">
                <button type="button" class="btn btn-light px-3 fw-semibold" data-bs-dismiss="modal">{{ __('Đóng') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Thêm / Chỉnh sửa Câu hỏi Khảo sát --}}
<div class="modal fade" id="modalSurveyQuestion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header text-white py-3 px-3.5" style="background-color: #1F7A80;">
                <h5 class="modal-title d-flex align-items-center mb-0 fw-bold fs-16" id="surveyQuestionModalTitle">
                    <i class="ti ti-clipboard-plus fs-2 me-2"></i>
                    <span>{{ __('Thêm câu hỏi khảo sát mới') }}</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3.5">
                <input type="hidden" id="sqId">

                <div id="sqErrorBox" class="alert alert-danger py-2 px-3 fs-13 d-none mb-3 rounded-2"></div>

                {{-- 1. Chọn loại câu hỏi --}}
                <div class="mb-3">
                    <label class="form-label fw-bold fs-13 text-dark mb-2">
                        {{ __('Loại câu hỏi') }} <span class="text-danger">*</span>
                    </label>
                    <div class="row g-2" id="sqTypeGrid">
                        <div class="col-6 col-sm-3">
                            <button type="button" class="sq-type-card w-100" data-type="rating" onclick="selectSurveyQuestionType('rating')">
                                <i class="ti ti-star fs-22 text-warning"></i>
                                <span class="sq-type-name">{{ __('Chấm 1–5 sao') }}</span>
                                <span class="sq-type-sub">{{ __('Thang điểm hài lòng') }}</span>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" class="sq-type-card w-100" data-type="single_choice" onclick="selectSurveyQuestionType('single_choice')">
                                <i class="ti ti-circle-dot fs-22 text-teal"></i>
                                <span class="sq-type-name">{{ __('Chọn 1 đáp án') }}</span>
                                <span class="sq-type-sub">{{ __('Trắc nghiệm Radio') }}</span>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" class="sq-type-card w-100" data-type="multiple_choice" onclick="selectSurveyQuestionType('multiple_choice')">
                                <i class="ti ti-checkbox fs-22 text-indigo"></i>
                                <span class="sq-type-name">{{ __('Chọn nhiều đáp án') }}</span>
                                <span class="sq-type-sub">{{ __('Trắc nghiệm Checkbox') }}</span>
                            </button>
                        </div>
                        <div class="col-6 col-sm-3">
                            <button type="button" class="sq-type-card w-100" data-type="text" onclick="selectSurveyQuestionType('text')">
                                <i class="ti ti-align-left fs-22 text-blue"></i>
                                <span class="sq-type-name">{{ __('Nhập văn bản') }}</span>
                                <span class="sq-type-sub">{{ __('Góp ý tự do') }}</span>
                            </button>
                        </div>
                    </div>
                    <input type="hidden" id="sqType" value="single_choice">
                </div>

                {{-- 2. Nội dung câu hỏi --}}
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="sqTitle" class="form-label fw-bold fs-13 text-dark mb-0">
                            {{ __('Nội dung câu hỏi') }} <span class="text-danger">*</span>
                        </label>
                        <span class="fs-11 text-muted" id="sqTitleCounter">0/500</span>
                    </div>
                    <input type="text"
                           id="sqTitle"
                           maxlength="500"
                           class="form-control fb-filter-control"
                           placeholder="{{ __('Ví dụ: Bạn biết đến Chăm Con 360 qua kênh nào?') }}">
                    <div class="form-text fs-11.5 text-muted mt-1">
                        {{ __('Hệ thống tự đánh số "Câu 1.", "Câu 2." trên App theo thứ tự hiển thị — không cần gõ sẵn chữ "Câu 1." vào tiêu đề.') }}
                    </div>
                </div>

                {{-- 3. Mô tả / Gợi ý phụ --}}
                <div class="mb-3">
                    <label for="sqDescription" class="form-label fw-bold fs-13 text-dark mb-1">
                        {{ __('Mô tả / Hướng dẫn ngắn (Tùy chọn)') }}
                    </label>
                    <input type="text"
                           id="sqDescription"
                           maxlength="500"
                           class="form-control fb-filter-control"
                           placeholder="{{ __('Ví dụ: Có thể chọn nhiều mục bạn đang sử dụng thường xuyên...') }}">
                </div>

                {{-- 4A. Cấu hình đáp án (single_choice / multiple_choice) --}}
                <div id="sqOptionsSection" class="mb-3 p-3 rounded-3 border bg-light d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold fs-13 text-dark mb-0">
                            <i class="ti ti-list-check text-teal me-1"></i>
                            <span>{{ __('Danh sách đáp án lựa chọn') }} <span class="text-danger">*</span></span>
                        </label>
                        <button type="button"
                                class="btn-fb-outline-teal"
                                style="height: 32px; padding: 4px 12px; font-size: 12px; border-radius: 8px;"
                                onclick="addSurveyOptionRow('')">
                            <i class="ti ti-plus"></i>
                            <span>{{ __('Thêm đáp án') }}</span>
                        </button>
                    </div>
                    <div id="sqOptionsList" class="d-flex flex-column gap-2"></div>
                    <div class="form-text fs-11.5 text-muted mt-2">
                        {{ __('Cần ít nhất 2 đáp án không trùng lặp. Có thể dùng nút mũi tên để sắp xếp thứ tự đáp án.') }}
                    </div>
                </div>

                {{-- 4B. Cấu hình câu nhập văn bản (text) --}}
                <div id="sqTextSection" class="mb-3 p-3 rounded-3 border bg-light d-none">
                    <div class="row g-2.5">
                        <div class="col-12 col-md-8">
                            <label for="sqPlaceholder" class="form-label fw-bold fs-12.5 text-dark mb-1">
                                {{ __('Gợi ý trong ô nhập (Placeholder)') }}
                            </label>
                            <input type="text"
                                   id="sqPlaceholder"
                                   maxlength="255"
                                   class="form-control fb-filter-control"
                                   placeholder="{{ __('Ví dụ: Nhập góp ý hoặc mong muốn cải thiện của bạn...') }}">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="sqMaxLength" class="form-label fw-bold fs-12.5 text-dark mb-1">
                                {{ __('Giới hạn ký tự tối đa') }}
                            </label>
                            <input type="number"
                                   id="sqMaxLength"
                                   min="50"
                                   max="2000"
                                   step="50"
                                   value="500"
                                   class="form-control fb-filter-control">
                        </div>
                    </div>
                </div>

                {{-- 4C. Thông tin câu chấm sao (rating) --}}
                <div id="sqRatingSection" class="mb-3 p-3 rounded-3 border bg-warning-lt d-none">
                    <div class="d-flex align-items-center gap-2 text-dark fs-12.5">
                        <i class="ti ti-stars text-warning fs-20 flex-shrink-0"></i>
                        <div>
                            <strong>{{ __('Thang điểm 1–5 sao chuẩn:') }}</strong>
                            {{ __('Người dùng chọn từ 1 sao (Chưa hài lòng) đến 5 sao (Rất hài lòng). Nếu người dùng chọn 4–5 sao, ứng dụng sẽ tự động gợi ý đánh giá thêm trên App Store / Google Play.') }}
                        </div>
                    </div>
                </div>

                {{-- 5. Cài đặt Bắt buộc & Trạng thái hiển thị --}}
                <div class="row g-3 pt-1">
                    <div class="col-12 col-sm-6">
                        <label class="form-check form-switch p-2.5 border rounded-3 bg-white d-flex align-items-center justify-content-between m-0 cursor-pointer">
                            <div>
                                <div class="fw-bold fs-13 text-dark">{{ __('Bắt buộc trả lời') }}</div>
                                <div class="fs-11.5 text-muted">{{ __('Người dùng phải hoàn thành câu này mới gửi được bài') }}</div>
                            </div>
                            <input class="form-check-input ms-2 flex-shrink-0" type="checkbox" id="sqIsRequired" checked style="width: 42px; height: 22px;">
                        </label>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-check form-switch p-2.5 border rounded-3 bg-white d-flex align-items-center justify-content-between m-0 cursor-pointer">
                            <div>
                                <div class="fw-bold fs-13 text-dark">{{ __('Hiển thị trên App') }}</div>
                                <div class="fs-11.5 text-muted">{{ __('Bật để người dùng thấy câu hỏi ngay lập tức') }}</div>
                            </div>
                            <input class="form-check-input ms-2 flex-shrink-0" type="checkbox" id="sqIsActive" checked style="width: 42px; height: 22px;">
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2.5 px-3.5 bg-light border-top d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light px-3 fw-semibold" data-bs-dismiss="modal">{{ __('Hủy') }}</button>
                <button type="button"
                        id="btnSaveSurveyQuestion"
                        class="btn text-white fw-bold px-3.5 d-inline-flex align-items-center"
                        style="background-color: #1F7A80;">
                    <span class="spinner-border spinner-border-sm me-1.5 d-none" role="status"></span>
                    <i class="ti ti-device-floppy me-1.5"></i>
                    <span id="btnSaveSurveyQuestionText">{{ __('Lưu câu hỏi') }}</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Xem trước giao diện bài khảo sát trên App --}}
<div class="modal fade" id="modalSurveyPreview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 440px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 22px; overflow: hidden;">
            <div class="modal-header text-white py-3 px-3.5" style="background-color: #1F7A80;">
                <h5 class="modal-title d-flex align-items-center mb-0 fw-bold fs-15">
                    <i class="ti ti-device-mobile fs-20 me-2"></i>
                    <span>{{ __('Xem trước bài khảo sát trên App') }}</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3" style="background-color: #f4f8f9;" id="surveyPreviewBody"></div>
            <div class="modal-footer py-2.5 px-3 bg-white border-top">
                <button type="button" class="btn btn-light px-3 fw-semibold" data-bs-dismiss="modal">{{ __('Đóng xem trước') }}</button>
            </div>
        </div>
    </div>
</div>

@php use App\Traits\RouteAdminSystem; @endphp
<div class="col-12 col-lg-4">
    <div class="pkg-sticky-sidebar">
        {{-- Live App Preview --}}
        @include('admin.package.forms._app-preview-card')

        {{-- Trạng thái xuất bản --}}
        <div class="pkg-section-card mb-4">
            <div class="pkg-section-header">
                <div class="pkg-section-title-wrap">
                    <span class="pkg-section-icon pkg-section-icon--blue" aria-hidden="true">
                        <i class="ti ti-toggle-right"></i>
                    </span>
                    <div>
                        <h5 class="pkg-section-title">
                            {{ __('Trạng thái') }} <span class="text-danger">*</span>
                        </h5>
                        <p class="pkg-section-subtitle">@lang('Bật Hoạt động để hiển thị gói trên App')</p>
                    </div>
                </div>
            </div>
            <div class="pkg-section-body">
                <x-select name="status" :required="true">
                    @foreach ($status as $key => $value)
                        <x-select-option :value="$key" :title="$value" :selected="old('status', $instance->status->value) == $key" />
                    @endforeach
                </x-select>
            </div>
        </div>

        {{-- Floating Form Actions --}}
        <x-admin.form-actions
            :submit-title="__('Lưu thay đổi')"
            submit-icon="ti ti-device-floppy"
            :back-route="route(RouteAdminSystem::PACKAGE_INDEX)"
            :back-title="__('Quay lại')"
        />
    </div>
</div>

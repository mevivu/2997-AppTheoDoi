@extends('admin.layouts.master')

@push('libs-css')
    @include('admin.common.css.style')
@endpush

@push('custom-css')
    <style>
        .af-group-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
            overflow: hidden;
        }

        .af-group-header {
            background: linear-gradient(90deg, #f8fafc, #ffffff);
            border-bottom: 1px solid #f1f5f9;
            padding: .9rem 1.25rem;
        }

        /* Phân khu quản lý Quảng cáo AdMob chuyên biệt */
        .af-ads-card {
            border: 1px solid #b5dfe1;
            border-radius: 16px;
            box-shadow: 0 4px 16px -4px rgba(31, 122, 128, .12), 0 1px 3px rgba(15, 23, 42, .04);
            overflow: hidden;
        }

        .af-ads-header {
            background: linear-gradient(135deg, #eef8f8 0%, #f8fcfc 58%, #ffffff 100%);
            border-bottom: 1px solid #d5ecee;
            padding: 1.05rem 1.25rem;
        }

        .af-ads-brand-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #1F7A80, #155E63);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            box-shadow: 0 4px 10px rgba(31, 122, 128, .28);
            flex-shrink: 0;
        }

        .af-ads-summary-pills {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }

        .af-ads-pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .32rem .72rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 600;
            border: 1px solid transparent;
            transition: background-color .18s, color .18s, border-color .18s;
        }

        .af-ads-pill.is-on {
            background: #ecfdf5;
            color: #065f46;
            border-color: #a7f3d0;
        }

        .af-ads-pill.is-dev-on {
            background: #f5f3ff;
            color: #5b21b6;
            border-color: #ddd6fe;
        }

        .af-ads-pill.is-off {
            background: #f1f5f9;
            color: #475569;
            border-color: #cbd5e1;
        }

        .af-ads-pill-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .af-row.is-ads-row {
            grid-template-columns: minmax(250px, 2.2fr) 92px 92px 96px minmax(240px, 2.2fr);
        }

        .af-row.is-ads-master {
            background: linear-gradient(90deg, #f0fdfa 0%, #f8fafc 100%);
            border-bottom: 1px solid #ccebeb;
        }

        .af-row.is-ads-master:hover {
            background: linear-gradient(90deg, #e6faf6 0%, #f1f5f9 100%);
        }

        .af-ads-master-badge {
            display: inline-flex;
            align-items: center;
            gap: .25rem;
            padding: .14rem .5rem;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .03em;
            text-transform: uppercase;
            background: #1F7A80;
            color: #ffffff;
            vertical-align: middle;
        }

        .af-ads-scope {
            font-size: .82rem;
            color: #334155;
            line-height: 1.45;
        }

        .af-ads-scope-tag {
            display: inline-flex;
            align-items: center;
            gap: .28rem;
            font-size: .72rem;
            font-weight: 600;
            color: #155E63;
            background: #e8f4f4;
            border: 1px solid #cde4e5;
            border-radius: 6px;
            padding: .14rem .48rem;
            margin-bottom: .28rem;
        }

        .af-switch.is-muted-by-master .form-check {
            opacity: .42;
            transition: opacity .18s;
        }

        .af-switch.is-muted-by-master:hover .form-check {
            opacity: .78;
        }

        .af-master-override-hint {
            display: none;
            margin-top: .22rem;
            font-size: .66rem;
            font-weight: 600;
            color: #b45309;
            line-height: 1.15;
        }

        .af-switch.is-muted-by-master .af-master-override-hint {
            display: block;
        }

        .af-ads-footer-note {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: .7rem 1.25rem;
            font-size: .78rem;
            color: #475569;
        }

        /* Accordion cấu hình Ad Unit ID */
        .af-adunits-wrap {
            border-top: 1px solid #d5ecee;
            background: #fbfefe;
        }

        .af-adunits-toggle {
            width: 100%;
            border: 0;
            background: transparent;
            padding: .9rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            text-align: left;
            cursor: pointer;
            transition: background-color .16s ease;
        }

        .af-adunits-toggle:hover {
            background: #eef8f8;
        }

        .af-adunits-toggle:focus-visible {
            outline: 2px solid #1F7A80;
            outline-offset: -2px;
        }

        .af-adunits-chevron {
            font-size: 1.15rem;
            color: #155E63;
            transition: transform .2s ease;
            flex-shrink: 0;
        }

        .af-adunits-toggle[aria-expanded="true"] .af-adunits-chevron {
            transform: rotate(180deg);
        }

        .af-adunits-body {
            padding: 0 1.25rem 1.25rem;
        }

        .af-adunits-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        @media (max-width: 991.98px) {
            .af-adunits-grid {
                grid-template-columns: 1fr;
            }
        }

        .af-adunits-platform-card {
            background: #ffffff;
            border: 1px solid #dce8ea;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        }

        .af-adunits-platform-head {
            padding: .75rem 1rem;
            border-bottom: 1px solid #eef2f6;
            background: #f8fafc;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
        }

        .af-adunits-appid {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: .7rem;
            color: #475569;
            background: #eef2f6;
            padding: .18rem .5rem;
            border-radius: 6px;
        }

        .af-adunits-platform-body {
            padding: .95rem 1rem 1rem;
            display: flex;
            flex-direction: column;
            gap: .85rem;
        }

        .af-adunit-input {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: .82rem;
        }

        .af-adunit-err {
            font-size: .74rem;
            color: #b91c1c;
            margin-top: .25rem;
            display: none;
        }

        .af-adunit-err.is-visible {
            display: block;
        }

        .af-btn-teal {
            background: #1F7A80;
            border-color: #1F7A80;
            color: #ffffff;
            font-weight: 600;
            border-radius: 10px;
            padding: .48rem 1.05rem;
            transition: background-color .15s ease, transform .12s ease;
        }

        .af-btn-teal:hover {
            background: #155E63;
            border-color: #155E63;
            color: #ffffff;
        }

        .af-btn-teal:focus-visible {
            box-shadow: 0 0 0 3px rgba(31, 122, 128, .28);
        }

        .af-row {
            display: grid;
            grid-template-columns: minmax(220px, 2fr) 80px 80px 80px minmax(160px, 1.2fr) minmax(200px, 2fr);
            gap: 1rem;
            align-items: center;
            padding: .85rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            transition: background-color .15s, opacity .15s;
        }

        .af-row:last-child { border-bottom: 0; }
        .af-row:hover { background-color: #f8fafc; }
        .af-row.is-head {
            background: #f8fafc;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #64748b;
            padding-top: .6rem;
            padding-bottom: .6rem;
        }

        .af-row.is-off .af-name { opacity: .6; }
        .af-row.is-saving { opacity: .6; pointer-events: none; }

        .af-avatar, .af-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
            overflow: hidden;
        }

        .af-avatar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .af-row:hover .af-avatar {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.08);
        }

        .af-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .af-name { font-weight: 600; color: #0f172a; line-height: 1.3; }
        .af-code { font-size: .75rem; color: #64748b; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .af-meta { font-size: .72rem; color: #94a3b8; }
        .af-switch .form-check-input { cursor: pointer; width: 2.6em; height: 1.4em; }
        .af-switch .form-check-input:checked {
            background-color: #16a34a;
            border-color: #16a34a;
        }
        .af-switch .form-check-input:focus-visible { box-shadow: 0 0 0 3px rgba(22, 163, 74, .25); }
        .af-switch .form-check-input.is-dev-switch:checked {
            background-color: #8b5cf6;
            border-color: #8b5cf6;
        }
        .af-switch .form-check-input.is-dev-switch:focus-visible {
            box-shadow: 0 0 0 3px rgba(139, 92, 246, .25);
        }
        .af-cell-label { display: none; font-size: .7rem; color: #64748b; font-weight: 600; text-transform: uppercase; }

        .af-toast {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 2000;
            padding: .65rem 1rem;
            border-radius: 10px;
            color: #fff;
            font-size: .875rem;
            font-weight: 500;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, .25);
            opacity: 0;
            transform: translateY(8px);
            transition: opacity .2s, transform .2s;
            pointer-events: none;
        }
        .af-toast.show { opacity: 1; transform: translateY(0); }
        .af-toast.ok { background: #15803d; }
        .af-toast.err { background: #b91c1c; }

        @media (max-width: 991.98px) {
            .af-row.is-head { display: none; }
            .af-row,
            .af-row.is-ads-row { grid-template-columns: 1fr 1fr 1fr; gap: .75rem 1rem; }
            .af-row > .af-col-name { grid-column: 1 / -1; }
            .af-row > .af-col-msg,
            .af-row > .af-col-scope { grid-column: 1 / -1; }
            .af-cell-label { display: block; margin-bottom: .25rem; }
        }
    </style>
@endpush

@section('content')
    <div class="page-body">
        <div class="container-fluid">
            <x-admin.page-header
                class="mb-4"
                icon="toggle-right"
                :title="__('Quản lý chức năng App')"
                :subtitle="__('Bật/tắt từng chức năng hiển thị trong app theo nền tảng Android / iOS / Dev. Thay đổi có hiệu lực ngay khi app tải lại cấu hình.')"
                :back-route="route('admin.dashboard')"
            />

            <div class="alert alert-info d-flex gap-2 align-items-start mb-4" role="alert">
                <i class="ti ti-info-circle fs-3 mt-1"></i>
                <div>
                    <div class="fw-semibold mb-1">{{ __('Cách hoạt động của chế độ khi tắt') }}</div>
                    <ul class="mb-0 ps-3">
                        <li><b>{{ __('Ẩn hẳn') }}</b>: {{ __('chức năng biến mất khỏi app.') }}</li>
                        <li><b>{{ __('Hiện & báo bảo trì') }}</b>: {{ __('chức năng vẫn hiển thị nhưng khi bấm sẽ hiện thông báo thay vì mở.') }}</li>
                        <li><b><span class="badge bg-purple-lt me-1">DEV</span>{{ __('Môi trường Dev') }}</b>: {{ __('Chỉ ảnh hưởng khi app chạy debug/test (không ảnh hưởng người dùng thật trên Store).') }}</li>
                    </ul>
                </div>
            </div>

            @if (isset($adFeatures) && $adFeatures->isNotEmpty())
                <div id="afAdsSection" class="af-ads-card card mb-4">
                    <div class="af-ads-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="af-ads-brand-icon" aria-hidden="true">
                                <i class="ti ti-ad-2"></i>
                            </span>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <h3 class="mb-0 fw-bold fs-4">{{ __('Quản lý Quảng cáo (AdMob)') }}</h3>
                                    <span class="badge bg-teal-lt">{{ $adFeatures->count() }} {{ __('công tắc') }}</span>
                                </div>
                                <div class="text-muted small mt-1">
                                    {{ __('Bật/tắt toàn bộ hoặc từng vị trí hiển thị banner Google AdMob theo nền tảng. Quảng cáo luôn tự ẩn với tài khoản VIP còn hạn.') }}
                                </div>
                            </div>
                        </div>

                        <div class="af-ads-summary-pills" aria-live="polite">
                            <span id="afAdsPillAndroid" class="af-ads-pill is-off">
                                <span class="af-ads-pill-dot" aria-hidden="true"></span>
                                <span class="js-pill-text">Android: ...</span>
                            </span>
                            <span id="afAdsPillIos" class="af-ads-pill is-off">
                                <span class="af-ads-pill-dot" aria-hidden="true"></span>
                                <span class="js-pill-text">iOS: ...</span>
                            </span>
                            <span id="afAdsPillDev" class="af-ads-pill is-off">
                                <span class="af-ads-pill-dot" aria-hidden="true"></span>
                                <span class="js-pill-text">Dev: ...</span>
                            </span>
                        </div>
                    </div>

                    <div class="af-row is-head is-ads-row">
                        <div>{{ __('Vị trí quảng cáo') }}</div>
                        <div>Android</div>
                        <div>iOS</div>
                        <div>Dev <span class="badge bg-purple-lt ms-1" style="font-size: .65rem; padding: 2px 4px;">TEST</span></div>
                        <div>{{ __('Phạm vi hiển thị') }}</div>
                    </div>

                    @foreach ($adFeatures as $adFeature)
                        @php
                            $adMeta = $adFeature->adMeta();
                            $isMaster = $adFeature->isAdMaster();
                            $off = !$adFeature->enabled_android || !$adFeature->enabled_ios;
                            $masterAndroidOn = $adMaster ? (bool) $adMaster->enabled_android : true;
                            $masterIosOn = $adMaster ? (bool) $adMaster->enabled_ios : true;
                            $masterDevOn = $adMaster ? (bool) $adMaster->enabled_dev : true;
                        @endphp
                        <div class="af-row is-ads-row {{ $isMaster ? 'is-ads-master' : 'is-ads-child' }} {{ $off ? 'is-off' : '' }}"
                             data-id="{{ $adFeature->id }}"
                             data-code="{{ $adFeature->code }}"
                             data-ads-role="{{ $isMaster ? 'master' : 'child' }}"
                             data-url="{{ route('admin.app-feature.update', $adFeature->id) }}">
                            <div class="af-col-name d-flex align-items-center gap-3">
                                <span class="af-icon" style="background: {{ $adMeta['color'] }}1a; color: {{ $adMeta['color'] }};" aria-hidden="true">
                                    <i class="{{ $adMeta['icon'] }}"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="af-name d-flex flex-wrap align-items-center gap-2">
                                        <span>{{ $adFeature->name }}</span>
                                        @if ($isMaster)
                                            <span class="af-ads-master-badge">{{ __('Công tắc tổng') }}</span>
                                        @endif
                                    </div>
                                    <div class="af-code">{{ $adFeature->code }}</div>
                                    <div class="af-meta js-updated">
                                        @if ($adFeature->updated_by)
                                            {{ __('Cập nhật') }}: {{ $adFeature->updated_at?->format('d/m/Y H:i') }}
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="af-switch {{ !$isMaster && !$masterAndroidOn ? 'is-muted-by-master' : '' }}" data-platform-col="android">
                                <span class="af-cell-label">Android</span>
                                <label class="form-check form-switch m-0" title="Android (Production)">
                                    <input type="hidden" name="features[{{ $adFeature->id }}][enabled_android]" value="0">
                                    <input class="form-check-input js-field" type="checkbox"
                                           name="features[{{ $adFeature->id }}][enabled_android]" value="1"
                                           data-field="enabled_android" @checked($adFeature->enabled_android)
                                           aria-label="Android - {{ $adFeature->name }}">
                                </label>
                                @if (!$isMaster)
                                    <span class="af-master-override-hint">{{ __('Tắt theo tổng') }}</span>
                                @endif
                            </div>

                            <div class="af-switch {{ !$isMaster && !$masterIosOn ? 'is-muted-by-master' : '' }}" data-platform-col="ios">
                                <span class="af-cell-label">iOS</span>
                                <label class="form-check form-switch m-0" title="iOS (Production)">
                                    <input type="hidden" name="features[{{ $adFeature->id }}][enabled_ios]" value="0">
                                    <input class="form-check-input js-field" type="checkbox"
                                           name="features[{{ $adFeature->id }}][enabled_ios]" value="1"
                                           data-field="enabled_ios" @checked($adFeature->enabled_ios)
                                           aria-label="iOS - {{ $adFeature->name }}">
                                </label>
                                @if (!$isMaster)
                                    <span class="af-master-override-hint">{{ __('Tắt theo tổng') }}</span>
                                @endif
                            </div>

                            <div class="af-switch {{ !$isMaster && !$masterDevOn ? 'is-muted-by-master' : '' }}" data-platform-col="dev">
                                <span class="af-cell-label">Dev</span>
                                <label class="form-check form-switch m-0" title="{{ __('Môi trường Dev / Lập trình viên') }}">
                                    <input type="hidden" name="features[{{ $adFeature->id }}][enabled_dev]" value="0">
                                    <input class="form-check-input js-field is-dev-switch" type="checkbox"
                                           name="features[{{ $adFeature->id }}][enabled_dev]" value="1"
                                           data-field="enabled_dev" @checked($adFeature->enabled_dev)
                                           aria-label="Dev - {{ $adFeature->name }}">
                                </label>
                                @if (!$isMaster)
                                    <span class="af-master-override-hint">{{ __('Tắt theo tổng') }}</span>
                                @endif
                            </div>

                            <div class="af-col-scope">
                                <span class="af-cell-label">{{ __('Phạm vi hiển thị') }}</span>
                                <div class="af-ads-scope-tag">
                                    <i class="ti ti-eye-off" aria-hidden="true"></i>
                                    <span>{{ $adMeta['scope'] }}</span>
                                </div>
                                <div class="af-ads-scope">{{ $adMeta['description'] }}</div>
                            </div>
                        </div>
                    @endforeach

                    @if (isset($adPlacementFeatures) && $adPlacementFeatures->isNotEmpty())
                        @php
                            $androidConfigured = $adPlacementFeatures->filter(fn ($f) => !empty($f->ad_unit_id_android))->count();
                            $iosConfigured = $adPlacementFeatures->filter(fn ($f) => !empty($f->ad_unit_id_ios))->count();
                            $totalSlots = $adPlacementFeatures->count();
                        @endphp
                        <div class="af-adunits-wrap">
                            <button type="button"
                                    id="afAdUnitsToggleBtn"
                                    class="af-adunits-toggle"
                                    aria-expanded="false"
                                    aria-controls="afAdUnitsBody">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="af-icon" style="background: #1F7A801a; color: #1F7A80; width: 38px; height: 38px; font-size: 1.15rem;" aria-hidden="true">
                                        <i class="ti ti-key"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark d-flex flex-wrap align-items-center gap-2">
                                            <span>{{ __('Cấu hình Mã Đơn Vị Quảng Cáo (Ad Unit IDs)') }}</span>
                                            <span id="afAdUnitsCountBadge" class="badge bg-teal-lt">
                                                Android: {{ $androidConfigured }}/{{ $totalSlots }} · iOS: {{ $iosConfigured }}/{{ $totalSlots }}
                                            </span>
                                        </div>
                                        <div class="text-muted small">
                                            {{ __('Đổi mã Ad Unit ID trực tuyến cho từng vị trí — app tự cập nhật, không cần build hay nộp lại lên Store.') }}
                                        </div>
                                    </div>
                                </div>
                                <i class="ti ti-chevron-down af-adunits-chevron" aria-hidden="true"></i>
                            </button>

                            <div id="afAdUnitsBody" class="af-adunits-body" style="display: none;">
                                <form id="afAdUnitsForm" data-url="{{ route('admin.app-feature.update-ad-units') }}" novalidate>
                                    <div class="af-adunits-grid">
                                        {{-- Cột Android --}}
                                        <div class="af-adunits-platform-card">
                                            <div class="af-adunits-platform-head">
                                                <div class="fw-bold d-flex align-items-center gap-2 text-dark">
                                                    <i class="ti ti-brand-android text-success fs-3" aria-hidden="true"></i>
                                                    <span>Android</span>
                                                </div>
                                                <span class="af-adunits-appid" title="{{ __('App ID cố định trong build Android') }}">
                                                    App ID: {{ $adMobAppIds['android'] ?? '' }}
                                                </span>
                                            </div>
                                            <div class="af-adunits-platform-body">
                                                @foreach ($adPlacementFeatures as $slotFeature)
                                                    @php
                                                        $isDetailSlot = $slotFeature->code === 'admob_banner_detail';
                                                    @endphp
                                                    <div>
                                                        <label class="form-label small fw-semibold mb-1" for="adunit_android_{{ $slotFeature->code }}">
                                                            {{ $slotFeature->name }}
                                                            <span class="text-muted fw-normal">({{ $slotFeature->code }})</span>
                                                        </label>
                                                        <input type="text"
                                                               id="adunit_android_{{ $slotFeature->code }}"
                                                               name="ad_units[{{ $slotFeature->code }}][android]"
                                                               data-code="{{ $slotFeature->code }}"
                                                               data-platform="android"
                                                               class="form-control form-control-sm af-adunit-input js-adunit-input"
                                                               value="{{ $slotFeature->ad_unit_id_android }}"
                                                               maxlength="100"
                                                               autocomplete="off"
                                                               spellcheck="false"
                                                               placeholder="{{ $isDetailSlot ? __('Để trống = tự dùng chung mã Tab Công cụ') : 'ca-app-pub-8355736719031297/xxxxxxxxxx' }}">
                                                        <div class="af-adunit-err js-adunit-err"></div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>

                                        {{-- Cột iOS --}}
                                        <div class="af-adunits-platform-card">
                                            <div class="af-adunits-platform-head">
                                                <div class="fw-bold d-flex align-items-center gap-2 text-dark">
                                                    <i class="ti ti-brand-apple text-dark fs-3" aria-hidden="true"></i>
                                                    <span>iOS</span>
                                                </div>
                                                <span class="af-adunits-appid" title="{{ __('App ID cố định trong build iOS') }}">
                                                    App ID: {{ $adMobAppIds['ios'] ?? '' }}
                                                </span>
                                            </div>
                                            <div class="af-adunits-platform-body">
                                                @foreach ($adPlacementFeatures as $slotFeature)
                                                    @php
                                                        $isDetailSlot = $slotFeature->code === 'admob_banner_detail';
                                                    @endphp
                                                    <div>
                                                        <label class="form-label small fw-semibold mb-1" for="adunit_ios_{{ $slotFeature->code }}">
                                                            {{ $slotFeature->name }}
                                                            <span class="text-muted fw-normal">({{ $slotFeature->code }})</span>
                                                        </label>
                                                        <input type="text"
                                                               id="adunit_ios_{{ $slotFeature->code }}"
                                                               name="ad_units[{{ $slotFeature->code }}][ios]"
                                                               data-code="{{ $slotFeature->code }}"
                                                               data-platform="ios"
                                                               class="form-control form-control-sm af-adunit-input js-adunit-input"
                                                               value="{{ $slotFeature->ad_unit_id_ios }}"
                                                               maxlength="100"
                                                               autocomplete="off"
                                                               spellcheck="false"
                                                               placeholder="{{ $isDetailSlot ? __('Để trống = tự dùng chung mã Tab Công cụ') : 'ca-app-pub-8355736719031297/xxxxxxxxxx' }}">
                                                        <div class="af-adunit-err js-adunit-err"></div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mt-3 pt-2 border-top">
                                        <div class="text-muted small">
                                            <i class="ti ti-info-circle me-1" aria-hidden="true"></i>
                                            {{ __('Định dạng chuẩn:') }} <code>ca-app-pub-xxxxxxxxxxxxxxxx/xxxxxxxxxx</code>.
                                            {{ __('Không dán App ID (dấu ~).') }}
                                        </div>
                                        <button type="submit" id="afSaveAdUnitsBtn" class="btn af-btn-teal d-inline-flex align-items-center justify-content-center gap-2">
                                            <i class="ti ti-device-floppy" aria-hidden="true"></i>
                                            <span class="js-btn-label">{{ __('Lưu cấu hình mã Ad Unit ID') }}</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif

                    <div class="af-ads-footer-note d-flex flex-wrap align-items-center gap-2">
                        <i class="ti ti-shield-check text-teal fs-4" aria-hidden="true"></i>
                        <span>
                            <strong>{{ __('Quy tắc bảo vệ trải nghiệm:') }}</strong>
                            {{ __('Khi tắt trên CMS, banner được ẩn hoàn toàn (0px, không hiện thông báo bảo trì). Người dùng đã mua gói VIP còn hạn luôn được miễn quảng cáo ở mọi vị trí.') }}
                        </span>
                    </div>
                </div>
            @endif

                @foreach ($groups as $groupKey => $groupName)
                    @php
                        $items = $features->get($groupKey, collect());
                    @endphp
                    @if ($items->isNotEmpty())
                    <div class="af-group-card card mb-4">
                        <div class="af-group-header d-flex justify-content-between align-items-center">
                            <div class="fw-bold fs-4">{{ $groupName }}</div>
                            <span class="badge bg-secondary-lt">{{ $items->count() }} {{ __('chức năng') }}</span>
                        </div>

                        <div class="af-row is-head">
                            <div>{{ __('Chức năng') }}</div>
                            <div>Android</div>
                            <div>iOS</div>
                            <div>Dev <span class="badge bg-purple-lt ms-1" style="font-size: .65rem; padding: 2px 4px;">TEST</span></div>
                            <div>{{ __('Khi tắt') }}</div>
                            <div>{{ __('Thông báo bảo trì') }}</div>
                        </div>

                        @foreach ($items as $feature)
                            @php
                                $meta = $catalog[$feature->code] ?? [];
                                $color = $meta['color'] ?? '#64748b';
                                $icon = $meta['icon'] ?? 'ti ti-apps';
                                $off = !$feature->enabled_android || !$feature->enabled_ios;
                                $avatarRel = 'assets/images/app-features/' . $feature->code . '.png';
                                $hasAvatar = file_exists(public_path($avatarRel)) || file_exists(base_path('public/' . $avatarRel));
                            @endphp
                            <div class="af-row {{ $off ? 'is-off' : '' }}"
                                 data-id="{{ $feature->id }}"
                                 data-url="{{ route('admin.app-feature.update', $feature->id) }}">
                                <div class="af-col-name d-flex align-items-center gap-3">
                                    @if ($hasAvatar)
                                        <span class="af-avatar" title="{{ $feature->name }}">
                                            <img src="{{ asset($avatarRel) }}" alt="{{ $feature->name }}" loading="lazy">
                                        </span>
                                    @else
                                        <span class="af-icon" style="background: {{ $color }}1a; color: {{ $color }};">
                                            <i class="{{ $icon }}"></i>
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="af-name">{{ $feature->name }}</div>
                                        <div class="af-code">{{ $feature->code }}</div>
                                        <div class="af-meta js-updated">
                                            @if ($feature->updated_by)
                                                {{ __('Cập nhật') }}: {{ $feature->updated_at?->format('d/m/Y H:i') }}
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="af-switch">
                                    <span class="af-cell-label">Android</span>
                                    <label class="form-check form-switch m-0" title="Android (Production)">
                                        <input type="hidden" name="features[{{ $feature->id }}][enabled_android]" value="0">
                                        <input class="form-check-input js-field" type="checkbox"
                                               name="features[{{ $feature->id }}][enabled_android]" value="1"
                                               data-field="enabled_android" @checked($feature->enabled_android)
                                               aria-label="Android - {{ $feature->name }}">
                                    </label>
                                </div>

                                <div class="af-switch">
                                    <span class="af-cell-label">iOS</span>
                                    <label class="form-check form-switch m-0" title="iOS (Production)">
                                        <input type="hidden" name="features[{{ $feature->id }}][enabled_ios]" value="0">
                                        <input class="form-check-input js-field" type="checkbox"
                                               name="features[{{ $feature->id }}][enabled_ios]" value="1"
                                               data-field="enabled_ios" @checked($feature->enabled_ios)
                                               aria-label="iOS - {{ $feature->name }}">
                                    </label>
                                </div>

                                <div class="af-switch">
                                    <span class="af-cell-label">Dev</span>
                                    <label class="form-check form-switch m-0" title="{{ __('Môi trường Dev / Lập trình viên') }}">
                                        <input type="hidden" name="features[{{ $feature->id }}][enabled_dev]" value="0">
                                        <input class="form-check-input js-field is-dev-switch" type="checkbox"
                                               name="features[{{ $feature->id }}][enabled_dev]" value="1"
                                               data-field="enabled_dev" @checked($feature->enabled_dev)
                                               aria-label="Dev - {{ $feature->name }}">
                                    </label>
                                </div>

                                <div>
                                    <span class="af-cell-label">{{ __('Khi tắt') }}</span>
                                    <select class="form-select form-select-sm js-field"
                                            name="features[{{ $feature->id }}][disabled_mode]"
                                            data-field="disabled_mode"
                                            aria-label="{{ __('Chế độ khi tắt') }} - {{ $feature->name }}">
                                        <option value="hide" @selected($feature->disabled_mode === 'hide')>{{ __('Ẩn hẳn') }}</option>
                                        <option value="maintenance" @selected($feature->disabled_mode === 'maintenance')>{{ __('Hiện & báo bảo trì') }}</option>
                                    </select>
                                </div>

                                <div class="af-col-msg">
                                    <span class="af-cell-label">{{ __('Thông báo bảo trì') }}</span>
                                    <input type="text" class="form-control form-control-sm js-field js-text"
                                           name="features[{{ $feature->id }}][disabled_message]"
                                           data-field="disabled_message" maxlength="255"
                                           value="{{ $feature->disabled_message }}"
                                           placeholder="{{ __('Mặc định: Chức năng đang bảo trì') }}"
                                           aria-label="{{ __('Thông báo bảo trì') }} - {{ $feature->name }}">
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @endif
                @endforeach

                @if ($total === 0)
                    <div class="empty">
                        <div class="empty-icon"><i class="ti ti-toggle-right fs-1"></i></div>
                        <p class="empty-title">{{ __('Chưa có chức năng nào') }}</p>
                        <p class="empty-subtitle text-muted">{{ __('Chạy migration để khởi tạo danh mục chức năng.') }}</p>
                    </div>
                @endif
        </div>
    </div>

    <div id="afToast" class="af-toast" role="status" aria-live="polite"></div>
@endsection

@push('custom-js')
    <script>
        $(document).ready(function () {
            const csrf = $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';
            let toastTimer = null;

            function toast(msg, ok) {
                const $t = $('#afToast');
                $t.text(msg).removeClass('ok err show').addClass(ok ? 'ok' : 'err');
                void $t[0].offsetWidth;
                $t.addClass('show');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => $t.removeClass('show'), 2200);
            }

            function syncAdsSectionState() {
                const $section = $('#afAdsSection');
                if (!$section.length) return;

                const $masterRow = $section.find('.af-row[data-ads-role="master"]');
                const $childRows = $section.find('.af-row[data-ads-role="child"]');
                const totalChildren = $childRows.length;

                const platforms = [
                    {key: 'android', field: 'enabled_android', label: 'Android', pill: '#afAdsPillAndroid', onClass: 'is-on'},
                    {key: 'ios', field: 'enabled_ios', label: 'iOS', pill: '#afAdsPillIos', onClass: 'is-on'},
                    {key: 'dev', field: 'enabled_dev', label: 'Dev', pill: '#afAdsPillDev', onClass: 'is-dev-on'},
                ];

                platforms.forEach(function (p) {
                    const masterOn = !$masterRow.length || $masterRow.find('input[data-field="' + p.field + '"]').is(':checked');
                    let activeChildren = 0;

                    $childRows.each(function () {
                        const $row = $(this);
                        const $cell = $row.find('.af-switch[data-platform-col="' + p.key + '"]');
                        $cell.toggleClass('is-muted-by-master', !masterOn);
                        if ($row.find('input[data-field="' + p.field + '"]').is(':checked')) {
                            activeChildren++;
                        }
                    });

                    const $pill = $(p.pill);
                    $pill.removeClass('is-on is-dev-on is-off');
                    if (!masterOn) {
                        $pill.addClass('is-off');
                        $pill.find('.js-pill-text').text(p.label + ': {{ __('Đang tắt (Tổng)') }}');
                    } else if (totalChildren > 0 && activeChildren === 0) {
                        $pill.addClass('is-off');
                        $pill.find('.js-pill-text').text(p.label + ': 0/' + totalChildren + ' {{ __('vị trí') }}');
                    } else if (totalChildren > 0) {
                        $pill.addClass(p.onClass);
                        $pill.find('.js-pill-text').text(p.label + ': ' + activeChildren + '/' + totalChildren + ' {{ __('vị trí') }}');
                    } else {
                        $pill.addClass(p.onClass);
                        $pill.find('.js-pill-text').text(p.label + ': {{ __('Đang bật') }}');
                    }
                });
            }

            syncAdsSectionState();

            function save($row, payload, $field, revert) {
                $row.addClass('is-saving');
                $.ajax({
                    url: $row.data('url'),
                    type: 'POST',
                    data: Object.assign({_method: 'PUT', _token: csrf}, payload),
                    headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                })
                    .done(function (res) {
                        const d = res.data || {};
                        $row.toggleClass('is-off', !d.enabled_android || !d.enabled_ios);
                        if (d.updated_at) {
                            $row.find('.js-updated').text('{{ __('Cập nhật') }}: ' + d.updated_at);
                        }
                        syncAdsSectionState();
                        toast('{{ __('Đã lưu thay đổi') }}', true);
                    })
                    .fail(function (xhr) {
                        if (typeof revert === 'function') revert();
                        syncAdsSectionState();
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) || '{{ __('Lưu thất bại, vui lòng thử lại') }}';
                        toast(msg, false);
                    })
                    .always(function () {
                        $row.removeClass('is-saving');
                    });
            }

            // Switch + select: lưu ngay khi đổi
            $('.af-row .js-field').not('.js-text').on('change', function () {
                const $el = $(this);
                const $row = $el.closest('.af-row');
                const field = $el.data('field');
                const isCheckbox = $el.is(':checkbox');
                const value = isCheckbox ? ($el.is(':checked') ? 1 : 0) : $el.val();
                const payload = {};
                payload[field] = value;

                syncAdsSectionState();
                save($row, payload, $el, function () {
                    if (isCheckbox) {
                        $el.prop('checked', !$el.is(':checked'));
                    }
                });
            });

            // Ô thông báo: lưu khi rời ô nếu có thay đổi
            $('.af-row .js-text').each(function () {
                $(this).data('orig', $(this).val());
            }).on('blur', function () {
                const $el = $(this);
                const val = $el.val();
                if (val === $el.data('orig')) return;
                const $row = $el.closest('.af-row');
                save($row, {disabled_message: val}, $el, function () {
                    $el.val($el.data('orig'));
                });
                $el.data('orig', val);
            });

            // Accordion + validate + lưu mã Ad Unit ID (Android & iOS)
            const adUnitRegex = /^ca-app-pub-\d{16}\/\d{10}$/;

            function validateAdUnitInput($input) {
                const raw = ($input.val() || '').trim();
                const $err = $input.siblings('.js-adunit-err');
                if (raw === '') {
                    $input.removeClass('is-invalid');
                    $err.text('').removeClass('is-visible');
                    return true;
                }
                if (raw.indexOf('~') !== -1) {
                    $input.addClass('is-invalid');
                    $err.text('{{ __('Đây là App ID (dấu ~). Hãy dán Ad Unit ID có dấu /.') }}').addClass('is-visible');
                    return false;
                }
                if (!adUnitRegex.test(raw)) {
                    $input.addClass('is-invalid');
                    $err.text('{{ __('Sai định dạng. Chuẩn: ca-app-pub-xxxxxxxxxxxxxxxx/xxxxxxxxxx') }}').addClass('is-visible');
                    return false;
                }
                $input.removeClass('is-invalid');
                $err.text('').removeClass('is-visible');
                return true;
            }

            function refreshAdUnitsCountBadge() {
                const $inputs = $('.js-adunit-input');
                if (!$inputs.length) return;
                const totalPerPlatform = $inputs.filter('[data-platform="android"]').length;
                let androidCount = 0;
                let iosCount = 0;
                $inputs.each(function () {
                    const val = ($(this).val() || '').trim();
                    if (val !== '' && adUnitRegex.test(val)) {
                        if ($(this).data('platform') === 'android') androidCount++;
                        if ($(this).data('platform') === 'ios') iosCount++;
                    }
                });
                $('#afAdUnitsCountBadge').text(
                    'Android: ' + androidCount + '/' + totalPerPlatform + ' · iOS: ' + iosCount + '/' + totalPerPlatform
                );
            }

            $('#afAdUnitsToggleBtn').on('click', function () {
                const $btn = $(this);
                const expanded = $btn.attr('aria-expanded') === 'true';
                $btn.attr('aria-expanded', expanded ? 'false' : 'true');
                $('#afAdUnitsBody').stop(true, true).slideToggle(180);
            });

            $('.js-adunit-input').on('input blur', function () {
                validateAdUnitInput($(this));
            });

            $('#afAdUnitsForm').on('submit', function (e) {
                e.preventDefault();
                const $form = $(this);
                let allValid = true;
                const adUnits = {};

                $form.find('.js-adunit-input').each(function () {
                    const $input = $(this);
                    const trimmed = ($input.val() || '').trim();
                    $input.val(trimmed);
                    if (!validateAdUnitInput($input)) {
                        allValid = false;
                    }
                    const code = $input.data('code');
                    const platform = $input.data('platform');
                    if (!adUnits[code]) adUnits[code] = {};
                    adUnits[code][platform] = trimmed;
                });

                if (!allValid) {
                    toast('{{ __('Vui lòng kiểm tra lại định dạng mã Ad Unit ID bị báo đỏ') }}', false);
                    return;
                }

                const $btn = $('#afSaveAdUnitsBtn');
                const $label = $btn.find('.js-btn-label');
                const origLabel = $label.text();
                $btn.prop('disabled', true);
                $label.text('{{ __('Đang lưu...') }}');

                $.ajax({
                    url: $form.data('url'),
                    type: 'POST',
                    data: {_method: 'PUT', _token: csrf, ad_units: adUnits},
                    headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                })
                    .done(function (res) {
                        refreshAdUnitsCountBadge();
                        toast((res && res.message) || '{{ __('Đã lưu cấu hình mã Ad Unit ID') }}', true);
                    })
                    .fail(function (xhr) {
                        const json = xhr.responseJSON || {};
                        if (json.errors) {
                            Object.keys(json.errors).forEach(function (key) {
                                // key dạng ad_units.admob_banner_home.android
                                const parts = key.split('.');
                                if (parts.length === 3) {
                                    const $input = $('#adunit_' + parts[2] + '_' + parts[1]);
                                    if ($input.length) {
                                        $input.addClass('is-invalid');
                                        $input.siblings('.js-adunit-err')
                                            .text(json.errors[key][0] || '')
                                            .addClass('is-visible');
                                    }
                                }
                            });
                        }
                        toast(json.message || '{{ __('Lưu cấu hình mã thất bại, vui lòng thử lại') }}', false);
                    })
                    .always(function () {
                        $btn.prop('disabled', false);
                        $label.text(origLabel);
                    });
            });
        });
    </script>
@endpush

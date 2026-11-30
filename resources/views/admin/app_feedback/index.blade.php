@extends('admin.layouts.master')

@push('libs-css')
    @include('admin.common.css.style')
    <style>
        .dt-action-feedback-group {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-wrap: nowrap;
            white-space: nowrap;
        }

        .btn-action-fb {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 8px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none !important;
            line-height: 1.25;
            white-space: nowrap;
        }

        .btn-action-fb.btn-action-detail {
            background: #eef2ff;
            color: #4338ca;
            border-color: #c7d2fe;
        }

        .btn-action-fb.btn-action-detail:hover {
            background: #4338ca;
            color: #ffffff;
            border-color: #4338ca;
        }

        .btn-action-fb.btn-action-vip {
            background: #eef9f9;
            color: #1F7A80;
            border-color: #99d5d9;
        }

        .btn-action-fb.btn-action-vip:hover {
            background: #1F7A80;
            color: #ffffff;
            border-color: #1F7A80;
            box-shadow: 0 4px 12px rgba(31, 122, 128, 0.3);
        }

        .btn-action-fb.btn-action-approve {
            background: #ecfdf5;
            color: #059669;
            border-color: #a7f3d0;
        }

        .btn-action-fb.btn-action-approve:hover {
            background: #059669;
            color: #ffffff;
            border-color: #059669;
        }

        .btn-action-fb.btn-action-reject {
            background: #fff1f2;
            color: #e11d48;
            border-color: #fecdd3;
        }

        .btn-action-fb.btn-action-reject:hover {
            background: #e11d48;
            color: #ffffff;
            border-color: #e11d48;
        }

        /* KPI Cards */
        .fb-kpi-card {
            border-radius: 12px;
            transition: all 0.2s ease;
            cursor: pointer;
            text-decoration: none !important;
            user-select: none;
        }

        .fb-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08) !important;
        }

        .fb-kpi-card.active-tab {
            border: 2px solid #1F7A80 !important;
            background-color: #f4fbfb;
        }

        /* Config Banner */
        .fb-config-banner {
            background: linear-gradient(135deg, #f0fdfa 0%, #ffffff 100%);
            border: 1px solid #bce3e6;
            border-left: 4px solid #1F7A80;
            border-radius: 12px;
        }

        /* Unified Filter Bar */
        .fb-filter-bar {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 16px;
        }

        .fb-filter-label {
            font-size: 11.5px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .fb-filter-control {
            height: 38px;
            font-size: 13px;
            border-radius: 8px;
            border-color: #cbd5e1;
        }

        .fb-filter-control:focus {
            border-color: #1F7A80;
            box-shadow: 0 0 0 3px rgba(31, 122, 128, 0.12);
        }

        /* Gộp gọn thanh công cụ DataTable */
        #AppFeedbackTable_wrapper .dataTables_filter {
            display: none !important;
        }

        #AppFeedbackTable_wrapper .dt-buttons {
            margin-bottom: 10px;
            display: inline-flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        /* 2-Tab Navigation Bar */
        .fb-main-tabs {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffff;
            padding: 6px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            flex-wrap: wrap;
        }

        .fb-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 9px;
            border: 1px solid transparent;
            background: transparent;
            color: #475569;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .fb-tab-btn:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .fb-tab-btn.active {
            background: linear-gradient(135deg, #1F7A80 0%, #166066 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(31, 122, 128, 0.28);
        }

        .fb-tab-btn .fb-tab-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: #e2e8f0;
            color: #334155;
        }

        .fb-tab-btn.active .fb-tab-pill {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        /* Tab 2 Header & Action Buttons */
        .fb-q-panel-header {
            background: linear-gradient(135deg, #ffffff 0%, #f0fdfa 65%, #e6f7f8 100%);
            border-top: 3px solid #1F7A80;
            border-bottom: 1px solid #dceced;
            padding: 20px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .fb-q-header-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #1F7A80 0%, #155A5E 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            box-shadow: 0 6px 14px rgba(31, 122, 128, 0.28);
            flex-shrink: 0;
        }

        .fb-q-stats-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: #ffffff;
            border-bottom: 1px solid #eef2f6;
        }

        .fb-q-stat-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
        }

        .fb-q-stat-pill.is-teal {
            background: #eef9f9;
            border-color: #bce3e6;
            color: #155A5E;
        }

        .fb-q-stat-pill.is-amber {
            background: #fffbeb;
            border-color: #fde68a;
            color: #b45309;
        }

        .fb-q-stat-pill.is-rose {
            background: #fff1f2;
            border-color: #fecdd3;
            color: #be123c;
        }

        .btn-fb-outline-teal {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 15px;
            height: 38px;
            border-radius: 10px;
            border: 1.5px solid #1F7A80;
            background: #ffffff;
            color: #1F7A80;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.18s ease;
            white-space: nowrap;
        }

        .btn-fb-outline-teal:hover {
            background: #eef9f9;
            color: #155A5E;
            border-color: #155A5E;
            transform: translateY(-1px);
        }

        .btn-fb-primary-teal {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 16px;
            height: 38px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #1F7A80 0%, #166066 100%);
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(31, 122, 128, 0.25);
            transition: all 0.18s ease;
            white-space: nowrap;
        }

        .btn-fb-primary-teal:hover {
            background: linear-gradient(135deg, #19686d 0%, #124e53 100%);
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(31, 122, 128, 0.35);
            transform: translateY(-1px);
        }

        /* Survey Question Cards — CSS Grid (Desktop 3-col, Mobile stacked) */
        .fb-q-list-body {
            padding: 20px 24px 24px;
            background: #f4f7f9;
        }

        .fb-q-list-stack {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .fb-q-card {
            display: grid;
            grid-template-columns: 76px minmax(0, 1fr) 216px;
            gap: 20px;
            align-items: center;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #1F7A80;
            border-radius: 14px;
            padding: 18px 20px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }

        .fb-q-card:hover {
            border-color: #99d5d9;
            border-left-color: #1F7A80;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.07);
            transform: translateY(-1px);
        }

        .fb-q-card.is-inactive {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-left: 4px solid #94a3b8;
            opacity: 0.85;
        }

        .fb-q-order-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .fb-q-order-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 64px;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 700;
            background: #eef9f9;
            color: #1F7A80;
            border: 1px solid #bce3e6;
            white-space: nowrap;
        }

        .fb-q-card.is-inactive .fb-q-order-badge {
            background: #e2e8f0;
            color: #64748b;
            border-color: #cbd5e1;
        }

        .fb-q-move-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .fb-q-move-btn {
            width: 28px;
            height: 26px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .fb-q-move-btn:hover:not(:disabled) {
            background: #1F7A80;
            color: #ffffff;
            border-color: #1F7A80;
        }

        .fb-q-move-btn:disabled {
            opacity: 0.35;
            cursor: not-allowed;
        }

        .fb-q-content {
            min-width: 0;
        }

        .fb-q-meta-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .fb-q-title {
            font-size: 15.5px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.45;
            word-break: break-word;
        }

        .fb-q-desc {
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
            line-height: 1.45;
        }

        .fb-q-rating-strip {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
            padding: 7px 12px;
            border-radius: 10px;
            background: #fffbeb;
            border: 1px solid #fde68a;
        }

        .fb-q-stars {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            color: #f59e0b;
            font-size: 16px;
        }

        .fb-q-options-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }

        .fb-q-option-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            font-size: 12.5px;
            font-weight: 500;
            line-height: 1.35;
        }

        .fb-q-text-preview {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 10px;
            padding: 9px 13px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            font-size: 12.5px;
            color: #64748b;
        }

        .fb-q-actions-col {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: center;
            gap: 12px;
            padding-left: 20px;
            border-left: 1px solid #eef2f6;
        }

        .fb-q-switch-pill {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 6px 12px !important;
            border-radius: 999px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            margin: 0 !important;
            min-height: auto;
            transition: all 0.18s ease;
            user-select: none;
        }

        .fb-q-switch-pill.is-on {
            background: #eef9f9;
            border-color: #bce3e6;
        }

        .fb-q-switch-pill .form-check-input {
            margin: 0 !important;
            width: 36px;
            height: 19px;
            cursor: pointer;
            float: none !important;
            flex-shrink: 0;
        }

        .fb-q-switch-pill .form-check-input:checked {
            background-color: #1F7A80;
            border-color: #1F7A80;
        }

        .fb-q-btn-row {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .fb-q-btn-row .btn-action-fb {
            padding: 7px 12px;
            font-size: 12.5px;
            border-radius: 9px;
        }

        @media (max-width: 991.98px) {
            .fb-q-card {
                grid-template-columns: 70px minmax(0, 1fr) 186px;
                gap: 14px;
                padding: 15px 16px;
            }
            .fb-q-actions-col {
                padding-left: 14px;
            }
        }

        @media (max-width: 767.98px) {
            .fb-q-panel-header,
            .fb-q-stats-bar,
            .fb-q-list-body {
                padding-left: 14px;
                padding-right: 14px;
            }
            .fb-q-card {
                grid-template-columns: 1fr;
                gap: 12px;
                padding: 14px 16px;
            }
            .fb-q-order-box {
                flex-direction: row;
                justify-content: space-between;
                width: 100%;
            }
            .fb-q-actions-col {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                padding-left: 0;
                padding-top: 12px;
                border-left: none;
                border-top: 1px solid #eef2f6;
            }
        }

        /* Modal Shell & Header / Body / Footer */
        .sq-modal-content {
            border: none !important;
            border-radius: 16px !important;
            overflow: hidden;
            box-shadow: 0 24px 48px rgba(15, 23, 42, 0.22) !important;
        }

        .sq-modal-header {
            background: linear-gradient(135deg, #1F7A80 0%, #155A5E 100%);
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .sq-modal-header-icon {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .sq-modal-subtitle {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.82);
            margin-top: 2px;
        }

        .sq-modal-close-btn {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            border: none;
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
            flex-shrink: 0;
            transition: all 0.16s ease;
        }

        .sq-modal-close-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.04);
        }

        .sq-modal-body {
            padding: 22px 24px !important;
            background: #ffffff;
        }

        .sq-modal-footer {
            padding: 14px 24px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-fb-cancel {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 40px;
            padding: 0 18px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.16s ease;
        }

        .btn-fb-cancel:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .sq-form-section {
            margin-bottom: 18px;
        }

        .sq-field-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }

        .sq-optional-tag {
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #64748b;
        }

        .sq-char-badge {
            font-size: 11.5px;
            font-weight: 600;
            padding: 2px 9px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
        }

        .sq-input {
            height: 42px;
            font-size: 13.5px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            padding: 8px 14px;
            color: #0f172a;
            background: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .sq-input:focus {
            border-color: #1F7A80;
            box-shadow: 0 0 0 3px rgba(31, 122, 128, 0.14);
        }

        .sq-help-text {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            margin-top: 7px;
            font-size: 12px;
            color: #64748b;
            line-height: 1.45;
        }

        .sq-help-text i {
            font-size: 15px;
            color: #1F7A80;
            margin-top: 1px;
            flex-shrink: 0;
        }

        /* 4 Type Selector Cards */
        .sq-type-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .sq-type-card {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 14px 10px;
            border-radius: 13px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.18s ease;
            text-align: center;
        }

        .sq-type-card:hover {
            border-color: #99d5d9;
            background: #f8fdfd;
            transform: translateY(-1px);
        }

        .sq-type-card.active {
            border-color: #1F7A80;
            background: #eef9f9;
            box-shadow: 0 0 0 3px rgba(31, 122, 128, 0.14);
        }

        .sq-type-check {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            background: #1F7A80;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            opacity: 0;
            transform: scale(0.7);
            transition: all 0.16s ease;
        }

        .sq-type-card.active .sq-type-check {
            opacity: 1;
            transform: scale(1);
        }

        .sq-type-icon {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 2px;
        }

        .sq-type-icon.is-amber, .sq-mini-icon.is-amber {
            background: #fef3c7;
            color: #d97706;
        }

        .sq-type-icon.is-teal, .sq-mini-icon.is-teal {
            background: #d8f3f4;
            color: #1F7A80;
        }

        .sq-type-icon.is-indigo, .sq-mini-icon.is-indigo {
            background: #e0e7ff;
            color: #4f46e5;
        }

        .sq-type-icon.is-blue, .sq-mini-icon.is-blue {
            background: #dbeafe;
            color: #2563eb;
        }

        .sq-mini-icon.is-rose {
            background: #ffe4e6;
            color: #e11d48;
        }

        .sq-mini-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .sq-type-name {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
        }

        .sq-type-sub {
            font-size: 11.5px;
            color: #64748b;
            line-height: 1.25;
        }

        /* Config Panel (Choice Options / Text Config) */
        .sq-config-panel {
            background: #f8fafc;
            border: 1px solid #dceced;
            border-radius: 13px;
            padding: 16px;
            margin-bottom: 18px;
        }

        .sq-config-panel-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .sq-options-stack {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .sq-option-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sq-option-index {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: #eef9f9;
            border: 1px solid #bce3e6;
            color: #1F7A80;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .sq-option-input {
            flex: 1 1 auto;
            min-width: 0;
            height: 40px !important;
        }

        .sq-option-actions {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }

        .sq-opt-btn {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .sq-opt-btn:hover {
            background: #1F7A80;
            border-color: #1F7A80;
            color: #ffffff;
        }

        .sq-opt-btn.is-danger {
            border-color: #fecdd3;
            background: #fff1f2;
            color: #e11d48;
        }

        .sq-opt-btn.is-danger:hover {
            background: #e11d48;
            border-color: #e11d48;
            color: #ffffff;
        }

        .sq-rating-callout {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 13px;
            padding: 14px 16px;
            margin-bottom: 18px;
        }

        /* Bottom 2 Switch Cards (No Bootstrap form-switch left indent bug!) */
        .sq-switch-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .sq-switch-card {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 12px;
            padding: 13px 15px !important;
            margin: 0 !important;
            min-height: auto;
            border-radius: 13px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.16s ease;
            user-select: none;
        }

        .sq-switch-card:hover {
            border-color: #99d5d9;
            background: #f8fdfd;
        }

        .sq-switch-card-left {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .sq-switch-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
        }

        .sq-switch-desc {
            font-size: 11.5px;
            color: #64748b;
            line-height: 1.35;
            margin-top: 2px;
        }

        .sq-switch-input {
            margin: 0 !important;
            float: none !important;
            width: 42px !important;
            height: 22px !important;
            flex-shrink: 0;
            cursor: pointer;
        }

        .sq-switch-input:checked {
            background-color: #1F7A80 !important;
            border-color: #1F7A80 !important;
        }

        @media (max-width: 767.98px) {
            .sq-type-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .sq-switch-grid {
                grid-template-columns: 1fr;
            }
            .sq-modal-body {
                padding: 16px !important;
            }
            .sq-modal-header,
            .sq-modal-footer {
                padding-left: 16px;
                padding-right: 16px;
            }
        }

        .sq-preview-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }

        .fb-detail-qa-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
        }
    </style>
@endpush

@section('content')
    <div class="page-body">
        <div class="container-fluid">
            {{-- Khối Cấu hình Gói VIP thưởng & Link Cửa hàng (Từ Quản lý phiên bản) --}}
            <div class="card fb-config-banner shadow-2xs mb-3">
                <div class="card-body py-3 px-3.5">
                    <div class="row g-3 align-items-center">
                        {{-- Cột trái: Cấu hình Gói VIP thưởng --}}
                        <div class="col-12 col-xl-7">
                            <label for="rewardPackageSelect" class="form-label fw-bold text-dark fs-13 mb-1.5 d-flex align-items-center">
                                <i class="ti ti-gift text-teal fs-18 me-1.5"></i>
                                <span>{{ __('Cấu hình Gói VIP thưởng (Chọn từ danh sách gói đang hoạt động):') }}</span>
                            </label>
                            <div class="d-flex flex-wrap flex-sm-nowrap gap-2 align-items-center">
                                <select id="rewardPackageSelect" class="form-select fb-filter-control flex-grow-1">
                                    @forelse ($activePackages as $pkg)
                                        <option value="{{ $pkg->id }}"
                                            {{ $selectedRewardPackage && $selectedRewardPackage->id === $pkg->id ? 'selected' : '' }}>
                                            {{ $pkg->name }} — {{ number_format((float) $pkg->price, 0, ',', '.') }}đ ({{ (int) $pkg->days }} ngày)
                                        </option>
                                    @empty
                                        <option value="">{{ __('Chưa có gói dịch vụ nào đang hoạt động') }}</option>
                                    @endforelse
                                </select>
                                <button type="button"
                                        id="btnSaveRewardPackage"
                                        class="btn text-white fw-bold px-3 text-nowrap d-inline-flex align-items-center justify-content-center"
                                        style="background-color: #1F7A80; height: 38px; border-radius: 8px;">
                                    <span class="spinner-border spinner-border-sm me-1.5 d-none" role="status"></span>
                                    <i class="ti ti-device-floppy me-1.5"></i>
                                    <span>{{ __('Lưu gói thưởng') }}</span>
                                </button>
                            </div>
                        </div>

                        {{-- Cột phải: Link cửa hàng từ Quản lý phiên bản --}}
                        <div class="col-12 col-xl-5 border-start-xl ps-xl-4">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1.5">
                                <span class="fw-bold text-dark fs-13 d-inline-flex align-items-center">
                                    <i class="ti ti-versions me-1.5 text-primary fs-16"></i>
                                    <span>{{ __('Link cửa hàng (Lấy từ Quản lý phiên bản):') }}</span>
                                </span>
                                <a href="{{ route(\App\Traits\RouteAdminSystem::APP_VERSION_INDEX) }}"
                                   class="btn btn-sm btn-outline-secondary py-1 px-2.5 fs-12 fw-semibold text-nowrap d-inline-flex align-items-center"
                                   style="border-radius: 7px;">
                                    <i class="ti ti-settings me-1"></i>
                                    <span>{{ __('Quản lý phiên bản') }}</span>
                                </a>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if ($googlePlayUrl)
                                    <a href="{{ $googlePlayUrl }}" target="_blank"
                                       class="badge bg-green-lt text-green text-decoration-none px-2.5 py-1.5 fs-12 d-inline-flex align-items-center">
                                        <i class="ti ti-brand-google-play me-1.5 fs-14"></i>
                                        <span>Google Play</span>
                                        <i class="ti ti-external-link ms-1 fs-11 opacity-75"></i>
                                    </a>
                                @else
                                    <span class="badge bg-secondary-lt text-muted px-2.5 py-1.5 fs-12">Google Play: Chưa cấu hình</span>
                                @endif

                                @if ($appStoreUrl)
                                    <a href="{{ $appStoreUrl }}" target="_blank"
                                       class="badge bg-blue-lt text-blue text-decoration-none px-2.5 py-1.5 fs-12 d-inline-flex align-items-center">
                                        <i class="ti ti-brand-apple me-1.5 fs-14"></i>
                                        <span>Apple App Store</span>
                                        <i class="ti ti-external-link ms-1 fs-11 opacity-75"></i>
                                    </a>
                                @else
                                    <span class="badge bg-secondary-lt text-muted px-2.5 py-1.5 fs-12">Apple App Store: Chưa cấu hình</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Thanh chuyển 2 Tab chính: Danh sách phản hồi | Quản lý câu hỏi Khảo sát --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="fb-main-tabs" role="tablist">
                    <button type="button"
                            id="tabBtnResponses"
                            class="fb-tab-btn active"
                            role="tab"
                            aria-selected="true"
                            onclick="switchMainTab('responses')">
                        <i class="ti ti-messages fs-17"></i>
                        <span>{{ __('Danh sách phản hồi & Cấp VIP') }}</span>
                        <span class="fb-tab-pill">{{ number_format($totalCount) }}</span>
                    </button>
                    <button type="button"
                            id="tabBtnQuestions"
                            class="fb-tab-btn"
                            role="tab"
                            aria-selected="false"
                            onclick="switchMainTab('questions')">
                        <i class="ti ti-list-check fs-17"></i>
                        <span>{{ __('Quản lý câu hỏi Khảo sát') }}</span>
                        <span class="fb-tab-pill" id="tabActiveQuestionBadge">{{ $activeQuestionCount }} {{ __('đang bật') }}</span>
                    </button>
                </div>
            </div>

            {{-- TAB 1: DANH SÁCH PHẢN HỒI & CẤP VIP --}}
            <div id="paneFeedbackList">
            {{-- 5 Thẻ KPI Trạng Thái (Bấm lọc tức thì qua AJAX) --}}
            <div class="row g-3 mb-3" id="kpiStatusCards">
                <div class="col-6 col-md">
                    <div data-status="all"
                         onclick="selectStatusTab('all')"
                         class="card border shadow-2xs fb-kpi-card {{ $currentStatus === 'all' ? 'active-tab' : '' }} p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fs-12 text-uppercase fw-bold">{{ __('Tổng đánh giá') }}</span>
                            <div class="fs-22 fw-extrabold text-dark mt-1">{{ number_format($totalCount) }}</div>
                        </div>
                        <div class="rounded-circle bg-primary-lt p-2 d-flex align-items-center justify-content-center text-primary" style="width: 42px; height: 42px;">
                            <i class="ti ti-message-star fs-22"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md">
                    <div data-status="pending"
                         onclick="selectStatusTab('pending')"
                         class="card border shadow-2xs fb-kpi-card {{ $currentStatus === 'pending' ? 'active-tab' : '' }} p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span class="text-warning fs-12 text-uppercase fw-bold">{{ __('Chờ duyệt') }}</span>
                            <div class="fs-22 fw-extrabold text-warning mt-1">{{ number_format($pendingCount) }}</div>
                        </div>
                        <div class="rounded-circle bg-warning-lt p-2 d-flex align-items-center justify-content-center text-warning" style="width: 42px; height: 42px;">
                            <i class="ti ti-clock-hour-4 fs-22"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md">
                    <div data-status="approved"
                         onclick="selectStatusTab('approved')"
                         class="card border shadow-2xs fb-kpi-card {{ $currentStatus === 'approved' ? 'active-tab' : '' }} p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span class="text-info fs-12 text-uppercase fw-bold">{{ __('Đã duyệt') }}</span>
                            <div class="fs-22 fw-extrabold text-info mt-1">{{ number_format($approvedCount) }}</div>
                        </div>
                        <div class="rounded-circle bg-info-lt p-2 d-flex align-items-center justify-content-center text-info" style="width: 42px; height: 42px;">
                            <i class="ti ti-circle-check fs-22"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md">
                    <div data-status="vip_granted"
                         onclick="selectStatusTab('vip_granted')"
                         class="card border shadow-2xs fb-kpi-card {{ $currentStatus === 'vip_granted' ? 'active-tab' : '' }} p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span class="text-success fs-12 text-uppercase fw-bold">{{ __('Đã cấp VIP') }}</span>
                            <div class="fs-22 fw-extrabold text-success mt-1">{{ number_format($vipGrantedCount) }}</div>
                        </div>
                        <div class="rounded-circle bg-success-lt p-2 d-flex align-items-center justify-content-center text-success" style="width: 42px; height: 42px;">
                            <i class="ti ti-crown fs-22"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md">
                    <div data-status="rejected"
                         onclick="selectStatusTab('rejected')"
                         class="card border shadow-2xs fb-kpi-card {{ $currentStatus === 'rejected' ? 'active-tab' : '' }} p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span class="text-danger fs-12 text-uppercase fw-bold">{{ __('Từ chối') }}</span>
                            <div class="fs-22 fw-extrabold text-danger mt-1">{{ number_format($rejectedCount) }}</div>
                        </div>
                        <div class="rounded-circle bg-danger-lt p-2 d-flex align-items-center justify-content-center text-danger" style="width: 42px; height: 42px;">
                            <i class="ti ti-circle-x fs-22"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bảng danh sách Đánh giá Chăm Con 360 --}}
            <div class="card custom-shadow border-0 overflow-hidden">
                <x-admin.page-header
                    icon="message-star"
                    :title="__('Form Đánh Giá Chăm Con 360 – Chia sẻ trải nghiệm, Nhận ưu đãi VIP')"
                    :subtitle="__('Kiểm tra phản hồi người dùng theo thể lệ chương trình góp ý, duyệt và cấp gói VIP cho đúng User ID (hệ thống tự động lưu lịch sử chống cấp trùng).')"
                />

                {{-- Thanh Bộ Lọc Tập Trung (Unified Filter Bar) --}}
                <div class="fb-filter-bar">
                    <div class="row g-2.5 align-items-end">
                        {{-- 1. Tìm kiếm nhanh User ID / Email --}}
                        <div class="col-12 col-md-3">
                            <label for="filterKeyword" class="fb-filter-label">
                                <i class="ti ti-search text-teal"></i>
                                <span>{{ __('Tìm người dùng / Nội dung') }}</span>
                            </label>
                            <input type="text"
                                   id="filterKeyword"
                                   class="form-control fb-filter-control"
                                   placeholder="{{ __('Nhập User ID, Email, Họ tên...') }}">
                        </div>

                        {{-- 2. Lọc Trạng thái --}}
                        <div class="col-6 col-md-2">
                            <label for="filterStatus" class="fb-filter-label">
                                <i class="ti ti-filter text-teal"></i>
                                <span>{{ __('Trạng thái') }}</span>
                            </label>
                            <select id="filterStatus" class="form-select fb-filter-control">
                                <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>{{ __('Tất cả trạng thái') }}</option>
                                @foreach (\App\Enums\Feedback\AppFeedbackStatus::asSelectArray() as $val => $label)
                                    <option value="{{ $val }}" {{ $currentStatus === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- 3. Lọc Câu 1: Mức độ hài lòng (1-5 sao) --}}
                        <div class="col-6 col-md-2">
                            <label for="filterRating" class="fb-filter-label">
                                <i class="ti ti-star text-warning"></i>
                                <span>{{ __('Câu 1: Số sao') }}</span>
                            </label>
                            <select id="filterRating" class="form-select fb-filter-control">
                                <option value="all">{{ __('Tất cả (1–5 sao)') }}</option>
                                <option value="5">5 sao (★★★★★)</option>
                                <option value="4">4 sao (★★★★)</option>
                                <option value="3">3 sao (★★★)</option>
                                <option value="2">2 sao (★★)</option>
                                <option value="1">1 sao (★)</option>
                            </select>
                        </div>

                        {{-- 4. Lọc Câu 2: Tính năng hài lòng nhất / Loại góp ý --}}
                        <div class="col-12 col-md-3">
                            <label for="filterFeature" class="fb-filter-label">
                                <i class="ti ti-sparkles text-primary"></i>
                                <span>{{ __('Phân loại / Tính năng') }}</span>
                            </label>
                            <select id="filterFeature" class="form-select fb-filter-control">
                                <option value="all">{{ __('Tất cả phản hồi') }}</option>
                                <option value="{{ \App\Models\AppFeedback::TYPE_QUICK_FEEDBACK }}">
                                    ⚠ {{ __('Góp ý chưa hài lòng (Popup 2 nhánh)') }}
                                </option>
                                @foreach ($featureFilterOptions as $featureOption)
                                    <option value="{{ $featureOption }}">{{ $featureOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- 5. Nút Đặt lại bộ lọc --}}
                        <div class="col-12 col-md-2">
                            <button type="button"
                                    id="btnResetFilter"
                                    class="btn btn-outline-secondary w-100 fw-semibold d-inline-flex align-items-center justify-content-center"
                                    style="height: 38px; border-radius: 8px; font-size: 13px;">
                                <i class="ti ti-refresh me-1.5"></i>
                                <span>{{ __('Đặt lại lọc') }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body p-3">
                    <div class="table-responsive position-relative">
                        <x-admin.partials.toggle-column-datatable/>
                        {{ $dataTable->table(['class' => 'table table-bordered table-striped table-hover align-middle mb-0'], false) }}
                    </div>
                </div>
            </div>
            </div> {{-- /#paneFeedbackList --}}

            {{-- TAB 2: QUẢN LÝ CÂU HỎI KHẢO SÁT ĐỘNG --}}
            <div id="paneSurveyQuestions" class="d-none">
                <div class="card custom-shadow border-0 overflow-hidden">
                    <div class="fb-q-panel-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fb-q-header-icon">
                                <i class="ti ti-clipboard-list"></i>
                            </span>
                            <div>
                                <h3 class="fw-bold text-dark mb-1" style="font-size: 17px; letter-spacing: -0.01em;">
                                    {{ __('Bộ câu hỏi Khảo sát nhận quà trên App') }}
                                </h3>
                                <p class="text-muted mb-0" style="font-size: 13px;">
                                    {{ __('Thêm, sửa, xóa, bật/tắt hoặc đổi thứ tự câu hỏi — đồng bộ trực tiếp lên ứng dụng Chăm Con 360.') }}
                                </p>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button"
                                    class="btn-fb-outline-teal"
                                    onclick="openSurveyPreviewModal()">
                                <i class="ti ti-device-mobile" style="font-size: 17px;"></i>
                                <span>{{ __('Xem trước trên App') }}</span>
                            </button>
                            <button type="button"
                                    class="btn-fb-primary-teal"
                                    onclick="openCreateQuestionModal()">
                                <i class="ti ti-plus" style="font-size: 17px;"></i>
                                <span>{{ __('Thêm câu hỏi mới') }}</span>
                            </button>
                        </div>
                    </div>

                    {{-- Thanh tóm tắt trạng thái bộ câu hỏi --}}
                    <div class="fb-q-stats-bar" id="sqStatsBar">
                        <span class="fb-q-stat-pill" id="sqStatTotal">
                            <i class="ti ti-list-numbers text-secondary"></i>
                            <span>{{ __('Tổng:') }} <strong>{{ count($surveyQuestions) }}</strong> {{ __('câu hỏi') }}</span>
                        </span>
                        <span class="fb-q-stat-pill is-teal" id="sqStatActive">
                            <i class="ti ti-eye"></i>
                            <span>{{ __('Đang bật trên App:') }} <strong>{{ $activeQuestionCount }}</strong></span>
                        </span>
                        <span class="fb-q-stat-pill is-amber" id="sqStatHidden">
                            <i class="ti ti-eye-off"></i>
                            <span>{{ __('Tạm ẩn:') }} <strong>{{ count($surveyQuestions) - $activeQuestionCount }}</strong></span>
                        </span>
                        <span class="fb-q-stat-pill is-rose" id="sqStatRequired">
                            <i class="ti ti-asterisk"></i>
                            <span>{{ __('Bắt buộc:') }} <strong>{{ count(array_filter($surveyQuestions, static fn ($q) => !empty($q['is_required']))) }}</strong></span>
                        </span>
                    </div>

                    <div class="fb-q-list-body">
                        {{-- Cảnh báo nếu không có câu hỏi nào đang bật --}}
                        <div id="sqZeroActiveWarning" class="alert alert-warning d-flex align-items-center gap-2 rounded-3 mb-3 {{ $activeQuestionCount > 0 ? 'd-none' : '' }}">
                            <i class="ti ti-alert-triangle fs-20 text-warning flex-shrink-0"></i>
                            <div style="font-size: 13px;">
                                <strong>{{ __('Chú ý:') }}</strong>
                                {{ __('Hiện không có câu hỏi nào đang bật hiển thị. Người dùng trên App sẽ thấy thông báo tạm đóng bài khảo sát cho đến khi bạn bật ít nhất 1 câu hỏi.') }}
                            </div>
                        </div>

                        {{-- Danh sách câu hỏi --}}
                        <div id="surveyQuestionList" class="fb-q-list-stack"></div>
                    </div>
                </div>
            </div> {{-- /#paneSurveyQuestions --}}
        </div>
    </div>

    {{-- Modal Duyệt & Cấp Gói VIP --}}
    <div class="modal fade" id="modalGrantVip" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header text-white py-3 px-3.5" style="background-color: #1F7A80;">
                    <h5 class="modal-title d-flex align-items-center mb-0 fw-bold fs-16">
                        <i class="ti ti-crown fs-2 me-2"></i>
                        {{ __('Duyệt & Cấp Gói VIP Cho Người Dùng') }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <input type="hidden" id="grantFeedbackId">
                <div class="modal-body p-3.5">
                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <span class="text-muted fs-12">{{ __('User ID (Chăm Con 360)') }}</span>
                            <span class="badge bg-teal-lt text-teal fw-bold font-monospace fs-13" id="grantUserIdText">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <span class="text-muted fs-12">{{ __('Tài khoản / Email') }}</span>
                            <span class="fw-bold text-dark fs-13" id="grantUserEmailText">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fs-12">{{ __('Đánh giá') }}</span>
                            <span class="fw-bold text-warning fs-13" id="grantRatingText">-</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="grantPackageSelect" class="form-label fw-bold fs-13 text-dark">
                            {{ __('Chọn gói VIP cấp thưởng (Danh sách gói đang hoạt động)') }} <span class="text-danger">*</span>
                        </label>
                        <select id="grantPackageSelect" class="form-select fs-13">
                            @foreach ($activePackages as $pkg)
                                <option value="{{ $pkg->id }}"
                                    {{ $selectedRewardPackage && $selectedRewardPackage->id === $pkg->id ? 'selected' : '' }}>
                                    {{ $pkg->name }} — {{ number_format((float) $pkg->price, 0, ',', '.') }}đ ({{ (int) $pkg->days }} ngày)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="alert alert-info py-2.5 px-3 fs-12 border-info-subtle d-flex align-items-center gap-2 rounded-2 mb-0">
                        <i class="ti ti-shield-check fs-3 text-info flex-shrink-0"></i>
                        <div>
                            {{ __('Hệ thống sẽ kích hoạt gói VIP cho đúng User ID trên, lưu lịch sử để chống cấp trùng và gửi thông báo kết quả đến ứng dụng của người dùng.') }}
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2.5 px-3.5 bg-light border-top d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">{{ __('Hủy') }}</button>
                    <button type="button" class="btn text-white fw-bold px-3 d-flex align-items-center" style="background-color: #1F7A80;" id="btnConfirmGrantVip">
                        <span class="spinner-border spinner-border-sm me-1.5 d-none" role="status"></span>
                        <i class="ti ti-crown me-1"></i>{{ __('Xác nhận Cấp VIP') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    @include('admin.app_feedback.partials.questions_manager')
@endsection

@push('libs-js')
    <script src="{{ asset('/public/vendor/datatables/buttons.server-side.js') }}"></script>
@endpush

@push('custom-js')
    {{ $dataTable->scripts() }}

    @include('admin.scripts.datatable-toggle-columns', [
        'id_table' => $dataTable->getTableAttribute('id'),
    ])

    <script>
        let _grantVipSubmitting = false;
        let _keywordTimer = null;

        function _getModalInstance(id) {
            var el = document.getElementById(id);
            if (!el || typeof bootstrap === 'undefined' || !bootstrap.Modal) return null;
            return bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
        }

        function _notifySuccess(message) {
            if (typeof msgSuccess === 'function') {
                msgSuccess(message);
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'success', title: 'Thành công', text: message, timer: 2000, showConfirmButton: false });
            } else {
                alert(message);
            }
        }

        function _notifyError(message) {
            if (typeof msgError === 'function') {
                msgError(message);
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Lỗi', text: message });
            } else {
                alert(message);
            }
        }

        function _reloadFeedbackTable() {
            if (window.LaravelDataTables && window.LaravelDataTables['AppFeedbackTable']) {
                window.LaravelDataTables['AppFeedbackTable'].ajax.reload(null, false);
            } else {
                location.reload();
            }
        }

        function _syncKpiActiveCard(statusVal) {
            document.querySelectorAll('#kpiStatusCards .fb-kpi-card').forEach(function (card) {
                if (card.getAttribute('data-status') === statusVal) {
                    card.classList.add('active-tab');
                } else {
                    card.classList.remove('active-tab');
                }
            });
        }

        // Bấm chọn thẻ KPI phía trên -> đồng bộ xuống dropdown Trạng thái và lọc ngay
        window.selectStatusTab = function (statusVal) {
            var statusSelect = document.getElementById('filterStatus');
            if (statusSelect) {
                statusSelect.value = statusVal;
            }
            _syncKpiActiveCard(statusVal);
            _reloadFeedbackTable();
        };

        // Mở modal Cấp VIP
        window.openGrantVipModal = function (target) {
            var $el = $(target);
            var feedbackId = $el.data('id');
            var userId = $el.data('userid');
            var fullname = $el.data('fullname');
            var email = $el.data('email');
            var rating = $el.data('rating');
            var answersCount = $el.data('answers-count') || 0;

            document.getElementById('grantFeedbackId').value = feedbackId;
            document.getElementById('grantUserIdText').textContent = '#' + userId;
            document.getElementById('grantUserEmailText').textContent = (fullname ? fullname + ' (' + email + ')' : email);
            document.getElementById('grantRatingText').textContent = (rating && Number(rating) > 0)
                ? (rating + ' / 5 sao')
                : ('Đã hoàn thành ' + answersCount + ' câu khảo sát');

            var topPkgSelect = document.getElementById('rewardPackageSelect');
            var modalPkgSelect = document.getElementById('grantPackageSelect');
            if (topPkgSelect && modalPkgSelect && topPkgSelect.value) {
                modalPkgSelect.value = topPkgSelect.value;
            }

            _grantVipSubmitting = false;
            var modal = _getModalInstance('modalGrantVip');
            if (modal) modal.show();
        };

        // Cập nhật trạng thái Đã duyệt / Từ chối
        window.updateFeedbackStatus = function (feedbackId, status, userId) {
            var label = status === 'approved' ? 'Đã duyệt' : 'Từ chối';
            var targetLabel = (userId && Number(userId) > 0)
                ? ('User ID #' + userId)
                : 'Khách (Chưa đăng nhập)';
            if (!confirm('Xác nhận chuyển trạng thái phản hồi của ' + targetLabel + ' sang "' + label + '"?')) {
                return;
            }

            fetch(`{{ url('/admin/danh-gia-ung-dung/status') }}/${feedbackId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="X-TOKEN"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({ status: status })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 200 || data.success) {
                    _notifySuccess(data.message);
                    _reloadFeedbackTable();
                } else {
                    _notifyError(data.message || 'Có lỗi xảy ra.');
                }
            })
            .catch(() => _notifyError('Lỗi kết nối máy chủ.'));
        };

        document.addEventListener('DOMContentLoaded', function () {
            // Gắn tham số từ Thanh Bộ Lọc Tập Trung vào mọi request AJAX của DataTable
            $('#AppFeedbackTable').on('preXhr.dt', function (e, settings, data) {
                data.feedback_status = document.getElementById('filterStatus')?.value || 'all';
                data.filter_rating = document.getElementById('filterRating')?.value || 'all';
                data.filter_feature = document.getElementById('filterFeature')?.value || 'all';
                data.filter_keyword = document.getElementById('filterKeyword')?.value || '';
            });

            // Sự kiện thay đổi trên các ô lọc
            var filterStatus = document.getElementById('filterStatus');
            if (filterStatus) {
                filterStatus.addEventListener('change', function () {
                    _syncKpiActiveCard(this.value);
                    _reloadFeedbackTable();
                });
            }

            var filterRating = document.getElementById('filterRating');
            if (filterRating) {
                filterRating.addEventListener('change', function () {
                    _reloadFeedbackTable();
                });
            }

            var filterFeature = document.getElementById('filterFeature');
            if (filterFeature) {
                filterFeature.addEventListener('change', function () {
                    _reloadFeedbackTable();
                });
            }

            var filterKeyword = document.getElementById('filterKeyword');
            if (filterKeyword) {
                filterKeyword.addEventListener('input', function () {
                    clearTimeout(_keywordTimer);
                    _keywordTimer = setTimeout(function () {
                        _reloadFeedbackTable();
                    }, 350);
                });
            }

            // Nút Đặt lại bộ lọc
            var btnResetFilter = document.getElementById('btnResetFilter');
            if (btnResetFilter) {
                btnResetFilter.addEventListener('click', function () {
                    if (filterKeyword) filterKeyword.value = '';
                    if (filterStatus) filterStatus.value = 'all';
                    if (filterRating) filterRating.value = 'all';
                    if (filterFeature) filterFeature.value = 'all';
                    _syncKpiActiveCard('all');
                    _reloadFeedbackTable();
                });
            }

            // Lưu cấu hình gói VIP thưởng mặc định trên CMS
            var btnSavePkg = document.getElementById('btnSaveRewardPackage');
            if (btnSavePkg) {
                btnSavePkg.addEventListener('click', function () {
                    var pkgId = document.getElementById('rewardPackageSelect').value;
                    if (!pkgId) {
                        _notifyError('Vui lòng chọn một gói đang hoạt động.');
                        return;
                    }
                    var spinner = btnSavePkg.querySelector('.spinner-border');
                    btnSavePkg.disabled = true;
                    if (spinner) spinner.classList.remove('d-none');

                    fetch(`{{ route('admin.app_feedback.update_reward_package') }}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="X-TOKEN"]')?.getAttribute('content') || '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ package_id: pkgId })
                    })
                    .then(res => res.json())
                    .then(data => {
                        btnSavePkg.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        if (data.status === 200 || data.success) {
                            _notifySuccess(data.message);
                        } else {
                            _notifyError(data.message || 'Không thể lưu cấu hình gói.');
                        }
                    })
                    .catch(() => {
                        btnSavePkg.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        _notifyError('Lỗi kết nối máy chủ.');
                    });
                });
            }

            // Xác nhận Duyệt & Cấp VIP trong Modal
            var btnConfirmVip = document.getElementById('btnConfirmGrantVip');
            if (btnConfirmVip) {
                btnConfirmVip.addEventListener('click', function () {
                    if (_grantVipSubmitting) return;
                    var feedbackId = document.getElementById('grantFeedbackId').value;
                    var pkgId = document.getElementById('grantPackageSelect').value;
                    if (!pkgId) {
                        _notifyError('Vui lòng chọn gói VIP cần cấp.');
                        return;
                    }

                    _grantVipSubmitting = true;
                    var spinner = btnConfirmVip.querySelector('.spinner-border');
                    btnConfirmVip.disabled = true;
                    if (spinner) spinner.classList.remove('d-none');

                    fetch(`{{ url('/admin/danh-gia-ung-dung/grant-vip') }}/${feedbackId}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="X-TOKEN"]')?.getAttribute('content') || '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ package_id: pkgId })
                    })
                    .then(res => res.json())
                    .then(data => {
                        _grantVipSubmitting = false;
                        btnConfirmVip.disabled = false;
                        if (spinner) spinner.classList.add('d-none');

                        if (data.status === 200 || data.success) {
                            var modal = _getModalInstance('modalGrantVip');
                            if (modal) modal.hide();
                            _notifySuccess(data.message);
                            _reloadFeedbackTable();
                        } else {
                            _notifyError(data.message || 'Cấp gói VIP thất bại.');
                        }
                    })
                    .catch(() => {
                        _grantVipSubmitting = false;
                        btnConfirmVip.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        _notifyError('Lỗi kết nối máy chủ.');
                    });
                });
            }

            // Khởi tạo trình quản lý câu hỏi khảo sát động
            initSurveyQuestionsManager();
        });

        // =====================================================================
        // QUẢN LÝ TAB, XEM CHI TIẾT Q&A VÀ BỘ CÂU HỎI KHẢO SÁT ĐỘNG
        // =====================================================================
        let _surveyQuestions = @json($surveyQuestions);
        let _sqSubmitting = false;
        let _sqReordering = false;

        const _sqTypeMeta = {
            rating: { label: 'Chấm 1–5 sao', icon: 'ti ti-star', badgeClass: 'bg-warning-lt text-warning' },
            single_choice: { label: 'Chọn 1 đáp án', icon: 'ti ti-circle-dot', badgeClass: 'bg-teal-lt text-teal' },
            multiple_choice: { label: 'Chọn nhiều đáp án', icon: 'ti ti-checkbox', badgeClass: 'bg-indigo-lt text-indigo' },
            text: { label: 'Nhập văn bản tự do', icon: 'ti ti-align-left', badgeClass: 'bg-blue-lt text-blue' }
        };

        function _csrfToken() {
            return document.querySelector('meta[name="X-TOKEN"]')?.getAttribute('content') || '{{ csrf_token() }}';
        }

        function _escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        window.switchMainTab = function (tab) {
            var paneResponses = document.getElementById('paneFeedbackList');
            var paneQuestions = document.getElementById('paneSurveyQuestions');
            var btnResponses = document.getElementById('tabBtnResponses');
            var btnQuestions = document.getElementById('tabBtnQuestions');

            if (tab === 'questions') {
                paneResponses?.classList.add('d-none');
                paneQuestions?.classList.remove('d-none');
                btnResponses?.classList.remove('active');
                btnQuestions?.classList.add('active');
                btnResponses?.setAttribute('aria-selected', 'false');
                btnQuestions?.setAttribute('aria-selected', 'true');
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', '#questions');
                }
            } else {
                paneQuestions?.classList.add('d-none');
                paneResponses?.classList.remove('d-none');
                btnQuestions?.classList.remove('active');
                btnResponses?.classList.add('active');
                btnQuestions?.setAttribute('aria-selected', 'false');
                btnResponses?.setAttribute('aria-selected', 'true');
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', '#responses');
                }
            }
        };

        // Xem chi tiết toàn bộ câu hỏi & câu trả lời của 1 phản hồi
        window.openFeedbackDetailModal = function (feedbackId) {
            var body = document.getElementById('feedbackDetailBody');
            if (body) {
                body.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border text-teal mb-2" role="status"></div><div class="fs-13">Đang tải chi tiết bài khảo sát...</div></div>';
            }

            var modal = _getModalInstance('modalFeedbackDetail');
            if (modal) modal.show();

            fetch(`{{ url('/admin/danh-gia-ung-dung/detail') }}/${feedbackId}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(res => {
                if (!res || (!res.success && res.status !== 200) || !res.data) {
                    if (body) body.innerHTML = '<div class="alert alert-danger mb-0">Không tải được chi tiết bài khảo sát.</div>';
                    return;
                }
                var d = res.data;
                var answers = Array.isArray(d.answers) ? d.answers : [];
                var qaHtml = '';

                if (answers.length === 0) {
                    qaHtml = '<div class="text-center text-muted py-4 fs-13">Chưa có dữ liệu câu trả lời.</div>';
                } else {
                    qaHtml = answers.map(function (item, idx) {
                        var meta = _sqTypeMeta[item.type] || _sqTypeMeta.text;
                        var ansHtml = '';
                        if (item.type === 'rating') {
                            var r = parseInt(item.answer, 10);
                            if (r >= 1 && r <= 5) {
                                var stars = '';
                                for (var s = 1; s <= 5; s++) {
                                    stars += '<i class="ti ti-star-filled fs-16 ' + (s <= r ? 'text-warning' : 'text-muted opacity-25') + '"></i>';
                                }
                                ansHtml = '<div class="d-flex align-items-center gap-2 mt-1.5">' + stars + '<span class="badge bg-warning-lt text-warning fw-bold fs-12">' + r + '/5 sao</span></div>';
                            } else {
                                ansHtml = '<div class="text-muted fst-italic fs-12.5 mt-1">Không trả lời (tùy chọn)</div>';
                            }
                        } else if (item.type === 'multiple_choice' && Array.isArray(item.answer)) {
                            if (item.answer.length === 0) {
                                ansHtml = '<div class="text-muted fst-italic fs-12.5 mt-1">Không chọn (tùy chọn)</div>';
                            } else {
                                ansHtml = '<div class="d-flex flex-wrap gap-1.5 mt-1.5">' + item.answer.map(function (opt) {
                                    return '<span class="badge bg-indigo-lt text-indigo fw-semibold px-2.5 py-1.5 fs-12"><i class="ti ti-check me-1"></i>' + _escHtml(opt) + '</span>';
                                }).join('') + '</div>';
                            }
                        } else if (item.type === 'single_choice') {
                            if (item.answer) {
                                ansHtml = '<div class="mt-1.5"><span class="badge bg-teal-lt text-teal fw-semibold px-2.5 py-1.5 fs-12"><i class="ti ti-circle-check me-1"></i>' + _escHtml(item.answer) + '</span></div>';
                            } else {
                                ansHtml = '<div class="text-muted fst-italic fs-12.5 mt-1">Không chọn (tùy chọn)</div>';
                            }
                        } else {
                            if (item.answer && String(item.answer).trim() !== '') {
                                ansHtml = '<div class="mt-1.5 p-2.5 bg-white border rounded-2 text-dark fs-13" style="white-space: pre-wrap; word-break: break-word;">' + _escHtml(item.answer) + '</div>';
                            } else {
                                ansHtml = '<div class="text-muted fst-italic fs-12.5 mt-1">Không nhập (tùy chọn)</div>';
                            }
                        }

                        return '<div class="fb-detail-qa-card">'
                            + '<div class="d-flex align-items-start justify-content-between gap-2">'
                            + '<div class="fw-bold text-dark fs-13.5">Câu ' + (idx + 1) + '. ' + _escHtml(item.question_title || 'Câu hỏi khảo sát') + '</div>'
                            + '<span class="badge ' + meta.badgeClass + ' fs-11 text-nowrap"><i class="' + meta.icon + ' me-1"></i>' + meta.label + '</span>'
                            + '</div>'
                            + ansHtml
                            + '</div>';
                    }).join('');
                }

                var headerHtml = '<div class="p-3 bg-light rounded-3 border mb-3">'
                    + '<div class="row g-2 fs-13">'
                    + '<div class="col-6"><span class="text-muted fs-12 d-block">Người gửi</span><strong>' + _escHtml(d.fullname) + '</strong>' + (d.user_id ? ' <span class="badge bg-teal-lt text-teal font-monospace ms-1">#' + _escHtml(d.user_id) + '</span>' : '') + '</div>'
                    + '<div class="col-6"><span class="text-muted fs-12 d-block">Email</span><strong>' + _escHtml(d.email) + '</strong></div>'
                    + '<div class="col-6"><span class="text-muted fs-12 d-block">Trạng thái</span><span class="badge bg-primary-lt text-primary fw-bold">' + _escHtml(d.status_label) + '</span>' + (d.granted_package_name ? ' <span class="text-success fs-12 fw-semibold ms-1">(' + _escHtml(d.granted_package_name) + ')</span>' : '') + '</div>'
                    + '<div class="col-6"><span class="text-muted fs-12 d-block">Thời gian gửi</span><strong>' + _escHtml(d.created_at) + '</strong></div>'
                    + '</div></div>';

                if (body) {
                    body.innerHTML = headerHtml + '<div class="d-flex flex-column gap-2.5">' + qaHtml + '</div>';
                }
            })
            .catch(function () {
                if (body) body.innerHTML = '<div class="alert alert-danger mb-0">Lỗi kết nối máy chủ khi tải chi tiết.</div>';
            });
        };

        function initSurveyQuestionsManager() {
            var titleInput = document.getElementById('sqTitle');
            if (titleInput) {
                titleInput.addEventListener('input', function () {
                    var counter = document.getElementById('sqTitleCounter');
                    if (counter) counter.textContent = (this.value.length) + '/500';
                });
            }

            var btnSave = document.getElementById('btnSaveSurveyQuestion');
            if (btnSave) {
                btnSave.addEventListener('click', saveSurveyQuestion);
            }

            renderSurveyQuestions();

            if (window.location.hash === '#questions') {
                switchMainTab('questions');
            }
        }

        function updateQuestionCounters() {
            var total = _surveyQuestions.length;
            var activeCount = _surveyQuestions.filter(function (q) { return !!q.is_active; }).length;
            var hiddenCount = total - activeCount;
            var requiredCount = _surveyQuestions.filter(function (q) { return !!q.is_required; }).length;

            var tabBadge = document.getElementById('tabActiveQuestionBadge');
            if (tabBadge) tabBadge.textContent = activeCount + ' đang bật';

            var statTotal = document.getElementById('sqStatTotal');
            if (statTotal) statTotal.innerHTML = '<i class="ti ti-list-numbers text-secondary"></i><span>Tổng: <strong>' + total + '</strong> câu hỏi</span>';

            var statActive = document.getElementById('sqStatActive');
            if (statActive) statActive.innerHTML = '<i class="ti ti-eye"></i><span>Đang bật trên App: <strong>' + activeCount + '</strong></span>';

            var statHidden = document.getElementById('sqStatHidden');
            if (statHidden) statHidden.innerHTML = '<i class="ti ti-eye-off"></i><span>Tạm ẩn: <strong>' + hiddenCount + '</strong></span>';

            var statRequired = document.getElementById('sqStatRequired');
            if (statRequired) statRequired.innerHTML = '<i class="ti ti-asterisk"></i><span>Bắt buộc: <strong>' + requiredCount + '</strong></span>';

            var zeroWarn = document.getElementById('sqZeroActiveWarning');
            if (zeroWarn) {
                if (activeCount === 0) zeroWarn.classList.remove('d-none');
                else zeroWarn.classList.add('d-none');
            }
        }

        function renderSurveyQuestions() {
            updateQuestionCounters();
            var container = document.getElementById('surveyQuestionList');
            if (!container) return;

            if (!_surveyQuestions || _surveyQuestions.length === 0) {
                container.innerHTML = '<div class="text-center py-5 bg-white rounded-3 border">'
                    + '<div class="rounded-circle bg-teal-lt text-teal d-inline-flex align-items-center justify-content-center mb-3" style="width: 58px; height: 58px;"><i class="ti ti-clipboard-off" style="font-size: 28px;"></i></div>'
                    + '<h4 class="fw-bold text-dark mb-1">Chưa có câu hỏi khảo sát nào</h4>'
                    + '<p class="text-muted mb-3" style="font-size: 13.5px;">Hãy thêm câu hỏi đầu tiên để hiển thị trên màn hình Khảo sát nhận quà.</p>'
                    + '<button type="button" class="btn-fb-primary-teal" onclick="openCreateQuestionModal()"><i class="ti ti-plus"></i><span>Thêm câu hỏi đầu tiên</span></button>'
                    + '</div>';
                return;
            }

            var activeSeq = 0;
            var html = _surveyQuestions.map(function (q, index) {
                var meta = _sqTypeMeta[q.type] || _sqTypeMeta.text;
                var isFirst = index === 0;
                var isLast = index === _surveyQuestions.length - 1;
                if (q.is_active) activeSeq++;

                var orderLabel = q.is_active ? ('Câu ' + activeSeq) : 'Tạm ẩn';

                // Preview nội dung phụ theo loại câu hỏi
                var extraPreview = '';
                if (q.type === 'rating') {
                    extraPreview = '<div class="fb-q-rating-strip">'
                        + '<span class="fb-q-stars">'
                        + '<i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i>'
                        + '</span>'
                        + '<span style="font-size: 12.5px; font-weight: 600; color: #92400e;">Thang đánh giá 1 – 5 sao</span>'
                        + '<span style="font-size: 11.5px; color: #b45309;">• Tự gợi ý đánh giá Store khi ≥ 4 sao</span>'
                        + '</div>';
                } else if ((q.type === 'single_choice' || q.type === 'multiple_choice') && Array.isArray(q.options)) {
                    var optIcon = q.type === 'single_choice' ? 'ti ti-circle' : 'ti ti-square';
                    extraPreview = '<div class="fb-q-options-wrap">'
                        + q.options.map(function (opt) {
                            return '<span class="fb-q-option-chip"><i class="' + optIcon + ' text-teal" style="font-size: 13px; flex-shrink: 0;"></i><span>' + _escHtml(opt) + '</span></span>';
                        }).join('')
                        + '</div>';
                } else if (q.type === 'text') {
                    var maxLen = q.max_length || 500;
                    var phText = q.placeholder ? ('“' + _escHtml(q.placeholder) + '”') : 'Ô nhập văn bản tự do nhiều dòng...';
                    extraPreview = '<div class="fb-q-text-preview">'
                        + '<span class="fst-italic"><i class="ti ti-pencil me-1 text-muted"></i>' + phText + '</span>'
                        + '<span class="badge bg-blue-lt text-blue fw-semibold" style="font-size: 11.5px; padding: 4px 9px;">Tối đa ' + maxLen + ' ký tự</span>'
                        + '</div>';
                }

                return '<div class="fb-q-card ' + (q.is_active ? '' : 'is-inactive') + '" data-qid="' + q.id + '">'
                    // Cột 1: Số thứ tự + nút đẩy lên/xuống
                    + '<div class="fb-q-order-box">'
                    + '<span class="fb-q-order-badge">' + orderLabel + '</span>'
                    + '<div class="fb-q-move-group">'
                    + '<button type="button" class="fb-q-move-btn" title="Đẩy lên vị trí trước" ' + (isFirst ? 'disabled' : '') + ' onclick="moveSurveyQuestion(' + q.id + ', -1)"><i class="ti ti-arrow-up" style="font-size: 14px;"></i></button>'
                    + '<button type="button" class="fb-q-move-btn" title="Đẩy xuống vị trí sau" ' + (isLast ? 'disabled' : '') + ' onclick="moveSurveyQuestion(' + q.id + ', 1)"><i class="ti ti-arrow-down" style="font-size: 14px;"></i></button>'
                    + '</div>'
                    + '</div>'
                    // Cột 2: Nội dung chính của câu hỏi (full width ở giữa)
                    + '<div class="fb-q-content">'
                    + '<div class="fb-q-meta-row">'
                    + '<span class="badge ' + meta.badgeClass + ' fw-semibold" style="font-size: 11.5px; padding: 5px 9px;"><i class="' + meta.icon + ' me-1"></i>' + meta.label + '</span>'
                    + (q.is_required
                        ? '<span class="badge bg-red-lt text-red fw-semibold" style="font-size: 11.5px; padding: 5px 9px;">Bắt buộc</span>'
                        : '<span class="badge bg-secondary-lt text-muted fw-semibold" style="font-size: 11.5px; padding: 5px 9px;">Không bắt buộc</span>')
                    + (!q.is_active ? '<span class="badge bg-warning-lt text-warning fw-semibold" style="font-size: 11.5px; padding: 5px 9px;"><i class="ti ti-eye-off me-1"></i>Đang ẩn khỏi App</span>' : '')
                    + '</div>'
                    + '<div class="fb-q-title">' + _escHtml(q.title) + '</div>'
                    + (q.description ? '<div class="fb-q-desc">' + _escHtml(q.description) + '</div>' : '')
                    + extraPreview
                    + '</div>'
                    // Cột 3: Công tắc bật/tắt + nút Chỉnh sửa / Xóa
                    + '<div class="fb-q-actions-col">'
                    + '<label class="form-check form-switch fb-q-switch-pill ' + (q.is_active ? 'is-on' : '') + '" title="Bật/tắt hiển thị câu hỏi này trên App">'
                    + '<input class="form-check-input" type="checkbox" ' + (q.is_active ? 'checked' : '') + ' onchange="toggleSurveyQuestion(' + q.id + ', this.checked)">'
                    + '<span style="font-size: 12.5px; font-weight: 700; color: ' + (q.is_active ? '#155A5E' : '#64748b') + ';">' + (q.is_active ? 'Đang bật' : 'Tạm ẩn') + '</span>'
                    + '</label>'
                    + '<div class="fb-q-btn-row">'
                    + '<button type="button" class="btn-action-fb btn-action-vip" onclick="openEditQuestionModal(' + q.id + ')"><i class="ti ti-edit"></i><span>Chỉnh sửa</span></button>'
                    + '<button type="button" class="btn-action-fb btn-action-reject" onclick="deleteSurveyQuestion(' + q.id + ')"><i class="ti ti-trash"></i><span>Xóa</span></button>'
                    + '</div>'
                    + '</div>'
                    + '</div>';
            }).join('');

            container.innerHTML = html;
        }

        window.selectSurveyQuestionType = function (type) {
            document.getElementById('sqType').value = type;
            document.querySelectorAll('#sqTypeGrid .sq-type-card').forEach(function (card) {
                if (card.getAttribute('data-type') === type) card.classList.add('active');
                else card.classList.remove('active');
            });

            var optSec = document.getElementById('sqOptionsSection');
            var txtSec = document.getElementById('sqTextSection');
            var ratSec = document.getElementById('sqRatingSection');

            optSec?.classList.add('d-none');
            txtSec?.classList.add('d-none');
            ratSec?.classList.add('d-none');

            if (type === 'single_choice' || type === 'multiple_choice') {
                optSec?.classList.remove('d-none');
                var list = document.getElementById('sqOptionsList');
                if (list && list.children.length === 0) {
                    addSurveyOptionRow('');
                    addSurveyOptionRow('');
                }
            } else if (type === 'text') {
                txtSec?.classList.remove('d-none');
            } else if (type === 'rating') {
                ratSec?.classList.remove('d-none');
            }
        };

        function _refreshSurveyOptionIndexes() {
            var list = document.getElementById('sqOptionsList');
            if (!list) return;
            list.querySelectorAll('.sq-option-index').forEach(function (badge, idx) {
                badge.textContent = String(idx + 1);
            });
        }

        window.addSurveyOptionRow = function (value) {
            var list = document.getElementById('sqOptionsList');
            if (!list) return;

            var row = document.createElement('div');
            row.className = 'sq-option-row';

            var numBadge = document.createElement('span');
            numBadge.className = 'sq-option-index';
            numBadge.textContent = String(list.children.length + 1);

            var input = document.createElement('input');
            input.type = 'text';
            input.className = 'form-control sq-input sq-option-input';
            input.maxLength = 255;
            input.placeholder = 'Nhập nội dung đáp án...';
            input.value = value || '';
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addSurveyOptionRow('');
                    var inputs = list.querySelectorAll('.sq-option-input');
                    if (inputs.length > 0) inputs[inputs.length - 1].focus();
                }
            });

            var actionGroup = document.createElement('div');
            actionGroup.className = 'sq-option-actions';

            var btnUp = document.createElement('button');
            btnUp.type = 'button';
            btnUp.className = 'sq-opt-btn';
            btnUp.title = 'Đẩy lên';
            btnUp.innerHTML = '<i class="ti ti-arrow-up"></i>';
            btnUp.onclick = function () { moveSurveyOptionRow(row, -1); };

            var btnDown = document.createElement('button');
            btnDown.type = 'button';
            btnDown.className = 'sq-opt-btn';
            btnDown.title = 'Đẩy xuống';
            btnDown.innerHTML = '<i class="ti ti-arrow-down"></i>';
            btnDown.onclick = function () { moveSurveyOptionRow(row, 1); };

            var btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'sq-opt-btn is-danger';
            btnDel.title = 'Xóa đáp án';
            btnDel.innerHTML = '<i class="ti ti-x"></i>';
            btnDel.onclick = function () {
                if (list.children.length <= 2) {
                    _notifyError('Câu hỏi trắc nghiệm cần tối thiểu 2 đáp án.');
                    return;
                }
                row.remove();
                _refreshSurveyOptionIndexes();
            };

            actionGroup.appendChild(btnUp);
            actionGroup.appendChild(btnDown);
            actionGroup.appendChild(btnDel);

            row.appendChild(numBadge);
            row.appendChild(input);
            row.appendChild(actionGroup);
            list.appendChild(row);
        };

        function moveSurveyOptionRow(row, dir) {
            if (!row || !row.parentElement) return;
            if (dir < 0 && row.previousElementSibling) {
                row.parentElement.insertBefore(row, row.previousElementSibling);
            } else if (dir > 0 && row.nextElementSibling) {
                row.parentElement.insertBefore(row.nextElementSibling, row);
            }
            _refreshSurveyOptionIndexes();
        }

        function _showSqError(msg) {
            var box = document.getElementById('sqErrorBox');
            if (!box) return;
            if (!msg) {
                box.classList.add('d-none');
                box.textContent = '';
            } else {
                box.textContent = msg;
                box.classList.remove('d-none');
            }
        }

        window.openCreateQuestionModal = function () {
            _showSqError('');
            document.getElementById('sqId').value = '';
            var iconEl = document.getElementById('surveyQuestionModalIcon');
            if (iconEl) iconEl.innerHTML = '<i class="ti ti-clipboard-plus"></i>';
            document.getElementById('surveyQuestionModalTitle').textContent = 'Thêm câu hỏi khảo sát mới';
            document.getElementById('btnSaveSurveyQuestionText').textContent = 'Thêm câu hỏi';
            document.getElementById('sqTitle').value = '';
            document.getElementById('sqTitleCounter').textContent = '0/500';
            document.getElementById('sqDescription').value = '';
            document.getElementById('sqPlaceholder').value = '';
            document.getElementById('sqMaxLength').value = 500;
            document.getElementById('sqIsRequired').checked = true;
            document.getElementById('sqIsActive').checked = true;
            document.getElementById('sqOptionsList').innerHTML = '';

            selectSurveyQuestionType('single_choice');

            var modal = _getModalInstance('modalSurveyQuestion');
            if (modal) modal.show();
        };

        window.openEditQuestionModal = function (id) {
            var q = _surveyQuestions.find(function (item) { return Number(item.id) === Number(id); });
            if (!q) return;

            _showSqError('');
            document.getElementById('sqId').value = q.id;
            var iconEl = document.getElementById('surveyQuestionModalIcon');
            if (iconEl) iconEl.innerHTML = '<i class="ti ti-edit"></i>';
            document.getElementById('surveyQuestionModalTitle').textContent = 'Chỉnh sửa câu hỏi khảo sát';
            document.getElementById('btnSaveSurveyQuestionText').textContent = 'Lưu thay đổi';
            document.getElementById('sqTitle').value = q.title || '';
            document.getElementById('sqTitleCounter').textContent = (q.title || '').length + '/500';
            document.getElementById('sqDescription').value = q.description || '';
            document.getElementById('sqPlaceholder').value = q.placeholder || '';
            document.getElementById('sqMaxLength').value = q.max_length || 500;
            document.getElementById('sqIsRequired').checked = !!q.is_required;
            document.getElementById('sqIsActive').checked = !!q.is_active;

            var list = document.getElementById('sqOptionsList');
            list.innerHTML = '';
            if (Array.isArray(q.options) && q.options.length > 0) {
                q.options.forEach(function (opt) { addSurveyOptionRow(opt); });
            }

            selectSurveyQuestionType(q.type || 'text');

            var modal = _getModalInstance('modalSurveyQuestion');
            if (modal) modal.show();
        };

        function saveSurveyQuestion() {
            if (_sqSubmitting) return;
            _showSqError('');

            var id = document.getElementById('sqId').value;
            var type = document.getElementById('sqType').value;
            var title = (document.getElementById('sqTitle').value || '').trim();
            var description = (document.getElementById('sqDescription').value || '').trim();
            var placeholder = (document.getElementById('sqPlaceholder').value || '').trim();
            var maxLength = parseInt(document.getElementById('sqMaxLength').value || '500', 10);
            var isRequired = document.getElementById('sqIsRequired').checked;
            var isActive = document.getElementById('sqIsActive').checked;

            if (!title) {
                _showSqError('Vui lòng nhập nội dung câu hỏi.');
                return;
            }

            var options = [];
            if (type === 'single_choice' || type === 'multiple_choice') {
                document.querySelectorAll('#sqOptionsList .sq-option-input').forEach(function (inp) {
                    var v = (inp.value || '').trim();
                    if (v && options.indexOf(v) === -1) {
                        options.push(v);
                    }
                });
                if (options.length < 2) {
                    _showSqError('Câu hỏi trắc nghiệm cần tối thiểu 2 đáp án không trùng lặp.');
                    return;
                }
            }

            var btn = document.getElementById('btnSaveSurveyQuestion');
            var spinner = btn?.querySelector('.spinner-border');
            _sqSubmitting = true;
            if (btn) btn.disabled = true;
            if (spinner) spinner.classList.remove('d-none');

            var url = id
                ? `{{ url('/admin/danh-gia-ung-dung/questions') }}/${id}`
                : `{{ route('admin.app_feedback.questions.store') }}`;
            var method = id ? 'PUT' : 'POST';

            fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': _csrfToken()
                },
                body: JSON.stringify({
                    title: title,
                    description: description || null,
                    type: type,
                    options: (type === 'single_choice' || type === 'multiple_choice') ? options : null,
                    placeholder: type === 'text' ? (placeholder || null) : null,
                    max_length: type === 'text' ? maxLength : null,
                    is_required: isRequired,
                    is_active: isActive
                })
            })
            .then(res => res.json())
            .then(data => {
                _sqSubmitting = false;
                if (btn) btn.disabled = false;
                if (spinner) spinner.classList.add('d-none');

                if (data.status === 200 || data.success) {
                    if (id) {
                        var idx = _surveyQuestions.findIndex(function (item) { return Number(item.id) === Number(id); });
                        if (idx !== -1 && data.data) _surveyQuestions[idx] = data.data;
                    } else if (data.data) {
                        _surveyQuestions.push(data.data);
                    }
                    renderSurveyQuestions();
                    var modal = _getModalInstance('modalSurveyQuestion');
                    if (modal) modal.hide();
                    _notifySuccess(data.message || 'Đã lưu câu hỏi khảo sát!');
                } else {
                    _showSqError(data.message || 'Không thể lưu câu hỏi.');
                }
            })
            .catch(function () {
                _sqSubmitting = false;
                if (btn) btn.disabled = false;
                if (spinner) spinner.classList.add('d-none');
                _showSqError('Lỗi kết nối máy chủ. Vui lòng thử lại.');
            });
        }

        window.toggleSurveyQuestion = function (id, nextActive) {
            fetch(`{{ url('/admin/danh-gia-ung-dung/questions') }}/${id}/toggle`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': _csrfToken()
                },
                body: JSON.stringify({ is_active: !!nextActive })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 200 || data.success) {
                    var idx = _surveyQuestions.findIndex(function (item) { return Number(item.id) === Number(id); });
                    if (idx !== -1 && data.data) _surveyQuestions[idx] = data.data;
                    renderSurveyQuestions();
                    _notifySuccess(data.message);
                } else {
                    renderSurveyQuestions();
                    _notifyError(data.message || 'Không thể đổi trạng thái hiển thị.');
                }
            })
            .catch(function () {
                renderSurveyQuestions();
                _notifyError('Lỗi kết nối máy chủ.');
            });
        };

        window.moveSurveyQuestion = function (id, direction) {
            if (_sqReordering) return;
            var idx = _surveyQuestions.findIndex(function (item) { return Number(item.id) === Number(id); });
            if (idx === -1) return;
            var targetIdx = idx + direction;
            if (targetIdx < 0 || targetIdx >= _surveyQuestions.length) return;

            var tmp = _surveyQuestions[idx];
            _surveyQuestions[idx] = _surveyQuestions[targetIdx];
            _surveyQuestions[targetIdx] = tmp;
            renderSurveyQuestions();

            _sqReordering = true;
            var orderedIds = _surveyQuestions.map(function (q) { return q.id; });

            fetch(`{{ route('admin.app_feedback.questions.reorder') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': _csrfToken()
                },
                body: JSON.stringify({ ids: orderedIds })
            })
            .then(res => res.json())
            .then(data => {
                _sqReordering = false;
                if (data.status === 200 || data.success) {
                    _notifySuccess(data.message || 'Đã lưu thứ tự mới!');
                } else {
                    _notifyError(data.message || 'Không thể lưu thứ tự câu hỏi.');
                }
            })
            .catch(function () {
                _sqReordering = false;
                _notifyError('Lỗi kết nối khi lưu thứ tự.');
            });
        };

        window.deleteSurveyQuestion = function (id) {
            var q = _surveyQuestions.find(function (item) { return Number(item.id) === Number(id); });
            if (!q) return;

            var runDelete = function () {
                fetch(`{{ url('/admin/danh-gia-ung-dung/questions') }}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': _csrfToken()
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 200 || data.success) {
                        _surveyQuestions = _surveyQuestions.filter(function (item) { return Number(item.id) !== Number(id); });
                        renderSurveyQuestions();
                        _notifySuccess(data.message || 'Đã xóa câu hỏi.');
                    } else {
                        _notifyError(data.message || 'Không thể xóa câu hỏi.');
                    }
                })
                .catch(function () { _notifyError('Lỗi kết nối máy chủ.'); });
            };

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Xóa câu hỏi này?',
                    text: 'Câu hỏi "' + q.title + '" sẽ bị xóa khỏi bài khảo sát. Dữ liệu phản hồi người dùng đã nộp trước đó vẫn được bảo toàn nguyên vẹn.',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonText: 'Hủy',
                    confirmButtonText: 'Xác nhận xóa'
                }).then(function (result) {
                    if (result.isConfirmed) runDelete();
                });
            } else if (confirm('Xác nhận xóa câu hỏi "' + q.title + '"? Dữ liệu phản hồi cũ vẫn được giữ nguyên.')) {
                runDelete();
            }
        };

        window.openSurveyPreviewModal = function () {
            var body = document.getElementById('surveyPreviewBody');
            if (!body) return;

            var active = _surveyQuestions.filter(function (q) { return !!q.is_active; });
            if (active.length === 0) {
                body.innerHTML = '<div class="text-center py-5 text-muted fs-13">'
                    + '<i class="ti ti-clipboard-off fs-32 d-block mb-2"></i>'
                    + 'Hiện không có câu hỏi nào đang bật hiển thị trên App.</div>';
            } else {
                var bannerHtml = '<div class="p-3 rounded-3 mb-3 text-white" style="background: linear-gradient(135deg, #1F7A80 0%, #155E63 100%);">'
                    + '<div class="fw-bold fs-14 mb-1"><i class="ti ti-gift me-1"></i>Thể lệ nhận ưu đãi VIP</div>'
                    + '<div class="fs-12 opacity-90">• Hoàn thành <strong>' + active.length + ' câu hỏi</strong> góp ý trải nghiệm thực tế và bấm “Gửi đánh giá”.</div>'
                    + '</div>';

                var cardsHtml = active.map(function (q, idx) {
                    var reqTag = q.is_required
                        ? ' <span class="text-danger">*</span>'
                        : ' <span class="badge bg-secondary-lt text-muted fs-10 ms-1">Không bắt buộc</span>';
                    var inputHtml = '';

                    if (q.type === 'rating') {
                        inputHtml = '<div class="d-flex justify-content-around py-2 text-warning fs-24">'
                            + '<i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i>'
                            + '</div><div class="text-center fs-11.5 text-teal fw-semibold">Rất hài lòng (5/5 sao)</div>';
                    } else if (q.type === 'single_choice' || q.type === 'multiple_choice') {
                        var icon = q.type === 'single_choice' ? 'ti ti-circle' : 'ti ti-square';
                        inputHtml = (q.type === 'multiple_choice' ? '<div class="fs-11 text-muted mb-1.5">Có thể chọn nhiều đáp án</div>' : '')
                            + '<div class="d-flex flex-column gap-1.5 mt-1">'
                            + (q.options || []).map(function (opt) {
                                return '<div class="d-flex align-items-center gap-2 p-2 rounded-2 border bg-light fs-12.5 text-dark">'
                                    + '<i class="' + icon + ' text-teal fs-15"></i><span>' + _escHtml(opt) + '</span></div>';
                            }).join('')
                            + '</div>';
                    } else {
                        var maxLen = q.max_length || 500;
                        inputHtml = '<div class="p-2.5 rounded-2 border bg-light text-muted fs-12 mt-1" style="min-height: 68px;">'
                            + _escHtml(q.placeholder || ('Nhập câu trả lời của bạn (tối đa ' + maxLen + ' ký tự)...'))
                            + '</div><div class="text-end fs-11 text-muted mt-1">0/' + maxLen + '</div>';
                    }

                    return '<div class="sq-preview-card">'
                        + '<div class="fw-bold text-dark fs-13.5 mb-1">Câu ' + (idx + 1) + '. ' + _escHtml(q.title) + reqTag + '</div>'
                        + (q.description ? '<div class="text-muted fs-11.5 mb-2">' + _escHtml(q.description) + '</div>' : '')
                        + inputHtml
                        + '</div>';
                }).join('');

                var btnHtml = '<button type="button" class="btn text-white fw-bold w-100 py-2.5" style="background-color:#1F7A80; border-radius:12px;" disabled><i class="ti ti-send me-1"></i>Gửi đánh giá</button>';

                body.innerHTML = bannerHtml + cardsHtml + btnHtml;
            }

            var modal = _getModalInstance('modalSurveyPreview');
            if (modal) modal.show();
        };
    </script>
@endpush

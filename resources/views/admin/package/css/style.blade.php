<style>
    /* Package Form Section Cards (UI/UX Pro Max — Clean Partitioned Bento) */
    .pkg-section-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04), 0 1px 2px rgba(15, 23, 42, 0.03);
        margin-bottom: 1.25rem;
        overflow: hidden;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .pkg-section-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
    }

    .pkg-section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1rem 1.35rem;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f7f8 100%);
        border-bottom: 1px solid #e2e8f0;
    }

    .pkg-section-title-wrap {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        min-width: 0;
    }

    .pkg-section-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .pkg-section-icon--teal {
        background: linear-gradient(135deg, #e0f4f5 0%, #c6eaec 100%);
        color: #135d62;
    }

    .pkg-section-icon--blue {
        background: linear-gradient(135deg, #dbeafe 0%, #c7d2fe 100%);
        color: #1d4ed8;
    }

    .pkg-section-icon--amber {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #b45309;
    }

    .pkg-section-icon--emerald {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #047857;
    }

    .pkg-section-title {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        line-height: 1.3;
    }

    .pkg-section-subtitle {
        font-size: 0.8rem;
        color: #64748b;
        margin: 0.1rem 0 0;
        line-height: 1.3;
    }

    .pkg-section-body {
        padding: 1.25rem 1.35rem;
    }

    .pkg-field-label {
        font-size: 0.86rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 0.4rem;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }

    .pkg-section-body .form-control,
    .pkg-section-body .form-select {
        border-radius: 10px;
        border-color: #cbd5e1;
        padding: 0.55rem 0.85rem;
        font-size: 0.92rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .pkg-section-body .form-control:focus,
    .pkg-section-body .form-select:focus {
        border-color: #1f7a80;
        box-shadow: 0 0 0 3px rgba(31, 122, 128, 0.14);
    }

    /* Compact Store Product ID Notice */
    .pkg-store-notice {
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
        padding: 0.7rem 0.9rem;
        border-radius: 11px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        font-size: 0.82rem;
        line-height: 1.45;
        margin-top: 0.5rem;
    }

    /* Preset Chips */
    .pkg-preset-chip {
        border-radius: 999px !important;
        font-size: 0.78rem !important;
        font-weight: 600 !important;
        padding: 0.25rem 0.72rem !important;
        transition: all 0.15s ease !important;
    }

    .pkg-preset-chip.active {
        background: #1f7a80 !important;
        border-color: #1f7a80 !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(31, 122, 128, 0.28);
    }

    /* Price Live Summary Strip */
    .pkg-price-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));
        gap: 0.75rem;
        padding: 0.95rem 1.05rem;
        border-radius: 12px;
        background: linear-gradient(135deg, #f8fafc 0%, #eff8f8 100%);
        border: 1px solid #d5eaea;
    }

    .pkg-price-metric {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }

    .pkg-price-metric-label {
        font-size: 0.76rem;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .pkg-price-metric-val {
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
    }

    .pkg-price-metric-val--final {
        font-size: 1.25rem;
        color: #0f766e;
    }

    .pkg-price-metric-val--daily {
        font-size: 1rem;
        color: #135d62;
    }

    /* Flash Sale Panel */
    .pkg-sale-panel {
        border-radius: 12px;
        padding: 1rem 1.1rem;
        background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%);
        border: 1px solid #bbf7d0;
    }

    /* Benefit Repeater Row */
    .pkg-benefit-row {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        padding: 0.65rem 0.75rem;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .pkg-benefit-row:focus-within {
        background: #ffffff;
        border-color: #1f7a80;
    }

    .pkg-benefit-badge {
        width: 26px;
        height: 26px;
        border-radius: 999px;
        background: linear-gradient(180deg, #2b9aa0 0%, #166a70 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
        margin-top: 0.35rem;
    }

    .pkg-benefit-row textarea {
        flex: 1;
        resize: vertical;
        min-height: 46px;
        background: #ffffff !important;
    }

    /* Value Message Action Toolbar */
    .pkg-vm-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }

    .pkg-vm-btn {
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.35rem 0.8rem;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .pkg-vm-preview-inline {
        margin-top: 0.75rem;
        padding: 0.7rem 0.95rem;
        border-radius: 12px;
        background: #f1f9f9;
        border: 1px dashed #9bd0d2;
        color: #284f52;
        font-size: 0.86rem;
        line-height: 1.45;
        text-align: center;
    }

    /* Sticky Right Column & Mobile App Live Preview */
    .pkg-sticky-sidebar {
        position: sticky;
        top: 1.25rem;
    }

    .pkg-app-preview-shell {
        background: linear-gradient(180deg, #e7f6f6 0%, #f4fbfb 100%);
        border: 1px solid #cce6e7;
        border-radius: 18px;
        padding: 1.15rem 1rem 1rem;
    }

    .pkg-app-card {
        position: relative;
        background: linear-gradient(180deg, #f0f9f9 0%, #d8ecee 100%);
        border: 1.8px solid #1f7a80;
        border-radius: 18px;
        padding: 0.95rem;
        box-shadow: 0 10px 22px -8px rgba(19, 93, 98, 0.25);
        margin-top: 0.45rem;
    }

    .pkg-app-card--sale {
        border-color: #e53935;
    }

    .pkg-app-badge {
        position: absolute;
        top: -11px;
        right: 12px;
        padding: 0.2rem 0.7rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        color: #ffffff;
        background: linear-gradient(180deg, #ffa43a 0%, #f07a12 100%);
        box-shadow: 0 4px 10px rgba(240, 122, 18, 0.38);
    }

    .pkg-app-badge--sale {
        background: linear-gradient(180deg, #ff5252 0%, #d32f2f 100%);
        box-shadow: 0 4px 10px rgba(211, 47, 47, 0.38);
    }

    .pkg-app-card-top {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .pkg-app-logo {
        width: 48px;
        height: 48px;
        border-radius: 13px;
        background: #ffffff;
        border: 1px solid rgba(31, 122, 128, 0.16);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #1f7a80;
        font-size: 1.35rem;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(19, 93, 98, 0.12);
    }

    .pkg-app-radio {
        width: 20px;
        height: 20px;
        border-radius: 999px;
        border: 2px solid #1f7a80;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .pkg-app-radio::after {
        content: '';
        width: 10px;
        height: 10px;
        border-radius: 999px;
        background: #135d62;
    }

    .pkg-app-daily-banner {
        margin-top: 0.75rem;
        padding: 0.55rem 0.7rem;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid rgba(31, 122, 128, 0.18);
        font-size: 0.78rem;
        font-style: italic;
        line-height: 1.42;
        color: #284f52;
        text-align: center;
    }

    .pkg-app-benefits-card {
        margin-top: 0.85rem;
        background: #ffffff;
        border: 1px solid #d5eaea;
        border-radius: 15px;
        padding: 0.85rem;
    }

    .pkg-app-benefit-item {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        font-size: 0.79rem;
        color: #1e293b;
        line-height: 1.38;
        margin-bottom: 0.45rem;
    }

    .pkg-app-benefit-item:last-child {
        margin-bottom: 0;
    }

    .pkg-app-benefit-dot {
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #1f7a80;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.68rem;
        flex-shrink: 0;
        margin-top: 1px;
    }

    /* Dark Mode Parity (Tabler [data-bs-theme="dark"]) */
    [data-bs-theme="dark"] .pkg-section-card {
        background: #1b2434;
        border-color: #2c3a4f;
    }

    [data-bs-theme="dark"] .pkg-section-header {
        background: linear-gradient(135deg, #212c3f 0%, #1d2c36 100%);
        border-bottom-color: #2c3a4f;
    }

    [data-bs-theme="dark"] .pkg-section-title,
    [data-bs-theme="dark"] .pkg-field-label,
    [data-bs-theme="dark"] .pkg-price-metric-val {
        color: #f1f5f9;
    }

    [data-bs-theme="dark"] .pkg-section-subtitle,
    [data-bs-theme="dark"] .pkg-price-metric-label {
        color: #94a3b8;
    }

    [data-bs-theme="dark"] .pkg-price-strip,
    [data-bs-theme="dark"] .pkg-benefit-row {
        background: #141c29;
        border-color: #2c3a4f;
    }

    [data-bs-theme="dark"] .pkg-benefit-row textarea {
        background: #1b2434 !important;
        color: #f1f5f9 !important;
    }

    [data-bs-theme="dark"] .pkg-store-notice {
        background: rgba(245, 158, 11, 0.12);
        border-color: rgba(245, 158, 11, 0.35);
        color: #fcd34d;
    }

    [data-bs-theme="dark"] .pkg-sale-panel {
        background: rgba(16, 185, 129, 0.1);
        border-color: rgba(16, 185, 129, 0.3);
    }

    [data-bs-theme="dark"] .pkg-vm-preview-inline {
        background: #15252b;
        border-color: #2d5a60;
        color: #d1ecee;
    }

    @media (max-width: 991.98px) {
        .pkg-sticky-sidebar {
            position: static;
        }
    }
</style>

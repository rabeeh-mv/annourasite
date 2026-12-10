<?php
/**
 * Subscription Management View — Section 2
 *
 * Supports segmented views for Personal vs. Institutional subscriptions,
 * expandable student distribution tables, selective student payments,
 * parcel dispatch manifests, and one-click WhatsApp coordinator messaging.
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_manage_subscriptions' );

// Filter parameters
$search_q    = sanitize_text_field( $_GET['search'] ?? '' );
$type_filter = sanitize_text_field( $_GET['type'] ?? '' );
$status_f    = sanitize_text_field( $_GET['status'] ?? '' );
$pay_f       = sanitize_text_field( $_GET['payment_status'] ?? '' );
$active_view = sanitize_text_field( $_GET['view'] ?? 'institutions' ); // default to institutions to showcase new features, or 'all', 'personal'

$all_subscriptions = AM_Subscriptions::get_all( [
    'search'         => $search_q,
    'type'           => $type_filter,
    'status'         => $status_f,
    'payment_status' => $pay_f,
    'limit'          => 150,
] );

// Segment by subscriber type
$institution_subs = [];
$personal_subs    = [];

foreach ( $all_subscriptions as $sub ) {
    if ( $sub->subscriber_type === 'institution' ) {
        $institution_subs[] = $sub;
    } else {
        $personal_subs[] = $sub;
    }
}

// KPI counters
$total_subs_count = count( $all_subscriptions );
$inst_count       = count( $institution_subs );
$pers_count       = count( $personal_subs );
$pending_count    = 0;
$unpaid_balance   = 0;

foreach ( $all_subscriptions as $sub ) {
    if ( $sub->status === 'Pending Review' ) {
        $pending_count++;
    }
    $bal = AM_Subscriptions::get_balance( $sub->id );
    if ( $bal > 0 ) {
        $unpaid_balance += $bal;
    }
}
?>

<style>
/* Scoped styles for Subscriptions & Institutions view */
.am-sub-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.am-sub-kpi-card {
    background: var(--am-surface);
    border: 1px solid var(--am-border);
    border-radius: var(--am-radius-lg);
    padding: 16px 20px;
    box-shadow: var(--am-shadow);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.am-sub-kpi-card__label {
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--am-text-muted);
}
.am-sub-kpi-card__val {
    font-size: 26px;
    font-weight: 700;
    color: var(--am-text);
    margin: 8px 0 2px;
}
.am-sub-kpi-card__sub {
    font-size: 12px;
    color: var(--am-text-muted);
}

/* Tab Switcher Bar */
.am-view-tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 18px;
    border-bottom: 2px solid var(--am-divider);
    padding-bottom: 2px;
}
.am-view-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    background: transparent;
    border: none;
    border-bottom: 3px solid transparent;
    font-size: 14px;
    font-weight: 600;
    color: var(--am-text-muted);
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
    margin-bottom: -3px;
}
.am-view-tab:hover {
    color: var(--am-text);
}
.am-view-tab.is-active {
    color: var(--am-accent);
    border-bottom-color: var(--am-accent);
}
.am-tab-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 12px;
    background: #edf2f7;
    color: #4a5568;
}
.am-view-tab.is-active .am-tab-pill {
    background: var(--am-accent-lt);
    color: var(--am-accent);
}

/* Institutions Accordion & Nested Table */
.am-students-nested-row {
    background-color: #f8fafc;
    border-bottom: 2px solid var(--am-border);
}
.am-students-nested-cell {
    padding: 0 !important;
}
.am-students-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    margin: 14px 20px 20px 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}
.am-students-card__header {
    background: #f1f5f9;
    padding: 12px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    border-bottom: 1px solid #e2e8f0;
}
.am-students-card__title {
    font-size: 14px;
    font-weight: 700;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 8px;
}
.am-students-card__meta {
    font-size: 12px;
    color: #64748b;
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
}
.am-students-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.am-students-table th {
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
    text-align: left;
    padding: 10px 14px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.am-students-table td {
    padding: 10px 14px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    vertical-align: middle;
}
.am-students-table tr:hover {
    background-color: #f8fafc;
}
.am-union-copy-row {
    background-color: #fef7f2;
}
.am-union-copy-row td {
    border-bottom: 1px solid #fed7aa;
}
.am-students-card__footer {
    padding: 12px 18px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

/* Action button variations */
.am-btn--wa {
    background-color: #25d366;
    color: #ffffff !important;
    border: none;
}
.am-btn--wa:hover {
    background-color: #1eb956;
}
.am-btn--print {
    background-color: #475569;
    color: #ffffff !important;
    border: none;
}
.am-btn--print:hover {
    background-color: #334155;
}
.am-btn--pay {
    background-color: #b5622e;
    color: #ffffff !important;
    border: none;
}
.am-btn--pay:hover {
    background-color: #8c4a22;
}

/* Toggle Chevron */
.am-toggle-chevron {
    display: inline-block;
    transition: transform 0.2s ease;
    font-size: 11px;
}
.is-expanded .am-toggle-chevron {
    transform: rotate(180deg);
}

/* Print Manifest Container */
#am-print-manifest-area {
    display: none;
}

@media print {
    body * {
        visibility: hidden !important;
    }
    #am-print-manifest-area, #am-print-manifest-area * {
        visibility: visible !important;
    }
    #am-print-manifest-area {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: #fff;
        padding: 24px;
        box-sizing: border-box;
    }
}
/* ─── Add Subscriber Modal Wizard Styles ─── */
.am-wizard-stepper {
    display: flex;
    align-items: center;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 12px 22px;
    gap: 10px;
}
.am-wizard-step {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    opacity: 0.55;
    transition: all 0.2s ease;
}
.am-wizard-step.is-active {
    opacity: 1;
}
.am-wizard-step.is-completed {
    opacity: 0.95;
}
.am-wizard-step-circle {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #475569;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 700;
    flex-shrink: 0;
    transition: all 0.2s ease;
}
.am-wizard-step.is-active .am-wizard-step-circle {
    background: var(--am-accent);
    color: #fff;
    box-shadow: 0 0 0 3px rgba(181, 98, 46, 0.2);
}
.am-wizard-step.is-completed .am-wizard-step-circle {
    background: var(--am-success);
    color: #fff;
}
.am-wizard-step-meta {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
}
.am-wizard-step-num {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}
.am-wizard-step-title {
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
}
.am-wizard-step-divider {
    flex: 1;
    height: 2px;
    background: #e2e8f0;
    margin: 0 4px;
}
.am-wizard-step.is-completed + .am-wizard-step-divider {
    background: var(--am-success);
}

/* Step 1 Type Selection Cards */
.am-type-picker {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin: 12px 0 20px;
}
.am-type-choice {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    padding: 20px 18px;
    cursor: pointer;
    background: #ffffff;
    display: flex;
    flex-direction: column;
    gap: 10px;
    transition: all 0.2s ease;
    position: relative;
}
.am-type-choice:hover {
    border-color: #f3cfba;
    background: #fdfaf8;
    transform: translateY(-1px);
}
.am-type-choice.is-selected {
    border-color: var(--am-accent);
    background: #fef7f2;
    box-shadow: 0 0 0 3px rgba(181, 98, 46, 0.12);
}
.am-type-choice__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.am-type-choice__icon {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    background: #f1f5f9;
    color: var(--am-accent);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    transition: all 0.2s ease;
}
.am-type-choice.is-selected .am-type-choice__icon {
    background: var(--am-accent);
    color: #fff;
}
.am-type-choice__badge {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 4px;
    background: #f1f5f9;
    color: #475569;
}
.am-type-choice.is-selected .am-type-choice__badge {
    background: #fed7aa;
    color: #9a3412;
}
.am-type-choice__title {
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
}
.am-type-choice__desc {
    font-size: 12px;
    color: #64748b;
    line-height: 1.5;
}

/* Quantity stepper */
.am-qty-picker {
    display: inline-flex;
    align-items: center;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    overflow: hidden;
    background: #fff;
}
.am-qty-btn {
    background: #f8fafc;
    border: none;
    width: 34px;
    height: 34px;
    font-size: 16px;
    font-weight: 700;
    color: #334155;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s ease;
}
.am-qty-btn:hover {
    background: #e2e8f0;
}
.am-qty-val {
    width: 48px;
    text-align: center;
    border: none;
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    padding: 0;
    outline: none;
}

/* Personal Summary Review Box */
.am-review-summary-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    margin-bottom: 16px;
    font-size: 13px;
}
.am-review-summary-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-top: 8px;
}

/* Plan selector boxes */
.am-plan-cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin: 12px 0;
}
.am-plan-card-item {
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 14px;
    cursor: pointer;
    background: #fff;
    transition: all 0.2s ease;
}
.am-plan-card-item:hover {
    border-color: #cbd5e1;
}
.am-plan-card-item.is-selected {
    border-color: var(--am-accent);
    background: #fef7f2;
    box-shadow: 0 0 0 2px rgba(181, 98, 46, 0.15);
}

/* Student repeater in modal */
.am-student-modal-repeater {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 240px;
    overflow-y: auto;
    padding-right: 4px;
    margin: 10px 0;
}
.am-student-modal-row {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 8px 10px;
    display: grid;
    grid-template-columns: 24px 1.3fr 1fr 1fr 1fr 30px;
    gap: 8px;
    align-items: center;
}
.am-student-modal-row input, .am-student-modal-row select {
    padding: 6px 8px;
    font-size: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    width: 100%;
    box-sizing: border-box;
}
.am-student-remove-btn {
    background: none;
    border: none;
    color: #dc2626;
    font-size: 16px;
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
}
.am-student-remove-btn:hover {
    background: #fee2e2;
}

/* Live Total Bar */
.am-modal-total-bar {
    background: #0f172a;
    color: #fff;
    border-radius: 8px;
    padding: 12px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 14px;
}
.am-form-invalid {
    border-color: #dc2626 !important;
    background-color: #fef2f2 !important;
}
</style>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Subscriptions Management</h1>
        <p class="am-page-desc">Manage institutional bundles, student rosters, personal subscriptions, selective payments, and dispatch packing slips.</p>
    </div>
    <div class="am-page-header__actions">
        <button type="button" class="am-btn am-btn--primary" data-open-modal="add-subscriber-modal">
            + Add Subscriber
        </button>
    </div>
</div>

<!-- KPI Cards -->
<div class="am-sub-kpi-grid">
    <div class="am-sub-kpi-card">
        <div class="am-sub-kpi-card__label">Institutional Bundles</div>
        <div class="am-sub-kpi-card__val" style="color:var(--am-accent);"><?php echo esc_html( $inst_count ); ?></div>
        <div class="am-sub-kpi-card__sub">Colleges, Madrasas &amp; Student Unions</div>
    </div>
    <div class="am-sub-kpi-card">
        <div class="am-sub-kpi-card__label">Personal Subscribers</div>
        <div class="am-sub-kpi-card__val" style="color:var(--am-primary);"><?php echo esc_html( $pers_count ); ?></div>
        <div class="am-sub-kpi-card__sub">Individual Readers &amp; Scholars</div>
    </div>
    <div class="am-sub-kpi-card">
        <div class="am-sub-kpi-card__label">Pending Review</div>
        <div class="am-sub-kpi-card__val" style="color:<?php echo $pending_count > 0 ? 'var(--am-warning)' : 'var(--am-text-muted)'; ?>;">
            <?php echo esc_html( $pending_count ); ?>
        </div>
        <div class="am-sub-kpi-card__sub">Awaiting verification &amp; activation</div>
    </div>
    <div class="am-sub-kpi-card">
        <div class="am-sub-kpi-card__label">Unpaid Balance</div>
        <div class="am-sub-kpi-card__val" style="color:<?php echo $unpaid_balance > 0 ? 'var(--am-danger)' : 'var(--am-success)'; ?>;">
            ₹<?php echo number_format_i18n( $unpaid_balance, 2 ); ?>
        </div>
        <div class="am-sub-kpi-card__sub">Total outstanding fees</div>
    </div>
</div>

<!-- View Switcher Tabs -->
<div class="am-view-tabs" role="tablist">
    <button type="button" class="am-view-tab <?php echo ( $active_view === 'institutions' || $active_view === '' ) ? 'is-active' : ''; ?>" onclick="amSwitchView('institutions')" id="tab-btn-institutions">
        🏢 Institutional Subscriptions
        <span class="am-tab-pill"><?php echo esc_html( $inst_count ); ?></span>
    </button>
    <button type="button" class="am-view-tab <?php echo $active_view === 'personal' ? 'is-active' : ''; ?>" onclick="amSwitchView('personal')" id="tab-btn-personal">
        👤 Personal Subscriptions
        <span class="am-tab-pill"><?php echo esc_html( $pers_count ); ?></span>
    </button>
    <button type="button" class="am-view-tab <?php echo $active_view === 'all' ? 'is-active' : ''; ?>" onclick="amSwitchView('all')" id="tab-btn-all">
        📑 All Subscriptions
        <span class="am-tab-pill"><?php echo esc_html( $total_subs_count ); ?></span>
    </button>
</div>

<!-- Main Table Card -->
<div class="am-table-card">
    <div class="am-table-card__header">
        <form method="get" action="<?php echo esc_url( $base_url ); ?>" class="am-table-filter">
            <input type="hidden" name="tab" value="subscriptions">
            <input type="hidden" name="view" id="filter-view-input" value="<?php echo esc_attr( $active_view ); ?>">

            <input type="search" name="search" class="am-input" placeholder="Search institution, student, phone, code…" value="<?php echo esc_attr( $search_q ); ?>" style="width:260px;">

            <select name="status" class="am-select">
                <option value="">All Statuses</option>
                <option value="Pending Review" <?php selected( $status_f, 'Pending Review' ); ?>>Pending Review</option>
                <option value="Active" <?php selected( $status_f, 'Active' ); ?>>Active</option>
                <option value="Rejected" <?php selected( $status_f, 'Rejected' ); ?>>Rejected</option>
                <option value="Expired" <?php selected( $status_f, 'Expired' ); ?>>Expired</option>
                <option value="Cancelled" <?php selected( $status_f, 'Cancelled' ); ?>>Cancelled</option>
            </select>

            <select name="payment_status" class="am-select">
                <option value="">All Payment States</option>
                <option value="Paid" <?php selected( $pay_f, 'Paid' ); ?>>Paid</option>
                <option value="Partially Paid" <?php selected( $pay_f, 'Partially Paid' ); ?>>Partially Paid</option>
                <option value="Unpaid" <?php selected( $pay_f, 'Unpaid' ); ?>>Unpaid</option>
            </select>

            <button type="submit" class="am-btn am-btn--outline am-btn--sm">Filter</button>
            <?php if ( $search_q || $status_f || $pay_f ) : ?>
                <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'subscriptions', 'view' => $active_view ], $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- ========================================== -->
    <!-- VIEW 1: INSTITUTIONAL SUBSCRIPTIONS TABLE -->
    <!-- ========================================== -->
    <div class="am-table-responsive am-view-panel" id="panel-institutions" style="<?php echo ( $active_view === 'institutions' || $active_view === '' ) ? '' : 'display:none;'; ?>">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th style="width:110px;">Ref Code</th>
                    <th>Institution &amp; Coordinator</th>
                    <th>Central Delivery Address</th>
                    <th style="text-align:center;">Copies Breakdown</th>
                    <th>Total Fee</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $institution_subs ) ) : ?>
                    <?php foreach ( $institution_subs as $sub ) :
                        $balance    = AM_Subscriptions::get_balance( $sub->id );
                        $students   = AM_Subscriptions::get_students( $sub );
                        $stud_count = count( $students );
                        $total_copies = $sub->copies_count > 0 ? $sub->copies_count : ( 1 + $stud_count );

                        // Status classes
                        $status_cls = 'neutral';
                        if ( $sub->status === 'Active' ) $status_cls = 'success';
                        elseif ( $sub->status === 'Pending Review' ) $status_cls = 'warning';
                        elseif ( in_array( $sub->status, [ 'Rejected', 'Cancelled' ], true ) ) $status_cls = 'danger';

                        $pay_cls = 'neutral';
                        if ( $sub->payment_status === 'Paid' ) $pay_cls = 'success';
                        elseif ( $sub->payment_status === 'Partially Paid' ) $pay_cls = 'warning';
                        elseif ( $sub->payment_status === 'Unpaid' ) $pay_cls = 'danger';

                        $delivery_addr = ! empty( $sub->delivery_address ) ? $sub->delivery_address : $sub->subscriber_address;
                        $inst_name     = ! empty( $sub->student_identifier ) ? $sub->student_identifier : $sub->name;

                        // Prepare JSON data for JS helpers
                        $json_sub_data = [
                            'id'            => $sub->id,
                            'code'          => $sub->subscriber_code,
                            'name'          => $sub->name,
                            'institution'   => $inst_name,
                            'phone'         => $sub->phone,
                            'email'         => $sub->email,
                            'address'       => $delivery_addr,
                            'copies'        => $total_copies,
                            'amount'        => $sub->agreed_amount,
                            'balance'       => $balance,
                            'status'        => $sub->status,
                            'payment_status'=> $sub->payment_status,
                            'plan_name'     => $sub->plan_name ?: 'Annual',
                            'students'      => $students,
                        ];
                        $encoded_data = esc_attr( wp_json_encode( $json_sub_data ) );
                    ?>
                    <tr id="inst-row-<?php echo esc_attr( $sub->id ); ?>" data-sub-id="<?php echo esc_attr( $sub->id ); ?>">
                        <td>
                            <code><?php echo esc_html( $sub->subscriber_code ); ?></code>
                        </td>
                        <td>
                            <strong style="font-size:14px;color:#0f172a;"><?php echo esc_html( $inst_name ); ?></strong>
                            <?php if ( $inst_name !== $sub->name ) : ?>
                                <br><span style="font-size:12px;color:var(--am-text-muted);">Coord: <?php echo esc_html( $sub->name ); ?></span>
                            <?php endif; ?>
                            <br>
                            <span style="font-size:12px;color:var(--am-text-muted);display:inline-flex;align-items:center;gap:4px;">
                                📞 <?php echo esc_html( $sub->phone ); ?>
                            </span>
                            <?php if ( $sub->email ) : ?>
                                <span style="font-size:11px;color:var(--am-text-muted);">| ✉️ <?php echo esc_html( $sub->email ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="max-width:240px;line-height:1.4;">
                            <span style="font-size:12px;color:#334155;">
                                📍 <?php echo nl2br( esc_html( wp_trim_words( $delivery_addr, 18, '…' ) ) ); ?>
                            </span>
                        </td>
                        <td style="text-align:center;">
                            <span class="am-status-badge am-status-badge--neutral" style="font-weight:700;font-size:12px;">
                                <?php echo absint( $total_copies ); ?> Copies
                            </span>
                            <br>
                            <span style="font-size:11px;color:var(--am-text-muted);">
                                (1 Union + <?php echo absint( $stud_count ); ?> Students)
                            </span>
                        </td>
                        <td>
                            <strong>₹<?php echo number_format_i18n( $sub->agreed_amount, 2 ); ?></strong>
                        </td>
                        <td>
                            <?php if ( $balance > 0 ) : ?>
                                <strong style="color:var(--am-danger);font-size:13px;">₹<?php echo number_format_i18n( $balance, 2 ); ?></strong>
                            <?php else : ?>
                                <span style="color:var(--am-success);font-weight:600;">Cleared</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>">
                                <?php echo esc_html( $sub->status ); ?>
                            </span>
                        </td>
                        <td>
                            <span class="am-status-badge am-status-badge--<?php echo $pay_cls; ?>">
                                <?php echo esc_html( $sub->payment_status ); ?>
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex;gap:4px;flex-wrap:wrap;justify-content:flex-end;">
                                <!-- Dropdown Students Toggle -->
                                <button type="button" 
                                        class="am-btn am-btn--outline am-btn--sm" 
                                        onclick="amToggleStudents(<?php echo esc_attr( $sub->id ); ?>, this)"
                                        title="View itemized students list">
                                    Students (<?php echo absint( $stud_count ); ?>) <span class="am-toggle-chevron">▼</span>
                                </button>

                                <!-- Print Manifest -->
                                <button type="button" 
                                        class="am-btn am-btn--print am-btn--sm" 
                                        onclick="amOpenPrintManifest(<?php echo $encoded_data; ?>)"
                                        title="Print parcel dispatch slip &amp; packing manifest">
                                    🖨️ Print
                                </button>

                                <!-- Selective Student Payment -->
                                <?php if ( current_user_can( 'am_verify_payments' ) && $balance > 0 ) : ?>
                                    <button type="button" 
                                            class="am-btn am-btn--pay am-btn--sm" 
                                            onclick="amOpenStudentPaymentModal(<?php echo $encoded_data; ?>)"
                                            title="Pay for selected students">
                                        💳 Pay
                                    </button>
                                <?php endif; ?>

                                <!-- One-Click WhatsApp Message -->
                                <button type="button" 
                                        class="am-btn am-btn--wa am-btn--sm" 
                                        onclick="amSendWhatsAppRoster(<?php echo $encoded_data; ?>)"
                                        title="One-click WhatsApp message to coordinator with all students details">
                                    💬 WhatsApp
                                </button>

                                <!-- Approvals if Pending -->
                                <?php if ( $sub->status === 'Pending Review' ) : ?>
                                    <form method="post" action="" style="display:inline;">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="update_subscription_status">
                                        <input type="hidden" name="sub_id" value="<?php echo esc_attr( $sub->id ); ?>">
                                        <input type="hidden" name="status" value="Active">
                                        <button type="submit" class="am-btn am-btn--success am-btn--sm" title="Approve and activate subscription">✓</button>
                                    </form>
                                    <form method="post" action="" style="display:inline;">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="update_subscription_status">
                                        <input type="hidden" name="sub_id" value="<?php echo esc_attr( $sub->id ); ?>">
                                        <input type="hidden" name="status" value="Rejected">
                                        <button type="submit" class="am-btn am-btn--danger am-btn--sm" title="Reject application">✕</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>

                    <!-- NESTED ACCORDION ROW: Students Detail Table -->
                    <tr id="inst-students-row-<?php echo esc_attr( $sub->id ); ?>" class="am-students-nested-row" style="display:none;">
                        <td colspan="9" class="am-students-nested-cell">
                            <div class="am-students-card">
                                <div class="am-students-card__header">
                                    <div class="am-students-card__title">
                                        <span>📋 Student &amp; Union Distribution Roster</span>
                                        <span class="am-tab-pill"><?php echo absint( $stud_count + 1 ); ?> Total Recipients</span>
                                    </div>
                                    <div class="am-students-card__meta">
                                        <span><strong>Central Delivery:</strong> <?php echo esc_html( $delivery_addr ); ?></span>
                                        <span><strong>Coordinator Phone:</strong> <?php echo esc_html( $sub->phone ); ?></span>
                                    </div>
                                </div>

                                <div class="am-table-responsive">
                                    <table class="am-students-table">
                                        <thead>
                                            <tr>
                                                <th style="width:40px;">#</th>
                                                <th>Student / Recipient Name</th>
                                                <th>Class / Grade</th>
                                                <th>Student ID / Reg No</th>
                                                <th>Contact Phone</th>
                                                <th>Magazine Plan</th>
                                                <th style="text-align:right;">Fee</th>
                                                <th style="text-align:center;width:90px;">Direct Message</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Row 0: Default Union Copy -->
                                            <tr class="am-union-copy-row">
                                                <td style="font-weight:700;color:var(--am-accent);">🏛️</td>
                                                <td>
                                                    <strong>College Union / Institution Library Copy</strong><br>
                                                    <span style="font-size:11px;color:var(--am-accent);">Central Copy for Union Desk / Reading Hall</span>
                                                </td>
                                                <td><em>Central Union Office</em></td>
                                                <td><code>UNION-MAIN</code></td>
                                                <td><?php echo esc_html( $sub->phone ); ?></td>
                                                <td>
                                                    <span class="am-status-badge am-status-badge--neutral">
                                                        <?php echo esc_html( $sub->plan_name ?: 'Annual (12 Issues)' ); ?>
                                                    </span>
                                                </td>
                                                <td style="text-align:right;font-weight:600;">
                                                    ₹1,200.00
                                                </td>
                                                <td style="text-align:center;">
                                                    <span style="font-size:11px;color:var(--am-text-muted);">Coordinator</span>
                                                </td>
                                            </tr>

                                            <!-- Student Rows -->
                                            <?php if ( ! empty( $students ) ) : ?>
                                                <?php foreach ( $students as $idx => $st ) : 
                                                    $st_name  = $st['name'] ?? 'Student #' . ( $idx + 1 );
                                                    $st_class = $st['class_grade'] ?? '—';
                                                    $st_reg   = $st['reg_no'] ?? '—';
                                                    $st_phone = $st['phone'] ?? '—';
                                                    $st_plan  = ! empty( $st['plan'] ) ? ucfirst( $st['plan'] ) : 'Annual';
                                                    $st_price = isset( $st['price'] ) ? floatval( $st['price'] ) : 1200.00;
                                                ?>
                                                <tr>
                                                    <td style="color:var(--am-text-muted);font-weight:600;"><?php echo ( $idx + 1 ); ?></td>
                                                    <td>
                                                        <strong style="color:#0f172a;"><?php echo esc_html( $st_name ); ?></strong>
                                                    </td>
                                                    <td><?php echo esc_html( $st_class ); ?></td>
                                                    <td><code><?php echo esc_html( $st_reg ); ?></code></td>
                                                    <td><?php echo esc_html( $st_phone ); ?></td>
                                                    <td>
                                                        <span class="am-status-badge am-status-badge--neutral"><?php echo esc_html( $st_plan ); ?></span>
                                                    </td>
                                                    <td style="text-align:right;">₹<?php echo number_format_i18n( $st_price, 2 ); ?></td>
                                                    <td style="text-align:center;">
                                                        <?php if ( ! empty( $st['phone'] ) && $st['phone'] !== '—' ) : 
                                                            $st_wa_num = preg_replace( '/[^0-9]/', '', $st['phone'] );
                                                            if ( strlen( $st_wa_num ) === 10 ) $st_wa_num = '91' . $st_wa_num;
                                                            $st_wa_msg = rawurlencode( "مرحباً " . $st_name . "، اشتراكك في مجلة أنوارة عبر مؤسسة " . $inst_name . " مسجل بنجاح برقم: " . $st_reg );
                                                        ?>
                                                            <a href="https://api.whatsapp.com/send?phone=<?php echo esc_attr( $st_wa_num ); ?>&text=<?php echo $st_wa_msg; ?>" 
                                                               target="_blank" 
                                                               class="am-btn am-btn--outline am-btn--sm" 
                                                               style="padding:2px 6px;font-size:11px;"
                                                               title="Message student directly">
                                                                💬 WhatsApp
                                                            </a>
                                                        <?php else : ?>
                                                            <span style="font-size:11px;color:var(--am-text-muted);">—</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php else : ?>
                                                <tr>
                                                    <td colspan="8" style="text-align:center;padding:16px;color:var(--am-text-muted);font-size:12px;">
                                                        No individual student roster enrolled. This institution is registered for <?php echo absint( $total_copies ); ?> bulk copies shipped together.
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="am-students-card__footer">
                                    <div style="font-size:12px;color:#475569;">
                                        <strong>Delivery Protocol:</strong> All copies are packaged into a single parcel dispatched to <em><?php echo esc_html( $inst_name ); ?></em> for internal coordinator distribution.
                                    </div>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                        <button type="button" class="am-btn am-btn--print am-btn--sm" onclick="amOpenPrintManifest(<?php echo $encoded_data; ?>)">
                                            🖨️ Print Dispatch Manifest
                                        </button>
                                        <?php if ( current_user_can( 'am_verify_payments' ) && $balance > 0 ) : ?>
                                            <button type="button" class="am-btn am-btn--pay am-btn--sm" onclick="amOpenStudentPaymentModal(<?php echo $encoded_data; ?>)">
                                                💳 Pay for Selected Students
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="am-btn am-btn--wa am-btn--sm" onclick="amSendWhatsAppRoster(<?php echo $encoded_data; ?>)">
                                            💬 Send WhatsApp Roster to Coordinator
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>

                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="9" style="text-align:center;padding:36px;color:var(--am-text-muted);">
                            No institutional subscriptions match the selected criteria.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ========================================== -->
    <!-- VIEW 2: PERSONAL SUBSCRIPTIONS TABLE       -->
    <!-- ========================================== -->
    <div class="am-table-responsive am-view-panel" id="panel-personal" style="<?php echo $active_view === 'personal' ? '' : 'display:none;'; ?>">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th style="width:110px;">Ref Code</th>
                    <th>Subscriber &amp; Contact</th>
                    <th>Type</th>
                    <th>Plan &amp; Duration</th>
                    <th>Delivery Address</th>
                    <th>Fee</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $personal_subs ) ) : ?>
                    <?php foreach ( $personal_subs as $sub ) :
                        $balance = AM_Subscriptions::get_balance( $sub->id );

                        $status_cls = 'neutral';
                        if ( $sub->status === 'Active' ) $status_cls = 'success';
                        elseif ( $sub->status === 'Pending Review' ) $status_cls = 'warning';
                        elseif ( in_array( $sub->status, [ 'Rejected', 'Cancelled' ], true ) ) $status_cls = 'danger';

                        $pay_cls = 'neutral';
                        if ( $sub->payment_status === 'Paid' ) $pay_cls = 'success';
                        elseif ( $sub->payment_status === 'Partially Paid' ) $pay_cls = 'warning';
                        elseif ( $sub->payment_status === 'Unpaid' ) $pay_cls = 'danger';

                        $delivery_addr = ! empty( $sub->delivery_address ) ? $sub->delivery_address : $sub->subscriber_address;
                    ?>
                    <tr>
                        <td><code><?php echo esc_html( $sub->subscriber_code ); ?></code></td>
                        <td>
                            <strong style="font-size:14px;color:#0f172a;"><?php echo esc_html( $sub->name ); ?></strong><br>
                            <span style="font-size:12px;color:var(--am-text-muted);">📞 <?php echo esc_html( $sub->phone ); ?></span>
                            <?php if ( $sub->email ) : ?>
                                <br><span style="font-size:11px;color:var(--am-text-muted);">✉️ <?php echo esc_html( $sub->email ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="am-status-badge am-status-badge--neutral">
                                <?php echo esc_html( ucfirst( $sub->subscriber_type ) ); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo esc_html( $sub->plan_name ?: 'Annual' ); ?>
                            <?php if ( $sub->duration_months ) : ?>
                                <span style="font-size:11px;color:var(--am-text-muted);">(<?php echo absint( $sub->duration_months ); ?> mos)</span>
                            <?php endif; ?>
                            <?php
                            $alloc_count = AM_Subscriptions::get_allocated_issues_count( $sub->id );
                            $max_issues  = AM_Subscriptions::get_plan_issues_limit( $sub );
                            ?>
                            <div style="font-size:11px;margin-top:3px;color:#64748b;">
                                Editions: <strong><?php echo $alloc_count; ?>/<?php echo $max_issues; ?></strong>
                                <?php if ( $alloc_count >= $max_issues ) : ?>
                                    <span style="color:#059669;font-weight:700;">✓ Completed</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="max-width:240px;line-height:1.4;">
                            <span style="font-size:12px;color:#334155;">
                                📍 <?php echo nl2br( esc_html( wp_trim_words( $delivery_addr, 18, '…' ) ) ); ?>
                            </span>
                        </td>
                        <td>₹<?php echo number_format_i18n( $sub->agreed_amount, 2 ); ?></td>
                        <td>
                            <?php if ( $balance > 0 ) : ?>
                                <strong style="color:var(--am-danger);font-size:13px;">₹<?php echo number_format_i18n( $balance, 2 ); ?></strong>
                            <?php else : ?>
                                <span style="color:var(--am-success);font-weight:600;">Cleared</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>"><?php echo esc_html( $sub->status ); ?></span></td>
                        <td><span class="am-status-badge am-status-badge--<?php echo $pay_cls; ?>"><?php echo esc_html( $sub->payment_status ); ?></span></td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex;gap:4px;flex-wrap:wrap;justify-content:flex-end;">
                                <?php if ( $sub->status === 'Pending Review' ) : ?>
                                    <form method="post" action="" style="display:inline;">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="update_subscription_status">
                                        <input type="hidden" name="sub_id" value="<?php echo esc_attr( $sub->id ); ?>">
                                        <input type="hidden" name="status" value="Active">
                                        <button type="submit" class="am-btn am-btn--success am-btn--sm" title="Approve and activate subscription">✓</button>
                                    </form>
                                    <form method="post" action="" style="display:inline;">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="update_subscription_status">
                                        <input type="hidden" name="sub_id" value="<?php echo esc_attr( $sub->id ); ?>">
                                        <input type="hidden" name="status" value="Rejected">
                                        <button type="submit" class="am-btn am-btn--danger am-btn--sm" title="Reject application">✕</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ( current_user_can( 'am_verify_payments' ) && $balance > 0 ) : ?>
                                    <button type="button" class="am-btn am-btn--outline am-btn--sm" data-open-modal="record-payment-modal" data-sub-id="<?php echo esc_attr( $sub->id ); ?>" title="Record payment">
                                        + Payment
                                    </button>
                                <?php endif; ?>

                                <?php 
                                $pers_phone = preg_replace( '/[^0-9]/', '', $sub->phone );
                                if ( strlen( $pers_phone ) === 10 ) $pers_phone = '91' . $pers_phone;
                                if ( ! empty( $pers_phone ) ) : 
                                    $wa_text = rawurlencode( "مرحباً " . $sub->name . "، تحية طيبة من مجلة أنوارة بخصوص اشتراكك برقم: " . $sub->subscriber_code );
                                ?>
                                    <a href="https://api.whatsapp.com/send?phone=<?php echo esc_attr( $pers_phone ); ?>&text=<?php echo $wa_text; ?>" target="_blank" class="am-btn am-btn--wa am-btn--sm" title="WhatsApp Chat">
                                        💬
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="10" style="text-align:center;padding:36px;color:var(--am-text-muted);">
                            No personal subscriptions match the selected criteria.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ========================================== -->
    <!-- VIEW 3: ALL SUBSCRIPTIONS (COMBINED)       -->
    <!-- ========================================== -->
    <div class="am-table-responsive am-view-panel" id="panel-all" style="<?php echo $active_view === 'all' ? '' : 'display:none;'; ?>">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th>Ref Code</th>
                    <th>Subscriber</th>
                    <th>Type</th>
                    <th>Plan &amp; Copies</th>
                    <th>Fee (INR)</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $all_subscriptions ) ) : ?>
                    <?php foreach ( $all_subscriptions as $sub ) :
                        $balance = AM_Subscriptions::get_balance( $sub->id );
                        $status_cls = 'neutral';
                        if ( $sub->status === 'Active' ) $status_cls = 'success';
                        elseif ( $sub->status === 'Pending Review' ) $status_cls = 'warning';
                        elseif ( in_array( $sub->status, [ 'Rejected', 'Cancelled' ], true ) ) $status_cls = 'danger';

                        $pay_cls = 'neutral';
                        if ( $sub->payment_status === 'Paid' ) $pay_cls = 'success';
                        elseif ( $sub->payment_status === 'Partially Paid' ) $pay_cls = 'warning';
                        elseif ( $sub->payment_status === 'Unpaid' ) $pay_cls = 'danger';
                    ?>
                    <tr>
                        <td><code><?php echo esc_html( $sub->subscriber_code ); ?></code></td>
                        <td>
                            <strong><?php echo esc_html( $sub->name ); ?></strong>
                            <?php if ( ! empty( $sub->student_identifier ) && $sub->subscriber_type === 'institution' ) : ?>
                                <span style="font-size:12px;color:var(--am-accent);"> (<?php echo esc_html( $sub->student_identifier ); ?>)</span>
                            <?php endif; ?><br>
                            <span style="font-size:11px;color:var(--am-text-muted);"><?php echo esc_html( $sub->phone ); ?></span>
                        </td>
                        <td><span class="am-status-badge am-status-badge--neutral"><?php echo esc_html( ucfirst( $sub->subscriber_type ) ); ?></span></td>
                        <td>
                            <?php echo esc_html( $sub->plan_name ?: 'Annual' ); ?>
                            <?php if ( $sub->copies_count > 1 ) : ?>
                                <span style="font-size:11px;color:var(--am-text-muted);">(&times;<?php echo absint( $sub->copies_count ); ?> copies)</span>
                            <?php endif; ?>
                            <?php
                            $st_alloc_count = AM_Subscriptions::get_allocated_issues_count( $sub->id );
                            $st_max_issues  = AM_Subscriptions::get_plan_issues_limit( $sub );
                            ?>
                            <div style="font-size:11px;margin-top:3px;color:#64748b;">
                                Editions: <strong><?php echo $st_alloc_count; ?>/<?php echo $st_max_issues; ?></strong>
                                <?php if ( $st_alloc_count >= $st_max_issues ) : ?>
                                    <span style="color:#059669;font-weight:700;">✓ Completed</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>₹<?php echo number_format_i18n( $sub->agreed_amount, 2 ); ?></td>
                        <td>
                            <?php if ( $balance > 0 ) : ?>
                                <strong style="color:var(--am-danger);">₹<?php echo number_format_i18n( $balance, 2 ); ?></strong>
                            <?php else : ?>
                                <span style="color:var(--am-success);">Cleared</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>"><?php echo esc_html( $sub->status ); ?></span></td>
                        <td><span class="am-status-badge am-status-badge--<?php echo $pay_cls; ?>"><?php echo esc_html( $sub->payment_status ); ?></span></td>
                        <td style="text-align:right;">
                            <?php if ( $sub->subscriber_type === 'institution' ) : ?>
                                <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amSwitchView('institutions'); amToggleStudents(<?php echo esc_attr( $sub->id ); ?>);">
                                    Inspect Institution →
                                </button>
                            <?php elseif ( current_user_can( 'am_verify_payments' ) && $balance > 0 ) : ?>
                                <button type="button" class="am-btn am-btn--outline am-btn--sm" data-open-modal="record-payment-modal" data-sub-id="<?php echo esc_attr( $sub->id ); ?>">
                                    + Payment
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="9" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                            No subscriptions match the selected criteria.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ========================================================== -->
<!-- MODAL: SELECTIVE STUDENT PAYMENT (FOR INSTITUTIONS)        -->
<!-- ========================================================== -->
<div class="am-modal" id="student-payment-modal" role="dialog" aria-modal="true" aria-labelledby="sp-modal-title">
    <div class="am-modal__dialog am-modal__dialog--lg">
        <form method="post" action="" id="sp-payment-form">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="record_payment">
            <input type="hidden" name="subscription_id" id="sp-sub-id" value="">

            <div class="am-modal__header">
                <div>
                    <h3 id="sp-modal-title" style="font-size:16px;font-weight:700;color:#0f172a;">Selective Student Payment</h3>
                    <p style="font-size:12px;color:var(--am-text-muted);margin-top:2px;" id="sp-modal-inst-desc">Select students paying in this transaction.</p>
                </div>
                <button type="button" data-close-modal style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--am-text-muted);">&times;</button>
            </div>

            <div class="am-modal__body">
                <!-- Checklist Container -->
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;margin-bottom:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <span style="font-size:13px;font-weight:700;color:#334155;">1. Select Enrolled Students &amp; Copies to Pay:</span>
                        <div style="display:flex;gap:8px;">
                            <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amSelectAllStudents(true)" style="padding:2px 8px;font-size:11px;">Select All</button>
                            <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amSelectAllStudents(false)" style="padding:2px 8px;font-size:11px;">Clear All</button>
                        </div>
                    </div>

                    <div id="sp-students-checklist" style="display:flex;flex-direction:column;gap:6px;max-height:200px;overflow-y:auto;padding-right:4px;">
                        <!-- Injected by JavaScript -->
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding-top:10px;border-top:1px dashed #cbd5e1;">
                        <span style="font-size:12px;color:#64748b;" id="sp-selected-count">0 items selected</span>
                        <span style="font-size:14px;font-weight:700;color:var(--am-accent);" id="sp-calc-total">Total: ₹0.00</span>
                    </div>
                </div>

                <!-- Payment Details Form -->
                <div class="am-form-section-title" style="margin-top:0;">2. Payment Transaction Details</div>
                <div class="am-form-grid">
                    <div class="am-form-group">
                        <label for="sp-amount">Amount to Record (INR) *</label>
                        <input type="number" step="0.01" id="sp-amount" name="amount" required placeholder="0.00">
                    </div>
                    <div class="am-form-group">
                        <label for="sp-method">Payment Method</label>
                        <select id="sp-method" name="payment_method">
                            <option value="UPI">UPI (Google Pay / PhonePe / Paytm)</option>
                            <option value="Bank Transfer">Bank Transfer (NEFT / IMPS)</option>
                            <option value="Cheque">Cheque</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                    <div class="am-form-group">
                        <label for="sp-ref">Transaction / UTR Reference *</label>
                        <input type="text" id="sp-ref" name="transaction_reference" required placeholder="Bank UTR or UPI ID">
                    </div>
                    <div class="am-form-group">
                        <label for="sp-status">Verification Status</label>
                        <select id="sp-status" name="status">
                            <option value="verified">Verified (Already checked against bank)</option>
                            <option value="pending">Pending (Awaiting statement reconciliation)</option>
                        </select>
                    </div>
                    <div class="am-form-group am-form-grid--full">
                        <label for="sp-notes">Payment Allocation Notes</label>
                        <textarea id="sp-notes" name="notes" rows="2" placeholder="Auto-populated with selected students..."></textarea>
                    </div>
                </div>
            </div>

            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Confirm &amp; Record Student Payment</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================== -->
<!-- MODAL: PRINT DISPATCH MANIFEST PREVIEW                     -->
<!-- ========================================================== -->
<div class="am-modal" id="print-manifest-modal" role="dialog" aria-modal="true" aria-labelledby="pm-modal-title">
    <div class="am-modal__dialog am-modal__dialog--lg">
        <div class="am-modal__header">
            <div>
                <h3 id="pm-modal-title" style="font-size:16px;font-weight:700;">Parcel Packing Slip &amp; Student Manifest</h3>
                <p style="font-size:12px;color:var(--am-text-muted);margin-top:2px;">Printable manifest for central dispatch and internal student distribution.</p>
            </div>
            <button type="button" data-close-modal style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--am-text-muted);">&times;</button>
        </div>

        <div class="am-modal__body" id="pm-preview-container" style="background:#f8fafc;padding:16px;border-radius:8px;">
            <!-- Injected by JavaScript -->
        </div>

        <div class="am-modal__footer">
            <button type="button" class="am-btn am-btn--outline" data-close-modal>Close</button>
            <button type="button" class="am-btn am-btn--print" onclick="window.print()">🖨️ Print Manifest (A4 Slip)</button>
        </div>
    </div>
</div>

<!-- ========================================================== -->
<!-- MODAL: WHATSAPP MESSAGE PREVIEW & COPY                     -->
<!-- ========================================================== -->
<div class="am-modal" id="whatsapp-preview-modal" role="dialog" aria-modal="true" aria-labelledby="wa-modal-title">
    <div class="am-modal__dialog">
        <div class="am-modal__header">
            <div>
                <h3 id="wa-modal-title" style="font-size:16px;font-weight:700;color:#0f172a;">Coordinator WhatsApp Message</h3>
                <p style="font-size:12px;color:var(--am-text-muted);margin-top:2px;">Itemized student roster ready to send to coordinator.</p>
            </div>
            <button type="button" data-close-modal style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--am-text-muted);">&times;</button>
        </div>

        <div class="am-modal__body">
            <div class="am-form-group">
                <label>Coordinator Phone Number</label>
                <input type="text" id="wa-phone-display" readonly style="background:#f8fafc;font-weight:600;">
            </div>
            <div class="am-form-group">
                <label>Message Content</label>
                <textarea id="wa-text-area" rows="10" dir="rtl" style="font-family:inherit;font-size:13px;line-height:1.6;background:#fcfcfc;"></textarea>
            </div>
        </div>

        <div class="am-modal__footer">
            <button type="button" class="am-btn am-btn--outline" onclick="amCopyWhatsAppText()">📋 Copy Text</button>
            <a href="#" id="wa-direct-link" target="_blank" class="am-btn am-btn--wa">💬 Open in WhatsApp</a>
        </div>
    </div>
</div>

<!-- ========================================================== -->
<!-- PRINT AREA: CLEAN A4 PARCEL MANIFEST FOR WINDOW.PRINT()    -->
<!-- ========================================================== -->
<div id="am-print-manifest-area">
    <!-- Populated dynamically right before print -->
</div>

<!-- ========================================================== -->
<!-- MODAL: RECORD PAYMENT (FOR PERSONAL / GENERAL)             -->
<!-- ========================================================== -->
<div class="am-modal" id="record-payment-modal" role="dialog" aria-modal="true" aria-labelledby="pay-modal-title">
    <div class="am-modal__dialog">
        <form method="post" action="">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="record_payment">
            <input type="hidden" name="subscription_id" value="">

            <div class="am-modal__header">
                <h3 id="pay-modal-title" style="font-size:16px;font-weight:700;">Record Payment</h3>
                <button type="button" data-close-modal style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <div class="am-form-group">
                    <label>Amount (INR) *</label>
                    <input type="number" step="0.01" name="amount" required placeholder="e.g. 1200.00">
                </div>
                <div class="am-form-group">
                    <label>Payment Method</label>
                    <select name="payment_method">
                        <option value="UPI">UPI (Google Pay / PhonePe / Paytm)</option>
                        <option value="Bank Transfer">Bank Transfer (NEFT / IMPS)</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
                <div class="am-form-group">
                    <label>Transaction / UTR Reference *</label>
                    <input type="text" name="transaction_reference" required placeholder="Bank UTR or UPI transaction ID">
                </div>
                <div class="am-form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="verified">Verified (Already checked against bank statement)</option>
                        <option value="pending">Pending (Awaiting verification)</option>
                    </select>
                </div>
                <div class="am-form-group">
                    <label>Notes / Receipt info</label>
                    <textarea name="notes" rows="2" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================== -->
<!-- MODAL: ADD NEW SUBSCRIBER (3-STEP WIZARD MODEL)           -->
<!-- ========================================================== -->
<div class="am-modal" id="add-subscriber-modal" role="dialog" aria-modal="true" aria-labelledby="add-sub-title">
    <div class="am-modal__dialog am-modal__dialog--lg">
        <form method="post" action="" id="am-add-subscriber-form" onsubmit="return amPrepareSubscriberSubmit()">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="create_subscriber">

            <!-- Hidden values populated by wizard on submit -->
            <input type="hidden" id="php-sub-type" name="subscriber_type" value="personal">
            <input type="hidden" id="php-sub-name" name="name" value="">
            <input type="hidden" id="php-sub-phone" name="phone" value="">
            <input type="hidden" id="php-sub-email" name="email" value="">
            <input type="hidden" id="php-sub-addr" name="subscriber_address" value="">
            <input type="hidden" id="php-sub-ident" name="student_identifier" value="">
            <input type="hidden" id="php-sub-code" name="subscriber_code" value="">
            <input type="hidden" id="php-sub-plan-id" name="plan_id" value="">
            <input type="hidden" id="php-sub-copies" name="copies_count" value="1">
            <input type="hidden" id="php-sub-fee" name="agreed_amount" value="1200.00">
            <input type="hidden" id="php-sub-students" name="students_json" value="">
            <input type="hidden" id="php-sub-status" name="status" value="Active">
            <input type="hidden" id="php-sub-start" name="start_date" value="<?php echo date('Y-m-d'); ?>">

            <!-- Modal Header -->
            <div class="am-modal__header">
                <div>
                    <h3 id="add-sub-title" style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">+ Add New Subscription</h3>
                    <p style="font-size:12px;color:#64748b;margin:2px 0 0;" id="php-wizard-step-desc">Step 1 of 3: Select Subscriber Type</p>
                </div>
                <button type="button" data-close-modal style="background:none;border:none;font-size:22px;cursor:pointer;color:#64748b;">&times;</button>
            </div>

            <!-- Wizard Stepper -->
            <div class="am-wizard-stepper">
                <div class="am-wizard-step is-active" id="php-wiz-step-ind-1">
                    <div class="am-wizard-step-circle">1</div>
                    <div class="am-wizard-step-meta">
                        <span class="am-wizard-step-num">Step 1</span>
                        <span class="am-wizard-step-title">Subscriber Type</span>
                    </div>
                </div>
                <div class="am-wizard-step-divider"></div>
                <div class="am-wizard-step" id="php-wiz-step-ind-2">
                    <div class="am-wizard-step-circle">2</div>
                    <div class="am-wizard-step-meta">
                        <span class="am-wizard-step-num">Step 2</span>
                        <span class="am-wizard-step-title" id="php-wiz-step-2-label">Your Details</span>
                    </div>
                </div>
                <div class="am-wizard-step-divider"></div>
                <div class="am-wizard-step" id="php-wiz-step-ind-3">
                    <div class="am-wizard-step-circle">3</div>
                    <div class="am-wizard-step-meta">
                        <span class="am-wizard-step-num">Step 3</span>
                        <span class="am-wizard-step-title" id="php-wiz-step-3-label">Plan &amp; Copies</span>
                    </div>
                </div>
            </div>

            <div class="am-modal__body">
                
                <!-- ═══════════════════════════════════════════════════════ -->
                <!-- PAGE 1: SUBSCRIBER TYPE SELECT OPTION                   -->
                <!-- ═══════════════════════════════════════════════════════ -->
                <div id="php-wiz-page-1">
                    <div style="margin-bottom:14px;">
                        <h4 style="font-size:15px;font-weight:700;margin:0 0 4px;color:#0f172a;">Select Subscriber Type</h4>
                        <p style="font-size:13px;color:#64748b;margin:0;">Choose whether this subscription is for an individual reader or an institution / college bundle.</p>
                    </div>

                    <div class="am-type-picker">
                        <!-- Option A: Personal -->
                        <div class="am-type-choice is-selected" id="php-type-personal" onclick="amPhpSelectType('personal')">
                            <div class="am-type-choice__header">
                                <div class="am-type-choice__icon">👤</div>
                                <span class="am-type-choice__badge">Direct Delivery</span>
                            </div>
                            <div>
                                <div class="am-type-choice__title">Personal (فردي)</div>
                                <div class="am-type-choice__desc">Individual scholars, readers, educators, or families receiving copies directly to their doorstep.</div>
                            </div>
                        </div>

                        <!-- Option B: Institution -->
                        <div class="am-type-choice" id="php-type-institution" onclick="amPhpSelectType('institution')">
                            <div class="am-type-choice__header">
                                <div class="am-type-choice__icon">🏢</div>
                                <span class="am-type-choice__badge">Bundle + Students</span>
                            </div>
                            <div>
                                <div class="am-type-choice__title">Institution (مؤسسة)</div>
                                <div class="am-type-choice__desc">Colleges, madrasas, student unions, and campus libraries receiving a single consolidated parcel with student roster tags.</div>
                            </div>
                        </div>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;font-size:12px;color:#64748b;display:flex;align-items:center;gap:10px;">
                        <span style="font-size:18px;">💡</span>
                        <span id="php-wiz-type-hint">Selected: <strong>Personal Subscription</strong> — You will enter reader contact information and select number of copies in the next steps.</span>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════════════ -->
                <!-- PAGE 2: INFORMATION DETAILS                             -->
                <!-- ═══════════════════════════════════════════════════════ -->
                <div id="php-wiz-page-2" style="display:none;">
                    
                    <!-- 2A: IF PERSONAL -->
                    <div id="php-wiz-page-2-personal">
                        <div style="margin-bottom:14px;">
                            <h4 style="font-size:15px;font-weight:700;margin:0 0 4px;color:#0f172a;">Your Details</h4>
                            <p style="font-size:13px;color:#64748b;margin:0;">Please provide the subscriber's personal contact and postal delivery address.</p>
                        </div>
                        <div class="am-form-grid">
                            <div class="am-form-group">
                                <label for="php-wiz-p-name">Full name <span style="color:#dc2626;">*</span></label>
                                <input type="text" id="php-wiz-p-name" placeholder="e.g. Abdullah Mohammed">
                            </div>
                            <div class="am-form-group">
                                <label for="php-wiz-p-phone">Phone number <span style="color:#dc2626;">*</span></label>
                                <input type="text" id="php-wiz-p-phone" placeholder="e.g. +91 98471 23456">
                            </div>
                            <div class="am-form-group am-form-grid--full">
                                <label for="php-wiz-p-email">Email address <span style="color:#64748b;font-weight:400;">(optional)</span></label>
                                <input type="email" id="php-wiz-p-email" placeholder="e.g. subscriber@example.com">
                            </div>
                            <div class="am-form-group am-form-grid--full">
                                <label for="php-wiz-p-address">Address <span style="color:#dc2626;">*</span></label>
                                <textarea id="php-wiz-p-address" rows="3" placeholder="Door / House No, Street, City / Town, PIN Code, District, State"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- 2B: IF INSTITUTION -->
                    <div id="php-wiz-page-2-institution" style="display:none;">
                        <div style="margin-bottom:14px;">
                            <h4 style="font-size:15px;font-weight:700;margin:0 0 4px;color:#0f172a;">Institution Information</h4>
                            <p style="font-size:13px;color:#64748b;margin:0;">Enter the college/institution details, contract number, and central parcel delivery point.</p>
                        </div>
                        <div class="am-form-grid">
                            <div class="am-form-group">
                                <label for="php-wiz-i-name">Institution name <span style="color:#dc2626;">*</span></label>
                                <input type="text" id="php-wiz-i-name" placeholder="e.g. Darul Huda Islamic University">
                            </div>
                            <div class="am-form-group">
                                <label for="php-wiz-i-coord">Coordinator / Contact Person <span style="color:#dc2626;">*</span></label>
                                <input type="text" id="php-wiz-i-coord" placeholder="e.g. Usthad Faisal Rahmani">
                            </div>
                            <div class="am-form-group">
                                <label for="php-wiz-i-contract">Contract number <span style="color:#64748b;font-weight:400;">(or auto-generate)</span></label>
                                <input type="text" id="php-wiz-i-contract" placeholder="e.g. SUB-INST-9850 or leave empty">
                            </div>
                            <div class="am-form-group">
                                <label for="php-wiz-i-phone">Phone number / Contact <span style="color:#dc2626;">*</span></label>
                                <input type="text" id="php-wiz-i-phone" placeholder="e.g. +91 98471 23456">
                            </div>
                            <div class="am-form-group am-form-grid--full">
                                <label for="php-wiz-i-email">Email address <span style="color:#64748b;font-weight:400;">(optional)</span></label>
                                <input type="email" id="php-wiz-i-email" placeholder="e.g. campus.subscriptions@example.edu">
                            </div>
                            <div class="am-form-group am-form-grid--full">
                                <label for="php-wiz-i-address">Address <span style="color:#dc2626;">*</span> <span style="font-weight:400;color:#64748b;">(Central parcel delivery address for campus)</span></label>
                                <textarea id="php-wiz-i-address" rows="3" placeholder="Central Library / Union Desk, Campus Main Building, City, PIN Code, State"></textarea>
                            </div>
                        </div>
                    </div>

                    <div id="php-wiz-validation-msg" style="display:none;background:#fef2f2;border:1px solid #fecaca;color:#dc2626;padding:8px 12px;border-radius:6px;font-size:12px;margin-top:12px;">
                        ⚠️ Please fill in all required fields marked with an asterisk (*).
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════════════ -->
                <!-- PAGE 3: PLAN & COPIES / ADD STUDENT                     -->
                <!-- ═══════════════════════════════════════════════════════ -->
                <div id="php-wiz-page-3" style="display:none;">
                    
                    <!-- 3A: IF PERSONAL (show all details and number of copy) -->
                    <div id="php-wiz-page-3-personal">
                        <div style="margin-bottom:14px;">
                            <h4 style="font-size:15px;font-weight:700;margin:0 0 4px;color:#0f172a;">Subscription Plan &amp; Copies</h4>
                            <p style="font-size:13px;color:#64748b;margin:0;">Review your details and configure the subscription frequency and number of copies.</p>
                        </div>

                        <!-- Summary Review Box -->
                        <div class="am-review-summary-card">
                            <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e2e8f0;padding-bottom:8px;">
                                <strong style="color:#0f172a;font-size:13px;">📋 Verified Subscriber Details</strong>
                                <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amPhpWizardGoTo(2)" style="padding:2px 8px;font-size:11px;">Edit Details</button>
                            </div>
                            <div class="am-review-summary-grid">
                                <div>
                                    <span style="font-size:11px;color:#64748b;display:block;">Full Name:</span>
                                    <strong id="php-wiz-sum-p-name" style="color:#0f172a;">—</strong>
                                </div>
                                <div>
                                    <span style="font-size:11px;color:#64748b;display:block;">Contact:</span>
                                    <span id="php-wiz-sum-p-phone" style="font-weight:600;color:#0f172a;">—</span> <span id="php-wiz-sum-p-email" style="color:#64748b;font-size:12px;"></span>
                                </div>
                                <div style="grid-column:1 / -1;">
                                    <span style="font-size:11px;color:#64748b;display:block;">Delivery Address:</span>
                                    <span id="php-wiz-sum-p-address" style="color:#334155;line-height:1.4;">—</span>
                                </div>
                            </div>
                        </div>

                        <!-- Plan Selection Cards -->
                        <label style="font-size:12px;font-weight:700;color:#475569;display:block;margin-bottom:4px;">Select Plan *</label>
                        <div class="am-plan-cards">
                            <?php 
                            $active_plans = AM_Subscriptions::get_plans();
                            $default_plan_id = ! empty( $active_plans ) ? $active_plans[0]->id : 0;
                            $default_plan_price = ! empty( $active_plans ) ? $active_plans[0]->price : 1200;
                            
                            if ( ! empty( $active_plans ) ) :
                                foreach ( $active_plans as $idx => $p ) :
                            ?>
                                <div class="am-plan-card-item <?php echo $idx === 0 ? 'is-selected' : ''; ?>" id="php-wiz-plan-<?php echo esc_attr($p->id); ?>" onclick="amPhpSelectPersonalPlan(<?php echo esc_attr($p->id); ?>, <?php echo esc_attr($p->price); ?>, '<?php echo esc_js($p->name); ?>')">
                                    <div style="font-size:11px;font-weight:700;color:var(--am-accent);text-transform:uppercase;"><?php echo esc_html($p->name); ?></div>
                                    <div style="font-size:20px;font-weight:800;color:#0f172a;margin:4px 0;">₹<?php echo number_format_i18n($p->price, 0); ?></div>
                                    <div style="font-size:11px;color:#64748b;"><?php echo esc_html($p->issues_included); ?> issues (<?php echo esc_html($p->duration_months); ?> mos)</div>
                                </div>
                            <?php 
                                endforeach;
                            else :
                            ?>
                                <div class="am-plan-card-item is-selected" id="php-wiz-plan-annual" onclick="amPhpSelectPersonalPlan(1, 1200, 'Annual Plan')">
                                    <div style="font-size:11px;font-weight:700;color:var(--am-accent);text-transform:uppercase;">Annual Plan</div>
                                    <div style="font-size:20px;font-weight:800;color:#0f172a;margin:4px 0;">₹1,200</div>
                                    <div style="font-size:11px;color:#64748b;">6 printed issues / year</div>
                                </div>
                                <div class="am-plan-card-item" id="php-wiz-plan-halfyear" onclick="amPhpSelectPersonalPlan(2, 650, 'Half-Year')">
                                    <div style="font-size:11px;font-weight:700;color:#2563eb;text-transform:uppercase;">Half-Year</div>
                                    <div style="font-size:20px;font-weight:800;color:#0f172a;margin:4px 0;">₹650</div>
                                    <div style="font-size:11px;color:#64748b;">3 printed issues / 6 mos</div>
                                </div>
                                <div class="am-plan-card-item" id="php-wiz-plan-monthly" onclick="amPhpSelectPersonalPlan(3, 120, 'Monthly Trial')">
                                    <div style="font-size:11px;font-weight:700;color:#059669;text-transform:uppercase;">Monthly Trial</div>
                                    <div style="font-size:20px;font-weight:800;color:#0f172a;margin:4px 0;">₹120</div>
                                    <div style="font-size:11px;color:#64748b;">Single issue reader trial</div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Number of Copies Picker -->
                        <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;padding:14px;display:flex;align-items:center;justify-content:space-between;margin:12px 0;">
                            <div>
                                <strong style="font-size:13px;display:block;color:#0f172a;">Number of Copies</strong>
                                <span style="font-size:12px;color:#64748b;">Total copies dispatched in every parcel delivery.</span>
                            </div>
                            <div class="am-qty-picker">
                                <button type="button" class="am-qty-btn" onclick="amPhpChangePersonalQty(-1)">−</button>
                                <input type="text" id="php-wiz-p-qty" class="am-qty-val" value="1" readonly>
                                <button type="button" class="am-qty-btn" onclick="amPhpChangePersonalQty(1)">+</button>
                            </div>
                        </div>

                        <!-- Extra Metadata -->
                        <div class="am-form-grid" style="margin-top:12px;">
                            <div class="am-form-group">
                                <label for="php-wiz-p-status">Initial Status</label>
                                <select id="php-wiz-p-status">
                                    <option value="Active" selected>Active</option>
                                    <option value="Pending Review">Pending Review</option>
                                </select>
                            </div>
                            <div class="am-form-group">
                                <label for="php-wiz-p-start">Start Date</label>
                                <input type="date" id="php-wiz-p-start" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>

                        <!-- Live Total Bar -->
                        <div class="am-modal-total-bar">
                            <div>
                                <span style="font-size:11px;color:#94a3b8;display:block;text-transform:uppercase;letter-spacing:0.04em;">Personal Subscription Fee</span>
                                <strong id="php-wiz-p-calc-desc" style="font-size:13px;color:#fff;">1 copy</strong>
                            </div>
                            <div style="text-align:right;">
                                <span style="font-size:11px;color:#94a3b8;display:block;">Total Amount</span>
                                <strong id="php-wiz-p-calc-total" style="font-size:20px;color:#f97316;">₹<?php echo number_format_i18n($default_plan_price, 2); ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- 3B: IF INSTITUTION (add student) -->
                    <div id="php-wiz-page-3-institution" style="display:none;">
                        <div style="margin-bottom:12px;">
                            <h4 style="font-size:15px;font-weight:700;margin:0 0 4px;color:#0f172a;">Campus Bundle &amp; Student Roster</h4>
                            <p style="font-size:13px;color:#64748b;margin:0;">Configure central library copy and add enrolled students to this institutional parcel.</p>
                        </div>

                        <!-- Central Union Copy Row -->
                        <div style="background:#fef7f2;border:1px solid #fed7aa;border-radius:8px;padding:12px 14px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                            <div style="display:flex;align-items:center;gap:10px;">
                                <span style="font-size:22px;">🏛️</span>
                                <div>
                                    <strong style="font-size:13px;color:#9a3412;display:block;">College Union / Main Library Copy</strong>
                                    <span style="font-size:11px;color:#b45309;">Central institutional member copy included with parcel</span>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <label style="font-size:12px;font-weight:600;color:#9a3412;">Plan:</label>
                                <select id="php-wiz-inst-union-plan" onchange="amPhpRecalcInstitutionRoster()" style="padding:4px 8px;font-size:12px;border:1px solid #fed7aa;border-radius:4px;background:#fff;">
                                    <?php if (!empty($active_plans)) : ?>
                                        <?php foreach ($active_plans as $p) : ?>
                                            <option value="<?php echo esc_attr($p->price); ?>" data-plan-id="<?php echo esc_attr($p->id); ?>" <?php echo $p->slug === 'annual' ? 'selected' : ''; ?>>
                                                <?php echo esc_html($p->name); ?> (₹<?php echo number_format_i18n($p->price, 0); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else : ?>
                                        <option value="1200" selected>Annual (₹1,200)</option>
                                        <option value="650">Half-Year (₹650)</option>
                                        <option value="120">Monthly (₹120)</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Student Roster Header -->
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                            <div style="display:flex;align-items:center;gap:8px;">
                                <strong style="font-size:13px;color:#0f172a;">Enrolled Students</strong>
                                <span class="am-tab-pill" id="php-wiz-student-count-badge">0 Students</span>
                            </div>
                            <div style="display:flex;gap:6px;">
                                <button type="button" class="am-btn am-btn--outline am-btn--sm" onclick="amPhpSetAllStudentsPlan(1200)" style="padding:2px 8px;font-size:11px;">
                                    ⚡ Set All Annual
                                </button>
                                <button type="button" class="am-btn am-btn--primary am-btn--sm" onclick="amPhpAddStudentRow()" style="padding:2px 10px;font-size:12px;background:var(--am-accent);">
                                    + Add Student
                                </button>
                            </div>
                        </div>

                        <!-- Table Headers for Student Rows -->
                        <div style="display:grid;grid-template-columns:24px 1.3fr 1fr 1fr 1fr 30px;gap:8px;font-size:11px;font-weight:700;color:#64748b;padding:0 10px 4px;">
                            <span>#</span>
                            <span>Student Name *</span>
                            <span>Class / Grade</span>
                            <span>Reg / Student ID</span>
                            <span>Plan</span>
                            <span></span>
                        </div>

                        <!-- Dynamic Student Repeater List -->
                        <div class="am-student-modal-repeater" id="php-wiz-students-list">
                            <!-- Injected by JavaScript -->
                        </div>

                        <!-- Extra Metadata -->
                        <div class="am-form-grid" style="margin-top:12px;">
                            <div class="am-form-group">
                                <label for="php-wiz-i-status">Initial Status</label>
                                <select id="php-wiz-i-status">
                                    <option value="Active" selected>Active</option>
                                    <option value="Pending Review">Pending Review</option>
                                </select>
                            </div>
                            <div class="am-form-group">
                                <label for="php-wiz-i-start">Start Date</label>
                                <input type="date" id="php-wiz-i-start" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>

                        <!-- Live Total Bar -->
                        <div class="am-modal-total-bar">
                            <div>
                                <span style="font-size:11px;color:#94a3b8;display:block;text-transform:uppercase;letter-spacing:0.04em;">Consolidated Parcel Breakdown</span>
                                <strong id="php-wiz-i-calc-desc" style="font-size:13px;color:#fff;">1 Union + 0 Students = 1 Copy Total</strong>
                            </div>
                            <div style="text-align:right;">
                                <span style="font-size:11px;color:#94a3b8;display:block;">Total Agreed Fee</span>
                                <strong id="php-wiz-i-calc-total" style="font-size:20px;color:#f97316;">₹1,200.00</strong>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            <!-- Modal Footer (Dynamic by Step) -->
            <div class="am-modal__footer" id="php-wiz-footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="button" class="am-btn am-btn--primary" onclick="amPhpWizardNext()">Next: Enter Details →</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================== -->
<!-- JAVASCRIPT LOGIC & HANDLERS                                -->
<!-- ========================================================== -->
<script>
/**
 * Tab switching (Institutions | Personal | All)
 */
function amSwitchView(viewKey) {
    var tabs = ['institutions', 'personal', 'all'];
    tabs.forEach(function(key) {
        var panel = document.getElementById('panel-' + key);
        var btn   = document.getElementById('tab-btn-' + key);
        if (panel && btn) {
            if (key === viewKey) {
                panel.style.display = 'block';
                btn.classList.add('is-active');
            } else {
                panel.style.display = 'none';
                btn.classList.remove('is-active');
            }
        }
    });

    var filterInput = document.getElementById('filter-view-input');
    if (filterInput) filterInput.value = viewKey;

    if (window.history && window.history.replaceState) {
        var url = new URL(window.location.href);
        url.searchParams.set('view', viewKey);
        window.history.replaceState({}, '', url.toString());
    }
}

/**
 * Toggle nested student detail table accordion
 */
function amToggleStudents(subId, btn) {
    var row = document.getElementById('inst-students-row-' + subId);
    if (!row) return;

    var isHidden = (row.style.display === 'none' || row.style.display === '');
    row.style.display = isHidden ? 'table-row' : 'none';

    if (btn) {
        if (isHidden) {
            btn.classList.add('is-expanded');
            var chevron = btn.querySelector('.am-toggle-chevron');
            if (chevron) chevron.textContent = '▲';
        } else {
            btn.classList.remove('is-expanded');
            var chevron = btn.querySelector('.am-toggle-chevron');
            if (chevron) chevron.textContent = '▼';
        }
    }
}

/**
 * Open Selective Student Payment Modal
 */
var currentInstData = null;

function amOpenStudentPaymentModal(instData) {
    currentInstData = instData;
    var modal = document.getElementById('student-payment-modal');
    if (!modal) return;

    document.getElementById('sp-sub-id').value = instData.id;
    document.getElementById('sp-modal-title').textContent = 'Selective Student Payment — ' + instData.institution;
    document.getElementById('sp-modal-inst-desc').textContent = 'Subscriber Ref: ' + instData.code + ' | Coordinator: ' + instData.name;

    var container = document.getElementById('sp-students-checklist');
    container.innerHTML = '';

    // 1. Union Copy item
    var unionDiv = document.createElement('label');
    unionDiv.style.cssText = 'display:flex;align-items:center;justify-content:space-between;background:#fef7f2;padding:8px 12px;border-radius:6px;border:1px solid #fed7aa;cursor:pointer;';
    unionDiv.innerHTML = '<div style="display:flex;align-items:center;gap:10px;">' +
        '<input type="checkbox" class="sp-student-checkbox" checked data-name="Union / Institution Copy" data-price="1200" onchange="amRecalcSelectivePayment()">' +
        '<div><strong>🏛️ Union Office / Library Copy</strong><div style="font-size:11px;color:#9a3412;">Central Institution Allotment</div></div>' +
        '</div><span style="font-weight:700;color:#9a3412;">₹1,200.00</span>';
    container.appendChild(unionDiv);

    // 2. Student items
    if (instData.students && instData.students.length > 0) {
        instData.students.forEach(function(st, idx) {
            var stPrice = parseFloat(st.price) || 1200;
            var stName  = st.name || ('Student #' + (idx + 1));
            var stReg   = st.reg_no ? (' | ' + st.reg_no) : '';
            var stClass = st.class_grade ? (' (' + st.class_grade + ')') : '';

            var itemDiv = document.createElement('label');
            itemDiv.style.cssText = 'display:flex;align-items:center;justify-content:space-between;background:#ffffff;padding:8px 12px;border-radius:6px;border:1px solid #e2e8f0;cursor:pointer;';
            itemDiv.innerHTML = '<div style="display:flex;align-items:center;gap:10px;">' +
                '<input type="checkbox" class="sp-student-checkbox" checked data-name="' + escapeHtml(stName) + '" data-price="' + stPrice + '" onchange="amRecalcSelectivePayment()">' +
                '<div><strong>' + escapeHtml(stName) + '</strong><span style="font-size:11px;color:#64748b;">' + escapeHtml(stClass + stReg) + '</span></div>' +
                '</div><span style="font-weight:600;color:#1e293b;">₹' + stPrice.toFixed(2) + '</span>';
            container.appendChild(itemDiv);
        });
    }

    amRecalcSelectivePayment();
    modal.classList.add('is-open');
}

function amSelectAllStudents(selectState) {
    document.querySelectorAll('.sp-student-checkbox').forEach(function(cb) {
        cb.checked = selectState;
    });
    amRecalcSelectivePayment();
}

function amRecalcSelectivePayment() {
    var checkboxes = document.querySelectorAll('.sp-student-checkbox:checked');
    var total = 0;
    var selectedNames = [];

    checkboxes.forEach(function(cb) {
        total += parseFloat(cb.getAttribute('data-price')) || 0;
        selectedNames.push(cb.getAttribute('data-name'));
    });

    var countLabel = document.getElementById('sp-selected-count');
    if (countLabel) countLabel.textContent = checkboxes.length + ' item(s) selected';

    var totalLabel = document.getElementById('sp-calc-total');
    if (totalLabel) totalLabel.textContent = 'Total: ₹' + total.toFixed(2);

    var amountInput = document.getElementById('sp-amount');
    if (amountInput) amountInput.value = total.toFixed(2);

    var notesArea = document.getElementById('sp-notes');
    if (notesArea) {
        notesArea.value = 'Selective payment for (' + checkboxes.length + ' copies): ' + selectedNames.join(', ');
    }
}

/**
 * Open Print Manifest Modal & Populate A4 Printable Container
 */
function amOpenPrintManifest(instData) {
    var previewModal = document.getElementById('print-manifest-modal');
    var previewContainer = document.getElementById('pm-preview-container');
    var printArea = document.getElementById('am-print-manifest-area');

    var manifestHtml = amBuildManifestHtml(instData);

    if (previewContainer) previewContainer.innerHTML = manifestHtml;
    if (printArea) printArea.innerHTML = manifestHtml;

    if (previewModal) previewModal.classList.add('is-open');
}

function amBuildManifestHtml(instData) {
    var today = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    var studCount = instData.students ? instData.students.length : 0;
    var totalCopies = instData.copies || (studCount + 1);

    var html = '<div style="font-family:Arial,sans-serif;color:#111;line-height:1.4;background:#fff;padding:20px;border:1px solid #ddd;border-radius:6px;">' +
        '<div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #b5622e;padding-bottom:14px;margin-bottom:16px;">' +
            '<div>' +
                '<h2 style="margin:0;font-size:22px;color:#b5622e;text-transform:uppercase;">مجلة أنوارة — ANNOURA MAGAZINE</h2>' +
                '<p style="margin:4px 0 0;font-size:13px;font-weight:700;color:#333;">بيان تسليم وإرسال الطرود الطلابية — PARCEL PACKING &amp; DISPATCH MANIFEST</p>' +
            '</div>' +
            '<div style="text-align:right;font-size:12px;">' +
                '<strong>Manifest Ref:</strong> <code>' + escapeHtml(instData.code) + '</code><br>' +
                '<strong>Date:</strong> ' + today + '<br>' +
                '<strong>Status:</strong> ' + escapeHtml(instData.status) +
            '</div>' +
        '</div>' +

        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;background:#f8f9fa;padding:12px;border:1px solid #e9ecef;border-radius:4px;margin-bottom:16px;font-size:12px;">' +
            '<div>' +
                '<div style="font-weight:700;color:#b5622e;text-transform:uppercase;margin-bottom:4px;">Consignee / Destination Institution:</div>' +
                '<div style="font-size:14px;font-weight:700;">' + escapeHtml(instData.institution) + '</div>' +
                '<div><strong>Coordinator Attention:</strong> ' + escapeHtml(instData.name) + '</div>' +
                '<div><strong>Phone:</strong> ' + escapeHtml(instData.phone) + (instData.email ? ' | <strong>Email:</strong> ' + escapeHtml(instData.email) : '') + '</div>' +
            '</div>' +
            '<div>' +
                '<div style="font-weight:700;color:#b5622e;text-transform:uppercase;margin-bottom:4px;">Central Parcel Delivery Address:</div>' +
                '<div style="font-size:12px;line-height:1.5;">' + escapeHtml(instData.address) + '</div>' +
                '<div style="margin-top:6px;font-weight:700;color:#2563eb;">Total Copies in Parcel: ' + totalCopies + ' (1 Union + ' + studCount + ' Students)</div>' +
            '</div>' +
        '</div>' +

        '<div style="margin-bottom:16px;">' +
            '<table style="width:100%;border-collapse:collapse;font-size:12px;">' +
                '<thead>' +
                    '<tr style="background:#e9ecef;border-bottom:1px solid #ced4da;">' +
                        '<th style="border:1px solid #dee2e6;padding:6px;text-align:center;width:30px;">#</th>' +
                        '<th style="border:1px solid #dee2e6;padding:6px;text-align:left;">Student / Recipient Name</th>' +
                        '<th style="border:1px solid #dee2e6;padding:6px;text-align:left;">Class / Department</th>' +
                        '<th style="border:1px solid #dee2e6;padding:6px;text-align:left;">Reg / Student ID</th>' +
                        '<th style="border:1px solid #dee2e6;padding:6px;text-align:left;">Contact Phone</th>' +
                        '<th style="border:1px solid #dee2e6;padding:6px;text-align:center;">Plan</th>' +
                        '<th style="border:1px solid #dee2e6;padding:6px;text-align:center;width:60px;">Received</th>' +
                    '</tr>' +
                '</thead>' +
                '<tbody>' +
                    '<tr style="background:#fff3cd;font-weight:700;">' +
                        '<td style="border:1px solid #dee2e6;padding:6px;text-align:center;">🏛️</td>' +
                        '<td style="border:1px solid #dee2e6;padding:6px;">College Union / Main Library Desk</td>' +
                        '<td style="border:1px solid #dee2e6;padding:6px;">Union Central</td>' +
                        '<td style="border:1px solid #dee2e6;padding:6px;"><code>UNION-MAIN</code></td>' +
                        '<td style="border:1px solid #dee2e6;padding:6px;">' + escapeHtml(instData.phone) + '</td>' +
                        '<td style="border:1px solid #dee2e6;padding:6px;text-align:center;">Annual</td>' +
                        '<td style="border:1px solid #dee2e6;padding:6px;text-align:center;">[ &nbsp; ]</td>' +
                    '</tr>';

    if (instData.students && instData.students.length > 0) {
        instData.students.forEach(function(st, idx) {
            html += '<tr>' +
                '<td style="border:1px solid #dee2e6;padding:6px;text-align:center;">' + (idx + 1) + '</td>' +
                '<td style="border:1px solid #dee2e6;padding:6px;font-weight:600;">' + escapeHtml(st.name || '—') + '</td>' +
                '<td style="border:1px solid #dee2e6;padding:6px;">' + escapeHtml(st.class_grade || '—') + '</td>' +
                '<td style="border:1px solid #dee2e6;padding:6px;">' + escapeHtml(st.reg_no || '—') + '</td>' +
                '<td style="border:1px solid #dee2e6;padding:6px;">' + escapeHtml(st.phone || '—') + '</td>' +
                '<td style="border:1px solid #dee2e6;padding:6px;text-align:center;">' + escapeHtml(st.plan || 'Annual') + '</td>' +
                '<td style="border:1px solid #dee2e6;padding:6px;text-align:center;">[ &nbsp; ]</td>' +
            '</tr>';
        });
    }

    html += '</tbody></table></div>' +
        '<div style="font-size:11px;color:#555;margin-bottom:20px;line-height:1.5;">' +
            '<strong>Notice:</strong> All individual copies above are packed in this single consolidated shipment delivered centrally to the institution coordinator for internal handoff to enrolled students.' +
        '</div>' +
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-top:24px;padding-top:16px;border-top:1px solid #ccc;font-size:12px;">' +
            '<div>' +
                '<strong>Dispatched &amp; Packed By:</strong>' +
                '<div style="border-bottom:1px solid #888;height:28px;margin-top:10px;"></div>' +
                '<div style="margin-top:4px;color:#666;">Magazine Fulfillment Office</div>' +
            '</div>' +
            '<div>' +
                '<strong>Received in Good Order By:</strong>' +
                '<div style="border-bottom:1px solid #888;height:28px;margin-top:10px;"></div>' +
                '<div style="margin-top:4px;color:#666;">Coordinator Signature &amp; Date</div>' +
            '</div>' +
        '</div>' +
    '</div>';

    return html;
}

/**
 * One-Click WhatsApp Roster Builder
 */
function amSendWhatsAppRoster(instData) {
    var rawPhone = (instData.phone || '').replace(/[^0-9]/g, '');
    if (rawPhone.length === 10) rawPhone = '91' + rawPhone;

    var studCount = instData.students ? instData.students.length : 0;
    var totalCopies = instData.copies || (studCount + 1);

    var text = "مرحباً " + instData.name + "،\n" +
        "تحية طيبة من إدارة مجلة أنوارة (Annoura Magazine) 📖\n\n" +
        "تفاصيل اشتراك مؤسسة: " + instData.institution + "\n" +
        "رقم الاشتراك: " + instData.code + "\n" +
        "عنوان التسليم المركزي:\n" + instData.address + "\n\n" +
        "قائمة المشتركين والنسخ المعتمدة:\n" +
        "🏛️ نسخة الاتحاد / المكتبة المركزية (الخطة: سنوية)\n";

    if (instData.students && instData.students.length > 0) {
        instData.students.forEach(function(st, idx) {
            text += (idx + 1) + ". " + (st.name || 'طالب') + " | الصف: " + (st.class_grade || '—') + " | رقم: " + (st.reg_no || '—') + " (" + (st.plan || 'سنوي') + ")\n";
        });
    }

    text += "\nإجمالي النسخ: " + totalCopies + " نسخ\n" +
        "إجمالي الرسوم: ₹" + parseFloat(instData.amount || 0).toFixed(2) + "\n" +
        "الرصيد المتبقي: ₹" + parseFloat(instData.balance || 0).toFixed(2) + "\n" +
        "حالة الاشتراك: " + instData.status + " | الدفع: " + instData.payment_status + "\n\n" +
        "سيتم إرسال كافة النسخ في طرد واحد إلى العنوان المركزي الموضح أعلاه لتوزيعها على الطلاب.\n" +
        "شكراً لثقتكم بمجلة أنوارة!";

    // Setup preview modal
    document.getElementById('wa-phone-display').value = '+' + rawPhone;
    document.getElementById('wa-text-area').value = text;
    document.getElementById('wa-direct-link').href = 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(rawPhone) + '&text=' + encodeURIComponent(text);

    var modal = document.getElementById('whatsapp-preview-modal');
    if (modal) modal.classList.add('is-open');
}

function amCopyWhatsAppText() {
    var area = document.getElementById('wa-text-area');
    if (area) {
        area.select();
        navigator.clipboard.writeText(area.value).then(function() {
            alert('Message copied to clipboard! You can paste it into WhatsApp or SMS.');
        });
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function amToggleInstituteFields(type) {
    var grp = document.getElementById('am-group-institute');
    if (grp) {
        grp.style.display = (type === 'student' || type === 'institution') ? 'block' : 'none';
    }
}

function amUpdatePlanPrice(sel) {
    var opt = sel.options[sel.selectedIndex];
    var price = opt ? opt.getAttribute('data-price') : 0;
    var copies = parseInt(document.getElementById('sub-copies').value) || 1;
    var feeInput = document.getElementById('sub-fee');
    if (feeInput && price) {
        feeInput.value = (parseFloat(price) * copies).toFixed(2);
    }
}

// ═══════════════════════════════════════════════════════════════
// WORDPRESS ADD SUBSCRIBER MULTI-STEP WIZARD CONTROLLER
// ═══════════════════════════════════════════════════════════════
var phpWizCurrentStep = 1;
var phpWizCurrentType = 'personal';
var phpWizPersonalPlan = { id: <?php echo !empty($active_plans) ? (int)$active_plans[0]->id : 1; ?>, price: <?php echo !empty($active_plans) ? (float)$active_plans[0]->price : 1200; ?>, name: '<?php echo !empty($active_plans) ? esc_js($active_plans[0]->name) : 'Annual Plan'; ?>' };
var phpWizPersonalQty = 1;
var phpWizStudents = [];

function amPhpInitWizard() {
    phpWizCurrentStep = 1;
    amPhpSelectType('personal');

    phpWizPersonalQty = 1;
    var qtyInput = document.getElementById('php-wiz-p-qty');
    if (qtyInput) qtyInput.value = '1';

    phpWizStudents = [
        { name: '', class_grade: 'BA Arabic', reg_no: '', phone: '', plan: 'Annual', price: 1200 }
    ];
    amPhpRenderStudentRows();
    amPhpRenderWizardStep();
}

// Reset when modal opens via [data-open-modal="add-subscriber-modal"]
document.addEventListener('DOMContentLoaded', function() {
    var addBtn = document.querySelector('[data-open-modal="add-subscriber-modal"]');
    if (addBtn) {
        addBtn.addEventListener('click', function() {
            amPhpInitWizard();
        });
    }
});

function amPhpSelectType(type) {
    phpWizCurrentType = type;
    var pCard = document.getElementById('php-type-personal');
    var iCard = document.getElementById('php-type-institution');
    var hint  = document.getElementById('php-wiz-type-hint');
    var step2Lbl = document.getElementById('php-wiz-step-2-label');
    var step3Lbl = document.getElementById('php-wiz-step-3-label');

    if (type === 'personal') {
        if (pCard) pCard.classList.add('is-selected');
        if (iCard) iCard.classList.remove('is-selected');
        if (hint) hint.innerHTML = 'Selected: <strong>Personal Subscription</strong> — You will enter reader contact information and select number of copies in the next steps.';
        if (step2Lbl) step2Lbl.textContent = 'Your Details';
        if (step3Lbl) step3Lbl.textContent = 'Plan & Copies';
    } else {
        if (iCard) iCard.classList.add('is-selected');
        if (pCard) pCard.classList.remove('is-selected');
        if (hint) hint.innerHTML = 'Selected: <strong>Institution Bundle</strong> — You will enter campus delivery details and add enrolled student copies in the next steps.';
        if (step2Lbl) step2Lbl.textContent = 'Institution Info';
        if (step3Lbl) step3Lbl.textContent = 'Add Students';
    }
}

function amPhpWizardGoTo(step) {
    var valMsg = document.getElementById('php-wiz-validation-msg');
    if (valMsg) valMsg.style.display = 'none';

    if (step === 3 && phpWizCurrentStep === 2) {
        var isValid = true;
        if (phpWizCurrentType === 'personal') {
            var pName = document.getElementById('php-wiz-p-name');
            var pPhone = document.getElementById('php-wiz-p-phone');
            var pAddress = document.getElementById('php-wiz-p-address');

            [pName, pPhone, pAddress].forEach(function(el) {
                if (!el.value.trim()) {
                    el.classList.add('am-form-invalid');
                    isValid = false;
                } else {
                    el.classList.remove('am-form-invalid');
                }
            });

            if (!isValid) {
                if (valMsg) valMsg.style.display = 'block';
                return;
            }

            document.getElementById('php-wiz-sum-p-name').textContent = pName.value.trim();
            document.getElementById('php-wiz-sum-p-phone').textContent = pPhone.value.trim();
            var pEmailVal = document.getElementById('php-wiz-p-email').value.trim();
            document.getElementById('php-wiz-sum-p-email').textContent = pEmailVal ? '(' + pEmailVal + ')' : '';
            document.getElementById('php-wiz-sum-p-address').textContent = pAddress.value.trim();
            amPhpRecalcPersonalFee();

        } else {
            var iName = document.getElementById('php-wiz-i-name');
            var iCoord = document.getElementById('php-wiz-i-coord');
            var iPhone = document.getElementById('php-wiz-i-phone');
            var iAddress = document.getElementById('php-wiz-i-address');

            [iName, iCoord, iPhone, iAddress].forEach(function(el) {
                if (!el.value.trim()) {
                    el.classList.add('am-form-invalid');
                    isValid = false;
                } else {
                    el.classList.remove('am-form-invalid');
                }
            });

            if (!isValid) {
                if (valMsg) valMsg.style.display = 'block';
                return;
            }

            if (phpWizStudents.length === 0) {
                amPhpAddStudentRow();
            }
            amPhpRecalcInstitutionRoster();
        }
    }

    phpWizCurrentStep = step;
    amPhpRenderWizardStep();
}

function amPhpWizardNext() {
    if (phpWizCurrentStep === 1) amPhpWizardGoTo(2);
    else if (phpWizCurrentStep === 2) amPhpWizardGoTo(3);
}

function amPhpWizardPrev() {
    if (phpWizCurrentStep === 3) amPhpWizardGoTo(2);
    else if (phpWizCurrentStep === 2) amPhpWizardGoTo(1);
}

function amPhpRenderWizardStep() {
    document.getElementById('php-wiz-page-1').style.display = (phpWizCurrentStep === 1) ? 'block' : 'none';
    document.getElementById('php-wiz-page-2').style.display = (phpWizCurrentStep === 2) ? 'block' : 'none';
    document.getElementById('php-wiz-page-3').style.display = (phpWizCurrentStep === 3) ? 'block' : 'none';

    if (phpWizCurrentStep === 2) {
        document.getElementById('php-wiz-page-2-personal').style.display = (phpWizCurrentType === 'personal') ? 'block' : 'none';
        document.getElementById('php-wiz-page-2-institution').style.display = (phpWizCurrentType === 'institution') ? 'block' : 'none';
    }
    if (phpWizCurrentStep === 3) {
        document.getElementById('php-wiz-page-3-personal').style.display = (phpWizCurrentType === 'personal') ? 'block' : 'none';
        document.getElementById('php-wiz-page-3-institution').style.display = (phpWizCurrentType === 'institution') ? 'block' : 'none';
    }

    for (var i = 1; i <= 3; i++) {
        var ind = document.getElementById('php-wiz-step-ind-' + i);
        if (ind) {
            ind.classList.remove('is-active', 'is-completed');
            if (i === phpWizCurrentStep) {
                ind.classList.add('is-active');
            } else if (i < phpWizCurrentStep) {
                ind.classList.add('is-completed');
            }
        }
    }

    var subDesc = document.getElementById('php-wizard-step-desc');
    if (subDesc) {
        if (phpWizCurrentStep === 1) subDesc.textContent = 'Step 1 of 3: Select Subscriber Type';
        else if (phpWizCurrentStep === 2) subDesc.textContent = (phpWizCurrentType === 'personal') ? 'Step 2 of 3: Enter Your Details' : 'Step 2 of 3: Enter Institution Information';
        else subDesc.textContent = (phpWizCurrentType === 'personal') ? 'Step 3 of 3: Review Details & Select Copies' : 'Step 3 of 3: Add Students & Configure Bundle';
    }

    var footer = document.getElementById('php-wiz-footer');
    if (footer) {
        if (phpWizCurrentStep === 1) {
            footer.innerHTML = '<button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>' +
                '<button type="button" class="am-btn am-btn--primary" onclick="amPhpWizardNext()">Next: Enter Details →</button>';
        } else if (phpWizCurrentStep === 2) {
            footer.innerHTML = '<button type="button" class="am-btn am-btn--outline" onclick="amPhpWizardPrev()">← Back</button>' +
                '<button type="button" class="am-btn am-btn--primary" onclick="amPhpWizardNext()">Next: ' + (phpWizCurrentType === 'personal' ? 'Plan &amp; Copies' : 'Add Students') + ' →</button>';
        } else if (phpWizCurrentStep === 3) {
            var saveLabel = (phpWizCurrentType === 'personal') ? '+ Save Personal Subscriber' : '+ Save Institutional Subscription';
            footer.innerHTML = '<button type="button" class="am-btn am-btn--outline" onclick="amPhpWizardPrev()">← Back</button>' +
                '<button type="submit" class="am-btn am-btn--primary">' + saveLabel + '</button>';
        }
    }
}

function amPhpSelectPersonalPlan(planId, price, name) {
    phpWizPersonalPlan = { id: planId, price: price, name: name };
    document.querySelectorAll('#php-wiz-page-3-personal .am-plan-card-item').forEach(function(el) {
        el.classList.remove('is-selected');
    });
    var activeCard = document.getElementById('php-wiz-plan-' + planId);
    if (activeCard) activeCard.classList.add('is-selected');
    amPhpRecalcPersonalFee();
}

function amPhpChangePersonalQty(delta) {
    var input = document.getElementById('php-wiz-p-qty');
    var val = parseInt(input.value) || 1;
    val += delta;
    if (val < 1) val = 1;
    if (val > 50) val = 50;
    input.value = val;
    phpWizPersonalQty = val;
    amPhpRecalcPersonalFee();
}

function amPhpRecalcPersonalFee() {
    var total = phpWizPersonalPlan.price * phpWizPersonalQty;
    var desc = phpWizPersonalPlan.name + ' × ' + phpWizPersonalQty + (phpWizPersonalQty > 1 ? ' copies' : ' copy');
    document.getElementById('php-wiz-p-calc-desc').textContent = desc;
    document.getElementById('php-wiz-p-calc-total').textContent = '₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2 });
}

function amPhpAddStudentRow(data) {
    var s = data || { name: '', class_grade: '', reg_no: '', phone: '', plan: 'Annual', price: 1200 };
    phpWizStudents.push(s);
    amPhpRenderStudentRows();
    amPhpRecalcInstitutionRoster();
}

function amPhpRemoveStudentRow(idx) {
    phpWizStudents.splice(idx, 1);
    amPhpRenderStudentRows();
    amPhpRecalcInstitutionRoster();
}

function amPhpUpdateStudentField(idx, field, val) {
    if (phpWizStudents[idx]) {
        phpWizStudents[idx][field] = val;
        if (field === 'plan') {
            if (val === 'Annual') phpWizStudents[idx].price = 1200;
            else if (val === 'Half-Year') phpWizStudents[idx].price = 650;
            else if (val === 'Monthly') phpWizStudents[idx].price = 120;
            amPhpRecalcInstitutionRoster();
        }
    }
}

function amPhpSetAllStudentsPlan(price) {
    var planName = (price === 1200) ? 'Annual' : (price === 650 ? 'Half-Year' : 'Monthly');
    phpWizStudents.forEach(function(st) {
        st.plan = planName;
        st.price = price;
    });
    amPhpRenderStudentRows();
    amPhpRecalcInstitutionRoster();
}

function amPhpRenderStudentRows() {
    var container = document.getElementById('php-wiz-students-list');
    if (!container) return;

    if (phpWizStudents.length === 0) {
        container.innerHTML = '<div style="text-align:center;padding:16px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:6px;color:#64748b;font-size:12px;">' +
            'No individual students enrolled yet. Click <strong>"+ Add Student"</strong> above to register student copies tagged for this parcel.' +
            '</div>';
        return;
    }

    var html = '';
    phpWizStudents.forEach(function(st, idx) {
        html += '<div class="am-student-modal-row">' +
            '<span style="font-size:11px;font-weight:700;color:#64748b;text-align:center;">' + (idx + 1) + '</span>' +
            '<input type="text" placeholder="Student name *" value="' + escapeHtml(st.name) + '" oninput="amPhpUpdateStudentField(' + idx + ', \'name\', this.value)">' +
            '<input type="text" placeholder="Class / Grade" value="' + escapeHtml(st.class_grade) + '" oninput="amPhpUpdateStudentField(' + idx + ', \'class_grade\', this.value)">' +
            '<input type="text" placeholder="Reg / ID" value="' + escapeHtml(st.reg_no) + '" oninput="amPhpUpdateStudentField(' + idx + ', \'reg_no\', this.value)">' +
            '<select onchange="amPhpUpdateStudentField(' + idx + ', \'plan\', this.value)">' +
                '<option value="Annual"' + (st.plan === 'Annual' ? ' selected' : '') + '>Annual (₹1,200)</option>' +
                '<option value="Half-Year"' + (st.plan === 'Half-Year' ? ' selected' : '') + '>Half-Year (₹650)</option>' +
                '<option value="Monthly"' + (st.plan === 'Monthly' ? ' selected' : '') + '>Monthly (₹120)</option>' +
            '</select>' +
            '<button type="button" class="am-student-remove-btn" title="Remove student" onclick="amPhpRemoveStudentRow(' + idx + ')">&times;</button>' +
        '</div>';
    });
    container.innerHTML = html;
}

function amPhpRecalcInstitutionRoster() {
    var unionPlanSel = document.getElementById('php-wiz-inst-union-plan');
    var unionPrice = unionPlanSel ? parseFloat(unionPlanSel.value) : 1200;
    
    var studTotal = 0;
    phpWizStudents.forEach(function(s) {
        studTotal += (s.price || 1200);
    });

    var grandTotal = unionPrice + studTotal;
    var totalCopies = 1 + phpWizStudents.length;

    var countBadge = document.getElementById('php-wiz-student-count-badge');
    if (countBadge) countBadge.textContent = phpWizStudents.length + ' Students';

    var descEl = document.getElementById('php-wiz-i-calc-desc');
    if (descEl) descEl.textContent = '1 Union + ' + phpWizStudents.length + ' Students = ' + totalCopies + ' Copies Total';

    var totalEl = document.getElementById('php-wiz-i-calc-total');
    if (totalEl) totalEl.textContent = '₹' + grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2 });
}

function amPrepareSubscriberSubmit() {
    var typeInput     = document.getElementById('php-sub-type');
    var nameInput     = document.getElementById('php-sub-name');
    var phoneInput    = document.getElementById('php-sub-phone');
    var emailInput    = document.getElementById('php-sub-email');
    var addrInput     = document.getElementById('php-sub-addr');
    var identInput    = document.getElementById('php-sub-ident');
    var codeInput     = document.getElementById('php-sub-code');
    var planIdInput   = document.getElementById('php-sub-plan-id');
    var copiesInput   = document.getElementById('php-sub-copies');
    var feeInput      = document.getElementById('php-sub-fee');
    var studentsInput = document.getElementById('php-sub-students');
    var statusInput   = document.getElementById('php-sub-status');
    var startInput    = document.getElementById('php-sub-start');

    typeInput.value = phpWizCurrentType;

    if (phpWizCurrentType === 'personal') {
        nameInput.value  = document.getElementById('php-wiz-p-name').value.trim();
        phoneInput.value = document.getElementById('php-wiz-p-phone').value.trim();
        emailInput.value = document.getElementById('php-wiz-p-email').value.trim();
        addrInput.value  = document.getElementById('php-wiz-p-address').value.trim();
        identInput.value = '';
        codeInput.value  = '';
        planIdInput.value = phpWizPersonalPlan.id || '';
        copiesInput.value = phpWizPersonalQty;
        feeInput.value   = (phpWizPersonalPlan.price * phpWizPersonalQty).toFixed(2);
        studentsInput.value = '';
        statusInput.value = document.getElementById('php-wiz-p-status').value;
        startInput.value  = document.getElementById('php-wiz-p-start').value;

    } else {
        var instName = document.getElementById('php-wiz-i-name').value.trim();
        var coordName = document.getElementById('php-wiz-i-coord').value.trim();
        nameInput.value  = coordName;
        phoneInput.value = document.getElementById('php-wiz-i-phone').value.trim();
        emailInput.value = document.getElementById('php-wiz-i-email').value.trim();
        addrInput.value  = document.getElementById('php-wiz-i-address').value.trim();
        identInput.value = instName;
        codeInput.value  = document.getElementById('php-wiz-i-contract').value.trim();

        var unionSel = document.getElementById('php-wiz-inst-union-plan');
        var opt = unionSel.options[unionSel.selectedIndex];
        var unionPrice = parseFloat(unionSel.value) || 1200;
        var unionPlanId = opt ? opt.getAttribute('data-plan-id') : '';
        planIdInput.value = unionPlanId || '';

        var studTotal = 0;
        phpWizStudents.forEach(function(s) { studTotal += (s.price || 1200); });
        var grandTotal = unionPrice + studTotal;

        copiesInput.value = 1 + phpWizStudents.length;
        feeInput.value   = grandTotal.toFixed(2);
        studentsInput.value = JSON.stringify(phpWizStudents);
        statusInput.value = document.getElementById('php-wiz-i-status').value;
        startInput.value  = document.getElementById('php-wiz-i-start').value;
    }

    return true;
}
</script>

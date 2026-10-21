<?php
/**
 * Magazine Plan & Pricing Settings — Section 8
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_manage_subscriptions' );

$plans    = AM_Plans::get_all( true );
$settings = AM_Plans::get_settings();

// Calculate plan summary stats
$total_plans_count    = count( $plans );
$active_plans_count   = 0;
$annual_plan_price    = 1200;
foreach ( $plans as $p ) {
    if ( $p->is_active ) {
        $active_plans_count++;
    }
    if ( $p->slug === 'annual' ) {
        $annual_plan_price = $p->price;
    }
}
$curr_sym = esc_html( $settings['currency_symbol'] );
?>

<style>
/* ─── Plan Settings Scoped Styles ─── */
.am-settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.am-settings-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.am-settings-stat-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}
.am-settings-stat-val {
    font-size: 26px;
    font-weight: 800;
    color: #0f172a;
    margin: 6px 0 2px;
}
.am-settings-stat-sub {
    font-size: 11px;
    color: #94a3b8;
}

/* Tabbed Navigation inside Settings */
.am-settings-nav-tabs {
    display: flex;
    gap: 8px;
    border-bottom: 2px solid #e2e8f0;
    margin-bottom: 24px;
}
.am-settings-tab-btn {
    padding: 10px 18px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
    background: none;
    border: none;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    cursor: pointer;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.am-settings-tab-btn:hover {
    color: #0f172a;
}
.am-settings-tab-btn.is-active {
    color: #b5622e;
    border-bottom-color: #b5622e;
}

/* Plan Badge Pills */
.am-plan-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.02em;
}
.am-plan-pill--popular {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde68a;
}
.am-plan-pill--active {
    background: #dcfce7;
    color: #166534;
}
.am-plan-pill--inactive {
    background: #f1f5f9;
    color: #64748b;
}

/* Calculator Widget */
.am-calc-card {
    background: linear-gradient(135deg, #0f172a, #1e293b);
    color: #ffffff;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2);
}
.am-calc-input {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #ffffff;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 600;
    width: 100%;
    box-sizing: border-box;
}
.am-calc-input:focus {
    outline: none;
    border-color: #b5622e;
    background: rgba(255, 255, 255, 0.15);
}

/* Public Preview Cards */
.am-public-plans-preview {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
    margin-top: 16px;
}
.am-preview-plan-box {
    background: #ffffff;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    transition: transform 0.2s ease, border-color 0.2s ease;
}
.am-preview-plan-box:hover {
    transform: translateY(-2px);
    border-color: #b5622e;
}
.am-preview-plan-box.is-featured {
    border-color: #b5622e;
    box-shadow: 0 4px 20px rgba(181, 98, 46, 0.15);
}
</style>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Magazine Plan &amp; Pricing Settings</h1>
        <p class="am-page-desc">Manage subscription plans, base prices, copy rules, volume tiers, digital access policies, and payment instructions.</p>
    </div>
    <div style="display:flex;gap:10px;">
        <button type="button" class="am-btn am-btn--primary" onclick="amOpenPlanModal()">
            + Create New Plan
        </button>
    </div>
</div>

<!-- KPI Summary Stat Cards -->
<div class="am-settings-grid">
    <div class="am-settings-stat-card">
        <div class="am-settings-stat-label">Active Plans</div>
        <div class="am-settings-stat-val" style="color:#059669;"><?php echo esc_html( $active_plans_count ); ?> <span style="font-size:14px;color:#64748b;font-weight:500;">/ <?php echo esc_html( $total_plans_count ); ?></span></div>
        <div class="am-settings-stat-sub">Live on public subscription page</div>
    </div>
    <div class="am-settings-stat-card">
        <div class="am-settings-stat-label">Annual Base Price</div>
        <div class="am-settings-stat-val" style="color:#b5622e;"><?php echo esc_html( $curr_sym ); ?><?php echo number_format( $annual_plan_price, 2 ); ?></div>
        <div class="am-settings-stat-sub">Full 1-year subscriber tier</div>
    </div>
    <div class="am-settings-stat-card" style="border-left:4px solid #3b82f6;">
        <div class="am-settings-stat-label" style="color:#1d4ed8;">Student Batch Rate</div>
        <div class="am-settings-stat-val" style="color:#1d4ed8;"><?php echo esc_html( $curr_sym ); ?><?php echo number_format( $settings['student_copy_rate'], 2 ); ?></div>
        <div class="am-settings-stat-sub">Per copy rate for student unions</div>
    </div>
    <div class="am-settings-stat-card" style="border-left:4px solid #7c3aed;">
        <div class="am-settings-stat-label" style="color:#7c3aed;">Configured UPI ID</div>
        <div class="am-settings-stat-val" style="color:#7c3aed;font-size:18px;word-break:break-all;"><?php echo esc_html( $settings['upi_id'] ); ?></div>
        <div class="am-settings-stat-sub">Direct instant checkout receiver</div>
    </div>
</div>

<!-- Tab Navigation Inside Settings -->
<div class="am-settings-nav-tabs">
    <button type="button" class="am-settings-tab-btn is-active" onclick="amSwitchSettingsTab('plans-catalog', this)">
        📋 Subscription Plans (<?php echo esc_html( $total_plans_count ); ?>)
    </button>
    <button type="button" class="am-settings-tab-btn" onclick="amSwitchSettingsTab('global-pricing', this)">
        ⚙️ Pricing Rules
    </button>
    <button type="button" class="am-settings-tab-btn" onclick="amSwitchSettingsTab('payment-methods', this)">
        📱 UPI Payment
    </button>
</div>

<!-- ========================================== -->
<!-- TAB 1: Subscription Plans Catalog & Rules  -->
<!-- ========================================== -->
<div id="tab-section-plans-catalog" class="am-settings-section">
    <div class="am-table-card">
        <div class="am-table-card__header">
            <div>
                <h2 class="am-table-card__title" style="margin:0 0 4px;">Configured Subscription Plans</h2>
                <p style="margin:0;font-size:12px;color:var(--am-text-muted);">Plans define prices, issue counts, physical copies, and student eligibility.</p>
            </div>
            <button type="button" class="am-btn am-btn--primary am-btn--sm" onclick="amOpenPlanModal()">
                + Add Plan
            </button>
        </div>

        <div class="am-table-responsive">
            <table class="am-data-table">
                <thead>
                    <tr>
                        <th style="width:70px;">Status</th>
                        <th>Plan Name &amp; Key</th>
                        <th>Base Price</th>
                        <th>Copies &amp; Volume Rules</th>
                        <th>Duration &amp; Issues</th>
                        <th>Eligible Types</th>
                        <th>Digital Policy</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( ! empty( $plans ) ) : ?>
                        <?php foreach ( $plans as $plan ) : 
                            $types = ! empty( $plan->eligible_types ) ? explode( ',', $plan->eligible_types ) : [ 'personal', 'student', 'institution' ];
                            $extra_price = ! empty( $plan->price_per_extra_copy ) ? (float) $plan->price_per_extra_copy : 0;
                            $copies_inc  = ! empty( $plan->copies_included ) ? (int) $plan->copies_included : 1;
                            $min_c       = ! empty( $plan->min_copies ) ? (int) $plan->min_copies : 1;
                            $max_c       = ! empty( $plan->max_copies ) ? (int) $plan->max_copies : 50;
                        ?>
                        <tr>
                            <td>
                                <?php if ( $plan->is_active ) : ?>
                                    <span class="am-plan-pill am-plan-pill--active">Active</span>
                                <?php else : ?>
                                    <span class="am-plan-pill am-plan-pill--inactive">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <strong style="font-size:14px;color:#0f172a;"><?php echo esc_html( $plan->name ); ?></strong>
                                    <?php if ( ! empty( $plan->badge_text ) ) : ?>
                                        <span class="am-plan-pill am-plan-pill--popular"><?php echo esc_html( $plan->badge_text ); ?></span>
                                    <?php elseif ( $plan->slug === 'annual' ) : ?>
                                        <span class="am-plan-pill am-plan-pill--popular">Featured</span>
                                    <?php endif; ?>
                                </div>
                                <code style="font-size:11px;color:#64748b;">slug: <?php echo esc_html( $plan->slug ); ?></code>
                                <?php if ( ! empty( $plan->description ) ) : ?>
                                    <div style="font-size:11px;color:var(--am-text-muted);margin-top:2px;max-width:260px;">
                                        <?php echo esc_html( wp_trim_words( $plan->description, 8 ) ); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-size:16px;font-weight:800;color:#b5622e;">
                                    <?php echo esc_html( $curr_sym ); ?><?php echo number_format( $plan->price, 2 ); ?>
                                </div>
                                <span style="font-size:11px;color:#94a3b8;">base fee</span>
                            </td>
                            <td>
                                <div><strong>&times;<?php echo esc_html( $copies_inc ); ?></strong> copy included</div>
                                <div style="font-size:11px;color:#64748b;margin-top:2px;">
                                    <?php if ( $extra_price > 0 ) : ?>
                                        Extra: +<?php echo esc_html( $curr_sym ); ?><?php echo number_format( $extra_price, 2 ); ?>/copy
                                    <?php else : ?>
                                        Extra: Flat base rate
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:10px;color:#94a3b8;">
                                    Range: <?php echo esc_html( $min_c ); ?>–<?php echo esc_html( $max_c ); ?> copies
                                </div>
                            </td>
                            <td>
                                <div><strong><?php echo esc_html( $plan->duration_months ); ?></strong> Months</div>
                                <div style="font-size:11px;color:#64748b;"><?php echo esc_html( $plan->issues_included ); ?> printed issues</div>
                            </td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                    <?php foreach ( $types as $t ) : 
                                        $t_label = ucfirst( $t );
                                        $bg = '#f1f5f9'; $color = '#475569';
                                        if ( $t === 'student' ) { $bg = '#eef2ff'; $color = '#4338ca'; }
                                        elseif ( $t === 'institution' ) { $bg = '#fef3c7'; $color = '#92400e'; }
                                    ?>
                                        <span style="font-size:10px;padding:2px 6px;border-radius:4px;background:<?php echo esc_attr($bg); ?>;color:<?php echo esc_attr($color); ?>;font-weight:700;">
                                            <?php echo esc_html( $t_label ); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td>
                                <span style="font-size:12px;color:#334155;">
                                    <?php echo esc_html( ucfirst( $plan->digital_access ?? 'included' ) ); ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex;gap:4px;align-items:center;">
                                    <!-- Toggle Active Form -->
                                    <form method="post" action="" style="display:inline;margin:0;">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="toggle_plan_status">
                                        <input type="hidden" name="plan_id" value="<?php echo esc_attr( $plan->id ); ?>">
                                        <button type="submit" class="am-btn am-btn--outline am-btn--sm" style="padding:4px 8px;font-size:11px;" title="<?php echo $plan->is_active ? 'Deactivate this plan' : 'Activate this plan'; ?>">
                                            <?php echo $plan->is_active ? '⏸ Pause' : '▶ Activate'; ?>
                                        </button>
                                    </form>

                                    <!-- Edit Plan Button -->
                                    <button type="button" 
                                            class="am-btn am-btn--outline am-btn--sm" 
                                            style="padding:4px 8px;font-size:11px;"
                                            onclick='amEditPlan(<?php echo wp_json_encode( $plan ); ?>)'>
                                        ✏️ Edit
                                    </button>

                                    <!-- Delete Plan Form -->
                                    <form method="post" action="" style="display:inline;margin:0;" onsubmit="return confirm('Are you sure you want to delete or deactivate this plan?');">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="delete_plan">
                                        <input type="hidden" name="plan_id" value="<?php echo esc_attr( $plan->id ); ?>">
                                        <button type="submit" class="am-btn am-btn--outline am-btn--sm" style="padding:4px 8px;font-size:11px;color:#dc2626;border-color:#fecaca;" title="Delete or soft-deactivate plan">
                                            🗑️
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="8" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                                No subscription plans configured yet. Click "+ Create New Plan" to set up your first tier.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- TAB 2: Pricing Rules                       -->
<!-- ========================================== -->
<div id="tab-section-global-pricing" class="am-settings-section" style="display:none;">
    <div class="am-table-card" style="max-width:760px;">
        <div class="am-table-card__header">
            <div>
                <h2 class="am-table-card__title" style="margin:0 0 4px;">Pricing Rules</h2>
                <p style="margin:0;font-size:12px;color:var(--am-text-muted);">Configure standard retail and institutional pricing rates in Indian Rupees (₹).</p>
            </div>
        </div>
        <form method="post" action="" style="padding:24px;">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="save_pricing_settings">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
                <div class="am-form-group">
                    <label style="font-weight:700;font-size:13px;display:block;margin-bottom:6px;">Single Issue Cover Price (₹) *</label>
                    <input type="number" step="0.01" name="single_issue_price" value="<?php echo esc_attr( $settings['single_issue_price'] ); ?>" required style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;">
                    <span style="font-size:11px;color:var(--am-text-muted);margin-top:4px;display:block;">Standard retail price for a single printed magazine copy.</span>
                </div>
                <div class="am-form-group">
                    <label style="font-weight:700;font-size:13px;display:block;margin-bottom:6px;">Student Special Rate / Copy (₹)</label>
                    <input type="number" step="0.01" name="student_copy_rate" value="<?php echo esc_attr( $settings['student_copy_rate'] ); ?>" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;">
                    <span style="font-size:11px;color:var(--am-text-muted);margin-top:4px;display:block;">Discounted rate applied per copy for student batches and colleges.</span>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
                <div class="am-form-group">
                    <label style="font-weight:700;font-size:13px;display:block;margin-bottom:6px;">Institutional Rate / Copy (₹)</label>
                    <input type="number" step="0.01" name="institution_copy_rate" value="<?php echo esc_attr( $settings['institution_copy_rate'] ); ?>" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;">
                    <span style="font-size:11px;color:var(--am-text-muted);margin-top:4px;display:block;">Base rate applied per copy for university libraries and cultural centers.</span>
                </div>
                <div class="am-form-group">
                    <label style="font-weight:700;font-size:13px;display:block;margin-bottom:6px;">Shipping &amp; Postage Policy</label>
                    <label style="display:flex;align-items:center;gap:10px;font-size:13px;margin-top:10px;cursor:pointer;background:#f8fafc;padding:10px 12px;border:1px solid #e2e8f0;border-radius:6px;">
                        <input type="checkbox" name="free_shipping" value="1" <?php checked( $settings['free_shipping'], 1 ); ?> style="width:18px;height:18px;accent-color:#b5622e;">
                        <span style="font-weight:600;color:#1e293b;">Free Postal Delivery Included in All Plans</span>
                    </label>
                </div>
            </div>

            <div style="border-top:1px solid #e2e8f0;padding-top:18px;display:flex;justify-content:flex-end;">
                <button type="submit" class="am-btn am-btn--primary">
                    💾 Save Pricing Rules
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- TAB 3: UPI Payment Settings                -->
<!-- ========================================== -->
<div id="tab-section-payment-methods" class="am-settings-section" style="display:none;">
    <div class="am-table-card" style="max-width:760px;">
        <div class="am-table-card__header">
            <div>
                <h2 class="am-table-card__title" style="margin:0 0 4px;">UPI Payment Settings</h2>
                <p style="margin:0;font-size:12px;color:var(--am-text-muted);">Configure the official UPI ID used by subscribers at checkout for instant transfer &amp; QR payment.</p>
            </div>
        </div>
        <form method="post" action="" style="padding:24px;">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="save_pricing_settings">

            <div class="am-form-group" style="margin-bottom:24px;">
                <label style="font-weight:700;font-size:14px;display:block;margin-bottom:8px;color:#0f172a;">
                    Official UPI ID (Google Pay / PhonePe / Paytm / BHIM) *
                </label>
                <div style="display:flex;gap:10px;">
                    <input type="text" name="upi_id" value="<?php echo esc_attr( $settings['upi_id'] ); ?>" required placeholder="e.g. almanahil@sbi or yourname@okhdfcbank" style="flex-grow:1;padding:12px 14px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:15px;font-family:monospace;font-weight:600;color:#1e293b;">
                </div>
                <span style="font-size:12px;color:var(--am-text-muted);margin-top:6px;display:block;">
                    This UPI ID is displayed on the public checkout page and generates the payment QR code for instant bank transfer verification.
                </span>
            </div>

            <!-- Clean Preview Callout -->
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:16px;margin-bottom:24px;display:flex;align-items:center;gap:14px;">
                <div style="font-size:24px;">📱</div>
                <div style="flex-grow:1;">
                    <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:#166534;letter-spacing:0.04em;">Active Subscriber Checkout UPI</div>
                    <div style="font-size:16px;font-weight:800;font-family:monospace;color:#14532d;margin-top:2px;"><?php echo esc_html( $settings['upi_id'] ?: 'Not Configured' ); ?></div>
                </div>
                <span style="background:#dcfce7;color:#15803d;font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;">Ready for Checkout</span>
            </div>

            <div style="border-top:1px solid #e2e8f0;padding-top:18px;display:flex;justify-content:flex-end;">
                <button type="submit" class="am-btn am-btn--primary">
                    💾 Save UPI Settings
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: Add / Edit Subscription Plan        -->
<!-- ========================================== -->
<div class="am-modal" id="am-plan-modal" role="dialog" aria-modal="true" style="display:none;align-items:center;justify-content:center;">
    <div class="am-modal__dialog" style="max-width:620px;width:100%;max-height:92vh;display:flex;flex-direction:column;">
        <form method="post" action="" style="display:flex;flex-direction:column;flex-grow:1;overflow:hidden;">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="save_plan">
            <input type="hidden" name="id" id="plan-field-id" value="">

            <div class="am-modal__header" style="flex-shrink:0;">
                <h3 id="plan-modal-title" style="font-size:16px;font-weight:700;margin:0;">Create Subscription Plan</h3>
                <button type="button" onclick="amClosePlanModal()" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>

            <div class="am-modal__body" style="overflow-y:auto;flex-grow:1;padding:20px;">
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:14px;margin-bottom:14px;">
                    <div class="am-form-group">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Plan Name *</label>
                        <input type="text" name="name" id="plan-field-name" required placeholder="e.g. Annual Subscription" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;" oninput="amAutoSlug(this.value)">
                    </div>
                    <div class="am-form-group">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Slug / Key *</label>
                        <input type="text" name="slug" id="plan-field-slug" required placeholder="e.g. annual" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:14px;">
                    <div class="am-form-group">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Base Price (<?php echo esc_html( $curr_sym ); ?>) *</label>
                        <input type="number" step="0.01" name="price" id="plan-field-price" required placeholder="1200.00" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                    </div>
                    <div class="am-form-group">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Duration (Months) *</label>
                        <input type="number" name="duration_months" id="plan-field-duration" required value="12" min="1" max="60" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                    </div>
                    <div class="am-form-group">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Issues Included *</label>
                        <input type="number" name="issues_included" id="plan-field-issues" required value="6" min="1" max="24" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                    </div>
                </div>

                <!-- Copy Rules -->
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;margin-bottom:14px;">
                    <h4 style="font-size:12px;font-weight:700;text-transform:uppercase;color:#475569;margin:0 0 10px;">📦 Copies &amp; Volume Pricing Rules</h4>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                        <div class="am-form-group">
                            <label style="font-size:11px;font-weight:600;display:block;margin-bottom:4px;">Copies Included</label>
                            <input type="number" name="copies_included" id="plan-field-copies-inc" value="1" min="1" max="50" style="width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:4px;font-size:12px;">
                        </div>
                        <div class="am-form-group">
                            <label style="font-size:11px;font-weight:600;display:block;margin-bottom:4px;">Extra Copy Price (<?php echo esc_html( $curr_sym ); ?>)</label>
                            <input type="number" step="0.01" name="price_per_extra_copy" id="plan-field-extra-price" value="0.00" placeholder="0.00" style="width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:4px;font-size:12px;">
                        </div>
                        <div class="am-form-group">
                            <label style="font-size:11px;font-weight:600;display:block;margin-bottom:4px;">Max Copies Allowed</label>
                            <input type="number" name="max_copies" id="plan-field-max-copies" value="50" min="1" max="100" style="width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:4px;font-size:12px;">
                        </div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
                    <div class="am-form-group">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Badge / Highlight Text</label>
                        <input type="text" name="badge_text" id="plan-field-badge" placeholder="e.g. Most Popular, Student Choice" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                    </div>
                    <div class="am-form-group">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Digital Access Policy</label>
                        <select name="digital_access" id="plan-field-digital" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                            <option value="included">Full Digital Archive (PDF) Included</option>
                            <option value="restricted">Restricted (Subscribers Only)</option>
                            <option value="none">Print Only (No digital)</option>
                        </select>
                    </div>
                </div>

                <!-- Eligible Subscriber Types -->
                <div class="am-form-group" style="margin-bottom:14px;">
                    <label style="font-size:12px;font-weight:700;display:block;margin-bottom:6px;">Eligible Subscriber Tiers</label>
                    <div style="display:flex;gap:16px;">
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" name="eligible_types[]" value="personal" id="plan-type-personal" checked style="accent-color:#b5622e;">
                            <span>Individual / Personal</span>
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" name="eligible_types[]" value="student" id="plan-type-student" checked style="accent-color:#b5622e;">
                            <span>Student / Batch</span>
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" name="eligible_types[]" value="institution" id="plan-type-institution" checked style="accent-color:#b5622e;">
                            <span>Institution / Library</span>
                        </label>
                    </div>
                </div>

                <div class="am-form-group" style="margin-bottom:14px;">
                    <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Plan Description / Marketing Summary</label>
                    <textarea name="description" id="plan-field-desc" rows="2" placeholder="Brief outline of issues and delivery perks" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;"></textarea>
                </div>

                <div class="am-form-group">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1" id="plan-field-active" checked style="width:16px;height:16px;accent-color:#b5622e;">
                        <span>Publish as Active Plan (Visible to subscribers)</span>
                    </label>
                </div>
            </div>

            <div class="am-modal__footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 20px;border-top:1px solid #e2e8f0;flex-shrink:0;">
                <button type="button" class="am-btn am-btn--outline" onclick="amClosePlanModal()">Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Save Plan</button>
            </div>
        </form>
    </div>
</div>

<script>
function amSwitchSettingsTab(tabId, btn) {
    document.querySelectorAll('.am-settings-section').forEach(sec => sec.style.display = 'none');
    document.querySelectorAll('.am-settings-tab-btn').forEach(b => b.classList.remove('is-active'));
    
    const target = document.getElementById('tab-section-' + tabId);
    if (target) target.style.display = 'block';
    if (btn) btn.classList.add('is-active');
}

function amOpenPlanModal() {
    document.getElementById('plan-modal-title').textContent = 'Create Subscription Plan';
    document.getElementById('plan-field-id').value = '';
    document.getElementById('plan-field-name').value = '';
    document.getElementById('plan-field-slug').value = '';
    document.getElementById('plan-field-price').value = '1200.00';
    document.getElementById('plan-field-duration').value = '12';
    document.getElementById('plan-field-issues').value = '6';
    document.getElementById('plan-field-copies-inc').value = '1';
    document.getElementById('plan-field-extra-price').value = '0.00';
    document.getElementById('plan-field-max-copies').value = '50';
    document.getElementById('plan-field-badge').value = '';
    document.getElementById('plan-field-digital').value = 'included';
    document.getElementById('plan-field-desc').value = '';
    document.getElementById('plan-field-active').checked = true;
    document.getElementById('plan-type-personal').checked = true;
    document.getElementById('plan-type-student').checked = true;
    document.getElementById('plan-type-institution').checked = true;

    document.getElementById('am-plan-modal').style.display = 'flex';
}

function amEditPlan(plan) {
    document.getElementById('plan-modal-title').textContent = 'Edit Subscription Plan: ' + plan.name;
    document.getElementById('plan-field-id').value = plan.id;
    document.getElementById('plan-field-name').value = plan.name;
    document.getElementById('plan-field-slug').value = plan.slug;
    document.getElementById('plan-field-price').value = plan.price;
    document.getElementById('plan-field-duration').value = plan.duration_months;
    document.getElementById('plan-field-issues').value = plan.issues_included;
    document.getElementById('plan-field-copies-inc').value = plan.copies_included || 1;
    document.getElementById('plan-field-extra-price').value = plan.price_per_extra_copy || 0;
    document.getElementById('plan-field-max-copies').value = plan.max_copies || 50;
    document.getElementById('plan-field-badge').value = plan.badge_text || '';
    document.getElementById('plan-field-digital').value = plan.digital_access || 'included';
    document.getElementById('plan-field-desc').value = plan.description || '';
    document.getElementById('plan-field-active').checked = (parseInt(plan.is_active) === 1);

    const types = (plan.eligible_types || 'personal,student,institution').split(',');
    document.getElementById('plan-type-personal').checked = types.includes('personal');
    document.getElementById('plan-type-student').checked = types.includes('student');
    document.getElementById('plan-type-institution').checked = types.includes('institution');

    document.getElementById('am-plan-modal').style.display = 'flex';
}

function amClosePlanModal() {
    document.getElementById('am-plan-modal').style.display = 'none';
}

function amAutoSlug(val) {
    if (!document.getElementById('plan-field-id').value) {
        document.getElementById('plan-field-slug').value = val.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
    }
}

</script>


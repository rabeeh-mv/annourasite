<?php
/**
 * Subscription Management View — Section 2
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

$subscriptions = AM_Subscriptions::get_all( [
    'search'         => $search_q,
    'type'           => $type_filter,
    'status'         => $status_f,
    'payment_status' => $pay_f,
    'limit'          => 50,
] );
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Subscriptions Management</h1>
        <p class="am-page-desc">Review public applications, manage subscribers, track renewals, and record balances.</p>
    </div>
    <div class="am-page-header__actions">
        <button type="button" class="am-btn am-btn--primary" data-open-modal="add-subscriber-modal">
            + Add Subscriber
        </button>
    </div>
</div>

<div class="am-table-card">
    <div class="am-table-card__header">
        <form method="get" action="<?php echo esc_url( $base_url ); ?>" class="am-table-filter">
            <input type="hidden" name="tab" value="subscriptions">

            <input type="search" name="search" class="am-input" placeholder="Search by name, phone, code…" value="<?php echo esc_attr( $search_q ); ?>" style="width:240px;">

            <select name="type" class="am-select">
                <option value="">All Types</option>
                <option value="personal" <?php selected( $type_filter, 'personal' ); ?>>Personal</option>
                <option value="student" <?php selected( $type_filter, 'student' ); ?>>Student</option>
                <option value="institution" <?php selected( $type_filter, 'institution' ); ?>>Institution / Bulk</option>
            </select>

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
            <?php if ( $search_q || $type_filter || $status_f || $pay_f ) : ?>
                <a href="<?php echo esc_url( add_query_arg( 'tab', 'subscriptions', $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="am-table-responsive">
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
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $subscriptions ) ) : ?>
                    <?php foreach ( $subscriptions as $sub ) :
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
                            <strong><?php echo esc_html( $sub->name ); ?></strong><br>
                            <span style="font-size:11px;color:var(--am-text-muted);"><?php echo esc_html( $sub->phone ); ?></span>
                            <?php if ( $sub->email ) : ?>
                                <br><span style="font-size:11px;color:var(--am-text-muted);"><?php echo esc_html( $sub->email ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="am-status-badge am-status-badge--neutral"><?php echo esc_html( ucfirst( $sub->subscriber_type ) ); ?></span></td>
                        <td>
                            <?php echo esc_html( $sub->plan_name ?: 'Annual' ); ?>
                            <?php if ( $sub->copies_count > 1 ) : ?>
                                <span style="font-size:11px;color:var(--am-text-muted);">(&times;<?php echo absint( $sub->copies_count ); ?> copies)</span>
                            <?php endif; ?>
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
                        <td>
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <?php if ( $sub->status === 'Pending Review' ) : ?>
                                    <form method="post" action="" style="display:inline;">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="update_subscription_status">
                                        <input type="hidden" name="sub_id" value="<?php echo esc_attr( $sub->id ); ?>">
                                        <input type="hidden" name="status" value="Active">
                                        <button type="submit" class="am-btn am-btn--success am-btn--sm" title="Approve and activate subscription">Approve</button>
                                    </form>
                                    <form method="post" action="" style="display:inline;">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="update_subscription_status">
                                        <input type="hidden" name="sub_id" value="<?php echo esc_attr( $sub->id ); ?>">
                                        <input type="hidden" name="status" value="Rejected">
                                        <button type="submit" class="am-btn am-btn--danger am-btn--sm" title="Reject application">Reject</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ( current_user_can( 'am_verify_payments' ) && $balance > 0 ) : ?>
                                    <button type="button" class="am-btn am-btn--outline am-btn--sm" data-open-modal="record-payment-modal" data-sub-id="<?php echo esc_attr( $sub->id ); ?>" title="Record a payment for this subscriber">
                                        + Payment
                                    </button>
                                <?php endif; ?>
                            </div>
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

<!-- Modal: Record Payment -->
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

<!-- Modal: Add New Subscriber -->
<div class="am-modal" id="add-subscriber-modal" role="dialog" aria-modal="true" aria-labelledby="add-sub-title">
    <div class="am-modal__dialog am-modal__dialog--lg">
        <form method="post" action="">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="create_subscriber">

            <div class="am-modal__header">
                <h3 id="add-sub-title" style="font-size:16px;font-weight:700;">+ Add New Subscriber</h3>
                <button type="button" data-close-modal style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            
            <div class="am-modal__body">
                <!-- Section 1: Subscriber Details -->
                <div class="am-form-section-title">1. Subscriber Information</div>
                <div class="am-form-grid">
                    <div class="am-form-group">
                        <label for="sub-name">Full Name *</label>
                        <input type="text" id="sub-name" name="name" required placeholder="e.g. Abdullah Mohammed">
                    </div>
                    <div class="am-form-group">
                        <label for="sub-phone">Phone Number *</label>
                        <input type="text" id="sub-phone" name="phone" required placeholder="e.g. +91 9876543210">
                    </div>
                    <div class="am-form-group">
                        <label for="sub-email">Email Address</label>
                        <input type="email" id="sub-email" name="email" placeholder="e.g. subscriber@example.com">
                    </div>
                    <div class="am-form-group">
                        <label for="sub-type">Subscriber Type</label>
                        <select id="sub-type" name="subscriber_type" onchange="amToggleInstituteFields(this.value)">
                            <option value="personal">Personal (فردي)</option>
                            <option value="student">Student (طالب)</option>
                            <option value="institution">Institution / Bulk (مؤسسة)</option>
                        </select>
                    </div>
                    <div class="am-form-group" id="am-group-institute" style="display:none;">
                        <label for="sub-inst">Institution / College Name</label>
                        <input type="text" id="sub-inst" name="student_identifier" placeholder="e.g. College of Islamic Studies">
                    </div>
                    <div class="am-form-group">
                        <label for="sub-code">Custom Ref Code (Optional)</label>
                        <input type="text" id="sub-code" name="subscriber_code" placeholder="Leave blank to auto-generate (SUB-XXXXXXX)">
                    </div>
                </div>

                <!-- Section 2: Subscription Plan -->
                <div class="am-form-section-title">2. Subscription Plan &amp; Entitlements</div>
                <div class="am-form-grid">
                    <div class="am-form-group">
                        <label for="sub-plan">Subscription Plan *</label>
                        <select id="sub-plan" name="plan_id" required onchange="amUpdatePlanPrice(this)">
                            <?php 
                            $active_plans = AM_Subscriptions::get_plans();
                            foreach ( $active_plans as $p ) : 
                            ?>
                                <option value="<?php echo esc_attr( $p->id ); ?>" data-price="<?php echo esc_attr( $p->price ); ?>">
                                    <?php echo esc_html( $p->name ); ?> — ₹<?php echo number_format_i18n( $p->price, 2 ); ?> (<?php echo esc_html( $p->duration_months ); ?> mos / <?php echo esc_html( $p->issues_included ); ?> issues)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="am-form-group">
                        <label for="sub-copies">Copies Count</label>
                        <input type="number" id="sub-copies" name="copies_count" min="1" value="1" oninput="amRecalcTotalFee()">
                    </div>
                    <div class="am-form-group">
                        <label for="sub-fee">Agreed Fee (INR) *</label>
                        <input type="number" step="0.01" id="sub-fee" name="agreed_amount" value="<?php echo !empty($active_plans) ? esc_attr($active_plans[0]->price) : '1200.00'; ?>">
                    </div>
                    <div class="am-form-group">
                        <label for="sub-status">Status</label>
                        <select id="sub-status" name="status">
                            <option value="Active" selected>Active</option>
                            <option value="Pending Review">Pending Review</option>
                        </select>
                    </div>
                    <div class="am-form-group am-form-grid--full">
                        <label for="sub-start">Start Date</label>
                        <input type="date" id="sub-start" name="start_date" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <!-- Section 3: Addresses -->
                <div class="am-form-section-title">3. Address &amp; Delivery</div>
                <div class="am-form-grid">
                    <div class="am-form-group am-form-grid--full">
                        <label for="sub-addr">Subscriber Address *</label>
                        <textarea id="sub-addr" name="subscriber_address" rows="2" required placeholder="Building, Street, City, PIN, State"></textarea>
                    </div>
                    <div class="am-form-group am-form-grid--full">
                        <label style="display:flex;align-items:center;gap:8px;font-weight:normal;cursor:pointer;">
                            <input type="checkbox" id="am-same-addr-check" checked onchange="document.getElementById('am-delivery-addr-wrap').style.display = this.checked ? 'none' : 'block'">
                            Delivery address is the same as subscriber address
                        </label>
                    </div>
                    <div class="am-form-group am-form-grid--full" id="am-delivery-addr-wrap" style="display:none;">
                        <label for="sub-del-addr">Delivery Address</label>
                        <textarea id="sub-del-addr" name="delivery_address" rows="2" placeholder="Different delivery address if applicable..."></textarea>
                    </div>
                </div>

                <!-- Section 4: Optional Initial Payment -->
                <div class="am-form-section-title">4. Initial Payment (Optional)</div>
                <div class="am-form-grid">
                    <div class="am-form-group am-form-grid--full">
                        <label style="display:flex;align-items:center;gap:8px;font-weight:normal;cursor:pointer;">
                            <input type="checkbox" name="record_payment" value="1" onchange="document.getElementById('am-init-pay-wrap').style.display = this.checked ? 'grid' : 'none'">
                            <strong>Record initial payment now</strong> (if subscriber paid upon registration)
                        </label>
                    </div>
                </div>
                <div class="am-form-grid" id="am-init-pay-wrap" style="display:none;">
                    <div class="am-form-group">
                        <label>Paid Amount (INR)</label>
                        <input type="number" step="0.01" name="payment_amount" placeholder="e.g. 1200.00">
                    </div>
                    <div class="am-form-group">
                        <label>Payment Method</label>
                        <select name="payment_method">
                            <option value="Cash">Cash</option>
                            <option value="UPI">UPI (Google Pay / PhonePe / Paytm)</option>
                            <option value="Bank Transfer">Bank Transfer (NEFT / IMPS)</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="am-form-group">
                        <label>Reference / Receipt No.</label>
                        <input type="text" name="payment_reference" placeholder="e.g. UPI UTR or Cash Receipt #">
                    </div>
                    <div class="am-form-group">
                        <label>Payment Verification</label>
                        <select name="payment_verification">
                            <option value="verified" selected>Verified (Payment confirmed received)</option>
                            <option value="pending">Pending</option>
                        </select>
                    </div>
                    <div class="am-form-group am-form-grid--full">
                        <label>Payment Notes</label>
                        <input type="text" name="payment_notes" placeholder="Optional notes regarding this payment...">
                    </div>
                </div>
            </div>

            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">+ Save Subscriber</button>
            </div>
        </form>
    </div>
</div>

<script>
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
function amRecalcTotalFee() {
    var sel = document.getElementById('sub-plan');
    if (sel) amUpdatePlanPrice(sel);
}
</script>

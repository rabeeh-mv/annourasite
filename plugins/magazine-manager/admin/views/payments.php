<?php
/**
 * Payment Ledger & Verification View — Section 3
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_verify_payments' );

$search_q = sanitize_text_field( $_GET['search'] ?? '' );
$status_f = sanitize_text_field( $_GET['status'] ?? '' );

$payments = AM_Payments::get_all( [
    'search' => $search_q,
    'status' => $status_f,
    'limit'  => 50,
] );

$verified_total = AM_Payments::get_verified_total();
$pending_total  = AM_Payments::get_pending_total();
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Payment Ledger &amp; Verification</h1>
        <p class="am-page-desc">Track all manual UPI and bank transfers. A transaction reference is verified only after checking actual bank records.</p>
    </div>
    <button type="button" class="am-btn am-btn--primary" data-open-modal="record-payment-modal">
        + Record New Payment
    </button>
</div>

<!-- Financial Summary Strip -->
<div class="am-kpi-grid" style="margin-bottom:20px;">
    <div class="am-kpi-card" style="padding:14px 20px;">
        <div class="am-kpi-card__label">Verified Revenue</div>
        <div class="am-kpi-card__val" style="font-size:22px;color:var(--am-success);">
            ₹<?php echo number_format_i18n( $verified_total, 2 ); ?>
        </div>
    </div>
    <div class="am-kpi-card" style="padding:14px 20px;">
        <div class="am-kpi-card__label">Pending Verification</div>
        <div class="am-kpi-card__val" style="font-size:22px;color:var(--am-warning);">
            ₹<?php echo number_format_i18n( $pending_total, 2 ); ?>
        </div>
    </div>
</div>

<div class="am-table-card">
    <div class="am-table-card__header">
        <form method="get" action="<?php echo esc_url( $base_url ); ?>" class="am-table-filter">
            <input type="hidden" name="tab" value="payments">

            <input type="search" name="search" class="am-input" placeholder="Search by UTR, subscriber, code…" value="<?php echo esc_attr( $search_q ); ?>" style="width:260px;">

            <select name="status" class="am-select">
                <option value="">All Statuses</option>
                <option value="pending" <?php selected( $status_f, 'pending' ); ?>>Pending Verification</option>
                <option value="verified" <?php selected( $status_f, 'verified' ); ?>>Verified</option>
                <option value="rejected" <?php selected( $status_f, 'rejected' ); ?>>Rejected</option>
            </select>

            <button type="submit" class="am-btn am-btn--outline am-btn--sm">Filter</button>
            <?php if ( $search_q || $status_f ) : ?>
                <a href="<?php echo esc_url( add_query_arg( 'tab', 'payments', $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th>UTR / Reference</th>
                    <th>Subscriber</th>
                    <th>Amount (INR)</th>
                    <th>Method</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Verified By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $payments ) ) : ?>
                    <?php foreach ( $payments as $pay ) :
                        $status_cls = 'neutral';
                        if ( $pay->status === 'verified' ) $status_cls = 'success';
                        elseif ( $pay->status === 'pending' ) $status_cls = 'warning';
                        elseif ( $pay->status === 'rejected' ) $status_cls = 'danger';
                    ?>
                    <tr>
                        <td><code><?php echo esc_html( $pay->transaction_reference ); ?></code></td>
                        <td>
                            <?php if ( $pay->subscriber_name ) : ?>
                                <strong><?php echo esc_html( $pay->subscriber_name ); ?></strong><br>
                                <span style="font-size:11px;color:var(--am-text-muted);"><?php echo esc_html( $pay->subscriber_code ); ?></span>
                            <?php else : ?>
                                <span style="color:var(--am-text-muted);">Direct Payment</span>
                            <?php endif; ?>
                        </td>
                        <td><strong>₹<?php echo number_format_i18n( $pay->amount, 2 ); ?></strong></td>
                        <td><?php echo esc_html( $pay->payment_method ); ?></td>
                        <td><?php echo esc_html( date( 'M j, Y', strtotime( $pay->paid_at ?: $pay->submitted_at ) ) ); ?></td>
                        <td><span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>"><?php echo esc_html( ucfirst( $pay->status ) ); ?></span></td>
                        <td>
                            <?php if ( $pay->status === 'verified' && $pay->verifier_name ) : ?>
                                <span style="font-size:11px;"><?php echo esc_html( $pay->verifier_name ); ?><br><?php echo esc_html( date( 'M j, H:i', strtotime( $pay->verified_at ) ) ); ?></span>
                            <?php elseif ( $pay->status === 'rejected' ) : ?>
                                <span style="font-size:11px;color:var(--am-danger);"><?php echo esc_html( $pay->rejection_reason ?: 'Rejected' ); ?></span>
                            <?php else : ?>
                                <span style="font-size:11px;color:var(--am-text-muted);">Unverified</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ( $pay->status === 'pending' ) : ?>
                                <div style="display:flex;gap:4px;">
                                    <form method="post" action="" style="display:inline;">
                                        <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
                                        <input type="hidden" name="am_admin_action" value="verify_payment">
                                        <input type="hidden" name="payment_id" value="<?php echo esc_attr( $pay->id ); ?>">
                                        <button type="submit" class="am-btn am-btn--success am-btn--sm" onclick="return confirm('Confirm you have verified this transaction against actual bank records?');">
                                            Verify
                                        </button>
                                    </form>
                                    <button type="button" class="am-btn am-btn--danger am-btn--sm" data-open-modal="reject-payment-modal" data-payment-id="<?php echo esc_attr( $pay->id ); ?>">
                                        Reject
                                    </button>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                            No payments found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Record Payment -->
<div class="am-modal" id="record-payment-modal" role="dialog" aria-modal="true" aria-labelledby="rec-pay-title">
    <div class="am-modal__dialog">
        <form method="post" action="">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="record_payment">

            <div class="am-modal__header">
                <h3 id="rec-pay-title" style="font-size:16px;font-weight:700;">Record Payment</h3>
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
                    <label>Notes</label>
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

<!-- Modal: Reject Payment -->
<div class="am-modal" id="reject-payment-modal" role="dialog" aria-modal="true" aria-labelledby="rej-pay-title">
    <div class="am-modal__dialog">
        <form method="post" action="">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="reject_payment">
            <input type="hidden" name="payment_id" value="">

            <div class="am-modal__header">
                <h3 id="rej-pay-title" style="font-size:16px;font-weight:700;">Reject Payment</h3>
                <button type="button" data-close-modal style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <div class="am-form-group">
                    <label>Reason for Rejection *</label>
                    <textarea name="rejection_reason" required rows="3" placeholder="e.g. Transaction reference not found in bank statement, amount mismatch, etc."></textarea>
                </div>
            </div>
            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="submit" class="am-btn am-btn--danger">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

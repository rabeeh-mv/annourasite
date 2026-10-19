<?php
/**
 * Dashboard View — Section 1
 *
 * Live KPI metrics, action queues, and recent activity.
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

// 1. Live Subscriptions KPIs
$table_subs = $wpdb->prefix . 'am_subscriptions';
$active_subs_total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE status = 'Active'" );
$pending_subs_total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE status = 'Pending Review'" );
$personal_subs = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE subscriber_type = 'personal' AND status = 'Active'" );
$student_subs = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE subscriber_type = 'student' AND status = 'Active'" );
$institution_subs = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE subscriber_type = 'institution' AND status = 'Active'" );

// 2. Financial KPIs
$table_pays = $wpdb->prefix . 'am_payments';
$verified_collections = (float) $wpdb->get_var( "SELECT SUM(amount) FROM $table_pays WHERE status = 'verified'" );
$pending_payments_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_pays WHERE status = 'pending'" );
$pending_payments_amount = (float) $wpdb->get_var( "SELECT SUM(amount) FROM $table_pays WHERE status = 'pending'" );

// Total agreed amount of active subscriptions
$total_agreed = (float) $wpdb->get_var( "SELECT SUM(agreed_amount) FROM $table_subs WHERE status = 'Active'" );
$outstanding_balance = max( 0, $total_agreed - $verified_collections );

// 3. Editorial & Issues KPIs
$table_issues = $wpdb->prefix . 'am_magazine_issues';
$published_issues = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_issues WHERE status = 'published'" );

$table_inbox = $wpdb->prefix . 'am_article_submissions';
$pending_inbox_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_inbox WHERE status = 'Received'" );

// Recent Pending Applications Queue
$recent_applications = $wpdb->get_results( "SELECT * FROM $table_subs WHERE status = 'Pending Review' ORDER BY id DESC LIMIT 5" );

// Recent Payments Awaiting Verification Queue
$recent_payments = $wpdb->get_results( "SELECT p.*, s.name as subscriber_name, s.subscriber_code FROM $table_pays p LEFT JOIN $table_subs s ON p.subscription_id = s.id WHERE p.status = 'pending' ORDER BY p.id DESC LIMIT 5" );
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Executive Dashboard</h1>
        <p class="am-page-desc">Live overview of magazine subscriptions, verified revenue, issue delivery, and editorial queue.</p>
    </div>
</div>

<!-- ═══════ KPI METRICS ═══════ -->
<div class="am-kpi-grid">
    <div class="am-kpi-card">
        <div class="am-kpi-card__label">Active Subscriptions</div>
        <div class="am-kpi-card__val"><?php echo number_format_i18n( $active_subs_total ); ?></div>
        <div class="am-kpi-card__sub">
            Personal: <?php echo $personal_subs; ?> &bull; Student: <?php echo $student_subs; ?> &bull; Inst: <?php echo $institution_subs; ?>
        </div>
    </div>

    <div class="am-kpi-card">
        <div class="am-kpi-card__label">Pending Applications</div>
        <div class="am-kpi-card__val" style="color:<?php echo $pending_subs_total > 0 ? 'var(--am-warning)' : 'inherit'; ?>;">
            <?php echo number_format_i18n( $pending_subs_total ); ?>
        </div>
        <div class="am-kpi-card__sub">Awaiting staff review &amp; approval</div>
    </div>

    <div class="am-kpi-card">
        <div class="am-kpi-card__label">Verified Collections (INR)</div>
        <div class="am-kpi-card__val" style="color:var(--am-success);">
            ₹<?php echo number_format_i18n( $verified_collections, 2 ); ?>
        </div>
        <div class="am-kpi-card__sub">Cleared &amp; verified by payment staff</div>
    </div>

    <div class="am-kpi-card">
        <div class="am-kpi-card__label">Outstanding Balance</div>
        <div class="am-kpi-card__val">
            ₹<?php echo number_format_i18n( $outstanding_balance, 2 ); ?>
        </div>
        <div class="am-kpi-card__sub">Agreed fees minus verified payments</div>
    </div>

    <div class="am-kpi-card">
        <div class="am-kpi-card__label">Payments To Verify</div>
        <div class="am-kpi-card__val" style="color:<?php echo $pending_payments_count > 0 ? 'var(--am-warning)' : 'inherit'; ?>;">
            <?php echo number_format_i18n( $pending_payments_count ); ?>
        </div>
        <div class="am-kpi-card__sub">Total: ₹<?php echo number_format_i18n( $pending_payments_amount, 2 ); ?></div>
    </div>

    <div class="am-kpi-card">
        <div class="am-kpi-card__label">Article Inbox</div>
        <div class="am-kpi-card__val">
            <?php echo number_format_i18n( $pending_inbox_count ); ?>
        </div>
        <div class="am-kpi-card__sub">Submissions awaiting review</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">

    <!-- ── Queue 1: Pending Subscription Applications ── -->
    <div class="am-table-card">
        <div class="am-table-card__header">
            <h2 class="am-table-card__title">Applications Awaiting Review</h2>
            <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'subscriptions', 'status' => 'Pending Review' ], $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">View All</a>
        </div>
        <div class="am-table-responsive">
            <table class="am-data-table">
                <thead>
                    <tr>
                        <th>Ref</th>
                        <th>Applicant</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( ! empty( $recent_applications ) ) : ?>
                        <?php foreach ( $recent_applications as $app ) : ?>
                        <tr>
                            <td><code><?php echo esc_html( $app->subscriber_code ); ?></code></td>
                            <td>
                                <strong><?php echo esc_html( $app->name ); ?></strong><br>
                                <span style="font-size:11px;color:var(--am-text-muted);"><?php echo esc_html( $app->phone ); ?></span>
                            </td>
                            <td><span class="am-status-badge am-status-badge--neutral"><?php echo esc_html( ucfirst( $app->subscriber_type ) ); ?></span></td>
                            <td><?php echo esc_html( date( 'M j, Y', strtotime( $app->created_at ) ) ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'subscriptions', 'search' => $app->subscriber_code ], $base_url ) ); ?>" class="am-btn am-btn--primary am-btn--sm">Review</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="5" style="text-align:center;padding:24px;color:var(--am-text-muted);">
                                No pending applications. All caught up!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Queue 2: Pending Payments Awaiting Verification ── -->
    <div class="am-table-card">
        <div class="am-table-card__header">
            <h2 class="am-table-card__title">Payments Awaiting Verification</h2>
            <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'payments', 'status' => 'pending' ], $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">View All</a>
        </div>
        <div class="am-table-responsive">
            <table class="am-data-table">
                <thead>
                    <tr>
                        <th>Txn Ref</th>
                        <th>Subscriber</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( ! empty( $recent_payments ) ) : ?>
                        <?php foreach ( $recent_payments as $pay ) : ?>
                        <tr>
                            <td><code><?php echo esc_html( $pay->transaction_reference ); ?></code></td>
                            <td><?php echo esc_html( $pay->subscriber_name ?: 'Direct' ); ?></td>
                            <td><strong>₹<?php echo number_format_i18n( $pay->amount, 2 ); ?></strong></td>
                            <td><?php echo esc_html( date( 'M j, Y', strtotime( $pay->submitted_at ) ) ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'payments', 'search' => $pay->transaction_reference ], $base_url ) ); ?>" class="am-btn am-btn--success am-btn--sm">Verify</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="5" style="text-align:center;padding:24px;color:var(--am-text-muted);">
                                No unverified payment submissions.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

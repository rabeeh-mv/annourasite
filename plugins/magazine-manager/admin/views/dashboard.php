<?php
/**
 * Dashboard View — Executive Overview
 *
 * Live KPI metrics, action queues, and recent activity.
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

// 1. Subscription KPIs
$table_subs        = $wpdb->prefix . 'am_subscriptions';
$active_subs_total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE status = 'Active'" );
$pending_subs_total= (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE status = 'Pending Review'" );
$personal_subs     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE subscriber_type = 'personal' AND status = 'Active'" );
$student_subs      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE subscriber_type = 'student' AND status = 'Active'" );
$institution_subs  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_subs WHERE subscriber_type = 'institution' AND status = 'Active'" );

// 2. Financial KPIs
$table_pays             = $wpdb->prefix . 'am_payments';
$verified_collections   = (float) $wpdb->get_var( "SELECT SUM(amount) FROM $table_pays WHERE status = 'verified'" );
$pending_payments_count = (int)   $wpdb->get_var( "SELECT COUNT(*) FROM $table_pays WHERE status = 'pending'" );
$pending_payments_amount= (float) $wpdb->get_var( "SELECT SUM(amount) FROM $table_pays WHERE status = 'pending'" );
$total_agreed           = (float) $wpdb->get_var( "SELECT SUM(agreed_amount) FROM $table_subs WHERE status = 'Active'" );
$outstanding_balance    = max( 0, $total_agreed - $verified_collections );

// 3. Editorial KPIs
$table_inbox       = $wpdb->prefix . 'am_article_submissions';
$pending_inbox_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_inbox WHERE status IN ('Submitted', 'Received')" );

// Queue data
$recent_applications = $wpdb->get_results( "SELECT * FROM $table_subs WHERE status = 'Pending Review' ORDER BY id DESC LIMIT 6" );
$recent_payments     = $wpdb->get_results( "SELECT p.*, s.name as subscriber_name, s.subscriber_code FROM $table_pays p LEFT JOIN $table_subs s ON p.subscription_id = s.id WHERE p.status = 'pending' ORDER BY p.id DESC LIMIT 6" );
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Executive Dashboard</h1>
        <p class="am-page-desc">Live overview of subscriptions, revenue, issue delivery, and editorial queue.</p>
    </div>
    <div class="am-page-header__actions">
        <a href="<?php echo esc_url( add_query_arg( 'tab', 'subscriptions', $base_url ) ); ?>" class="am-btn am-btn--primary">
            + Add Subscriber
        </a>
    </div>
</div>

<!-- ═══ KPI METRICS ═══ -->
<div class="am-kpi-grid">

    <div class="am-kpi-card am-kpi-card--accent">
        <div class="am-kpi-card__header">
            <span class="am-kpi-card__label">Active Subscriptions</span>
            <span class="am-kpi-card__icon am-kpi-card__icon--accent">👥</span>
        </div>
        <div class="am-kpi-card__val"><?php echo number_format_i18n( $active_subs_total ); ?></div>
        <div class="am-kpi-card__sub">Personal: <?php echo $personal_subs; ?> &bull; Student: <?php echo $student_subs; ?> &bull; Inst: <?php echo $institution_subs; ?></div>
    </div>

    <div class="am-kpi-card am-kpi-card--warning">
        <div class="am-kpi-card__header">
            <span class="am-kpi-card__label">Pending Applications</span>
            <span class="am-kpi-card__icon am-kpi-card__icon--warning">⏳</span>
        </div>
        <div class="am-kpi-card__val <?php echo $pending_subs_total > 0 ? 'am-kpi-card__val--warning' : ''; ?>">
            <?php echo number_format_i18n( $pending_subs_total ); ?>
        </div>
        <div class="am-kpi-card__sub">Awaiting staff review &amp; approval</div>
    </div>

    <div class="am-kpi-card am-kpi-card--success">
        <div class="am-kpi-card__header">
            <span class="am-kpi-card__label">Verified Collections</span>
            <span class="am-kpi-card__icon am-kpi-card__icon--success">₹</span>
        </div>
        <div class="am-kpi-card__val am-kpi-card__val--success">
            ₹<?php echo number_format_i18n( $verified_collections, 2 ); ?>
        </div>
        <div class="am-kpi-card__sub">Cleared &amp; verified by payment staff</div>
    </div>

    <div class="am-kpi-card">
        <div class="am-kpi-card__header">
            <span class="am-kpi-card__label">Outstanding Balance</span>
            <span class="am-kpi-card__icon am-kpi-card__icon--info">📋</span>
        </div>
        <div class="am-kpi-card__val">₹<?php echo number_format_i18n( $outstanding_balance, 2 ); ?></div>
        <div class="am-kpi-card__sub">Agreed fees minus verified payments</div>
    </div>

    <div class="am-kpi-card am-kpi-card--danger">
        <div class="am-kpi-card__header">
            <span class="am-kpi-card__label">Payments To Verify</span>
            <span class="am-kpi-card__icon am-kpi-card__icon--danger">💳</span>
        </div>
        <div class="am-kpi-card__val <?php echo $pending_payments_count > 0 ? 'am-kpi-card__val--danger' : ''; ?>">
            <?php echo number_format_i18n( $pending_payments_count ); ?>
        </div>
        <div class="am-kpi-card__sub">Total: ₹<?php echo number_format_i18n( $pending_payments_amount, 2 ); ?></div>
    </div>

    <div class="am-kpi-card">
        <div class="am-kpi-card__header">
            <span class="am-kpi-card__label">Article Inbox</span>
            <span class="am-kpi-card__icon am-kpi-card__icon--info">📥</span>
        </div>
        <div class="am-kpi-card__val"><?php echo number_format_i18n( $pending_inbox_count ); ?></div>
        <div class="am-kpi-card__sub">Submissions awaiting editorial review</div>
    </div>

</div>

<!-- ═══ QUICK ACTIONS ═══ -->
<div class="am-quick-actions">
    <div>
        <div class="am-quick-actions__label">Quick Management Tasks</div>
        <div class="am-quick-actions__sub">Fast access to daily editorial and financial operations</div>
    </div>
    <div class="am-quick-actions__btns">
        <a href="<?php echo esc_url( add_query_arg( 'tab', 'subscriptions', $base_url ) ); ?>" class="am-quick-btn am-quick-btn--accent">
            <span>+</span> Add Subscriber
        </a>
        <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'payments', 'status' => 'pending' ], $base_url ) ); ?>" class="am-quick-btn">
            <span>💳</span> Verify Payments <?php if ( $pending_payments_count ) echo '(' . $pending_payments_count . ')'; ?>
        </a>
        <a href="<?php echo esc_url( add_query_arg( 'tab', 'issues', $base_url ) ); ?>" class="am-quick-btn">
            <span>📦</span> Schedule Issue
        </a>
        <a href="<?php echo esc_url( add_query_arg( 'tab', 'inbox', $base_url ) ); ?>" class="am-quick-btn">
            <span>📥</span> Review Submissions <?php if ( $pending_inbox_count ) echo '(' . $pending_inbox_count . ')'; ?>
        </a>
    </div>
</div>

<!-- ═══ QUEUES ═══ -->
<div class="am-dashboard-grid">

    <!-- Left: Pending Applications -->
    <div>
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
                                    <span class="am-text-faint am-text-xs"><?php echo esc_html( $app->phone ); ?></span>
                                </td>
                                <td><span class="am-badge am-badge--neutral"><?php echo esc_html( ucfirst( $app->subscriber_type ) ); ?></span></td>
                                <td class="am-text-muted am-text-xs"><?php echo esc_html( date( 'M j, Y', strtotime( $app->created_at ) ) ); ?></td>
                                <td>
                                    <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'subscriptions', 'search' => $app->subscriber_code ], $base_url ) ); ?>" class="am-btn am-btn--primary am-btn--sm">Review</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5">
                                    <div class="am-empty-state">
                                        <div class="am-empty-state__icon">✅</div>
                                        <div class="am-empty-state__title">All caught up!</div>
                                        <div class="am-empty-state__desc">No pending applications to review.</div>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pending Payments -->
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
                                <td class="am-text-muted am-text-xs"><?php echo esc_html( date( 'M j, Y', strtotime( $pay->submitted_at ) ) ); ?></td>
                                <td>
                                    <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'payments', 'search' => $pay->transaction_reference ], $base_url ) ); ?>" class="am-btn am-btn--success am-btn--sm">Verify</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5">
                                    <div class="am-empty-state">
                                        <div class="am-empty-state__icon">✅</div>
                                        <div class="am-empty-state__title">All clear!</div>
                                        <div class="am-empty-state__desc">No unverified payment submissions.</div>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right: Summary panel -->
    <div>
        <div class="am-card am-mb-20">
            <div class="am-card__header">
                <h3 class="am-card__title"><span class="am-card__title-icon">📊</span> Subscription Breakdown</h3>
            </div>
            <div class="am-card__body">
                <div class="am-stat-row">
                    <div class="am-stat-cell">
                        <div class="am-stat-cell__val am-text-accent"><?php echo $personal_subs; ?></div>
                        <div class="am-stat-cell__label">Personal</div>
                    </div>
                    <div class="am-stat-cell">
                        <div class="am-stat-cell__val" style="color:var(--am-info);"><?php echo $student_subs; ?></div>
                        <div class="am-stat-cell__label">Student</div>
                    </div>
                    <div class="am-stat-cell">
                        <div class="am-stat-cell__val am-text-success"><?php echo $institution_subs; ?></div>
                        <div class="am-stat-cell__label">Institution</div>
                    </div>
                </div>

                <?php if ( $total_agreed > 0 ) :
                    $collection_rate = round( ( $verified_collections / $total_agreed ) * 100 );
                ?>
                <div style="margin-top:14px;">
                    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px;">
                        <span class="am-text-muted">Collection Rate</span>
                        <strong class="am-text-success"><?php echo $collection_rate; ?>%</strong>
                    </div>
                    <div class="am-progress">
                        <div class="am-progress__fill am-progress__fill--success" style="width:<?php echo min( 100, $collection_rate ); ?>%;"></div>
                    </div>
                    <div class="am-text-xs am-text-faint" style="margin-top:4px;">
                        ₹<?php echo number_format_i18n( $verified_collections, 0 ); ?> verified of ₹<?php echo number_format_i18n( $total_agreed, 0 ); ?> agreed
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="am-card">
            <div class="am-card__header">
                <h3 class="am-card__title"><span class="am-card__title-icon">🔗</span> Quick Links</h3>
            </div>
            <div class="am-card__body" style="padding:10px 12px;">
                <?php
                $links = [
                    [ 'label' => 'Manage All Subscriptions', 'tab' => 'subscriptions', 'icon' => '👥' ],
                    [ 'label' => 'Verify Pending Payments',  'tab' => 'payments',      'icon' => '💳' ],
                    [ 'label' => 'Manage Magazine Issues',   'tab' => 'issues',        'icon' => '📦' ],
                    [ 'label' => 'Review Article Inbox',     'tab' => 'inbox',         'icon' => '📥' ],
                    [ 'label' => 'Events & Updates',         'tab' => 'events-updates','icon' => '🗓️' ],
                    [ 'label' => 'Subscription Plan Settings','tab' => 'settings',     'icon' => '⚙️' ],
                ];
                foreach ( $links as $link ) : ?>
                <a href="<?php echo esc_url( add_query_arg( 'tab', $link['tab'], $base_url ) ); ?>"
                   style="display:flex;align-items:center;gap:10px;padding:9px 8px;border-radius:7px;color:var(--am-text-2);font-size:13px;font-weight:500;text-decoration:none;transition:background 0.15s;">
                    <span style="font-size:15px;width:22px;text-align:center;"><?php echo esc_html( $link['icon'] ); ?></span>
                    <span><?php echo esc_html( $link['label'] ); ?></span>
                    <span style="margin-left:auto;color:var(--am-text-faint);">→</span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>

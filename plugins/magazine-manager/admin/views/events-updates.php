<?php
/**
 * Events & Updates Management — Section 5
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_manage_content' );

$subview = sanitize_key( $_GET['subview'] ?? 'events' );

// Query events or updates
$cpt = ( $subview === 'updates' ) ? 'am_update' : 'am_event';
$items = get_posts( [
    'post_type'      => $cpt,
    'post_status'    => [ 'publish', 'draft', 'future' ],
    'posts_per_page' => 30,
] );
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Events &amp; Updates Management</h1>
        <p class="am-page-desc">Schedule editorial announcements, statements, and community events.</p>
    </div>
    <div>
        <?php if ( $subview === 'updates' ) : ?>
            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=am_update' ) ); ?>" class="am-btn am-btn--primary" target="_blank">
                + New Announcement / Update
            </a>
        <?php else : ?>
            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=am_event' ) ); ?>" class="am-btn am-btn--primary" target="_blank">
                + New Event
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Switcher -->
<div style="display:flex;gap:8px;margin-bottom:20px;">
    <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'events-updates', 'subview' => 'events' ], $base_url ) ); ?>"
       class="am-btn <?php echo $subview === 'events' ? 'am-btn--primary' : 'am-btn--outline'; ?>">
        Events (الفعاليات)
    </a>
    <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'events-updates', 'subview' => 'updates' ], $base_url ) ); ?>"
       class="am-btn <?php echo $subview === 'updates' ? 'am-btn--primary' : 'am-btn--outline'; ?>">
        Updates &amp; Announcements (المستجدات)
    </a>
</div>

<div class="am-table-card">
    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <?php if ( $subview === 'events' ) : ?>
                        <th>Event Date &amp; Time</th>
                        <th>Venue / Link</th>
                    <?php else : ?>
                        <th>Date Published</th>
                        <th>Pinned</th>
                    <?php endif; ?>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $items ) ) : ?>
                    <?php foreach ( $items as $item ) :
                        $edit_url = get_edit_post_link( $item->ID );
                        $view_url = get_permalink( $item->ID );
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html( $item->post_title ); ?></strong>
                        </td>
                        <?php if ( $subview === 'events' ) :
                            $e_date = get_post_meta( $item->ID, '_am_event_date', true );
                            $e_time = get_post_meta( $item->ID, '_am_event_time', true );
                            $e_venue = get_post_meta( $item->ID, '_am_event_venue', true );
                        ?>
                            <td><?php echo esc_html( $e_date ? date( 'M j, Y', strtotime( $e_date ) ) : '—' ); ?> <?php echo esc_html( $e_time ); ?></td>
                            <td><?php echo esc_html( $e_venue ?: 'Online' ); ?></td>
                        <?php else :
                            $pinned = get_post_meta( $item->ID, '_am_update_pinned', true );
                        ?>
                            <td><?php echo esc_html( get_the_date( 'M j, Y', $item->ID ) ); ?></td>
                            <td><?php echo $pinned ? '<span class="am-status-badge am-status-badge--success">Pinned</span>' : 'No'; ?></td>
                        <?php endif; ?>
                        <td>
                            <span class="am-status-badge am-status-badge--<?php echo $item->post_status === 'publish' ? 'success' : 'neutral'; ?>">
                                <?php echo esc_html( ucfirst( $item->post_status ) ); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:4px;">
                                <a href="<?php echo esc_url( $edit_url ); ?>" class="am-btn am-btn--outline am-btn--sm" target="_blank">Edit</a>
                                <a href="<?php echo esc_url( $view_url ); ?>" class="am-btn am-btn--outline am-btn--sm" target="_blank">View</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="5" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                            No <?php echo esc_html( $subview ); ?> found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

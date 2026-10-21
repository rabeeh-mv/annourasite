<?php
/**
 * Custom Post Types Registration (Events, Updates, Packets)
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AM_CPT {

    public static function register() {
        // 1. Events — الفعاليات
        register_post_type( 'am_event', [
            'labels' => [
                'name'               => __( 'الفعاليات', 'magazine-manager' ),
                'singular_name'      => __( 'فعالية', 'magazine-manager' ),
                'add_new'            => __( 'إضافة فعالية جديدة', 'magazine-manager' ),
                'add_new_item'       => __( 'إضافة فعالية جديدة', 'magazine-manager' ),
                'edit_item'          => __( 'تعديل الفعالية', 'magazine-manager' ),
                'new_item'           => __( 'فعالية جديدة', 'magazine-manager' ),
                'view_item'          => __( 'عرض الفعالية', 'magazine-manager' ),
                'search_items'       => __( 'البحث في الفعاليات', 'magazine-manager' ),
                'not_found'          => __( 'لم يتم العثور على فعاليات', 'magazine-manager' ),
            ],
            'public'              => true,
            'has_archive'         => false,
            'rewrite'             => [ 'slug' => 'event', 'with_front' => false ],
            'menu_icon'           => 'dashicons-calendar-alt',
            'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
            'show_in_rest'        => true,
        ] );

        // 2. Updates — المستجدات
        register_post_type( 'am_update', [
            'labels' => [
                'name'               => __( 'المستجدات والإعلانات', 'magazine-manager' ),
                'singular_name'      => __( 'مستجد / إعلان', 'magazine-manager' ),
                'add_new'            => __( 'إضافة إعلان جديد', 'magazine-manager' ),
                'add_new_item'       => __( 'إضافة إعلان جديد', 'magazine-manager' ),
                'edit_item'          => __( 'تعديل الإعلان', 'magazine-manager' ),
                'new_item'           => __( 'إعلان جديد', 'magazine-manager' ),
                'view_item'          => __( 'عرض الإعلان', 'magazine-manager' ),
                'search_items'       => __( 'البحث في المستجدات', 'magazine-manager' ),
                'not_found'          => __( 'لم يتم العثور على مستجدات', 'magazine-manager' ),
            ],
            'public'              => true,
            'has_archive'         => false,
            'rewrite'             => [ 'slug' => 'update', 'with_front' => false ],
            'menu_icon'           => 'dashicons-megaphone',
            'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
            'show_in_rest'        => true,
        ] );

        // 3. Packets — الحزم والموارد
        register_post_type( 'am_packet', [
            'labels' => [
                'name'               => __( 'الحزم والموارد', 'magazine-manager' ),
                'singular_name'      => __( 'حزمة موارد', 'magazine-manager' ),
                'add_new'            => __( 'إضافة حزمة جديدة', 'magazine-manager' ),
                'add_new_item'       => __( 'إضافة حزمة موارد جديدة', 'magazine-manager' ),
                'edit_item'          => __( 'تعديل الحزمة', 'magazine-manager' ),
                'new_item'           => __( 'حزمة جديدة', 'magazine-manager' ),
                'view_item'          => __( 'عرض الحزمة', 'magazine-manager' ),
                'search_items'       => __( 'البحث في الحزم', 'magazine-manager' ),
                'not_found'          => __( 'لم يتم العثور على حزم', 'magazine-manager' ),
            ],
            'public'              => true,
            'has_archive'         => false,
            'rewrite'             => [ 'slug' => 'packet', 'with_front' => false ],
            'menu_icon'           => 'dashicons-portfolio',
            'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
            'show_in_rest'        => true,
        ] );

        // Taxonomy for Packets
        register_taxonomy( 'am_packet_category', 'am_packet', [
            'labels' => [
                'name'          => __( 'تصنيفات الحزم', 'magazine-manager' ),
                'singular_name' => __( 'تصنيف الحزمة', 'magazine-manager' ),
            ],
            'hierarchical'      => true,
            'public'            => true,
            'show_in_rest'      => true,
            'rewrite'           => [ 'slug' => 'packet-category' ],
        ] );

        // 4. Meta box for connecting Articles to Magazine Issues
        add_action( 'add_meta_boxes', [ __CLASS__, 'add_issue_metabox' ] );
        add_action( 'save_post', [ __CLASS__, 'save_issue_metabox' ] );
    }

    /**
     * Add Meta Box to Articles ('post')
     */
    public static function add_issue_metabox() {
        add_meta_box(
            'am_magazine_issue_box',
            __( 'عدد المجلة — Magazine Issue', 'magazine-manager' ),
            [ __CLASS__, 'render_issue_metabox' ],
            'post',
            'side',
            'high'
        );
    }

    /**
     * Render Magazine Issue Meta Box
     */
    public static function render_issue_metabox( $post ) {
        wp_nonce_field( 'am_issue_metabox_nonce', 'am_issue_nonce' );

        $current_issue = (int) get_post_meta( $post->ID, '_am_magazine_issue_id', true );
        $current_page  = get_post_meta( $post->ID, '_am_article_issue_page', true );

        $issues = class_exists( 'AM_Issues' ) ? AM_Issues::get_all() : [];
        ?>
        <div style="direction:rtl;text-align:right;">
            <p style="margin-bottom:6px;font-size:13px;font-weight:600;">
                <label for="am_magazine_issue_id"><?php esc_html_e( 'اختر عدد المجلة التابع له هذا المقال:', 'magazine-manager' ); ?></label>
            </p>
            <select name="am_magazine_issue_id" id="am_magazine_issue_id" style="width:100%;margin-bottom:12px;">
                <option value="0"><?php esc_html_e( '— مقال مستقل / غير مرتبط بعدد —', 'magazine-manager' ); ?></option>
                <?php foreach ( $issues as $issue ) : 
                    $is_pub = ( $issue->status === 'published' );
                ?>
                <option value="<?php echo esc_attr( $issue->id ); ?>" <?php selected( $current_issue, $issue->id ); ?>>
                    العدد <?php echo esc_html( $issue->issue_number ); ?>: <?php echo esc_html( $issue->title ); ?> <?php echo $is_pub ? '(منشور)' : '(مسودة)'; ?>
                </option>
                <?php endforeach; ?>
            </select>

            <p style="margin-bottom:6px;font-size:13px;font-weight:600;">
                <label for="am_article_issue_page"><?php esc_html_e( 'رقم الصفحة في النسخة المطبوعة (اختياري):', 'magazine-manager' ); ?></label>
            </p>
            <input type="text" name="am_article_issue_page" id="am_article_issue_page" value="<?php echo esc_attr( $current_page ); ?>" placeholder="مثال: 24 أو 24-28" style="width:100%;margin-bottom:6px;">
            <p class="description" style="font-size:11px;color:#666;">
                <?php esc_html_e( 'عند ربط المقال بعدد، سيظهر تلقائياً في صفحة ذلك العدد وقائمة محتوياته.', 'magazine-manager' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Save Magazine Issue Meta Box Data
     */
    public static function save_issue_metabox( $post_id ) {
        if ( ! isset( $_POST['am_issue_nonce'] ) || ! wp_verify_nonce( $_POST['am_issue_nonce'], 'am_issue_metabox_nonce' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        if ( isset( $_POST['am_magazine_issue_id'] ) ) {
            $issue_id = absint( $_POST['am_magazine_issue_id'] );
            if ( $issue_id > 0 ) {
                update_post_meta( $post_id, '_am_magazine_issue_id', $issue_id );
            } else {
                delete_post_meta( $post_id, '_am_magazine_issue_id' );
            }
        }

        if ( isset( $_POST['am_article_issue_page'] ) ) {
            $page_val = sanitize_text_field( $_POST['am_article_issue_page'] );
            if ( $page_val !== '' ) {
                update_post_meta( $post_id, '_am_article_issue_page', $page_val );
            } else {
                delete_post_meta( $post_id, '_am_article_issue_page' );
            }
        }
    }
}

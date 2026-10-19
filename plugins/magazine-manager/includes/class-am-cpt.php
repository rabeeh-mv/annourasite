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
    }
}

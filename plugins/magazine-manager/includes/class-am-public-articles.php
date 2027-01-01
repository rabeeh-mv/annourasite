<?php
/**
 * Public website articles, managed exclusively by authorized editorial staff
 * through the custom dashboard. This does not access the manuscript inbox.
 *
 * @package MagazineManager
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class AM_Public_Articles {
    public static function types() {
        return [
            'poetry' => 'قصيدة',
            'short-story' => 'قصة قصيرة',
            'essay' => 'مقالة',
            'serialized-novel' => 'رواية مسلسلة',
            'interview' => 'حوار',
            'criticism-review' => 'نقد ومراجعات',
        ];
    }

    public static function seed_categories() {
        if ( '1' === get_option( 'am_public_article_categories_version' ) ) return;
        foreach ( [ 'ثقافة', 'أدب', 'ترجمة' ] as $name ) {
            if ( ! term_exists( $name, 'category' ) && is_wp_error( wp_insert_term( $name, 'category' ) ) ) return;
        }
        update_option( 'am_public_article_categories_version', '1', false );
    }

    public static function get( $id ) {
        $post = get_post( $id );
        // Do not expose old inbox-converted drafts in the simplified publisher.
        if ( ! $post || 'post' !== $post->post_type || ! in_array( $post->post_status, [ 'draft', 'publish', 'future', 'pending', 'private' ], true ) || metadata_exists( 'post', $id, '_am_submission_ref' ) ) return null;
        return $post;
    }

    public static function writer( $post ) {
        $writer = get_post_meta( $post->ID, '_am_writer_name', true );
        return '' !== $writer ? $writer : get_the_author_meta( 'display_name', $post->post_author );
    }

    public static function save( $data, $files ) {
        $id = absint( $data['article_id'] ?? 0 );
        $post = $id ? self::get( $id ) : null;
        if ( $id && ! $post ) return new WP_Error( 'invalid_article', 'Public article not found.' );

        $title = sanitize_text_field( $data['title'] ?? '' );
        $writer = sanitize_text_field( $data['writer_name'] ?? '' );
        $type = sanitize_key( $data['content_type'] ?? '' );
        $content = wp_kses_post( $data['content'] ?? '' );
        $category = absint( $data['article_category'] ?? 0 );
        $new_category = sanitize_text_field( $data['new_category'] ?? '' );
        $issue = absint( $data['magazine_issue_id'] ?? 0 );
        $action = sanitize_key( $data['save_as'] ?? 'draft' );
        if ( ! in_array( $action, [ 'draft', 'publish', 'keep' ], true ) ) return new WP_Error( 'invalid_status', 'Choose a valid publishing action.' );
        $status = 'keep' === $action && $post ? $post->post_status : ( 'publish' === $action ? 'publish' : 'draft' );
        if ( '' === $title ) return new WP_Error( 'missing_title', 'Enter an article title.' );
        if ( $type && ! array_key_exists( $type, self::types() ) ) return new WP_Error( 'invalid_type', 'Choose one of the six content types.' );
        if ( $issue && ! AM_Issues::get( $issue ) ) return new WP_Error( 'invalid_issue', 'The selected magazine edition does not exist.' );
        if ( $category && ! term_exists( $category, 'category' ) ) return new WP_Error( 'invalid_category', 'Choose an existing category.' );
        if ( in_array( $status, [ 'publish', 'future', 'private' ], true ) && ( '' === $writer || ! $type || ( ! $category && ! $new_category ) || '' === trim( html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' ) ) ) ) {
            return new WP_Error( 'missing_fields', 'Add the writer, content type, category and article text before publishing.' );
        }

        if ( $new_category ) {
            $term = term_exists( $new_category, 'category' );
            if ( ! $term ) $term = wp_insert_term( $new_category, 'category' );
            if ( is_wp_error( $term ) ) return $term;
            $category = (int) ( is_array( $term ) ? $term['term_id'] : $term );
        }

        // Upload via WordPress's actual image validation and media library.
        $image = 0;
        if ( ! empty( $files['article_image']['name'] ) ) {
            if ( ! current_user_can( 'upload_files' ) ) return new WP_Error( 'image_permission', 'You are not allowed to upload images.' );
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $image = media_handle_upload( 'article_image', 0, [], [
                'test_form' => false,
                'mimes' => [ 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'avif' => 'image/avif' ],
            ] );
            if ( is_wp_error( $image ) ) return $image;
            if ( ! wp_attachment_is_image( $image ) ) {
                wp_delete_attachment( $image, true );
                return new WP_Error( 'invalid_image', 'Choose a supported image file.' );
            }
        }

        // Preserve existing categories if the selected category has not changed.
        $categories = $category ? [ $category ] : [];
        if ( $post && $category && ! $new_category ) {
            $existing = wp_get_post_categories( $id );
            if ( in_array( $category, $existing, true ) ) $categories = $existing;
        }
        $previous_issue = $id ? (int) get_post_meta( $id, '_am_magazine_issue_id', true ) : 0;
        $record = [
            'post_type' => 'post',
            'post_title' => $title,
            'post_content' => $content,
            'post_status' => $status,
            'post_category' => $categories,
            'meta_input' => [
                '_am_writer_name' => $writer,
                '_am_content_type' => $type,
                '_am_magazine_issue_id' => $issue,
            ],
        ];
        if ( $id ) {
            $record['ID'] = $id;
        } else {
            $record['post_author'] = get_current_user_id();
        }
        // Explicit Publish now should not inherit a future publication date.
        if ( 'publish' === $action && $post && 'future' === $post->post_status ) {
            $record['post_date'] = current_time( 'mysql' );
            $record['post_date_gmt'] = current_time( 'mysql', true );
        }
        $saved = $id ? wp_update_post( wp_slash( $record ), true ) : wp_insert_post( wp_slash( $record ), true );
        if ( is_wp_error( $saved ) || ! $saved ) {
            if ( $image ) wp_delete_attachment( $image, true );
            return is_wp_error( $saved ) ? $saved : new WP_Error( 'save_failed', 'The article could not be saved.' );
        }
        if ( $previous_issue !== $issue ) delete_post_meta( $saved, '_am_article_issue_page' );
        if ( $image ) {
            set_post_thumbnail( $saved, $image );
        } elseif ( ! empty( $data['remove_image'] ) ) {
            delete_post_thumbnail( $saved );
        }
        return $saved;
    }
}

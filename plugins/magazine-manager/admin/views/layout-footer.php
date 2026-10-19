<?php
/**
 * Custom Admin Layout Footer
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
    </main><!-- /.am-admin-main -->

    <footer class="am-admin-footer">
        <div>
            Magazine Manager &bull; Version <?php echo esc_html( AM_PLUGIN_VERSION ); ?> &bull; Internal Operations Dashboard
        </div>
    </footer>

    <script src="<?php echo esc_url( AM_PLUGIN_URL . 'admin/assets/js/admin.js?v=' . AM_PLUGIN_VERSION ); ?>"></script>
</body>
</html>

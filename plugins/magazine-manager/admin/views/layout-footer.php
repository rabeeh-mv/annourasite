<?php
/**
 * Custom Admin Layout Footer — v2.0
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
        </main><!-- /.am-admin-main -->

        <footer class="am-admin-footer">
            <div>Magazine Manager &bull; v<?php echo esc_html( AM_PLUGIN_VERSION ); ?> &bull; Internal Operations Dashboard</div>
            <div><?php echo esc_html( date( 'l, F j, Y' ) ); ?></div>
        </footer>

    </div><!-- /.am-admin-content -->

</div><!-- /.am-admin-layout -->

<script src="<?php echo esc_url( AM_PLUGIN_URL . 'admin/assets/js/admin.js?v=' . AM_PLUGIN_VERSION ); ?>"></script>
</body>
</html>

<?php
/**
 * Xóa bảng test cũ rồi cài WordPress mới tinh. Chạy trong một tiến trình riêng: WooCommerce chỉ nạp
 * được khi WordPress đã cài xong.
 *
 * @package LuaCredits
 */

define( 'WP_INSTALLING', true );
require __DIR__ . '/config.php';

/** Không gửi thư báo có trang mới. */
function wp_new_blog_notification(): void {}

require ABSPATH . 'wp-settings.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';

// Chốt an toàn: chỉ xóa bảng của test.
if ( 'luatest_' !== $wpdb->prefix ) {
	exit( 1 );
}
foreach ( $wpdb->get_col( "SHOW TABLES LIKE 'luatest\\_%'" ) as $table ) {
	$wpdb->query( "DROP TABLE `$table`" ); // phpcs:ignore WordPress.DB
}

wp_install( 'Test', 'admin', 'admin@example.com', false, '', 'password' );
update_option( 'active_plugins', array( 'woocommerce/woocommerce.php', 'lua-credits/lua-credits.php' ) );
update_option( 'permalink_structure', '/%postname%/' );

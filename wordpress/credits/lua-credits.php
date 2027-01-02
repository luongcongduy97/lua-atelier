<?php
/**
 * Plugin Name:       Lua Credits
 * Description:       Sell credit packs with WooCommerce. Customers keep a credit balance and spend it on digital downloads.
 * Version:           0.2.0
 * Requires at least: 7.1
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Lụa Atelier
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lua-credits
 * Domain Path:       /languages
 *
 * Plugin này đứng riêng, không cần theme hay plugin Lụa Atelier. Chữ gốc là tiếng Anh, bản tiếng
 * Việt nằm trong languages/.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.2.0';

require_once __DIR__ . '/includes/schema.php';
require_once __DIR__ . '/includes/ledger.php';
require_once __DIR__ . '/includes/unlocks.php';
require_once __DIR__ . '/includes/storage.php';

/**
 * Đơn hàng của WooCommerce nằm ở bảng riêng (HPOS). Plugin đọc đơn bằng wc_get_order() nên chạy được
 * với bảng mới, nhưng phải khai báo thì WooCommerce mới biết.
 */
add_action(
	'before_woocommerce_init',
	static function (): void {
		foreach ( array( 'custom_order_tables', 'cart_checkout_blocks' ) as $feature ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( $feature, __FILE__, true );
		}
	}
);

/**
 * Phần còn lại cần WooCommerce. Thiếu nó thì plugin đứng yên: sổ tín dụng vẫn đọc được, trang không lỗi.
 */
function load(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	require_once __DIR__ . '/includes/packs.php';
	require_once __DIR__ . '/includes/orders.php';
	require_once __DIR__ . '/includes/checkout.php';
	require_once __DIR__ . '/includes/account.php';
	require_once __DIR__ . '/includes/drawings.php';
	require_once __DIR__ . '/includes/downloads.php';
	require_once __DIR__ . '/includes/return-to.php';
	require_once __DIR__ . '/includes/registration.php';
	require_once __DIR__ . '/includes/demo.php';
	require_once __DIR__ . '/includes/blocks.php';

	if ( is_admin() ) {
		require_once __DIR__ . '/includes/admin.php';
		require_once __DIR__ . '/includes/drawing-editor.php';
	}

	if ( is_admin() || ( defined( 'WP_CLI' ) && \WP_CLI ) ) {
		require_once __DIR__ . '/includes/preview.php';
	}

	if ( defined( 'WP_CLI' ) && \WP_CLI ) {
		require_once __DIR__ . '/includes/class-setup-command.php';
		\WP_CLI::add_command( 'lua-credits setup', Setup_Command::class );
	}
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\load' );

add_action(
	'init',
	static function (): void {
		load_plugin_textdomain( 'lua-credits', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	},
	1
);

register_activation_hook( __FILE__, __NAMESPACE__ . '\install_tables' );

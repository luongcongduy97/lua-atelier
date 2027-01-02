<?php
/**
 * Chế độ demo: thanh toán giả, không có đồng tiền thật nào di chuyển.
 *
 * Chỉ bật khi WordPress khai là môi trường `local`, như wp-env. Chép plugin sang trang thật thì file
 * này không làm gì: cổng giả biến mất, không ai lấy được tín dụng miễn phí.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress mặc định là `production` khi không khai gì, nên quên cấu hình thì demo vẫn tắt.
 */
function is_demo(): bool {
	return 'local' === wp_get_environment_type();
}

/** Câu báo dùng chung cho trang bán gói, trang thanh toán và trang tài khoản. */
function demo_notice(): string {
	return __( 'Demo only. No real money is charged, and no card number is asked for.', 'lua-credits' );
}

if ( ! is_demo() ) {
	return;
}

/**
 * Ở chế độ demo, cổng giả là cách trả tiền duy nhất. Chuyển khoản, séc hay cổng thật có cài cũng không hiện.
 *
 * @return string[]
 */
function demo_gateways(): array {
	require_once __DIR__ . '/class-demo-gateway.php';

	return array( Demo_Gateway::class );
}
add_filter( 'woocommerce_payment_gateways', __NAMESPACE__ . '\demo_gateways', PHP_INT_MAX );

/**
 * Khai báo cổng giả với trang thanh toán dạng khối.
 *
 * @param \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $registry Danh sách cổng.
 */
function register_demo_block_payment( $registry ): void {
	require_once __DIR__ . '/class-demo-block-payment.php';

	$registry->register( new Demo_Block_Payment() );
}
add_action( 'woocommerce_blocks_payment_method_type_registration', __NAMESPACE__ . '\register_demo_block_payment' );

/**
 * WooCommerce chúc mừng đơn hàng đầu tiên bằng một màn hình che hết trang. Đơn ở đây là đơn thử, và lúc
 * trình bày cho người khác xem thì nó chỉ gây rối.
 */
add_filter( 'wc_order_milestone_egg_enabled', '__return_false' );

<?php
/**
 * Cổng giả trên trang thanh toán dạng khối.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

defined( 'ABSPATH' ) || exit;

/**
 * Trang thanh toán mới là một ứng dụng JavaScript, nên cổng phải tự đăng ký phần giao diện của mình.
 * Việc "trả tiền" vẫn do Demo_Gateway::process_payment() làm ở server.
 */
final class Demo_Block_Payment extends AbstractPaymentMethodType {

	/**
	 * Trùng ID của cổng.
	 *
	 * @var string
	 */
	protected $name = 'lua_demo';

	/** Không có cài đặt nào để đọc. */
	public function initialize(): void {}

	/** Chỉ bật ở chế độ demo. */
	public function is_active(): bool {
		return is_demo();
	}

	/**
	 * File JavaScript của cổng. Dùng thư viện WooCommerce có sẵn trên trang nên không cần build.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles(): array {
		$file = 'assets/demo-gateway.js';
		wp_register_script(
			'lua-credits-demo-gateway',
			plugins_url( $file, __DIR__ ),
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element' ),
			(string) filemtime( dirname( __DIR__ ) . "/$file" ),
			true
		);

		return array( 'lua-credits-demo-gateway' );
	}

	/**
	 * Chữ hiện trên trang, đã dịch ở server.
	 *
	 * @return array<string, mixed>
	 */
	public function get_payment_method_data(): array {
		return array(
			'title'       => __( 'Demo payment', 'lua-credits' ),
			'description' => demo_notice(),
			'legend'      => __( 'Choose what happens', 'lua-credits' ),
			'field'       => 'lua_demo_result',
			'results'     => array(
				array(
					'value' => 'approve',
					'label' => __( 'Payment goes through', 'lua-credits' ),
				),
				array(
					'value' => 'decline',
					'label' => __( 'Payment is declined', 'lua-credits' ),
				),
			),
			'supports'    => array( 'products', 'refunds' ),
		);
	}
}

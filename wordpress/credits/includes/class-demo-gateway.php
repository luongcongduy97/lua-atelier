<?php
/**
 * Cổng thanh toán giả.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/**
 * Khách tự chọn kết quả: thành công hoặc bị từ chối. Nhờ vậy thử được cả trường hợp thẻ bị từ chối
 * mà không cần tài khoản ngân hàng nào.
 */
final class Demo_Gateway extends \WC_Payment_Gateway {

	public const ID = 'lua_demo';

	/** Ô chọn kết quả, dùng chung cho trang thanh toán cũ và mới. */
	public const RESULT_FIELD = 'lua_demo_result';

	/**
	 * Thông tin hiện ở trang quản trị và trang thanh toán.
	 */
	public function __construct() {
		$this->id                 = self::ID;
		$this->has_fields         = true;
		$this->enabled            = 'yes';
		$this->title              = __( 'Demo payment', 'lua-credits' );
		$this->description        = demo_notice();
		$this->method_title       = __( 'Demo payment', 'lua-credits' );
		$this->method_description = __( 'Only available when the site runs in the “local” environment. Real gateways are hidden.', 'lua-credits' );
		$this->supports           = array( 'products', 'refunds' );
	}

	/**
	 * Hai kết quả để chọn.
	 *
	 * @return array<string, string>
	 */
	public static function results(): array {
		return array(
			'approve' => __( 'Payment goes through', 'lua-credits' ),
			'decline' => __( 'Payment is declined', 'lua-credits' ),
		);
	}

	/**
	 * Ô chọn trên trang thanh toán kiểu cũ (shortcode). Trang dạng khối vẽ bằng assets/demo-gateway.js.
	 */
	public function payment_fields(): void {
		printf( '<div class="lua-credits-demo"><p>%s</p><fieldset><legend>%s</legend>', esc_html( $this->description ), esc_html__( 'Choose what happens', 'lua-credits' ) );
		foreach ( self::results() as $value => $label ) {
			printf(
				'<label><input type="radio" name="%1$s" value="%2$s" %3$s> %4$s</label>',
				esc_attr( self::RESULT_FIELD ),
				esc_attr( $value ),
				checked( $value, 'approve', false ),
				esc_html( $label )
			);
		}
		echo '</fieldset></div>';
	}

	/**
	 * "Trả tiền". WooCommerce đã kiểm tra nonce của trang thanh toán.
	 *
	 * @param int $order_id ID đơn.
	 * @return array{result: string, redirect?: string, message?: string}
	 */
	public function process_payment( $order_id ): array {
		$order  = wc_get_order( $order_id );
		$result = isset( $_POST[ self::RESULT_FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::RESULT_FIELD ] ) ) : 'approve'; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		// Chốt thứ hai: lớp này lỡ được nạp ở nơi khác thì cũng không duyệt đơn nào.
		if ( ! is_demo() || 'approve' !== $result ) {
			$message = __( 'The demo payment was declined. Nothing was charged and no credits were added.', 'lua-credits' );
			$order->update_status( 'failed', __( 'Demo payment declined.', 'lua-credits' ) );
			// Trang thanh toán dạng khối tự hiện `message`. Thêm câu báo vào phiên nữa thì nó kẹt lại đó, và
			// lần thử sau bị chặn vì vẫn còn lỗi cũ.
			if ( ! WC()->is_store_api_request() ) {
				wc_add_notice( $message, 'error' );
			}

			return array(
				'result'  => 'failure',
				'message' => $message,
			);
		}

		$order->payment_complete( 'demo-' . wp_generate_uuid4() );
		WC()->cart->empty_cart();

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Hoàn tiền giả: luôn thành công, để thử việc lấy lại tín dụng.
	 *
	 * @param int        $order_id ID đơn.
	 * @param float|null $amount   Số tiền.
	 * @param string     $reason   Lý do.
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ): bool {
		wc_get_order( $order_id )->add_order_note(
			/* translators: %s: amount of money. */
			sprintf( __( 'Demo refund of %s. No real money moved.', 'lua-credits' ), wp_strip_all_tags( wc_price( (float) $amount ) ) )
		);

		return true;
	}
}

<?php
/**
 * Đưa khách quay lại đúng bản vẽ họ đang xem, sau khi đăng ký hoặc mua tín dụng.
 *
 * Chỉ mang theo ID bản vẽ, không mang địa chỉ. Nhờ vậy không ai tạo được link đăng nhập của trang này mà
 * lại dẫn khách sang trang khác.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/** Tên trên địa chỉ. */
const RETURN_VAR = 'lua-drawing';

/** Tên trong giỏ và trong dòng đơn hàng. */
const RETURN_META = '_lua_drawing';

/**
 * Trang đăng ký và đăng nhập, nhớ bản vẽ đang xem.
 *
 * @param int $drawing_id ID bản vẽ.
 */
function sign_in_url( int $drawing_id ): string {
	$url = wc_get_page_permalink( 'myaccount' );

	return is_open_drawing( $drawing_id ) ? add_query_arg( RETURN_VAR, $drawing_id, $url ) : $url;
}

/**
 * Bản vẽ đang đăng công khai.
 *
 * @param int $drawing_id ID bản vẽ.
 */
function is_open_drawing( int $drawing_id ): bool {
	return DRAWING === get_post_type( $drawing_id ) && 'publish' === get_post_status( $drawing_id );
}

/**
 * Bản vẽ ghi trên địa chỉ, hoặc 0.
 */
function return_drawing(): int {
	$drawing_id = absint( $_GET[ RETURN_VAR ] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chỉ để chọn nơi quay lại.

	return is_open_drawing( $drawing_id ) ? $drawing_id : 0;
}

/**
 * Ô ẩn trong hai biểu mẫu. WooCommerce đọc ô tên `redirect` và chỉ nhận địa chỉ trong trang.
 */
function return_field(): void {
	$drawing_id = return_drawing();
	if ( $drawing_id ) {
		printf( '<input type="hidden" name="redirect" value="%s">', esc_url( get_permalink( $drawing_id ) . '#files' ) );
	}
}
add_action( 'woocommerce_login_form', __NAMESPACE__ . '\return_field' );
add_action( 'woocommerce_register_form', __NAMESPACE__ . '\return_field' );

/**
 * Nói trước là sẽ quay lại.
 */
function announce_return(): void {
	$drawing_id = return_drawing();
	if ( $drawing_id ) {
		/* translators: %s: drawing title. */
		wc_print_notice( esc_html( sprintf( __( 'Log in or create an account, then you go straight back to “%s”.', 'lua-credits' ), get_the_title( $drawing_id ) ) ), 'notice' );
	}
}
add_action( 'woocommerce_before_customer_login_form', __NAMESPACE__ . '\announce_return' );

/**
 * Mua gói từ một bản vẽ thì nhớ bản vẽ đó trong giỏ. Giỏ đi theo khách qua cả bước đăng ký.
 *
 * @param array $data       Dữ liệu riêng của dòng trong giỏ.
 * @param int   $product_id Sản phẩm.
 */
function remember_in_cart( $data, $product_id ) {
	$drawing_id = return_drawing();
	if ( $drawing_id && pack_credits( wc_get_product( $product_id ) ) ) {
		$data[ RETURN_META ] = $drawing_id;
	}

	return $data;
}
add_filter( 'woocommerce_add_cart_item_data', __NAMESPACE__ . '\remember_in_cart', 10, 2 );

/**
 * Chép sang đơn hàng.
 *
 * @param \WC_Order_Item_Product $item   Dòng đơn hàng.
 * @param string                 $key    Khóa dòng trong giỏ.
 * @param array                  $values Dòng trong giỏ.
 */
function remember_in_order( $item, $key, $values ): void {
	if ( ! empty( $values[ RETURN_META ] ) ) {
		$item->update_meta_data( RETURN_META, absint( $values[ RETURN_META ] ) );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', __NAMESPACE__ . '\remember_in_order', 10, 3 );
add_filter( 'woocommerce_hidden_order_itemmeta', static fn( array $keys ): array => array_merge( $keys, array( RETURN_META ) ) );

/**
 * Bản vẽ mà đơn hàng này xuất phát từ đó, hoặc 0.
 *
 * @param \WC_Order $order Đơn hàng.
 */
function order_drawing( \WC_Order $order ): int {
	foreach ( $order->get_items() as $item ) {
		$drawing_id = absint( $item->get_meta( RETURN_META ) );
		if ( $drawing_id && is_open_drawing( $drawing_id ) ) {
			return $drawing_id;
		}
	}

	return 0;
}

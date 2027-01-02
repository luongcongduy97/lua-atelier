<?php
/**
 * Gói tín dụng: một sản phẩm WooCommerce bình thường có thêm trường `_lua_credits`.
 *
 * Bấm Mua là đi thẳng tới thanh toán. Trang giỏ hàng của WooCommerce không xuất hiện, nên khách không
 * gặp thêm một giỏ nữa bên cạnh giỏ của cửa hàng.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/** Số tín dụng của một gói. Nằm ở cả sản phẩm lẫn từng dòng của đơn hàng. */
const CREDITS_META = '_lua_credits';

/** ID trang bán gói, lệnh setup ghi vào. */
const PACKS_PAGE_OPTION = 'lua_credits_packs_page_id';

/**
 * Sản phẩm này cho bao nhiêu tín dụng. 0 nghĩa là không phải gói tín dụng.
 *
 * @param \WC_Product|false|null $product Sản phẩm.
 */
function pack_credits( $product ): int {
	return $product instanceof \WC_Product ? absint( $product->get_meta( CREDITS_META ) ) : 0;
}

/**
 * Các gói đang bán, ít tín dụng trước.
 *
 * @return \WC_Product[]
 */
function packs(): array {
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'fields'         => 'ids',
			'meta_key'       => CREDITS_META, // phpcs:ignore WordPress.DB.SlowDBQuery -- Chỉ vài sản phẩm.
			'meta_value'     => 0, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_compare'   => '>',
			'meta_type'      => 'NUMERIC',
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
		)
	);

	return array_values( array_filter( array_map( 'wc_get_product', $ids ), static fn( $pack ): bool => $pack && $pack->is_purchasable() ) );
}

/**
 * Địa chỉ trang bán gói. Chưa chạy setup thì về trang tài khoản.
 */
function packs_url(): string {
	$url = get_permalink( (int) get_option( PACKS_PAGE_OPTION ) );

	return $url ? $url : wc_get_page_permalink( 'myaccount' );
}

/**
 * Link mua một gói: thêm vào giỏ rồi tới thanh toán.
 *
 * @param \WC_Product $pack       Gói.
 * @param int         $drawing_id Bản vẽ khách muốn quay lại, 0 là không có.
 */
function buy_url( \WC_Product $pack, int $drawing_id = 0 ): string {
	return add_query_arg( array( 'add-to-cart' => $pack->get_id() ) + array_filter( array( RETURN_VAR => $drawing_id ) ), wc_get_checkout_url() );
}

/**
 * Các dòng trong giỏ WooCommerce là gói tín dụng.
 *
 * @return string[] Khóa của dòng.
 */
function pack_lines(): array {
	$cart = WC()->cart;
	if ( ! $cart ) {
		return array();
	}

	return array_keys( array_filter( $cart->get_cart(), static fn( array $line ): bool => pack_credits( $line['data'] ?? null ) > 0 ) );
}

/**
 * Mỗi lần chỉ mua một gói. Chọn gói khác thì gói cũ nhường chỗ, khách không bị cộng dồn hai gói mà
 * không biết. Món khác trong giỏ (nếu trang có bán) được giữ nguyên.
 *
 * @param bool $valid      Kết quả kiểm tra trước đó.
 * @param int  $product_id Sản phẩm sắp thêm.
 */
function replace_pack( $valid, $product_id ) {
	if ( $valid && pack_credits( wc_get_product( $product_id ) ) ) {
		foreach ( pack_lines() as $key ) {
			WC()->cart->remove_cart_item( $key );
		}
	}

	return $valid;
}
add_filter( 'woocommerce_add_to_cart_validation', __NAMESPACE__ . '\replace_pack', 10, 2 );

add_filter( 'woocommerce_is_sold_individually', static fn( $single, $product ) => $single || pack_credits( $product ) > 0, 10, 2 );

/**
 * Sau khi thêm gói thì bỏ ?add-to-cart khỏi địa chỉ, để tải lại trang không thêm lần nữa.
 *
 * @param string|false     $url     Địa chỉ WooCommerce định chuyển tới.
 * @param \WC_Product|null $product Sản phẩm vừa thêm.
 */
function go_to_checkout( $url, $product = null ) {
	return pack_credits( $product ) ? wc_get_checkout_url() : $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', __NAMESPACE__ . '\go_to_checkout', 10, 2 );

/**
 * Bỏ câu "đã thêm vào giỏ hàng, xem giỏ": khách đang đứng ở trang thanh toán rồi.
 *
 * @param string          $message  Câu thông báo.
 * @param array<int, int> $products ID sản phẩm => số lượng.
 */
function hide_added_message( $message, $products ) {
	foreach ( array_keys( (array) $products ) as $id ) {
		if ( pack_credits( wc_get_product( $id ) ) ) {
			return '';
		}
	}

	return $message;
}
add_filter( 'wc_add_to_cart_message_html', __NAMESPACE__ . '\hide_added_message', 10, 2 );

/**
 * Gói tín dụng không có trang riêng: xem và mua đều ở trang bán gói. Trang chưa đặt trang Cửa hàng thì
 * danh sách sản phẩm của WooCommerce cũng về đó, vì nó chỉ hiện ra một trang trống.
 */
function redirect_pack_page(): void {
	if ( ! get_option( PACKS_PAGE_OPTION ) ) {
		return;
	}

	$is_pack    = is_singular( 'product' ) && pack_credits( wc_get_product( get_queried_object_id() ) );
	$empty_shop = is_post_type_archive( 'product' ) && wc_get_page_id( 'shop' ) < 1;
	if ( $is_pack || $empty_shop ) {
		wp_safe_redirect( packs_url(), 302 );
		exit;
	}
}
add_action( 'template_redirect', __NAMESPACE__ . '\redirect_pack_page', 5 );

/**
 * Ô nhập số tín dụng trong trang sửa sản phẩm, mục General.
 */
function pack_field(): void {
	woocommerce_wp_text_input(
		array(
			'id'                => CREDITS_META,
			'label'             => __( 'Credits in this pack', 'lua-credits' ),
			'description'       => __( 'Leave at 0 if this product is not a credit pack.', 'lua-credits' ),
			'desc_tip'          => true,
			'type'              => 'number',
			'custom_attributes' => array(
				'min'  => 0,
				'step' => 1,
			),
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', __NAMESPACE__ . '\pack_field' );

/**
 * Lưu ô đó. WooCommerce đã kiểm tra nonce và quyền trước khi gọi hook này.
 *
 * Gói tín dụng luôn là sản phẩm ảo, nếu không WooCommerce sẽ hỏi địa chỉ giao hàng.
 *
 * @param \WC_Product $product Sản phẩm đang lưu.
 */
function save_pack_field( \WC_Product $product ): void {
	$credits = absint( $_POST[ CREDITS_META ] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$product->update_meta_data( CREDITS_META, $credits );
	if ( $credits ) {
		$product->set_virtual( true );
	}
}
add_action( 'woocommerce_admin_process_product_object', __NAMESPACE__ . '\save_pack_field' );

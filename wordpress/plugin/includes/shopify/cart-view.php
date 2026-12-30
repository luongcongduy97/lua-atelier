<?php
/**
 * Giao diện giỏ hàng: ngăn kéo có ở mọi trang, nút "Giỏ" trên đầu trang và trang /gio-hang/.
 *
 * Cả ba dùng chung một store của Interactivity API (assets/cart.js), nên thêm món ở một chỗ thì
 * các chỗ còn lại đổi theo.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

const STORE = 'lua-atelier/cart';

/**
 * Nạp script giỏ hàng và trạng thái ban đầu. Gọi nhiều lần cũng chỉ nạp một lần.
 */
function enqueue_cart_script(): void {
	static $done = false;
	if ( $done || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$done = true;

	$file = dirname( __DIR__, 2 ) . '/assets/cart.js';
	wp_enqueue_script_module( STORE, plugins_url( 'assets/cart.js', dirname( __DIR__, 2 ) . '/lua-atelier.php' ), array( '@wordpress/interactivity' ), (string) filemtime( $file ) );

	// Số món thật do JavaScript đọc từ cookie. In sẵn ở đây thì trang không cho vào cache được.
	wp_interactivity_state(
		STORE,
		array(
			'api'      => esc_url_raw( rest_url( 'lua/v1' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'count'    => 0,
			'lines'    => array(),
			'subtotal' => '',
			'shopUrl'  => '',
			'isLoaded' => false,
			'isBusy'   => false,
			'message'  => '',
			'text'     => array(
				/* translators: %s: tên sản phẩm. */
				'added'    => __( 'Đã thêm %s vào giỏ.', 'lua-atelier' ),
				/* translators: %s: tên sản phẩm. */
				'removed'  => __( 'Đã bỏ %s khỏi giỏ.', 'lua-atelier' ),
				/* translators: %s: số món. */
				'items'    => __( '%s món', 'lua-atelier' ),
				/* translators: %s: tên các món. */
				'choose'   => __( 'Bạn chọn phân loại cho %s trước nhé.', 'lua-atelier' ),
				'updated'  => __( 'Đã cập nhật giỏ.', 'lua-atelier' ),
				'leaving'  => __( 'Đang mở trang thanh toán…', 'lua-atelier' ),
				/* translators: %s: tên sản phẩm. */
				'quantity' => __( 'Số lượng %s', 'lua-atelier' ),
				/* translators: %s: tên sản phẩm. */
				'remove'   => __( 'Bỏ %s khỏi giỏ', 'lua-atelier' ),
				'offline'  => __( 'Chưa kết nối được. Bạn kiểm tra mạng rồi thử lại nhé.', 'lua-atelier' ),
				'expired'  => __( 'Trang đã mở quá lâu. Bạn tải lại trang rồi thử lại nhé.', 'lua-atelier' ),
			),
		)
	);
}

/**
 * Phần ruột của giỏ, dùng cho cả ngăn kéo lẫn trang giỏ hàng.
 */
function cart_contents(): string {
	ob_start();
	?>
	<p class="lua-cart-message" role="status" data-wp-text="state.message"></p>
	<p data-wp-bind--hidden="state.isLoaded"><?php esc_html_e( 'Đang mở giỏ hàng…', 'lua-atelier' ); ?></p>
	<p data-wp-bind--hidden="!state.isEmpty" hidden><?php esc_html_e( 'Giỏ hàng đang trống. Món nào ưng trong bài viết, bạn thêm vào là thấy ở đây.', 'lua-atelier' ); ?></p>

	<div class="lua-cart-body" data-wp-bind--hidden="!state.hasLines" data-wp-bind--aria-busy="state.isBusy" hidden>
		<ul class="lua-cart-lines">
			<template data-wp-each--line="state.lines" data-wp-each-key="context.line.id">
				<li class="lua-cart-line">
					<img alt="" width="96" height="120" data-wp-bind--src="context.line.image" data-wp-bind--hidden="!context.line.image">
					<div class="lua-cart-info">
						<p class="lua-cart-title"><a data-wp-bind--href="state.lineUrl" data-wp-text="context.line.title"></a></p>
						<p class="lua-cart-quiet" data-wp-bind--hidden="!context.line.variant" data-wp-text="context.line.variant"></p>
						<p data-wp-text="context.line.price"></p>
					</div>
					<p class="lua-cart-line-total" data-wp-text="context.line.total"></p>
					<div class="lua-cart-quantity">
						<input
							type="number" min="1" max="<?php echo (int) MAX_QUANTITY; ?>" step="1" inputmode="numeric"
							data-wp-bind--value="context.line.quantity"
							data-wp-bind--aria-label="state.quantityLabel"
							data-wp-on--change="actions.changeQuantity"
						>
						<button type="button" class="lua-link-button" data-wp-bind--aria-label="state.removeLabel" data-wp-on--click="actions.remove"><?php esc_html_e( 'Bỏ', 'lua-atelier' ); ?></button>
					</div>
				</li>
			</template>
		</ul>

		<div class="lua-cart-summary">
			<p class="lua-cart-total"><span><?php esc_html_e( 'Tạm tính', 'lua-atelier' ); ?></span> <strong data-wp-text="state.subtotal"></strong></p>
			<p class="lua-cart-quiet">
				<?php
				echo esc_html(
					'live' === mode()
						? __( 'Phí giao hàng tính ở bước thanh toán.', 'lua-atelier' )
						: __( 'Bản demo, chưa nối Shopify. Giá là dữ liệu mẫu và không có đơn hàng nào được tạo.', 'lua-atelier' )
				);
				?>
			</p>
			<button type="button" class="wp-element-button" data-wp-on--click="actions.checkout" data-wp-bind--aria-disabled="state.isBusy"><?php esc_html_e( 'Thanh toán', 'lua-atelier' ); ?></button>
			<div class="lua-cart-shop" data-wp-bind--hidden="!state.shopUrl" hidden>
				<a data-wp-bind--href="state.shopUrl"><?php esc_html_e( 'Mang giỏ sang cửa hàng để xem tiếp', 'lua-atelier' ); ?></a>
				<p class="lua-cart-quiet"><?php esc_html_e( 'Giỏ này sẽ thay cho giỏ bạn đang có bên cửa hàng.', 'lua-atelier' ); ?></p>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Đang ở trang giỏ hàng hay không. Trang đó đã hiện giỏ nên không cần ngăn kéo.
 */
function is_cart_page(): bool {
	return is_page( 'gio-hang' );
}

/**
 * In ngăn kéo ở cuối trang. Dùng <dialog> nên trình duyệt tự giữ phím Tab bên trong, tự đóng bằng
 * Esc và tự trả con trỏ về nút đã mở nó.
 */
function render_drawer(): void {
	enqueue_cart_script();
	if ( is_cart_page() ) {
		return;
	}
	?>
	<dialog id="lua-cart" class="lua-cart-drawer" aria-labelledby="lua-cart-title" data-wp-interactive="<?php echo esc_attr( STORE ); ?>" data-wp-on--click="actions.closeFromBackdrop">
		<div class="lua-cart">
			<div class="lua-cart-head">
				<h2 id="lua-cart-title" tabindex="-1"><?php esc_html_e( 'Giỏ hàng', 'lua-atelier' ); ?></h2>
				<button type="button" class="lua-link-button" data-wp-on--click="actions.close"><?php esc_html_e( 'Đóng', 'lua-atelier' ); ?></button>
			</div>
			<?php echo cart_contents(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	</dialog>
	<?php
}
add_action( 'wp_footer', __NAMESPACE__ . '\render_drawer', 5 );

/**
 * Giỏ hàng và trang thanh toán thử không có gì cho máy tìm kiếm.
 *
 * @param array $robots Chỉ dẫn cho robot.
 */
function hide_from_search_engines( array $robots ): array {
	return is_page( array( 'gio-hang', 'thanh-toan-demo' ) ) ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', __NAMESPACE__ . '\hide_from_search_engines' );

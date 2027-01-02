<?php
/**
 * Trang thanh toán khi trong giỏ có gói tín dụng: phải đăng nhập, và chỉ hỏi những gì cần.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/**
 * Tín dụng cộng vào tài khoản, nên chưa có tài khoản thì chưa mua được. Chốt này nằm ở server: gọi
 * thẳng API thanh toán mà chưa đăng nhập cũng bị từ chối.
 *
 * @param bool $required Cài đặt của trang.
 */
function require_account( $required ) {
	return $required || (bool) pack_lines();
}
add_filter( 'woocommerce_checkout_registration_required', __NAMESPACE__ . '\require_account' );

/**
 * Khách chưa đăng nhập được đưa sang trang tài khoản. Gói đã chọn vẫn nằm trong giỏ.
 */
function ask_to_sign_in(): void {
	if ( ! is_checkout() || is_user_logged_in() || is_wc_endpoint_url() || ! pack_lines() ) {
		return;
	}

	wc_add_notice( __( 'Create an account or log in first, so your credits have a place to go. Your pack is saved.', 'lua-credits' ), 'notice' );
	wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
	exit;
}
// Chạy trước lúc WooCommerce (ưu tiên 10) xử lý trang thanh toán.
add_action( 'template_redirect', __NAMESPACE__ . '\ask_to_sign_in', 5 );

/**
 * Đăng ký hoặc đăng nhập xong mà còn gói đang chờ thì quay lại thanh toán. Khách vừa bấm từ một bản vẽ
 * thì nơi họ muốn tới là bản vẽ đó, không phải gói bỏ dở từ hôm trước.
 *
 * @param string $url Địa chỉ WooCommerce định chuyển tới.
 */
function back_to_checkout( $url ) {
	return pack_lines() && empty( $_POST['redirect'] ) ? wc_get_checkout_url() : $url; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce đã kiểm tra.
}
add_filter( 'woocommerce_registration_redirect', __NAMESPACE__ . '\back_to_checkout' );
add_filter( 'woocommerce_login_redirect', __NAMESPACE__ . '\back_to_checkout' );

/**
 * Trang giỏ hàng của WooCommerce không dùng tới, nên chỗ nào dẫn về đó phải dẫn đi nơi khác: còn gói
 * trong giỏ (bấm Đặt hàng lại) thì tới thanh toán, giỏ trống thì về trang bán gói.
 *
 * @param string $url Địa chỉ giỏ hàng.
 */
function cart_url( $url ) {
	if ( wc_get_page_id( 'cart' ) > 0 ) {
		return $url;
	}

	return pack_lines() ? wc_get_checkout_url() : packs_url();
}
add_filter( 'woocommerce_get_cart_url', __NAMESPACE__ . '\cart_url' );

/** Các ô không cần khi mua hàng số. Còn lại họ tên, email và quốc gia. */
const ADDRESS_FIELDS = array( 'address_1', 'address_2', 'city', 'state', 'postcode' );

/**
 * Trong giỏ chỉ có gói tín dụng, không có món nào phải giao.
 */
function only_packs(): bool {
	$lines = pack_lines();

	return $lines && count( $lines ) === count( WC()->cart->get_cart() );
}

/**
 * Ẩn ô địa chỉ trên trang thanh toán dạng khối. API thanh toán cũng kiểm tra theo bảng này.
 *
 * @param array<string, array> $locale Quy tắc ô nhập theo từng nước.
 */
function hide_address_fields( $locale ) {
	if ( ! only_packs() ) {
		return $locale;
	}

	$off = array(
		'required' => false,
		'hidden'   => true,
	);
	foreach ( array_keys( WC()->countries->get_allowed_countries() ) as $country ) {
		foreach ( ADDRESS_FIELDS as $field ) {
			$locale[ $country ][ $field ] = $off + ( $locale[ $country ][ $field ] ?? array() );
		}
	}

	return $locale;
}
add_filter( 'woocommerce_get_country_locale', __NAMESPACE__ . '\hide_address_fields' );

/**
 * Bỏ ô địa chỉ trên trang thanh toán kiểu cũ (shortcode).
 *
 * @param array<string, array> $fields Các ô, tên có tiền tố billing_.
 */
function remove_address_fields( $fields ) {
	return only_packs()
		? array_diff_key( $fields, array_flip( array_map( static fn( string $field ): string => "billing_$field", ADDRESS_FIELDS ) ) )
		: $fields;
}
add_filter( 'woocommerce_billing_fields', __NAMESPACE__ . '\remove_address_fields' );
add_filter( 'woocommerce_enable_order_notes_field', static fn( $show ) => $show && ! only_packs() );

/**
 * Trang cảm ơn: nói ngay số dư mới, khỏi phải đi tìm.
 *
 * @param int $order_id ID đơn.
 */
function thank_you( $order_id ): void {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! order_credits( $order ) || ! $order->get_customer_id() || get_current_user_id() !== $order->get_customer_id() ) {
		return;
	}

	$entry   = entry( 'order:' . $order->get_id() );
	$drawing = order_drawing( $order );
	?>
	<section class="lua-credits-thanks">
		<?php if ( $entry ) : ?>
			<p class="lua-credits-thanks-amount">
				<?php
				/* translators: %s: number of credits. */
				echo esc_html( sprintf( _n( '%s credit added', '%s credits added', (int) $entry->amount, 'lua-credits' ), number_format_i18n( $entry->amount ) ) );
				?>
			</p>
			<p>
				<?php
				/* translators: %s: balance. */
				echo esc_html( sprintf( __( 'You now have %s.', 'lua-credits' ), credits_text( balance( $order->get_customer_id() ) ) ) );
				?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'Your credits will be added as soon as the payment is confirmed.', 'lua-credits' ); ?></p>
		<?php endif; ?>
		<?php if ( $drawing ) : ?>
			<p>
				<a class="wp-element-button" href="<?php echo esc_url( get_permalink( $drawing ) . '#files' ); ?>">
					<?php
					/* translators: %s: drawing title. */
					echo esc_html( sprintf( __( 'Back to “%s”', 'lua-credits' ), get_the_title( $drawing ) ) );
					?>
				</a>
			</p>
		<?php endif; ?>
		<p>
			<a href="<?php echo esc_url( drawings_url() ); ?>"><?php esc_html_e( 'Browse drawings', 'lua-credits' ); ?></a>
			<a href="<?php echo esc_url( wc_get_account_endpoint_url( CREDITS_ENDPOINT ) ); ?>"><?php esc_html_e( 'See your credits', 'lua-credits' ); ?></a>
		</p>
	</section>
	<?php
}
add_action( 'woocommerce_thankyou', __NAMESPACE__ . '\thank_you', 5 );

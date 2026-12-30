<?php
/**
 * Nhận tin báo từ Shopify khi sản phẩm thay đổi.
 *
 * Địa chỉ này công khai, ai cũng gọi được. Thứ duy nhất phân biệt Shopify với kẻ mạo danh là chữ ký:
 * Shopify băm nội dung cùng với client secret, ta băm lại và so. Không có secret thì không tạo được
 * chữ ký đúng, và sửa một chữ trong nội dung cũng làm chữ ký sai.
 *
 * Tin báo không mang giá mới vào thẳng trang. Nó chỉ làm bản cache hết mới, lượt xem sau sẽ hỏi lại
 * Shopify. Nhờ vậy nhận trùng hay nhận sai thứ tự đều không gây hại.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

/** Nhớ mã tin báo trong chừng này. Shopify gửi lại tối đa trong 4 giờ. */
const REMEMBER_DELIVERY = DAY_IN_SECONDS;

/**
 * Đăng ký địa chỉ nhận tin: /wp-json/lua/v1/shopify
 */
function register_webhook_route(): void {
	register_rest_route(
		'lua/v1',
		'/shopify',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\receive_webhook',
			'permission_callback' => __NAMESPACE__ . '\verify_webhook',
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\register_webhook_route' );

/**
 * Chữ ký có đúng không.
 *
 * Phải tính trên nội dung gốc từng byte. Giải mã JSON rồi mã hóa lại thì khoảng trắng và dấu tiếng
 * Việt đổi cách viết, chữ ký sẽ không khớp nữa.
 *
 * @param string $body      Nội dung gốc.
 * @param string $signature Header X-Shopify-Hmac-Sha256.
 * @param string $secret    Client secret của app.
 */
function is_valid_signature( string $body, string $signature, string $secret ): bool {
	if ( '' === $secret || '' === $signature ) {
		return false;
	}

	$expected = base64_encode( hash_hmac( 'sha256', $body, $secret, true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Shopify gửi chữ ký dạng base64.

	// hash_equals() so hết chuỗi dù sai ngay chữ đầu, nên thời gian trả lời không để lộ đã đúng tới đâu.
	return hash_equals( $expected, $signature );
}

/**
 * Kiểm tra trước khi nhận.
 *
 * @param \WP_REST_Request $request Yêu cầu.
 * @return true|\WP_Error
 */
function verify_webhook( \WP_REST_Request $request ) {
	$secret = setting( 'SHOPIFY_CLIENT_SECRET' );

	// Thiếu secret là lỗi của ta. Trả 500 để Shopify gửi lại sau, và tuyệt đối không bỏ qua bước kiểm tra.
	if ( '' === $secret ) {
		return new \WP_Error( 'lua_no_secret', 'Client secret is not configured.', array( 'status' => 500 ) );
	}

	return is_valid_signature( $request->get_body(), (string) $request->get_header( 'x_shopify_hmac_sha256' ), $secret )
		? true
		: new \WP_Error( 'lua_bad_signature', 'Invalid signature.', array( 'status' => 401 ) );
}

/**
 * Xử lý một tin báo đã xác thực.
 *
 * @param \WP_REST_Request $request Yêu cầu.
 */
function receive_webhook( \WP_REST_Request $request ): \WP_REST_Response {
	$id       = (string) $request->get_header( 'x_shopify_webhook_id' );
	$delivery = 'lua_webhook_' . md5( $id );

	if ( '' !== $id && get_transient( $delivery ) ) {
		return new \WP_REST_Response( array( 'status' => 'duplicate' ) );
	}
	// App cài ở cửa hàng khác thì tin đúng chữ ký nhưng không phải của ta.
	if ( shop_domain() !== clean_domain( (string) $request->get_header( 'x_shopify_shop_domain' ) ) ) {
		return new \WP_REST_Response( array( 'status' => 'ignored' ) );
	}

	$payload = json_decode( $request->get_body(), true );
	$handle  = is_array( $payload ) && is_string( $payload['handle'] ?? null ) ? sanitize_title( $payload['handle'] ) : '';

	// Tin xóa sản phẩm chỉ có ID, không có handle. Khi đó làm hết mới mọi sản phẩm.
	if ( '' === $handle ) {
		flush_products();
	} else {
		expire( array( 'catalog', "product:$handle" ) );
	}
	set_transient( $delivery, 1, REMEMBER_DELIVERY );

	return new \WP_REST_Response( array( 'status' => 'ok' ) );
}

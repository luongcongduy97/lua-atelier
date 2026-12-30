<?php
/**
 * Giỏ hàng: giữ mã giỏ trong cookie và mở REST cho trình duyệt gọi.
 *
 * Mã giỏ của Shopify có phần `key` bí mật, ai có nó thì đọc và sửa được giỏ. Vì vậy mã nằm trong
 * cookie HttpOnly (JavaScript không đọc được) và không bao giờ có mặt trong câu trả lời REST.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

const CART_COOKIE = 'lua_cart';

/** Số món, không bí mật. JavaScript đọc để hiện "Giỏ (2)" mà không phải gọi server ở mỗi trang. */
const COUNT_COOKIE = 'lua_cart_count';

const COOKIE_LIFETIME = 10 * DAY_IN_SECONDS;
const MAX_QUANTITY    = 99;
const MAX_LINES       = 20;

/**
 * Mã giỏ của khách, hoặc null. Giá trị lạ (bị sửa, hoặc của chế độ khác) coi như chưa có giỏ.
 */
function current_cart_id(): ?string {
	$cart_id = isset( $_COOKIE[ CART_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ CART_COOKIE ] ) ) : '';

	return source()->is_cart_id( $cart_id ) ? $cart_id : null;
}

/**
 * Ghi hai cookie, hoặc xóa khi giỏ không còn.
 *
 * @param array|null $cart Giỏ hàng, hoặc null để xóa.
 */
function remember_cart( ?array $cart ): void {
	$options = array(
		'expires'  => $cart ? time() + COOKIE_LIFETIME : 1,
		'path'     => COOKIEPATH ? COOKIEPATH : '/',
		'secure'   => is_ssl(),
		'samesite' => 'Lax',
	);

	setcookie( CART_COOKIE, $cart['id'] ?? '', array( 'httponly' => true ) + $options );
	setcookie( COUNT_COOKIE, (string) ( $cart['count'] ?? '' ), $options );
}

/**
 * Giỏ trống, cùng dạng với giỏ thật.
 */
function empty_cart(): array {
	return array(
		'count'    => 0,
		'subtotal' => format_money( 0 ),
		'shop_url' => '',
		'lines'    => array(),
		'notices'  => array(),
	);
}

/**
 * Đăng ký các đường dẫn REST.
 */
function register_cart_routes(): void {
	$quantity = array(
		'type'    => 'integer',
		'maximum' => MAX_QUANTITY,
	);
	$id       = array(
		'type'      => 'string',
		'minLength' => 1,
		'maxLength' => 300,
		'pattern'   => '^[A-Za-z0-9%:/?&=._-]+$',
	);

	register_rest_route(
		'lua/v1',
		'/cart',
		array(
			'methods'             => 'GET',
			'callback'            => static fn() => respond( __NAMESPACE__ . '\read_cart' ),
			'permission_callback' => __NAMESPACE__ . '\allow_read',
		)
	);

	register_rest_route(
		'lua/v1',
		'/cart/lines',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => static fn( \WP_REST_Request $request ) => respond( static fn(): array => add_to_cart( $request['lines'] ) ),
				'permission_callback' => __NAMESPACE__ . '\allow_write',
				'args'                => array(
					'lines' => array(
						'type'     => 'array',
						'required' => true,
						'minItems' => 1,
						'maxItems' => MAX_LINES,
						'items'    => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'properties'           => array(
								'variant_id' => array( 'required' => true ) + $id,
								'quantity'   => array(
									'required' => true,
									'minimum'  => 1,
								) + $quantity,
							),
						),
					),
				),
			),
			array(
				'methods'             => 'PATCH',
				'callback'            => static fn( \WP_REST_Request $request ) => respond( static fn(): array => update_cart_line( $request['line_id'], $request['quantity'] ) ),
				'permission_callback' => __NAMESPACE__ . '\allow_write',
				'args'                => array(
					'line_id'  => array( 'required' => true ) + $id,
					'quantity' => array(
						'required' => true,
						'minimum'  => 0,
					) + $quantity,
				),
			),
		)
	);

	register_rest_route(
		'lua/v1',
		'/cart/checkout',
		array(
			'methods'             => 'POST',
			'callback'            => static fn() => respond( __NAMESPACE__ . '\start_checkout' ),
			'permission_callback' => __NAMESPACE__ . '\allow_write',
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\register_cart_routes' );

/**
 * Yêu cầu có đến từ chính trang này không.
 *
 * Mọi khách chưa đăng nhập dùng chung một nonce, nên kẻ xấu tự lấy được nonce hợp lệ từ trang của ta.
 * Header Origin thì do trình duyệt ghi, trang khác không giả được.
 *
 * @param \WP_REST_Request $request  Yêu cầu.
 * @param bool             $required Thiếu Origin có bị từ chối không. Trình duyệt không gửi Origin khi GET cùng trang.
 */
function is_same_origin( \WP_REST_Request $request, bool $required ): bool {
	$origin = $request->get_header( 'origin' );
	if ( ! $origin ) {
		return ! $required;
	}

	$parts = static fn( string $url ): array => array(
		wp_parse_url( $url, PHP_URL_SCHEME ),
		wp_parse_url( $url, PHP_URL_HOST ),
		wp_parse_url( $url, PHP_URL_PORT ),
	);

	return $parts( $origin ) === $parts( home_url() );
}

/**
 * Quyền đọc giỏ.
 *
 * @param \WP_REST_Request $request Yêu cầu.
 */
function allow_read( \WP_REST_Request $request ): bool {
	return is_same_origin( $request, false );
}

/**
 * Quyền sửa giỏ.
 *
 * @param \WP_REST_Request $request Yêu cầu.
 */
function allow_write( \WP_REST_Request $request ): bool {
	return is_same_origin( $request, true ) && wp_verify_nonce( (string) $request->get_header( 'x_wp_nonce' ), 'wp_rest' );
}

/**
 * Chạy một thao tác và đổi lỗi thành câu trả lời REST.
 *
 * @param callable $action Trả về dữ liệu cho trình duyệt.
 * @return \WP_REST_Response|\WP_Error
 */
function respond( callable $action ) {
	try {
		$response = new \WP_REST_Response( $action() );
	} catch ( Cart_Exception $error ) {
		return new \WP_Error( 'lua_cart', html_entity_decode( $error->getMessage(), ENT_QUOTES ), array( 'status' => 409 ) );
	} catch ( Shopify_Exception $error ) {
		// Chi tiết chỉ vào nhật ký. Khách không cần, và cũng không nên thấy.
		log_error( $error );

		return new \WP_Error( 'lua_shop_down', __( 'Chưa kết nối được cửa hàng. Bạn thử lại sau ít phút nhé.', 'lua-atelier' ), array( 'status' => 502 ) );
	}

	// Giỏ hàng là của riêng từng người, không để proxy hay CDN giữ lại.
	$response->header( 'Cache-Control', 'no-store, private' );

	return $response;
}

/**
 * Bỏ mã giỏ trước khi gửi xuống trình duyệt và lưu cookie.
 *
 * @param array $cart Giỏ hàng từ nguồn.
 */
function publish( array $cart ): array {
	remember_cart( $cart );
	unset( $cart['id'] );

	return $cart;
}

/**
 * Đọc giỏ. Kèm nonce mới, vì trang có thể đã nằm trong cache lâu hơn hạn của nonce cũ.
 */
function read_cart(): array {
	$cart_id = current_cart_id();
	$cart    = $cart_id ? source()->get_cart( $cart_id ) : null;

	if ( ! $cart ) {
		// Giỏ đã hết hạn hoặc đã thanh toán xong. Xóa cả số món, để đầu trang không ghi số cũ.
		if ( isset( $_COOKIE[ CART_COOKIE ] ) || isset( $_COOKIE[ COUNT_COOKIE ] ) ) {
			remember_cart( null );
		}
		$cart = empty_cart();
	} else {
		$cart = publish( $cart );
	}

	return $cart + array( 'nonce' => wp_create_nonce( 'wp_rest' ) );
}

/**
 * Thêm vào giỏ.
 *
 * @param array $lines Các dòng đã qua kiểm tra của REST.
 * @throws Cart_Exception Khi không thêm được.
 */
function add_to_cart( array $lines ): array {
	$cart_id = current_cart_id();

	try {
		return publish( source()->add_lines( $cart_id, $lines ) );
	} catch ( Cart_Exception $error ) {
		// Giỏ cũ có thể đã hết hạn. Đúng vậy thì mở giỏ mới, còn không thì lỗi là ở món hàng.
		if ( null === $cart_id || null !== source()->get_cart( $cart_id ) ) {
			throw $error;
		}
	}

	return publish( source()->add_lines( null, $lines ) );
}

/**
 * Đổi số lượng một dòng.
 *
 * @param string $line_id  Mã dòng.
 * @param int    $quantity Số lượng, 0 là bỏ.
 * @throws Cart_Exception Khi không còn giỏ.
 */
function update_cart_line( string $line_id, int $quantity ): array {
	$cart_id = current_cart_id();
	if ( null === $cart_id ) {
		throw new Cart_Exception( esc_html__( 'Giỏ hàng đã hết hạn.', 'lua-atelier' ) );
	}

	return publish( source()->update_line( $cart_id, $line_id, $quantity ) );
}

/**
 * Lấy địa chỉ thanh toán.
 *
 * @return array{url: string}
 * @throws Cart_Exception Khi không còn giỏ.
 * @throws Shopify_Exception Khi địa chỉ nhận về không dùng được.
 */
function start_checkout(): array {
	$cart_id = current_cart_id();
	if ( null === $cart_id ) {
		throw new Cart_Exception( esc_html__( 'Giỏ hàng đang trống.', 'lua-atelier' ) );
	}

	$url = source()->checkout_url( $cart_id );
	if ( 'live' === mode() && 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) {
		throw new Shopify_Exception( 'checkoutUrl không phải HTTPS.' );
	}

	return array( 'url' => $url );
}

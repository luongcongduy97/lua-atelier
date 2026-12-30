<?php
/**
 * Bản thay thế tối thiểu cho vài hàm của WordPress, để test chạy nhanh và không đụng tới database.
 *
 * @package LuaAtelier
 */

namespace {
	define( 'ABSPATH', __DIR__ );
	define( 'MINUTE_IN_SECONDS', 60 );
	define( 'DAY_IN_SECONDS', 86400 );

	// Cấu hình giả của một cửa hàng thật, để thử được cả link sang Shopify.
	define( 'LUA_SHOPIFY_MODE', 'live' );
	define( 'SHOPIFY_STORE_DOMAIN', 'lua-test.myshopify.com' );
	define( 'SHOPIFY_STOREFRONT_PRIVATE_TOKEN', 'token-thu' );
	define( 'SHOPIFY_CLIENT_SECRET', 'bi-mat-thu' );

	/** Kho tạm, có hạn dùng như transient thật. */
	final class Lua_Test_Store {
		public static array $items = array();
		public static int $now     = 1000000;
	}

	function get_transient( string $name ) {
		$item = Lua_Test_Store::$items[ $name ] ?? null;

		return $item && $item['until'] > Lua_Test_Store::$now ? $item['value'] : false;
	}

	function set_transient( string $name, $value, int $lifetime ): bool {
		Lua_Test_Store::$items[ $name ] = array(
			'value' => $value,
			'until' => Lua_Test_Store::$now + $lifetime,
		);

		return true;
	}

	function delete_transient( string $name ): bool {
		unset( Lua_Test_Store::$items[ $name ] );

		return true;
	}

	/** Chỉ có header và nội dung gốc, đủ cho phần kiểm tra Origin và chữ ký. */
	class WP_REST_Request {
		public function __construct( private array $headers = array(), private string $body = '' ) {}

		public function get_body(): string {
			return $this->body;
		}

		public function get_header( string $name ): ?string {
			return $this->headers[ $name ] ?? null;
		}
	}

	class WP_REST_Response {
		public function __construct( public array $data = array() ) {}
	}

	class WP_Error {
		public function __construct( public string $code, public string $message, public array $data ) {}
	}

	function sanitize_title( string $text ): string {
		return strtolower( preg_replace( '/[^A-Za-z0-9-]+/', '', $text ) );
	}
	function __( string $text ): string {
		return $text;
	}
	function esc_html__( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES );
	}
	function esc_html( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES );
	}
	function home_url( string $path = '' ): string {
		return 'http://localhost:8888' . $path;
	}
	function plugins_url( string $path ): string {
		return "http://localhost:8888/plugin/$path";
	}
	function wp_parse_url( string $url, int $part ) {
		return parse_url( $url, $part );
	}
	function wp_json_file_decode( string $file, array $options ) {
		return json_decode( file_get_contents( $file ), $options['associative'] );
	}
	function add_action(): void {}
	function add_filter(): void {}
}

namespace LuaAtelier {
	const VERSION = 'test';

	require_once dirname( __DIR__ ) . '/includes/look.php';
	require_once dirname( __DIR__ ) . '/includes/quiz.php';
}

namespace LuaAtelier\Shopify {
	/** Đồng hồ giả: mã nguồn gọi time() trong namespace này sẽ gặp hàm này trước. */
	function time(): int {
		return \Lua_Test_Store::$now;
	}
	function error_log(): bool {
		return true;
	}

	$includes = dirname( __DIR__ ) . '/includes/shopify/';
	require_once $includes . 'interfaces.php';
	require_once $includes . 'config.php';
	require_once $includes . 'class-storefront-client.php';
	require_once $includes . 'class-storefront-source.php';
	require_once $includes . 'class-mock-source.php';
	require_once $includes . 'products.php';
	require_once $includes . 'cart.php';
	require_once $includes . 'webhook.php';
}

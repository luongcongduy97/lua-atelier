<?php
/**
 * Đọc sản phẩm qua cache.
 *
 * Còn mới (10 phút) thì dùng luôn. Cũ hơn thì hỏi Shopify; Shopify không trả lời thì dùng bản cũ,
 * giữ tối đa 24 giờ. Không còn cả bản cũ thì trả về danh sách thiếu món đó và khối tự hiện
 * tên đã lưu trong bài. Không có đường nào làm vỡ bài viết.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

const FRESH_FOR = 10 * MINUTE_IN_SECONDS;
const KEEP_FOR  = DAY_IN_SECONDS;

/** Shopify vừa lỗi thì nghỉ chừng này rồi mới hỏi lại, để mỗi lượt xem không phải chờ 3 giây. */
const RETRY_AFTER = 30;

/**
 * Tên transient. Có tên miền và phiên bản plugin trong đó, nên đổi cửa hàng, đổi chế độ hay đổi dạng
 * dữ liệu ở bản mới đều không đọc nhầm dữ liệu cũ.
 *
 * @param string $name Phần riêng, ví dụ "product:ao-lua-co-do".
 */
function cache_key( string $name ): string {
	return 'lua_shop_' . md5( implode( '|', array( \LuaAtelier\VERSION, mode(), shop_domain(), setting( 'SHOPIFY_API_VERSION' ), $name ) ) );
}

/**
 * Đọc nhiều mục qua cache, chỉ hỏi nguồn những mục đã cũ và gộp vào một lần gọi.
 *
 * @param string[] $names Tên mục.
 * @param callable $fetch Nhận danh sách tên cần lấy, trả về tên => dữ liệu. Tên vắng mặt nghĩa là không tồn tại.
 * @return array<string, mixed> Tên => dữ liệu, hoặc null nếu không tồn tại. Tên vắng mặt nghĩa là chưa biết.
 */
function remember( array $names, callable $fetch ): array {
	$known = array();
	$stale = array();

	foreach ( $names as $name ) {
		$entry = get_transient( cache_key( $name ) );
		if ( is_array( $entry ) ) {
			$known[ $name ] = $entry['data'];
		}
		if ( ! is_array( $entry ) || $entry['at'] < time() - FRESH_FOR ) {
			$stale[] = $name;
		}
	}

	if ( ! $stale || get_transient( cache_key( 'down' ) ) ) {
		return $known;
	}

	try {
		$fetched = $fetch( $stale );
	} catch ( Shopify_Exception $error ) {
		set_transient( cache_key( 'down' ), 1, RETRY_AFTER );
		log_error( $error );

		return $known;
	}

	foreach ( $stale as $name ) {
		$known[ $name ] = $fetched[ $name ] ?? null;
		set_transient(
			cache_key( $name ),
			array(
				'at'   => time(),
				'data' => $known[ $name ],
			),
			KEEP_FOR
		);
	}

	return $known;
}

/**
 * Lấy sản phẩm theo handle.
 *
 * @param string[] $handles Handle.
 * @return array<string, array|null> null: cửa hàng không có món này. Vắng mặt: chưa hỏi được Shopify.
 */
function get_products( array $handles ): array {
	static $memory = array();

	$handles = array_values( array_unique( array_filter( $handles ) ) );
	$missing = array_diff( $handles, array_keys( $memory ) );

	if ( $missing ) {
		$names   = array_map( static fn( string $handle ): string => "product:$handle", array_values( $missing ) );
		$results = remember(
			$names,
			static function ( array $names ): array {
				$products = source()->products( array_map( static fn( string $name ): string => substr( $name, 8 ), $names ) );
				$keyed    = array();
				foreach ( $products as $handle => $product ) {
					$keyed[ "product:$handle" ] = $product;
				}

				return $keyed;
			}
		);
		foreach ( $results as $name => $product ) {
			$memory[ substr( $name, 8 ) ] = $product;
		}
	}

	return array_intersect_key( $memory, array_flip( $handles ) );
}

/**
 * Danh mục gọn của cả cửa hàng. Rỗng khi chưa hỏi được Shopify.
 *
 * @return array<int, array>
 */
function get_catalog(): array {
	return remember( array( 'catalog' ), static fn(): array => array( 'catalog' => source()->catalog() ) )['catalog'] ?? array();
}

/**
 * Handle của các sản phẩm có một thành phần.
 *
 * @param string $ingredient Slug của thành phần, cũng là handle của metaobject bên Shopify.
 * @return string[]
 */
function handles_with_ingredient( string $ingredient ): array {
	return array_column(
		array_filter( get_catalog(), static fn( array $item ): bool => in_array( $ingredient, $item['ingredients'], true ) ),
		'handle'
	);
}

/**
 * Lấy sẵn mọi sản phẩm của bài đang xem, để nhiều khối trong một bài chỉ tốn một lần gọi Shopify.
 */
function prime_products(): void {
	if ( is_singular() ) {
		get_products( handles_in_blocks( parse_blocks( (string) get_queried_object()->post_content ) ) );
	}
}
add_action( 'template_redirect', __NAMESPACE__ . '\prime_products' );

/**
 * Handle trong mọi khối Sản phẩm, kể cả khối nằm trong cột hoặc nhóm.
 *
 * @param array $blocks Kết quả của parse_blocks().
 * @return string[]
 */
function handles_in_blocks( array $blocks ): array {
	$handles = array();
	foreach ( $blocks as $block ) {
		if ( 'lua-atelier/products' === $block['blockName'] ) {
			$handles = array_merge( $handles, array_column( $block['attrs']['products'] ?? array(), 'handle' ) );
		}
		$handles = array_merge( $handles, handles_in_blocks( $block['innerBlocks'] ) );
	}

	return $handles;
}

/**
 * Ghi lỗi vào nhật ký. Không có token trong thông điệp: lỗi mạng của WordPress chỉ nêu tên máy chủ.
 *
 * @param \Throwable $error Lỗi.
 */
function log_error( \Throwable $error ): void {
	error_log( 'Lụa Atelier, Shopify: ' . $error->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
}

/**
 * Làm cache sản phẩm hết mới, để lần xem sau hỏi lại Shopify. Bản cũ vẫn còn đó để dùng khi Shopify lỗi.
 */
function flush_products(): void {
	$names = array( 'catalog' );
	foreach ( get_catalog() as $item ) {
		$names[] = 'product:' . $item['handle'];
	}

	foreach ( $names as $name ) {
		$entry = get_transient( cache_key( $name ) );
		if ( is_array( $entry ) ) {
			set_transient( cache_key( $name ), array( 'at' => 0 ) + $entry, KEEP_FOR );
		}
	}
	delete_transient( cache_key( 'down' ) );
}

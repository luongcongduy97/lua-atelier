<?php
/**
 * Bài viết liên quan: ghi vào mỗi sản phẩm danh sách bài có nhắc tới nó.
 *
 * Trang sản phẩm trên Shopify đọc danh sách này từ metafield, không gọi sang WordPress. Nhờ vậy tạp
 * chí có tắt thì cửa hàng vẫn chạy và vẫn nhanh.
 *
 * Hai bước tách rời:
 * 1. Mỗi lần lưu bài, ghi vào database của WordPress xem bài nhắc tới những sản phẩm nào.
 * 2. Cuối lượt chạy, gửi sang Shopify những sản phẩm có danh sách thay đổi, gộp vào một lần.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

use const LuaAtelier\LOOK;

defined( 'ABSPATH' ) || exit;

/** Mỗi sản phẩm được nhắc tới là một dòng, để tìm ngược từ sản phẩm ra bài bằng một truy vấn. */
const PRODUCT_META = '_lua_product';

const MAX_ARTICLES = 3;

/** Giới hạn của metafieldsSet trong một lần gọi. */
const BATCH_SIZE = 25;

const SYNC_ERROR = 'lua_sync_error';

/**
 * Handle của các sản phẩm một bài nhắc tới. Bài chưa đăng coi như không nhắc tới món nào.
 *
 * @param \WP_Post $post Bài viết hoặc bộ ảnh.
 * @return string[]
 */
function mentioned_products( \WP_Post $post ): array {
	if ( 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return array();
	}

	$handles = LOOK === $post->post_type
		? array_column( (array) get_post_meta( $post->ID, 'lua_hotspots', true ), 'handle' )
		: handles_in_blocks( parse_blocks( $post->post_content ) );

	return array_values( array_unique( array_filter( array_map( 'sanitize_title', $handles ) ) ) );
}

/**
 * Ghi lại các sản phẩm của một bài sau khi lưu.
 *
 * Cả món mới thêm lẫn món vừa bỏ đều phải cập nhật bên Shopify. Món không đổi cũng gửi, vì tên hoặc
 * đường dẫn của bài có thể đã đổi.
 *
 * @param int      $post_id ID bài.
 * @param \WP_Post $post    Bài.
 */
function index_post( int $post_id, \WP_Post $post ): void {
	if ( ! in_array( $post->post_type, array( 'post', LOOK ), true ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	$before = get_post_meta( $post_id, PRODUCT_META );
	$after  = mentioned_products( $post );

	foreach ( array_diff( $before, $after ) as $handle ) {
		delete_post_meta( $post_id, PRODUCT_META, $handle );
	}
	foreach ( array_diff( $after, $before ) as $handle ) {
		add_post_meta( $post_id, PRODUCT_META, $handle );
	}

	queue_products( array_merge( $before, $after ) );
}
add_action( 'wp_after_insert_post', __NAMESPACE__ . '\index_post', 10, 2 );

/**
 * Xóa hẳn một bài. WordPress sắp xóa cả các dòng ghi chú, nên phải đọc trước.
 *
 * @param int $post_id ID bài.
 */
function forget_post( int $post_id ): void {
	$handles = get_post_meta( $post_id, PRODUCT_META );
	delete_post_meta( $post_id, PRODUCT_META );
	queue_products( $handles );
}
add_action( 'before_delete_post', __NAMESPACE__ . '\forget_post' );

/**
 * Danh sách sản phẩm chờ gửi trong lượt chạy này.
 *
 * @param string[] $add   Handle cần thêm.
 * @param bool     $clear Lấy ra rồi xóa danh sách.
 * @return string[]
 */
function queue_products( array $add = array(), bool $clear = false ): array {
	static $queue = array();

	$queue  = array_values( array_unique( array_merge( $queue, $add ) ) );
	$result = $queue;
	if ( $clear ) {
		$queue = array();
	}

	return $result;
}

/**
 * Gửi một lần ở cuối lượt chạy. Lưu một bài hay nạp cả nội dung mẫu cũng chỉ một đợt.
 */
function send_queue(): void {
	$handles = queue_products( array(), true );
	if ( ! $handles || 'live' !== mode() || ! Admin_Client::is_configured() ) {
		return;
	}

	try {
		sync_products( $handles );
		delete_option( SYNC_ERROR );
	} catch ( Shopify_Exception $error ) {
		// Bài đã lưu xong. Không để lỗi bên Shopify làm người viết tưởng mất bài.
		log_error( $error );
		update_option( SYNC_ERROR, $error->getMessage(), false );
	}
}
add_action( 'shutdown', __NAMESPACE__ . '\send_queue', 5 );

/**
 * Báo trong trang quản trị khi lần gửi gần nhất bị lỗi.
 */
function show_sync_error(): void {
	$error = get_option( SYNC_ERROR );
	if ( $error && current_user_can( 'edit_posts' ) ) {
		wp_admin_notice(
			/* translators: %s: lý do. */
			esc_html( sprintf( __( 'Chưa cập nhật được mục Bài viết liên quan trên Shopify: %s Chạy "npm run shop:sync" để gửi lại.', 'lua-atelier' ), $error ) ),
			array( 'type' => 'warning' )
		);
	}
}
add_action( 'admin_notices', __NAMESPACE__ . '\show_sync_error' );

/**
 * Các bài mới nhất có nhắc tới một sản phẩm.
 *
 * @param string $handle Handle.
 * @return array<int, array{title: string, url: string, kind: string}>
 */
function articles_for( string $handle ): array {
	$posts = get_posts(
		array(
			'post_type'      => array( 'post', LOOK ),
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => MAX_ARTICLES,
			'meta_key'       => PRODUCT_META,
			'meta_value'     => $handle,
		)
	);

	return array_map(
		static fn( \WP_Post $post ): array => array(
			'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'url'   => get_permalink( $post ),
			'kind'  => LOOK === $post->post_type ? __( 'Bộ ảnh', 'lua-atelier' ) : __( 'Bài viết', 'lua-atelier' ),
		),
		$posts
	);
}

/**
 * Ghi danh sách bài vào metafield của các sản phẩm.
 *
 * @param string[] $handles Handle.
 * @return string[] Handle không có trên Shopify.
 * @throws Shopify_Exception Khi Shopify từ chối.
 */
function sync_products( array $handles ): array {
	$client  = new Admin_Client();
	$missing = array();

	foreach ( array_chunk( $handles, BATCH_SIZE ) as $batch ) {
		$variables = array();
		foreach ( $batch as $index => $handle ) {
			$variables[ "h$index" ] = $handle;
		}
		$ids        = $client->query( product_ids_query( count( $batch ) ), $variables );
		$metafields = array();

		foreach ( $batch as $index => $handle ) {
			if ( empty( $ids[ "p$index" ]['id'] ) ) {
				$missing[] = $handle;
				continue;
			}
			$metafields[] = array(
				'ownerId'   => $ids[ "p$index" ]['id'],
				'namespace' => '$app',
				'key'       => 'related_articles',
				'type'      => 'json',
				'value'     => wp_json_encode( articles_for( $handle ) ),
			);
		}
		if ( ! $metafields ) {
			continue;
		}

		$errors = $client->query( SET_METAFIELDS, array( 'metafields' => $metafields ) )['metafieldsSet']['userErrors'];
		if ( $errors ) {
			throw new Shopify_Exception( implode( '; ', array_unique( array_column( $errors, 'message' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- chỉ vào nhật ký.
		}
	}

	return $missing;
}

const SET_METAFIELDS = 'mutation SetRelatedArticles($metafields: [MetafieldsSetInput!]!) { metafieldsSet(metafields: $metafields) { userErrors { field message code } } }';

/**
 * Truy vấn đổi handle thành ID, nhiều sản phẩm trong một lần.
 *
 * @param int $count Số sản phẩm.
 */
function product_ids_query( int $count ): string {
	$parameters = array();
	$fields     = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$parameters[] = "\$h$i: String!";
		$fields[]     = "p$i: productByIdentifier(identifier: { handle: \$h$i }) { id }";
	}

	return 'query ProductIds(' . implode( ', ', $parameters ) . ') { ' . implode( ' ', $fields ) . ' }';
}

/**
 * Lệnh `wp lua sync`: ghi lại toàn bộ. Dùng lần đầu, hoặc khi nghi hai bên lệch nhau.
 */
function sync_command(): void {
	if ( 'live' !== mode() || ! Admin_Client::is_configured() ) {
		\WP_CLI::error( 'Chưa đủ thông tin. Điền SHOPIFY_CLIENT_ID và SHOPIFY_CLIENT_SECRET vào .env rồi chạy lại npm start.' );
	}

	$posts = get_posts(
		array(
			'post_type'      => array( 'post', LOOK ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
		)
	);
	foreach ( $posts as $post ) {
		index_post( $post->ID, $post );
	}

	// Gồm cả sản phẩm không còn bài nào nhắc tới, để danh sách cũ bên Shopify được xóa.
	$handles = array_values( array_unique( array_merge( queue_products( array(), true ), array_column( source()->catalog(), 'handle' ) ) ) );

	try {
		$missing = sync_products( $handles );
	} catch ( Shopify_Exception $error ) {
		\WP_CLI::error( $error->getMessage() );
	}
	delete_option( SYNC_ERROR );

	if ( $missing ) {
		\WP_CLI::warning( 'Bài viết có nhắc tới nhưng Shopify không có: ' . implode( ', ', $missing ) );
	}
	\WP_CLI::success( sprintf( 'Đã cập nhật bài viết liên quan cho %d sản phẩm.', count( $handles ) - count( $missing ) ) );
}

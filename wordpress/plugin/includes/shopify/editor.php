<?php
/**
 * REST cho ô chọn sản phẩm trong trình soạn thảo.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

/**
 * Chỉ người viết bài mới gọi được. Nonce do apiFetch của WordPress gửi kèm và WordPress tự kiểm tra:
 * thiếu nonce thì yêu cầu bị coi là khách, và khách không có quyền edit_posts.
 */
function register_editor_routes(): void {
	register_rest_route(
		'lua/v1',
		'/products',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\list_products',
			'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\register_editor_routes' );

/**
 * Danh mục cho ô chọn.
 *
 * @return array|\WP_Error
 */
function list_products() {
	$catalog = get_catalog();

	return $catalog
		? array_map( static fn( array $item ): array => array_intersect_key( $item, array_flip( array( 'handle', 'title', 'price' ) ) ), $catalog )
		: new \WP_Error( 'lua_no_products', __( 'Chưa lấy được sản phẩm từ Shopify. Chạy "npm run shop:check" để xem lý do.', 'lua-atelier' ), array( 'status' => 502 ) );
}

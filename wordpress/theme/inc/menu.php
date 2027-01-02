<?php
/**
 * Các mục của menu chính, dùng chung cho đầu trang và menu điện thoại.
 *
 * Mục "Cửa hàng" dẫn sang Shopify nên chỉ có khi plugin đang nối với cửa hàng thật.
 *
 * @package LuaAtelierTheme
 */

namespace LuaAtelier\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Tạo mã khối cho một mục menu. ID giúp WordPress đánh dấu mục đang xem.
 *
 * @param string               $label Chữ hiển thị.
 * @param string               $path  Đường dẫn tính từ gốc trang, hoặc địa chỉ đầy đủ.
 * @param array<string, mixed> $extra Thuộc tính thêm của khối.
 */
function menu_link( string $label, string $path, array $extra = array() ): string {
	return get_comment_delimited_block_content(
		'core/navigation-link',
		array(
			'label' => $label,
			'url'   => str_starts_with( $path, '/' ) ? home_url( $path ) : $path,
		) + $extra,
		''
	);
}

/**
 * Mục menu trỏ tới một chuyên mục.
 *
 * @param string $slug Slug chuyên mục.
 */
function category_menu_link( string $slug ): string {
	$term = get_category_by_slug( $slug );

	return $term
		? menu_link(
			$term->name,
			"/chuyen-muc/$slug/",
			array(
				'kind' => 'taxonomy',
				'type' => 'category',
				'id'   => $term->term_id,
			)
		)
		: '';
}

/**
 * Bốn mục chính, và Cửa hàng khi đã nối Shopify.
 */
function main_menu(): string {
	$shop = function_exists( 'LuaAtelier\Shopify\shop_url' ) ? \LuaAtelier\Shopify\shop_url() : '';

	return category_menu_link( 'lam-dep' )
		. category_menu_link( 'thoi-trang' )
		. menu_link( __( 'Lookbook', 'lua-atelier' ), '/lookbook/', array( 'kind' => 'post-type-archive' ) )
		. menu_link( __( 'Thành phần', 'lua-atelier' ), '/thanh-phan/', array( 'kind' => 'post-type-archive' ) )
		. ( $shop ? menu_link( __( 'Cửa hàng', 'lua-atelier' ), $shop ) : '' );
}

/**
 * Địa chỉ thư viện bản vẽ, hoặc rỗng khi plugin lua-credits đang tắt hay chưa có bản vẽ nào.
 */
function drawings_link(): string {
	return function_exists( 'LuaCredits\drawings_url' ) && wp_count_posts( 'lua_drawing' )->publish ? \LuaCredits\drawings_url() : '';
}

/**
 * Mục Mua tín dụng và Tài khoản, chỉ có khi plugin lua-credits đang chạy.
 */
function account_menu(): string {
	return function_exists( 'LuaCredits\packs_url' )
		? menu_link( __( 'Mua tín dụng', 'lua-atelier' ), \LuaCredits\packs_url() )
			. menu_link( __( 'Tài khoản', 'lua-atelier' ), wc_get_page_permalink( 'myaccount' ) )
		: '';
}

/**
 * ID của một mục phân loại và mọi mục con, dùng cho khối Danh sách bài.
 *
 * @param string $slug     Slug.
 * @param string $taxonomy Taxonomy.
 * @return int[]
 */
function term_ids( string $slug, string $taxonomy = 'category' ): array {
	$term = get_term_by( 'slug', $slug, $taxonomy );

	return $term ? array_map( 'intval', array_merge( array( $term->term_id ), get_term_children( $term->term_id, $taxonomy ) ) ) : array();
}

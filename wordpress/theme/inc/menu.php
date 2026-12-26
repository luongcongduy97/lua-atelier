<?php
/**
 * Các mục của menu chính, dùng chung cho đầu trang và menu điện thoại.
 *
 * Mục "Cửa hàng" và giỏ hàng sẽ thêm khi Shopify được nối ở giai đoạn 3.
 *
 * @package LuaAtelierTheme
 */

namespace LuaAtelier\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Tạo mã khối cho một mục menu. ID giúp WordPress đánh dấu mục đang xem.
 *
 * @param string               $label Chữ hiển thị.
 * @param string               $path  Đường dẫn tính từ gốc trang.
 * @param array<string, mixed> $extra Thuộc tính thêm của khối.
 */
function menu_link( string $label, string $path, array $extra = array() ): string {
	return get_comment_delimited_block_content(
		'core/navigation-link',
		array(
			'label' => $label,
			'url'   => home_url( $path ),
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
 * Bốn mục chính.
 */
function main_menu(): string {
	return category_menu_link( 'lam-dep' )
		. category_menu_link( 'thoi-trang' )
		. menu_link( __( 'Lookbook', 'lua-atelier' ), '/lookbook/', array( 'kind' => 'post-type-archive' ) )
		. menu_link( __( 'Thành phần', 'lua-atelier' ), '/thanh-phan/', array( 'kind' => 'post-type-archive' ) );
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

<?php
/**
 * Thẻ meta description, đoạn mô tả mà máy tìm kiếm hay hiện dưới tên trang.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

/**
 * Chọn đoạn mô tả hợp với trang đang xem.
 */
function page_description(): string {
	if ( is_front_page() ) {
		return get_bloginfo( 'description' );
	}
	if ( is_singular() ) {
		return get_the_excerpt( get_queried_object_id() );
	}
	if ( is_category() || is_tax() ) {
		return term_description();
	}
	if ( is_post_type_archive( INGREDIENT ) ) {
		return __( 'Tra cứu công dụng, lưu ý và nguồn tham khảo của các thành phần mỹ phẩm thường gặp, lọc theo chữ cái và loại da.', 'lua-atelier' );
	}
	if ( is_post_type_archive( LOOK ) ) {
		return __( 'Các bộ ảnh thời trang của Lụa Atelier.', 'lua-atelier' );
	}
	// Loại nội dung của plugin khác: dùng mô tả mà plugin đó tự khai.
	if ( is_post_type_archive() ) {
		return get_the_post_type_description();
	}

	return '';
}

/**
 * In thẻ meta.
 */
function print_description(): void {
	$text = wp_strip_all_tags( page_description(), true );

	if ( '' !== $text ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_html_excerpt( $text, 160, '…' ) ) );
	}
}
add_action( 'wp_head', __NAMESPACE__ . '\print_description', 1 );

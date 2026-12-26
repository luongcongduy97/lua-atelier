<?php
/**
 * Hai loại nội dung riêng: lookbook và thành phần.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

const LOOK       = 'lua_look';
const INGREDIENT = 'lua_ingredient';

/**
 * `with_front => false` để đường dẫn là /lookbook/, không phải /bai-viet/lookbook/.
 * `show_in_rest => true` để soạn bằng trình soạn thảo khối.
 */
function register_post_types(): void {
	register_post_type(
		LOOK,
		array(
			'labels'        => array(
				'name'               => __( 'Lookbook', 'lua-atelier' ),
				'singular_name'      => __( 'Bộ ảnh', 'lua-atelier' ),
				'add_new_item'       => __( 'Thêm bộ ảnh', 'lua-atelier' ),
				'edit_item'          => __( 'Sửa bộ ảnh', 'lua-atelier' ),
				'view_item'          => __( 'Xem bộ ảnh', 'lua-atelier' ),
				'search_items'       => __( 'Tìm bộ ảnh', 'lua-atelier' ),
				'not_found'          => __( 'Chưa có bộ ảnh nào.', 'lua-atelier' ),
				'all_items'          => __( 'Tất cả bộ ảnh', 'lua-atelier' ),
				'featured_image'     => __( 'Ảnh chính', 'lua-atelier' ),
				'set_featured_image' => __( 'Chọn ảnh chính', 'lua-atelier' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-format-gallery',
			'menu_position' => 20,
			'has_archive'   => 'lookbook',
			'rewrite'       => array(
				'slug'       => 'lookbook',
				'with_front' => false,
			),
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
		)
	);

	register_post_type(
		INGREDIENT,
		array(
			'labels'        => array(
				'name'          => __( 'Từ điển thành phần', 'lua-atelier' ),
				'singular_name' => __( 'Thành phần', 'lua-atelier' ),
				'add_new_item'  => __( 'Thêm thành phần', 'lua-atelier' ),
				'edit_item'     => __( 'Sửa thành phần', 'lua-atelier' ),
				'view_item'     => __( 'Xem thành phần', 'lua-atelier' ),
				'search_items'  => __( 'Tìm thành phần', 'lua-atelier' ),
				'not_found'     => __( 'Chưa có thành phần nào.', 'lua-atelier' ),
				'all_items'     => __( 'Tất cả thành phần', 'lua-atelier' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-book-alt',
			'menu_position' => 21,
			'has_archive'   => 'thanh-phan',
			'rewrite'       => array(
				'slug'       => 'thanh-phan',
				'with_front' => false,
			),
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_post_types' );

<?php
/**
 * Hai cách phân loại riêng: dạng bài (cho bài viết) và loại da (cho thành phần).
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

const FORMAT    = 'lua_format';
const SKIN_TYPE = 'lua_skin_type';

/**
 * Đăng ký taxonomy.
 *
 * Loại da không có trang riêng (`publicly_queryable => false`): nó là một bộ lọc
 * của từ điển, nên link của nó trỏ về /thanh-phan/?loai-da=... (xem dictionary.php).
 */
function register_taxonomies(): void {
	register_taxonomy(
		FORMAT,
		'post',
		array(
			'labels'            => array(
				'name'          => __( 'Dạng bài', 'lua-atelier' ),
				'singular_name' => __( 'Dạng bài', 'lua-atelier' ),
				'all_items'     => __( 'Tất cả dạng bài', 'lua-atelier' ),
				'edit_item'     => __( 'Sửa dạng bài', 'lua-atelier' ),
				'add_new_item'  => __( 'Thêm dạng bài', 'lua-atelier' ),
				'search_items'  => __( 'Tìm dạng bài', 'lua-atelier' ),
			),
			'public'            => true,
			'hierarchical'      => true, // Hiện ô đánh dấu thay vì ô gõ chữ, đỡ gõ sai tên.
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'       => 'dang-bai',
				'with_front' => false,
			),
		)
	);

	register_taxonomy(
		SKIN_TYPE,
		INGREDIENT,
		array(
			'labels'             => array(
				'name'          => __( 'Loại da', 'lua-atelier' ),
				'singular_name' => __( 'Loại da', 'lua-atelier' ),
				'all_items'     => __( 'Tất cả loại da', 'lua-atelier' ),
				'edit_item'     => __( 'Sửa loại da', 'lua-atelier' ),
				'add_new_item'  => __( 'Thêm loại da', 'lua-atelier' ),
				'search_items'  => __( 'Tìm loại da', 'lua-atelier' ),
			),
			'public'             => true,
			'publicly_queryable' => false,
			'hierarchical'       => true,
			'show_in_rest'       => true,
			'show_admin_column'  => true,
			'rewrite'            => false,
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_taxonomies' );

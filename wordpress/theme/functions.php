<?php
/**
 * Theme Lụa Atelier: chỉ lo phần hiển thị. Dữ liệu và chức năng nằm trong plugin lua-atelier.
 *
 * @package LuaAtelierTheme
 */

namespace LuaAtelier\Theme;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/menu.php';
require_once __DIR__ . '/inc/woocommerce.php';

/**
 * Kích thước ảnh thêm và CSS cho trình soạn thảo.
 */
function setup(): void {
	add_image_size( 'lua-480', 480 );
	add_editor_style( 'assets/css/theme.css' );
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\setup' );

/**
 * Nạp CSS. Khai báo `path` để WordPress nhúng thẳng file nhỏ vào trang, bớt một lượt tải chặn hiển thị.
 */
function enqueue_styles(): void {
	$file = get_theme_file_path( 'assets/css/theme.css' );

	wp_enqueue_style( 'lua-atelier', get_theme_file_uri( 'assets/css/theme.css' ), array( 'global-styles' ), (string) filemtime( $file ) );
	wp_style_add_data( 'lua-atelier', 'path', $file );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_styles' );

/**
 * Nới mức nhúng CSS từ 40KB lên 80KB. Từ khi có giỏ hàng, tổng CSS vượt mức cũ, WordPress tách nó
 * thành file riêng và trang phải chờ thêm một lượt tải mới hiện chữ.
 */
add_filter( 'styles_inline_size_limit', static fn(): int => 80000 );

/**
 * Tải sớm hai file chữ dùng cho tiêu đề và hai file cho nội dung, để chữ không đổi phông giữa chừng.
 */
function preload_fonts(): void {
	foreach ( array( 'noto-serif-display-300-400-latin', 'noto-serif-display-300-400-vietnamese', 'be-vietnam-pro-400-latin', 'be-vietnam-pro-400-vietnamese' ) as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_theme_file_uri( "assets/fonts/$font.woff2" ) )
		);
	}
}
add_action( 'wp_head', __NAMESPACE__ . '\preload_fonts', 2 );

/**
 * Nhóm mẫu bố cục của theme.
 */
function register_pattern_category(): void {
	register_block_pattern_category( 'lua-atelier', array( 'label' => __( 'Lụa Atelier', 'lua-atelier' ) ) );
}
add_action( 'init', __NAMESPACE__ . '\register_pattern_category' );

/**
 * Cho trình duyệt biết ảnh sẽ rộng bao nhiêu để nó tải đúng cỡ.
 *
 * WordPress không biết bố cục của theme nên mặc định đoán ảnh rộng gần hết màn hình,
 * và điện thoại sẽ tải ảnh to hơn cần thiết.
 *
 * @param string $html  HTML của khối ảnh đại diện.
 * @param array  $block Khối, kèm thuộc tính.
 */
function set_image_sizes( string $html, array $block ): string {
	$sizes = array(
		'is-cover'   => '(min-width: 900px) 52vw, 100vw',
		'is-strip'   => '(min-width: 900px) 25vw, 50vw',
		'is-half'    => '(min-width: 900px) 46vw, 100vw',
		'is-card'    => '(min-width: 1280px) 400px, (min-width: 900px) 30vw, (min-width: 600px) 45vw, 100vw',
		'is-drawing' => '(min-width: 900px) 52vw, 100vw',
	);

	foreach ( $sizes as $class => $value ) {
		if ( ! str_contains( $block['attrs']['className'] ?? '', $class ) ) {
			continue;
		}

		$tags = new \WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'img' ) ) {
			$is_lazy = 'lazy' === $tags->get_attribute( 'loading' );
			$tags->set_attribute( 'sizes', $is_lazy ? "auto, $value" : $value );
			if ( in_array( $class, array( 'is-cover', 'is-drawing' ), true ) ) {
				$tags->set_attribute( 'fetchpriority', 'high' );
				$tags->remove_attribute( 'loading' );
				$tags->set_attribute( 'sizes', $value );
			}
		}

		return $tags->get_updated_html();
	}

	return $html;
}
add_filter( 'render_block_core/post-featured-image', __NAMESPACE__ . '\set_image_sizes', 10, 2 );

/**
 * Trang chủ có nhiều danh sách bài. Ghi lại bài đã hiện để danh sách sau không lặp lại.
 *
 * @param int|null $add ID vừa hiện, hoặc null để chỉ đọc.
 * @return int[]
 */
function shown_posts( ?int $add = null ): array {
	static $ids = array();

	if ( null !== $add ) {
		$ids[] = $add;
	}

	return $ids;
}

add_action(
	'the_post',
	static function ( \WP_Post $post ): void {
		if ( ! is_admin() && is_front_page() ) {
			shown_posts( $post->ID );
		}
	}
);

/**
 * Chỉnh truy vấn của khối Danh sách bài (Query Loop):
 * trang chủ không lặp bài; khối "Đọc tiếp" chỉ lấy bài cùng mảng (Làm đẹp hoặc Thời trang).
 *
 * @param array     $query Tham số của WP_Query.
 * @param \WP_Block $block Khối đang hiển thị.
 */
function adjust_query_loop( array $query, \WP_Block $block ): array {
	if ( is_front_page() && shown_posts() ) {
		$query['post__not_in'] = array_merge( $query['post__not_in'] ?? array(), shown_posts() );
	}

	if ( ! empty( $block->context['query']['luaRelated'] ) && is_singular( 'post' ) ) {
		$query['category__in'] = section_ids( get_queried_object_id() );
	}

	return $query;
}
add_filter( 'query_loop_block_query_vars', __NAMESPACE__ . '\adjust_query_loop', 10, 2 );

/**
 * Chuyên mục cha của bài viết và mọi chuyên mục con của nó.
 *
 * @param int $post_id ID bài viết.
 * @return int[]
 */
function section_ids( int $post_id ): array {
	$ids = array();
	foreach ( get_the_category( $post_id ) as $category ) {
		$root = $category->parent ? $category->parent : $category->term_id;
		$ids  = array_merge( $ids, array( $root ), get_term_children( $root, 'category' ) );
	}

	return $ids;
}

/**
 * Trang /?s= chưa có từ khóa thì chỉ hiện ô tìm kiếm, không liệt kê toàn bộ trang.
 *
 * @param \WP_Query $query Truy vấn sắp chạy.
 */
function skip_empty_search( \WP_Query $query ): void {
	if ( ! is_admin() && $query->is_main_query() && $query->is_search() && '' === trim( (string) $query->get( 's' ) ) ) {
		$query->set( 'post__in', array( 0 ) );
	}
}
add_action( 'pre_get_posts', __NAMESPACE__ . '\skip_empty_search' );

/**
 * Chưa gõ gì thì cũng đừng báo "0 kết quả".
 *
 * @param string $html HTML của khối đếm kết quả.
 */
function hide_empty_total( string $html ): string {
	return is_search() && '' === trim( get_search_query( false ) ) ? '' : $html;
}
add_filter( 'render_block_core/query-total', __NAMESPACE__ . '\hide_empty_total' );

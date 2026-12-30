<?php
/**
 * Đường dẫn /cam-nang/.
 *
 * Cẩm nang là một dạng bài. Đường dẫn mặc định của nó là /dang-bai/cam-nang/,
 * nhưng sitemap muốn nó đứng ở gốc như một mục của tạp chí.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

const GUIDE_TERM = 'cam-nang';

/**
 * Thêm luật đường dẫn, kèm phân trang.
 */
function register_routes(): void {
	add_rewrite_rule( '^cam-nang/?$', 'index.php?' . FORMAT . '=' . GUIDE_TERM, 'top' );
	add_rewrite_rule( '^cam-nang/page/([0-9]+)/?$', 'index.php?' . FORMAT . '=' . GUIDE_TERM . '&paged=$matches[1]', 'top' );
}
add_action( 'init', __NAMESPACE__ . '\register_routes' );

/**
 * Mọi nơi in link của dạng bài Cẩm nang đều ra /cam-nang/.
 *
 * @param string   $url      Link mặc định.
 * @param \WP_Term $term     Mục phân loại.
 * @param string   $taxonomy Tên taxonomy.
 */
function guide_link( string $url, \WP_Term $term, string $taxonomy ): string {
	return FORMAT === $taxonomy && GUIDE_TERM === $term->slug ? home_url( '/cam-nang/' ) : $url;
}
add_filter( 'term_link', __NAMESPACE__ . '\guide_link', 10, 3 );

/**
 * Một nội dung chỉ nên có một địa chỉ: /dang-bai/cam-nang/ chuyển hẳn sang /cam-nang/.
 */
function redirect_old_guide_url(): void {
	if ( ! is_tax( FORMAT, GUIDE_TERM ) || is_feed() ) {
		return;
	}

	global $wp;
	if ( str_starts_with( $wp->request, 'dang-bai/' ) ) {
		$page = max( 1, (int) get_query_var( 'paged' ) );
		wp_safe_redirect( home_url( $page > 1 ? "/cam-nang/page/$page/" : '/cam-nang/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', __NAMESPACE__ . '\redirect_old_guide_url' );

/**
 * Đường dẫn bài viết và chuyên mục theo sitemap.
 */
function set_permalinks(): void {
	global $wp_rewrite;

	$wp_rewrite->set_permalink_structure( '/bai-viet/%postname%/' );
	$wp_rewrite->set_category_base( 'chuyen-muc' );
}

/**
 * Lệnh `wp lua permalinks`, chạy sau mỗi lần `npm start`.
 *
 * Khi cấu hình đổi, wp-env đặt đường dẫn về dạng /năm/tháng/ngày/. Chỉ sửa đúng trường hợp đó:
 * bạn tự chọn kiểu đường dẫn khác thì lệnh này không đụng tới.
 */
function restore_permalinks(): void {
	if ( '/%year%/%monthnum%/%day%/%postname%/' === get_option( 'permalink_structure' ) ) {
		set_permalinks();
		flush_rewrite_rules();
		\WP_CLI::success( 'Đã đặt lại đường dẫn theo sitemap.' );
	}
}

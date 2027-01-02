<?php
/**
 * Chung sống với WooCommerce. Plugin này chỉ dùng để bán gói tín dụng, nhưng mặc định nó coi cả trang
 * web là cửa hàng: nạp CSS, jQuery ở mọi trang và tự chèn một giỏ hàng vào đầu trang.
 *
 * @package LuaAtelierTheme
 */

namespace LuaAtelier\Theme;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * Trang thật sự cần WooCommerce: thanh toán (gồm trang cảm ơn) và tài khoản.
 */
function is_store_page(): bool {
	return is_checkout() || is_account_page();
}

/**
 * Trang tạp chí không tải gì của WooCommerce.
 *
 * Gỡ cả hàm nạp, không gỡ từng file: bản WooCommerce sau có thêm file mới thì vẫn không lọt vào.
 */
function keep_store_assets_in_store(): void {
	if ( is_store_page() ) {
		return;
	}

	remove_action( 'wp_enqueue_scripts', array( 'WC_Frontend_Scripts', 'load_scripts' ) );
	remove_action( 'enqueue_block_assets', array( 'WC_Frontend_Scripts', 'enqueue_block_assets' ) );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\keep_store_assets_in_store', 1 );

/**
 * Thanh đo độ mạnh mật khẩu hiện ra đúng lúc khách bấm Đăng ký và đẩy nút xuống dưới con trỏ, nên cú
 * bấm đầu tiên bị mất. Nó còn kéo theo một từ điển 800KB. Độ dài mật khẩu được kiểm ở server.
 */
add_action( 'wp_enqueue_scripts', static fn() => wp_dequeue_script( 'wc-password-strength-meter' ), 100 );

/**
 * Ô chọn quốc gia: dùng ô chọn có sẵn của trình duyệt. Bản thay thế của WooCommerce nặng hơn và trên
 * điện thoại thì khó bấm hơn.
 */
function use_native_country_select(): void {
	wp_dequeue_script( 'selectWoo' );
	wp_dequeue_style( 'select2' );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\use_native_country_select', 100 );

/**
 * Hai thứ WooCommerce thêm muộn, trong lúc đang in trang: CSS cho câu thông báo và đoạn mã đổi class
 * của thẻ body. Phải gỡ ngay trước khi chúng được in.
 */
function drop_late_store_assets(): void {
	if ( ! is_store_page() ) {
		wp_dequeue_style( 'wc-blocks-style' );
		remove_action( 'wp_footer', 'wc_no_js' );
	}
}
add_action( 'wp_head', __NAMESPACE__ . '\drop_late_store_assets', 100 );
add_action( 'wp_footer', __NAMESPACE__ . '\drop_late_store_assets', 1 );

/**
 * CSS có sẵn của WooCommerce viết cho giao diện khác, đè lên rồi sửa lại thì dài hơn tự viết. Trang
 * thanh toán dạng khối có CSS riêng nên không bị ảnh hưởng.
 */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
add_action( 'wp_enqueue_scripts', static fn() => wp_dequeue_style( 'woocommerce-blocktheme' ), 100 );

/**
 * CSS cho trang mua tín dụng, bản vẽ, thanh toán và tài khoản.
 */
function enqueue_store_styles(): void {
	if ( ! is_store_page() && ! has_block( 'lua-credits/packs' ) && ! is_singular( 'lua_drawing' ) ) {
		return;
	}

	$file = get_theme_file_path( 'assets/css/store.css' );
	wp_enqueue_style( 'lua-atelier-store', get_theme_file_uri( 'assets/css/store.css' ), array( 'lua-atelier' ), (string) filemtime( $file ) );
	wp_style_add_data( 'lua-atelier-store', 'path', $file );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_store_styles' );

/**
 * WooCommerce tự chèn giỏ hàng nhỏ và nút tài khoản ngay sau menu. Đầu trang đã có giỏ của cửa hàng và
 * link tài khoản riêng, thêm nữa thì khách không biết giỏ nào là giỏ nào.
 *
 * @param string[] $blocks Các khối sắp được chèn.
 * @return string[]
 */
function no_automatic_store_blocks( array $blocks ): array {
	return array_values( array_diff( $blocks, array( 'woocommerce/mini-cart', 'woocommerce/customer-account' ) ) );
}
add_filter( 'hooked_block_types', __NAMESPACE__ . '\no_automatic_store_blocks', 100 );

/**
 * Gói tín dụng không phải bài viết, đừng lẫn vào kết quả tìm kiếm của tạp chí.
 *
 * @param array $settings Khai báo loại nội dung của WooCommerce.
 */
function hide_packs_from_search( array $settings ): array {
	return array( 'exclude_from_search' => true ) + $settings;
}
add_filter( 'woocommerce_register_post_type_product', __NAMESPACE__ . '\hide_packs_from_search' );

/**
 * Trang thanh toán của WooCommerce nhảy từ tiêu đề cấp 1 xuống cấp 3. Người dùng trình đọc màn hình đi
 * theo cấp tiêu đề sẽ tưởng bị sót một mục.
 *
 * @param string $html HTML của shortcode.
 * @param string $tag  Tên shortcode.
 */
function fix_checkout_headings( $html, $tag ) {
	return 'woocommerce_checkout' === $tag
		? str_replace( array( '<h3', '</h3>' ), array( '<h2', '</h2>' ), $html )
		: $html;
}
add_filter( 'do_shortcode_tag', __NAMESPACE__ . '\fix_checkout_headings', 10, 2 );

/** Trang bản vẽ của theme đã có khung tải về ở cột bên, plugin khỏi tự nối thêm vào cuối bài. */
add_filter( 'lua_credits_append_files', '__return_false' );

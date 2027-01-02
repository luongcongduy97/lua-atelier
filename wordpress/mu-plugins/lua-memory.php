<?php
/**
 * Plugin Name: Lụa Atelier: bộ nhớ cho môi trường chạy thử
 *
 * WooCommerce cần hơn 128MB, mức mặc định của PHP trong Docker.
 *
 * Không dùng hằng số WP_MEMORY_LIMIT trong .wp-env.json được: mỗi khi cấu hình đổi, wp-env tạo lại
 * wp-config.php trống rồi mới ghi từng hằng số bằng WP-CLI. Lúc đó WooCommerce đã bật, nên lệnh đầu tiên
 * hết bộ nhớ trước khi kịp ghi. File trong mu-plugins được nạp trước mọi plugin khác nên không mắc.
 *
 * @package LuaAtelier
 */

defined( 'ABSPATH' ) || exit;

if ( wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) ) < 256 * MB_IN_BYTES ) {
	ini_set( 'memory_limit', '256M' ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Chỉ có ở môi trường chạy thử.
}

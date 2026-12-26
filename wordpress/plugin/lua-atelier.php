<?php
/**
 * Plugin Name:       Lụa Atelier
 * Description:       Dữ liệu của tạp chí Lụa Atelier: lookbook, từ điển thành phần, dạng bài, loại da, ghi nguồn ảnh và lệnh nạp nội dung mẫu.
 * Version:           0.1.0
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Author:            Lụa Atelier
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lua-atelier
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

// Chặn mở thẳng file này trên trình duyệt, ngoài WordPress.
defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';

require_once __DIR__ . '/includes/vietnamese.php';
require_once __DIR__ . '/includes/post-types.php';
require_once __DIR__ . '/includes/taxonomies.php';
require_once __DIR__ . '/includes/routes.php';
require_once __DIR__ . '/includes/meta.php';
require_once __DIR__ . '/includes/dictionary.php';
require_once __DIR__ . '/includes/image-credits.php';
require_once __DIR__ . '/includes/description.php';
require_once __DIR__ . '/includes/blocks.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/meta-boxes.php';
}

// Lệnh `wp lua seed` chỉ tồn tại trong WP-CLI, không gọi được từ trình duyệt.
if ( defined( 'WP_CLI' ) && \WP_CLI ) {
	require_once __DIR__ . '/includes/class-seed-command.php';
	\WP_CLI::add_command( 'lua seed', Seed_Command::class );
}

/**
 * WordPress lưu sẵn bảng đường dẫn trong database. Khi bật plugin phải đăng ký
 * các loại nội dung trước rồi mới dựng lại bảng, nếu không /lookbook/ sẽ báo 404.
 */
function activate(): void {
	register_post_types();
	register_taxonomies();
	register_routes();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\activate' );

/**
 * Lúc tắt plugin, các loại nội dung vẫn còn đăng ký trong lượt chạy này. Xóa bảng
 * đường dẫn để WordPress tự dựng lại ở lượt sau, khi plugin đã tắt hẳn.
 */
function deactivate(): void {
	delete_option( 'rewrite_rules' );
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\deactivate' );

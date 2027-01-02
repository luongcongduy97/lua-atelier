<?php
/**
 * Bốn bảng: số dư, sổ tín dụng, bản vẽ đã mở khóa và nhật ký tải.
 *
 * Số dư không nằm trong user_meta. Hai yêu cầu cùng lúc sẽ cùng đọc thấy "còn 3" rồi cùng trừ. Với
 * một dòng riêng cho mỗi người, database khóa được đúng dòng đó trong lúc tính.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/** Đổi cấu trúc bảng thì tăng số này, lần tải trang sau sẽ tự nâng cấp. */
const DB_VERSION = '2';

/** Mỗi người một dòng: số dư và mã tài khoản. */
function accounts_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'lua_credit_accounts';
}

/** Mỗi lần cộng hoặc trừ một dòng. Chỉ thêm, không sửa, không xóa. */
function entries_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'lua_credit_entries';
}

/** Ai đã mở khóa file nào. Mỗi người mỗi file một dòng. */
function unlocks_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'lua_credit_unlocks';
}

/** Mỗi lượt tải một dòng, để đếm giới hạn ngày và để tra về sau. */
function downloads_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'lua_credit_downloads';
}

/**
 * Tạo hoặc nâng cấp bảng. dbDelta() so với bảng đang có nên chạy lại không mất dữ liệu.
 *
 * Ghi rõ InnoDB: giao dịch và khóa dòng chỉ có ở đây, MyISAM sẽ lặng lẽ bỏ qua cả hai.
 * Cột `ref` không trùng là chốt cuối để một đơn hàng không được cộng hai lần.
 */
function install_tables(): void {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$accounts  = accounts_table();
	$entries   = entries_table();
	$unlocks   = unlocks_table();
	$downloads = downloads_table();
	$collate   = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE $accounts (
			user_id bigint(20) unsigned NOT NULL,
			balance int(10) unsigned NOT NULL DEFAULT 0,
			code varchar(12) NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (user_id),
			UNIQUE KEY code (code)
		) ENGINE=InnoDB $collate;
		CREATE TABLE $entries (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			amount int(11) NOT NULL,
			balance_after int(10) unsigned NOT NULL,
			reason varchar(20) NOT NULL,
			ref varchar(100) NOT NULL,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			note varchar(255) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY ref (ref),
			KEY user_history (user_id,id)
		) ENGINE=InnoDB $collate;
		CREATE TABLE $unlocks (
			user_id bigint(20) unsigned NOT NULL,
			drawing_id bigint(20) unsigned NOT NULL,
			kind varchar(10) NOT NULL,
			credits int(10) unsigned NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (user_id,drawing_id,kind),
			KEY drawing (drawing_id)
		) ENGINE=InnoDB $collate;
		CREATE TABLE $downloads (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			drawing_id bigint(20) unsigned NOT NULL,
			kind varchar(10) NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY user_day (user_id,created_at)
		) ENGINE=InnoDB $collate;"
	);

	update_option( 'lua_credits_db_version', DB_VERSION );
}

/**
 * Cập nhật plugin không chạy lại hook kích hoạt, nên phải tự so phiên bản.
 */
function maybe_upgrade_tables(): void {
	if ( get_option( 'lua_credits_db_version' ) !== DB_VERSION ) {
		install_tables();
		// Bản mới có thể thêm đường dẫn, ví dụ trang bản vẽ. Xóa bảng đường dẫn để WordPress tự dựng lại.
		delete_option( 'rewrite_rules' );
	}
}
add_action( 'init', __NAMESPACE__ . '\maybe_upgrade_tables', 5 );

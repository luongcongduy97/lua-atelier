<?php
/**
 * Mở khóa file bằng tín dụng, và nhật ký tải.
 *
 * Mở khóa và tải về là hai việc tách rời. Trả một lần, sau đó tải lại bao nhiêu lần cũng được: khách đổi
 * máy, rớt mạng hay file lỗi giữa chừng đều không mất tín dụng lần hai.
 *
 * Cũng như ledger.php, file này chỉ dùng $wpdb.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery

/**
 * Trừ tín dụng và ghi lại là đã mở khóa. Hai việc nằm trong một giao dịch: không có chuyện trừ rồi mà
 * chưa mở được, hay mở được mà chưa trừ.
 *
 * Bấm hai lần thì lần sau nhận về `duplicate`, không bị trừ thêm.
 *
 * @param int    $user_id    ID người dùng.
 * @param int    $drawing_id ID bản vẽ.
 * @param string $kind       File nào: basic hoặc full.
 * @param int    $credits    Giá, phải lớn hơn 0.
 * @param string $title      Tên bản vẽ lúc mua, để lịch sử đọc được cả khi bản vẽ bị xóa.
 * @return array{status: string, amount: int, balance: int} Như record().
 * @throws Ledger_Exception Khi giá bằng 0, hoặc database lỗi. Lúc đó tín dụng vẫn còn nguyên.
 */
function unlock( int $user_id, int $drawing_id, string $kind, int $credits, string $title ): array {
	global $wpdb;

	if ( $credits <= 0 ) {
		throw new Ledger_Exception( 'A free file does not need unlocking.' );
	}

	return record(
		$user_id,
		-$credits,
		'unlock',
		"unlock:$user_id:$drawing_id:$kind",
		array(
			'note'   => $title,
			'within' => static fn() => run(
				$wpdb->prepare(
					'INSERT INTO %i (user_id, drawing_id, kind, credits, created_at) VALUES (%d, %d, %s, %d, %s)',
					unlocks_table(),
					$user_id,
					$drawing_id,
					$kind,
					$credits,
					gmdate( 'Y-m-d H:i:s' )
				)
			),
		)
	);
}

/**
 * Người này đã mở khóa file chưa.
 *
 * @param int    $user_id    ID người dùng.
 * @param int    $drawing_id ID bản vẽ.
 * @param string $kind       File nào.
 */
function has_unlocked( int $user_id, int $drawing_id, string $kind ): bool {
	global $wpdb;

	return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE user_id = %d AND drawing_id = %d AND kind = %s', unlocks_table(), $user_id, $drawing_id, $kind ) );
}

/**
 * Những file một người đã mở khóa, mới nhất trước.
 *
 * @param int $user_id ID người dùng.
 * @return object[] drawing_id, kind, credits, created_at.
 */
function unlocked_files( int $user_id ): array {
	global $wpdb;

	return $wpdb->get_results( $wpdb->prepare( 'SELECT drawing_id, kind, credits, created_at FROM %i WHERE user_id = %d ORDER BY created_at DESC, drawing_id DESC', unlocks_table(), $user_id ) );
}

/**
 * Một bản vẽ đã được mở khóa bao nhiêu lần.
 *
 * @param int $drawing_id ID bản vẽ.
 */
function unlock_count( int $drawing_id ): int {
	global $wpdb;

	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE drawing_id = %d', unlocks_table(), $drawing_id ) );
}

/**
 * Ghi một lượt tải.
 *
 * @param int    $user_id    ID người dùng.
 * @param int    $drawing_id ID bản vẽ.
 * @param string $kind       File nào.
 * @throws Ledger_Exception Khi không ghi được. Không ghi được thì không giao file, nếu không giới hạn ngày thành vô nghĩa.
 */
function log_download( int $user_id, int $drawing_id, string $kind ): void {
	global $wpdb;

	run(
		$wpdb->prepare(
			'INSERT INTO %i (user_id, drawing_id, kind, created_at) VALUES (%d, %d, %s, %s)',
			downloads_table(),
			$user_id,
			$drawing_id,
			$kind,
			gmdate( 'Y-m-d H:i:s' )
		)
	);
}

/**
 * Số lượt tải trong 24 giờ qua. Tính theo 24 giờ chứ không theo ngày, để không có lúc nửa đêm tải được
 * gấp đôi.
 *
 * @param int $user_id ID người dùng.
 */
function recent_downloads( int $user_id ): int {
	global $wpdb;

	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d AND created_at > %s', downloads_table(), $user_id, gmdate( 'Y-m-d H:i:s', time() - 86400 ) ) );
}

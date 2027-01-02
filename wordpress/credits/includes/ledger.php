<?php
/**
 * Sổ tín dụng. Mọi thay đổi số dư đều đi qua record(), không chỗ nào khác được sửa bảng.
 *
 * Hai điều phải luôn đúng:
 *   1. Số dư bằng tổng mọi dòng trong sổ.
 *   2. Một việc (một đơn hàng, một lần hoàn tiền) chỉ được ghi một lần, dù bị gọi bao nhiêu lần.
 *
 * File này chỉ dùng $wpdb, không dùng WooCommerce, nên test được riêng và dùng lại được cho cổng
 * thanh toán khác.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

// Tên bảng chèn bằng %i. Đây là bảng riêng nên không có hàm nào của WordPress đọc thay, và số dư
// không được cache: đọc nhầm số cũ là trừ sai tiền.
// phpcs:disable WordPress.DB.DirectDatabaseQuery

/** Database không làm được việc được giao. Thông điệp dành cho nhật ký, không in cho khách. */
class Ledger_Exception extends \RuntimeException {}

/** Bỏ các ký tự dễ nhầm khi đọc trên ảnh: 0 và O, 1, I và L. */
const CODE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

/**
 * Mã tài khoản mới, dạng LA-7F3K-92QM. Hơn 850 tỉ khả năng nên không đoán mò được.
 */
function new_account_code(): string {
	$code = '';
	for ( $i = 0; $i < 8; $i++ ) {
		$code .= CODE_ALPHABET[ random_int( 0, strlen( CODE_ALPHABET ) - 1 ) ];
	}

	return 'LA-' . substr( $code, 0, 4 ) . '-' . substr( $code, 4 );
}

/**
 * Tài khoản của một người. Chưa có thì mở, số dư 0.
 *
 * INSERT IGNORE: hai yêu cầu cùng mở một tài khoản thì một bên thắng, bên kia đọc lại dòng đó. Mã lỡ
 * trùng với người khác thì cũng bị bỏ qua, nên thử lại với mã mới.
 *
 * @param int $user_id ID người dùng.
 * @return array{user_id: int, balance: int, code: string}
 * @throws Ledger_Exception Khi không mở được tài khoản.
 */
function account( int $user_id ): array {
	global $wpdb;

	if ( $user_id <= 0 ) {
		throw new Ledger_Exception( 'An account needs a user.' );
	}

	for ( $try = 0; $try < 5; $try++ ) {
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT balance, code FROM %i WHERE user_id = %d', accounts_table(), $user_id ), ARRAY_A );
		if ( $row ) {
			return array(
				'user_id' => $user_id,
				'balance' => (int) $row['balance'],
				'code'    => $row['code'],
			);
		}

		$wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO %i (user_id, balance, code, created_at) VALUES (%d, 0, %s, %s)',
				accounts_table(),
				$user_id,
				new_account_code(),
				gmdate( 'Y-m-d H:i:s' )
			)
		);
	}

	throw new Ledger_Exception( "Could not open a credit account for user $user_id: $wpdb->last_error" ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
}

/**
 * Số dư hiện tại.
 *
 * @param int $user_id ID người dùng.
 */
function balance( int $user_id ): int {
	return account( $user_id )['balance'];
}

/**
 * Ghi một lần cộng hoặc trừ.
 *
 * SELECT … FOR UPDATE giữ dòng của người này cho tới khi giao dịch kết thúc. Yêu cầu thứ hai của cùng
 * người phải đứng chờ, rồi đọc được số dư mới. Người khác không bị ảnh hưởng.
 *
 * @param int    $user_id ID người dùng.
 * @param int    $amount  Số dương là cộng, số âm là trừ.
 * @param string $reason  purchase, refund, adjust, unlock.
 * @param string $ref     Tên của việc này, ví dụ order:123. Cùng tên thì chỉ ghi một lần.
 * @param array  $details order_id, actor_id (ai làm), note; partial: true thì không đủ vẫn trừ tới 0;
 *                        within: hàm chạy trong cùng giao dịch, ném lỗi thì số dư cũng trở về như cũ.
 * @return array{status: string, amount: int, balance: int} status là done, duplicate (đã ghi trước đó) hoặc short (không đủ). Chỉ done mới đổi số dư.
 * @throws \Throwable Khi database lỗi (thường là Ledger_Exception). Lúc đó không có gì được ghi.
 */
function record( int $user_id, int $amount, string $reason, string $ref, array $details = array() ): array {
	global $wpdb;

	account( $user_id );

	run( 'START TRANSACTION' );
	try {
		$balance = (int) run_value( $wpdb->prepare( 'SELECT balance FROM %i WHERE user_id = %d FOR UPDATE', accounts_table(), $user_id ) );
		$known   = $wpdb->get_row( $wpdb->prepare( 'SELECT amount FROM %i WHERE ref = %s', entries_table(), $ref ) );

		if ( $known ) {
			run( 'ROLLBACK' );
			return outcome( 'duplicate', (int) $known->amount, $balance );
		}

		if ( $balance + $amount < 0 ) {
			// Hoàn tiền khi khách đã tiêu bớt: lấy lại phần còn, không để số dư âm.
			$amount = empty( $details['partial'] ) ? 0 : -$balance;
			if ( 0 === $amount ) {
				run( 'ROLLBACK' );
				return outcome( 'short', 0, $balance );
			}
		}

		$balance += $amount;
		run( $wpdb->prepare( 'UPDATE %i SET balance = %d WHERE user_id = %d', accounts_table(), $balance, $user_id ) );
		run(
			$wpdb->prepare(
				'INSERT INTO %i (user_id, amount, balance_after, reason, ref, order_id, actor_id, note, created_at) VALUES (%d, %d, %d, %s, %s, %d, %d, %s, %s)',
				entries_table(),
				$user_id,
				$amount,
				$balance,
				$reason,
				$ref,
				$details['order_id'] ?? 0,
				$details['actor_id'] ?? 0,
				mb_substr( $details['note'] ?? '', 0, 255 ),
				gmdate( 'Y-m-d H:i:s' )
			)
		);
		if ( isset( $details['within'] ) ) {
			$details['within']();
		}
		run( 'COMMIT' );
	} catch ( \Throwable $error ) {
		$wpdb->query( 'ROLLBACK' );
		throw $error;
	}

	return outcome( 'done', $amount, $balance );
}

/**
 * Chạy một câu lệnh, sai thì ném lỗi. $wpdb chỉ trả về false, rất dễ bỏ sót.
 *
 * @param string $sql Câu lệnh đã qua prepare().
 * @throws Ledger_Exception Khi câu lệnh hỏng.
 */
function run( string $sql ): void {
	global $wpdb;

	if ( false === $wpdb->query( $sql ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		throw new Ledger_Exception( $wpdb->last_error ? $wpdb->last_error : 'Query failed.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}
}

/**
 * Đọc một giá trị, không có dòng nào thì ném lỗi.
 *
 * @param string $sql Câu lệnh đã qua prepare().
 * @throws Ledger_Exception Khi không đọc được.
 */
function run_value( string $sql ): string {
	global $wpdb;

	$value = $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	if ( null === $value ) {
		throw new Ledger_Exception( $wpdb->last_error ? $wpdb->last_error : 'Row not found.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}

	return $value;
}

/**
 * Kết quả của record().
 *
 * @param string $status  done, duplicate hoặc short.
 * @param int    $amount  Số đã ghi.
 * @param int    $balance Số dư.
 * @return array{status: string, amount: int, balance: int}
 */
function outcome( string $status, int $amount, int $balance ): array {
	return array(
		'status'  => $status,
		'amount'  => $amount,
		'balance' => $balance,
	);
}

/**
 * Một dòng trong sổ, tìm theo tên việc.
 *
 * @param string $ref Ví dụ order:123.
 */
function entry( string $ref ): ?object {
	global $wpdb;

	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE ref = %s', entries_table(), $ref ) );
}

/**
 * Lịch sử của một người, mới nhất trước.
 *
 * @param int $user_id ID người dùng.
 * @param int $limit   Số dòng.
 * @param int $offset  Bỏ qua bao nhiêu dòng.
 * @return object[]
 */
function history( int $user_id, int $limit = 20, int $offset = 0 ): array {
	global $wpdb;

	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE user_id = %d ORDER BY id DESC LIMIT %d OFFSET %d', entries_table(), $user_id, $limit, $offset ) );
}

/**
 * Tổng số dòng trong lịch sử của một người, để chia trang.
 *
 * @param int $user_id ID người dùng.
 */
function history_count( int $user_id ): int {
	global $wpdb;

	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d', entries_table(), $user_id ) );
}

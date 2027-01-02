<?php
/**
 * Phần dùng chung: tạo khách, gói, đơn hàng và chạy nhiều tiến trình cùng lúc.
 *
 * @package LuaCredits
 */

namespace LuaCredits\Tests;

use PHPUnit\Framework\TestCase;
use function LuaCredits\balance;
use function LuaCredits\cost_meta;
use function LuaCredits\entries_table;
use function LuaCredits\record;
use function LuaCredits\set_drawing_file;
use function LuaCredits\store_file;
use const LuaCredits\CREDITS_META;
use const LuaCredits\DRAWING;

abstract class CreditsTestCase extends TestCase {

	private static int $count = 0;

	/** Sau mỗi test, số dư của mọi người phải bằng tổng các dòng trong sổ. */
	protected function tearDown(): void {
		global $wpdb;

		$wrong = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT a.user_id, a.balance, COALESCE(SUM(e.amount), 0) AS total FROM %i a LEFT JOIN %i e ON e.user_id = a.user_id GROUP BY a.user_id, a.balance HAVING a.balance <> total',
				\LuaCredits\accounts_table(),
				entries_table()
			)
		);
		$this->assertSame( array(), $wrong, 'Số dư lệch với sổ.' );

		wp_set_current_user( 0 );
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}
		wc_clear_notices();
		$_POST = array();
	}

	protected function customer( int $credits = 0 ): int {
		$id = wp_insert_user(
			array(
				'user_login' => 'khach' . ++self::$count,
				'user_email' => 'khach' . self::$count . '@example.com',
				'user_pass'  => 'mat-khau-dai',
				'role'       => 'customer',
			)
		);
		$this->assertIsInt( $id );
		if ( $credits ) {
			record( $id, $credits, 'adjust', "test-start:$id" );
		}

		return $id;
	}

	protected function pack( int $credits = 12, int $price = 199000 ): \WC_Product {
		$pack = new \WC_Product_Simple();
		$pack->set_name( "$credits credits" );
		$pack->set_regular_price( (string) $price );
		$pack->set_virtual( true );
		$pack->update_meta_data( CREDITS_META, $credits );
		$pack->save();

		return wc_get_product( $pack->get_id() );
	}

	/** Một ảnh PNG thật trong thư mục tạm. */
	protected function png( int $width = 60, int $height = 80 ): string {
		$path  = tempnam( sys_get_temp_dir(), 'lua' );
		$image = imagecreate( $width, $height );
		imagecolorallocate( $image, 255, 255, 255 );
		imagepng( $image, $path );

		return $path;
	}

	/** Một bản vẽ đã đăng, có đủ hai file. */
	protected function drawing( int $full_cost = 2, int $basic_cost = 0 ): int {
		$id = wp_insert_post( array( 'post_type' => DRAWING, 'post_status' => 'publish', 'post_title' => 'Bản vẽ thử' ) );
		foreach ( array( 'basic' => $basic_cost, 'full' => $full_cost ) as $kind => $cost ) {
			update_post_meta( $id, cost_meta( $kind ), $cost );
			set_drawing_file( $id, $kind, store_file( $this->png(), false ) );
		}

		return $id;
	}

	protected function order( int $customer_id, ?\WC_Product $pack = null ): \WC_Order {
		$order = wc_create_order( array( 'customer_id' => $customer_id ) );
		$order->add_product( $pack ?? $this->pack() );
		$order->set_payment_method( 'lua_demo' );
		$order->calculate_totals();
		$order->save();

		return $order;
	}

	protected function paid_order( int $customer_id, ?\WC_Product $pack = null ): \WC_Order {
		$order = $this->order( $customer_id, $pack );
		$order->payment_complete();

		return wc_get_order( $order->get_id() );
	}

	protected function refund( \WC_Order $order, float $amount ): \WC_Order_Refund {
		$refund = wc_create_refund(
			array(
				'order_id' => $order->get_id(),
				'amount'   => $amount,
			)
		);
		$this->assertInstanceOf( \WC_Order_Refund::class, $refund );

		return $refund;
	}

	/** @return string[] Nội dung ghi chú của đơn. */
	protected function notes( \WC_Order $order ): array {
		return array_map( static fn( $note ): string => $note->content, wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) );
	}

	protected function assertBalance( int $expected, int $user_id ): void {
		$this->assertSame( $expected, balance( $user_id ) );
	}

	/**
	 * Mở nhiều tiến trình, mỗi tiến trình làm một việc, tất cả xuất phát cùng lúc.
	 *
	 * @param array<int, array<int, string|int>> $jobs Tham số của worker.php, trừ giờ bắt đầu.
	 * @return array<string, int> Trạng thái => số lần.
	 */
	protected function at_once( array $jobs ): array {
		$start     = microtime( true ) + 1.5;
		$processes = array();
		foreach ( $jobs as $job ) {
			$processes[] = array(
				proc_open( array_merge( array( PHP_BINARY, __DIR__ . '/worker.php', (string) $start ), array_map( 'strval', $job ) ), array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes ),
				$pipes,
			);
		}

		$results = array();
		foreach ( $processes as list( $process, $pipes ) ) {
			$results[] = trim( stream_get_contents( $pipes[1] ) . stream_get_contents( $pipes[2] ) );
			proc_close( $process );
		}
		$counts = array_count_values( $results );
		ksort( $counts );

		return $counts;
	}
}

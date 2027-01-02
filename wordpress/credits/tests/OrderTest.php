<?php
/**
 * Cộng tín dụng theo đơn hàng và lấy lại khi hoàn tiền.
 *
 * @package LuaCredits
 */

namespace LuaCredits\Tests;

use function LuaCredits\award_order;
use function LuaCredits\entry;
use function LuaCredits\record;
use function LuaCredits\refunded_share;
use const LuaCredits\CREDITS_META;

final class OrderTest extends CreditsTestCase {

	public function test_paid_order_completes_and_adds_credits(): void {
		$user  = $this->customer();
		$order = $this->paid_order( $user );

		$this->assertSame( 'completed', $order->get_status() );
		$this->assertBalance( 12, $user );
		$this->assertSame( (string) $order->get_id(), entry( 'order:' . $order->get_id() )->order_id );
	}

	public function test_completing_again_does_not_add_twice(): void {
		$user  = $this->customer();
		$order = $this->paid_order( $user );

		award_order( $order->get_id() );
		$order->update_status( 'processing' );
		$order->update_status( 'completed' );

		$this->assertBalance( 12, $user );
	}

	public function test_bank_transfer_waits_for_completion(): void {
		$user  = $this->customer();
		$order = $this->order( $user );

		$order->update_status( 'on-hold' );
		$this->assertBalance( 0, $user );

		$order->update_status( 'completed' );
		$this->assertBalance( 12, $user );
	}

	public function test_old_order_keeps_the_size_it_was_bought_at(): void {
		$user = $this->customer();
		$pack = $this->pack( 12 );
		wp_set_current_user( $user );
		wc_load_cart();
		WC()->cart->add_to_cart( $pack->get_id() );
		$order = wc_create_order( array( 'customer_id' => $user ) );
		WC()->checkout()->create_order_line_items( $order, WC()->cart );
		$order->calculate_totals();
		$order->save();

		$pack->update_meta_data( CREDITS_META, 10 );
		$pack->save();
		wc_get_order( $order->get_id() )->payment_complete();

		$this->assertBalance( 12, $user );
	}

	public function test_order_without_account_adds_nothing_and_says_so(): void {
		$order = $this->paid_order( 0 );

		$this->assertNull( entry( 'order:' . $order->get_id() ) );
		$this->assertStringContainsString( 'not linked to an account', implode( ' ', $this->notes( $order ) ) );
	}

	public function test_full_refund_takes_everything_back(): void {
		$user  = $this->customer();
		$order = $this->paid_order( $user );

		$this->refund( $order, 199000 );

		$this->assertBalance( 0, $user );
		$this->assertSame( 'refunded', wc_get_order( $order->get_id() )->get_status() );
	}

	public function test_three_partial_refunds_add_up_exactly(): void {
		$user  = $this->customer();
		$order = $this->paid_order( $user, $this->pack( 5, 99000 ) );

		foreach ( array( 33000, 33000, 33000 ) as $amount ) {
			$this->refund( $order, $amount );
		}

		$this->assertBalance( 0, $user );
	}

	public function test_half_refund_takes_half(): void {
		$user  = $this->customer( 1 );
		$order = $this->paid_order( $user, $this->pack( 12, 200000 ) );

		$this->refund( $order, 100000 );

		$this->assertBalance( 7, $user );
	}

	public function test_refund_after_spending_never_goes_below_zero(): void {
		$user  = $this->customer();
		$order = $this->paid_order( $user );
		record( $user, -10, 'adjust', "spend:$user" );

		$this->refund( $order, 199000 );

		$this->assertBalance( 0, $user );
		$this->assertStringContainsString( 'Took back 2 of 12 credits', implode( ' ', $this->notes( $order ) ) );
	}

	public function test_refund_before_completion_reduces_what_is_added(): void {
		$user  = $this->customer();
		$order = $this->order( $user, $this->pack( 12, 200000 ) );
		$order->update_status( 'on-hold' );

		$this->refund( $order, 50000 );
		$this->assertBalance( 0, $user );

		wc_get_order( $order->get_id() )->update_status( 'completed' );
		$this->assertBalance( 9, $user );
	}

	/** WooCommerce xóa bản ghi hoàn tiền nếu hàm của ta ném lỗi. Tiền thì đã trả rồi. */
	public function test_ledger_failure_keeps_the_refund_record(): void {
		global $wpdb;
		$user  = $this->customer();
		$order = $this->paid_order( $user );

		$break = static fn( string $sql ): string => str_starts_with( $sql, 'UPDATE `luatest_lua_credit_accounts`' ) ? 'UPDATE no_such_table SET a = 1' : $sql;
		add_filter( 'query', $break );
		$shown = $wpdb->suppress_errors( true );
		try {
			$refund = $this->refund( $order, 199000 );
		} finally {
			$wpdb->suppress_errors( $shown );
			remove_filter( 'query', $break );
		}

		$this->assertInstanceOf( \WC_Order_Refund::class, wc_get_order( $refund->get_id() ) );
		$this->assertBalance( 12, $user );
		$this->assertStringContainsString( 'could not be updated', implode( ' ', $this->notes( $order ) ) );
	}

	public function test_refunded_share_rounds_on_the_running_total(): void {
		$this->assertSame( 0, refunded_share( 5, 0, 99000 ) );
		$this->assertSame( 2, refunded_share( 5, 33000, 99000 ) );
		$this->assertSame( 3, refunded_share( 5, 66000, 99000 ) );
		$this->assertSame( 5, refunded_share( 5, 99000, 99000 ) );
		$this->assertSame( 0, refunded_share( 5, 0, 0 ) );
	}

	public function test_ordinary_product_gives_no_credits(): void {
		$user    = $this->customer();
		$product = new \WC_Product_Simple();
		$product->set_regular_price( '50000' );
		$product->save();

		$this->paid_order( $user, $product )->update_status( 'completed' );

		$this->assertBalance( 0, $user );
	}
}

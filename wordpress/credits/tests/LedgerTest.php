<?php
/**
 * Sổ tín dụng.
 *
 * @package LuaCredits
 */

namespace LuaCredits\Tests;

use LuaCredits\Ledger_Exception;
use function LuaCredits\account;
use function LuaCredits\balance;
use function LuaCredits\history;
use function LuaCredits\record;

final class LedgerTest extends CreditsTestCase {

	public function test_new_account_is_empty_and_keeps_its_code(): void {
		$user    = $this->customer();
		$account = account( $user );

		$this->assertSame( 0, $account['balance'] );
		$this->assertMatchesRegularExpression( '/^LA-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/', $account['code'] );
		$this->assertSame( $account, account( $user ) );
	}

	public function test_adds_then_spends(): void {
		$user = $this->customer();

		record( $user, 12, 'purchase', "a:$user" );
		$result = record( $user, -5, 'adjust', "b:$user" );

		$this->assertSame( array( 'status' => 'done', 'amount' => -5, 'balance' => 7 ), $result );
		$this->assertSame( array( '7', '12' ), array_column( history( $user ), 'balance_after' ) );
	}

	public function test_same_ref_is_written_once(): void {
		$user = $this->customer();

		record( $user, 12, 'purchase', "same:$user" );
		$this->assertSame( 'duplicate', record( $user, 12, 'purchase', "same:$user" )['status'] );
		$this->assertBalance( 12, $user );
	}

	public function test_cannot_spend_more_than_the_balance(): void {
		$user = $this->customer( 3 );

		$this->assertSame( 'short', record( $user, -4, 'adjust', "big:$user" )['status'] );
		$this->assertBalance( 3, $user );
		$this->assertCount( 1, history( $user ) );
	}

	public function test_partial_takes_what_is_left(): void {
		$user = $this->customer( 3 );

		$this->assertSame( -3, record( $user, -12, 'refund', "part:$user", array( 'partial' => true ) )['amount'] );
		$this->assertBalance( 0, $user );
	}

	public function test_failure_halfway_changes_nothing(): void {
		global $wpdb;
		$user = $this->customer( 5 );

		// Số dư đã trừ xong thì làm hỏng câu ghi sổ.
		$break = static fn( string $sql ): string => str_starts_with( $sql, 'INSERT INTO `luatest_lua_credit_entries`' ) ? 'INSERT INTO no_such_table VALUES (1)' : $sql;
		add_filter( 'query', $break );
		$shown = $wpdb->suppress_errors( true );
		try {
			record( $user, -2, 'adjust', "broken:$user" );
			$this->fail( 'Phải ném lỗi.' );
		} catch ( Ledger_Exception $error ) {
			$this->assertStringContainsString( 'no_such_table', $error->getMessage() );
		} finally {
			$wpdb->suppress_errors( $shown );
			remove_filter( 'query', $break );
		}

		$this->assertBalance( 5, $user );
	}

	public function test_twenty_requests_cannot_share_one_credit(): void {
		$user = $this->customer( 1 );

		$results = $this->at_once( array_map( static fn( int $i ): array => array( 'record', $user, -1, "race:$user:$i" ), range( 1, 20 ) ) );

		$this->assertSame( array( 'done' => 1, 'short' => 19 ), $results );
		$this->assertBalance( 0, $user );
	}

	public function test_twenty_notices_for_one_order_add_credits_once(): void {
		$user = $this->customer();

		$results = $this->at_once( array_fill( 0, 20, array( 'record', $user, 12, "order-race:$user" ) ) );

		$this->assertSame( array( 'done' => 1, 'duplicate' => 19 ), $results );
		$this->assertBalance( 12, $user );
	}

	public function test_twenty_requests_open_one_account(): void {
		$user = $this->customer();

		$results = $this->at_once( array_map( static fn( int $i ): array => array( 'record', $user, 1, "open:$user:$i" ), range( 1, 20 ) ) );

		$this->assertSame( array( 'done' => 20 ), $results );
		$this->assertSame( 20, balance( $user ) );
	}
}

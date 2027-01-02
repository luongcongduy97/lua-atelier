<?php
/**
 * Cổng giả, trang thanh toán và đăng ký.
 *
 * @package LuaCredits
 */

namespace LuaCredits\Tests;

use function LuaCredits\check_signup;
use function LuaCredits\pack_lines;
use function LuaCredits\signup_counter;
use const LuaCredits\SIGNUPS_PER_HOUR;
use const LuaCredits\TRAP_FIELD;

final class CheckoutTest extends CreditsTestCase {

	protected function setUp(): void {
		wc_load_cart();
		delete_transient( signup_counter() );
	}

	public function test_demo_gateway_is_the_only_one(): void {
		$this->assertSame( array( 'lua_demo' ), array_keys( WC()->payment_gateways()->payment_gateways() ) );
	}

	/** Chạy lại WordPress ở môi trường production: cổng giả không được có mặt. */
	public function test_demo_gateway_disappears_in_production(): void {
		$code = sprintf( 'require %s; require ABSPATH . "wp-settings.php"; echo implode( ",", array_keys( WC()->payment_gateways()->payment_gateways() ) );', var_export( __DIR__ . '/config.php', true ) );
		exec( 'LUA_TEST_ENVIRONMENT=production ' . escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $code ), $lines );

		$this->assertSame( 'bacs,cheque,cod', end( $lines ) );
	}

	public function test_approved_payment_adds_credits(): void {
		$user  = $this->customer();
		$order = $this->order( $user );

		$_POST['lua_demo_result'] = 'approve';
		$result                   = WC()->payment_gateways()->payment_gateways()['lua_demo']->process_payment( $order->get_id() );

		$this->assertSame( 'success', $result['result'] );
		$this->assertBalance( 12, $user );
	}

	public function test_declined_payment_adds_nothing_then_can_be_retried(): void {
		$user    = $this->customer();
		$order   = $this->order( $user );
		$gateway = WC()->payment_gateways()->payment_gateways()['lua_demo'];

		$_POST['lua_demo_result'] = 'decline';
		$this->assertSame( 'failure', $gateway->process_payment( $order->get_id() )['result'] );
		$this->assertSame( 'failed', wc_get_order( $order->get_id() )->get_status() );
		$this->assertBalance( 0, $user );

		$_POST['lua_demo_result'] = 'approve';
		$gateway->process_payment( $order->get_id() );
		$this->assertBalance( 12, $user );
	}

	public function test_second_pack_replaces_the_first(): void {
		$small = $this->pack( 5, 99000 );
		$large = $this->pack( 30, 449000 );

		foreach ( array( $small, $large ) as $pack ) {
			if ( apply_filters( 'woocommerce_add_to_cart_validation', true, $pack->get_id(), 1 ) ) {
				WC()->cart->add_to_cart( $pack->get_id() );
			}
		}

		$this->assertCount( 1, pack_lines() );
		$this->assertSame( $large->get_id(), current( WC()->cart->get_cart() )['product_id'] );
	}

	/** Kể cả khi trang cho mua không cần tài khoản, gọi thẳng API cũng không mua được gói. */
	public function test_guest_cannot_buy_through_the_api(): void {
		update_option( 'woocommerce_enable_guest_checkout', 'yes' );
		WC()->cart->add_to_cart( $this->pack()->get_id() );

		$this->assertTrue( WC()->checkout()->is_registration_required() );

		add_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		$request = new \WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
		$request->set_body_params(
			array(
				'billing_address' => array(
					'first_name' => 'An',
					'last_name'  => 'Trần',
					'email'      => 'an@example.com',
					'country'    => 'VN',
				),
				'payment_method'  => 'lua_demo',
			)
		);
		$response = rest_do_request( $request );

		$this->assertSame( 'woocommerce_rest_guest_checkout_disabled', $response->get_data()['code'] );
	}

	public function test_address_fields_are_hidden_for_packs_only(): void {
		$countries = WC()->countries;

		WC()->cart->add_to_cart( $this->pack()->get_id() );
		$countries->locale = null;
		$this->assertTrue( $countries->get_country_locale()['VN']['city']['hidden'] );
		$this->assertSame( array( 'billing_first_name', 'billing_last_name', 'billing_country', 'billing_email' ), $this->billing_fields() );

		$other = new \WC_Product_Simple();
		$other->set_regular_price( '50000' );
		$other->save();
		WC()->cart->add_to_cart( $other->get_id() );
		$countries->locale = null;
		$this->assertArrayNotHasKey( 'hidden', $countries->get_country_locale()['VN']['city'] ?? array() );
		$this->assertContains( 'billing_city', $this->billing_fields() );
	}

	/** @return string[] Các ô của trang thanh toán kiểu cũ, trừ ô điện thoại và công ty tùy cài đặt. */
	private function billing_fields(): array {
		return array_values( array_diff( array_keys( WC()->countries->get_address_fields( 'VN', 'billing_' ) ), array( 'billing_phone', 'billing_company' ) ) );
	}

	public function test_empty_or_waiting_cart_leads_somewhere_useful(): void {
		update_option( 'woocommerce_cart_page_id', 0 );
		$this->assertSame( \LuaCredits\packs_url(), wc_get_cart_url() );

		WC()->cart->add_to_cart( $this->pack()->get_id() );
		$this->assertSame( wc_get_checkout_url(), wc_get_cart_url() );
	}

	public function test_signup_rules(): void {
		$codes = static fn(): array => check_signup( new \WP_Error(), '', 'mat-khau-dai' )->get_error_codes();
		$this->assertSame( array(), $codes() );

		$this->assertSame( array( 'lua_credits_password' ), check_signup( new \WP_Error(), '', 'ngan' )->get_error_codes() );

		$_POST[ TRAP_FIELD ] = 'http://spam.example';
		$this->assertSame( array( 'lua_credits_trap' ), $codes() );
		$_POST = array();

		for ( $i = 0; $i < SIGNUPS_PER_HOUR; $i++ ) {
			$this->assertSame( array(), $codes() );
			wc_create_new_customer( "moi$i@example.com", "moi$i", 'mat-khau-dai' );
		}
		$this->assertSame( array( 'lua_credits_too_many' ), $codes() );
	}
}

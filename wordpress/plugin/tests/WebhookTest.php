<?php
/**
 * Test tin báo từ Shopify: chữ ký, gửi trùng, và việc làm mới cache.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Tests;

use Lua_Test_Store;
use PHPUnit\Framework\TestCase;
use WP_Error;
use WP_REST_Request;

use function LuaAtelier\Shopify\is_valid_signature;
use function LuaAtelier\Shopify\receive_webhook;
use function LuaAtelier\Shopify\remember;
use function LuaAtelier\Shopify\verify_webhook;

final class WebhookTest extends TestCase {

	private const BODY = '{"id":1,"handle":"ao-lua-co-do","title":"\u00c1o l\u1ee5a c\u1ed5 \u0111\u1ed5"}';

	protected function setUp(): void {
		Lua_Test_Store::$items = array();
	}

	private function sign( string $body, string $secret = 'bi-mat-thu' ): string {
		return base64_encode( hash_hmac( 'sha256', $body, $secret, true ) );
	}

	private function request( string $body = self::BODY, array $headers = array() ): WP_REST_Request {
		return new WP_REST_Request(
			$headers + array(
				'x_shopify_hmac_sha256' => $this->sign( $body ),
				'x_shopify_webhook_id'  => 'tin-1',
				'x_shopify_shop_domain' => 'lua-test.myshopify.com',
			),
			$body
		);
	}

	/** Lưu một giá, rồi xem lần đọc sau có phải hỏi lại Shopify không. */
	private function remember_price( string $name ): void {
		remember( array( $name ), static fn(): array => array( $name => 'giá cũ' ) );
		++Lua_Test_Store::$now;
	}

	private function is_asked_again( string $name ): bool {
		$asked = false;
		remember(
			array( $name ),
			static function () use ( &$asked ): array {
				$asked = true;

				return array();
			}
		);

		return $asked;
	}

	public function test_khop_voi_chu_ky_tinh_bang_cong_cu_khac(): void {
		// printf '%s' '{"handle":"gac-tra"}' | openssl dgst -sha256 -hmac 'secret' -binary | base64
		$this->assertTrue( is_valid_signature( '{"handle":"gac-tra"}', 'BpHDsQxW2s5HiowOBliRV5KJX6RVqZBURypLMGU8ztk=', 'secret' ) );
	}

	public function test_chu_ky_dung_thi_nhan(): void {
		$this->assertTrue( verify_webhook( $this->request() ) );
	}

	public function test_chu_ky_tinh_tren_noi_dung_goc_tung_byte(): void {
		$body = '{ "handle": "gac-tra",  "title": "Gác Trà" }' . "\n";

		$this->assertTrue( verify_webhook( $this->request( $body ) ) );
	}

	public function test_chu_ky_sai_bi_tra_401(): void {
		$wrong = array(
			'sửa một chữ trong nội dung' => new WP_REST_Request( array( 'x_shopify_hmac_sha256' => $this->sign( self::BODY ) ), str_replace( '"id":1', '"id":2', self::BODY ) ),
			'ký bằng secret khác'        => $this->request( self::BODY, array( 'x_shopify_hmac_sha256' => $this->sign( self::BODY, 'secret-khac' ) ) ),
			'không có chữ ký'            => new WP_REST_Request( array(), self::BODY ),
			'chữ ký dạng hex'            => $this->request( self::BODY, array( 'x_shopify_hmac_sha256' => hash_hmac( 'sha256', self::BODY, 'bi-mat-thu' ) ) ),
		);

		foreach ( $wrong as $case => $request ) {
			$result = verify_webhook( $request );
			$this->assertInstanceOf( WP_Error::class, $result, $case );
			$this->assertSame( 401, $result->data['status'], $case );
		}
	}

	public function test_thieu_secret_thi_khong_bao_gio_dung(): void {
		$this->assertFalse( is_valid_signature( self::BODY, $this->sign( self::BODY, '' ), '' ) );
	}

	public function test_chi_mon_duoc_bao_moi_bi_hoi_lai(): void {
		$this->remember_price( 'product:ao-lua-co-do' );
		$this->remember_price( 'product:gac-tra' );

		$this->assertSame( 'ok', receive_webhook( $this->request() )->data['status'] );
		++Lua_Test_Store::$now;

		$this->assertTrue( $this->is_asked_again( 'product:ao-lua-co-do' ) );
		$this->assertFalse( $this->is_asked_again( 'product:gac-tra' ) );
	}

	public function test_gui_trung_thi_bo_qua(): void {
		receive_webhook( $this->request() );
		$this->assertSame( 'duplicate', receive_webhook( $this->request() )->data['status'] );
		$this->assertSame( 'ok', receive_webhook( $this->request( self::BODY, array( 'x_shopify_webhook_id' => 'tin-2' ) ) )->data['status'] );
	}

	public function test_tin_xoa_khong_co_handle_thi_lam_moi_tat_ca(): void {
		$this->remember_price( 'product:gac-tra' );
		receive_webhook( $this->request( '{"id":1}' ) );
		++Lua_Test_Store::$now;

		$this->assertTrue( $this->is_asked_again( 'product:gac-tra' ) );
	}

	public function test_tin_cua_cua_hang_khac_thi_bo_qua(): void {
		$this->remember_price( 'product:ao-lua-co-do' );
		$request = $this->request( self::BODY, array( 'x_shopify_shop_domain' => 'cua-hang-khac.myshopify.com' ) );

		$this->assertSame( 'ignored', receive_webhook( $request )->data['status'] );
		$this->assertFalse( $this->is_asked_again( 'product:ao-lua-co-do' ) );
	}
}

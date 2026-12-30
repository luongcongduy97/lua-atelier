<?php
/**
 * Test giỏ hàng: nguồn giả, và quy tắc chỉ nhận yêu cầu từ chính trang này.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Tests;

use LuaAtelier\Shopify\Cart_Exception;
use LuaAtelier\Shopify\Mock_Source;
use Lua_Test_Store;
use PHPUnit\Framework\TestCase;
use WP_REST_Request;

use function LuaAtelier\Shopify\is_same_origin;

final class CartTest extends TestCase {

	private const SHIRT = 'mock:AO-LUA-CO-DO-M-KEM';
	private const SERUM = 'mock:TINH-CHAT-RAU-MA-B5';

	private Mock_Source $source;

	protected function setUp(): void {
		Lua_Test_Store::$items = array();
		$this->source          = new Mock_Source();
	}

	private function line( string $id, int $quantity = 1 ): array {
		return array(
			'variant_id' => $id,
			'quantity'   => $quantity,
		);
	}

	public function test_them_nhieu_mon_va_tinh_tien(): void {
		$cart = $this->source->add_lines( null, array( $this->line( self::SHIRT ), $this->line( self::SERUM, 2 ) ) );

		$this->assertSame( 3, $cart['count'] );
		$this->assertSame( "3.830.000\u{00A0}₫", $cart['subtotal'] );
		$this->assertSame( 'M / Kem', $cart['lines'][0]['variant'] );
	}

	public function test_them_lai_mon_cu_thi_cong_don(): void {
		$cart = $this->source->add_lines( null, array( $this->line( self::SHIRT ) ) );
		$cart = $this->source->add_lines( $cart['id'], array( $this->line( self::SHIRT ) ) );

		$this->assertCount( 1, $cart['lines'] );
		$this->assertSame( 2, $cart['lines'][0]['quantity'] );
	}

	public function test_vuot_ton_kho_thi_giam_va_bao(): void {
		$cart = $this->source->add_lines( null, array( $this->line( self::SHIRT, 50 ) ) );

		$this->assertSame( 8, $cart['count'] );
		$this->assertSame( array( 'Áo lụa cổ đổ chỉ còn 8 món.' ), $cart['notices'] );
	}

	public function test_mon_het_hang_bi_tu_choi(): void {
		$this->expectException( Cart_Exception::class );
		$this->expectExceptionMessage( 'Áo lụa cổ đổ đã hết hàng.' );
		$this->source->add_lines( null, array( $this->line( 'mock:AO-LUA-CO-DO-XL-NAU-GO' ) ) );
	}

	public function test_mua_tron_bo_co_mon_het_hang_thi_cac_mon_khac_van_vao_gio(): void {
		$cart = $this->source->add_lines( null, array( $this->line( self::SHIRT ), $this->line( 'mock:SANDAL-QUAI-MANH-40' ), $this->line( self::SERUM ) ) );

		$this->assertSame( 2, $cart['count'] );
		$this->assertSame( array( 'Sandal quai mảnh đã hết hàng.' ), $cart['notices'] );
	}

	public function test_so_luong_khong_thi_bo_dong(): void {
		$cart = $this->source->add_lines( null, array( $this->line( self::SHIRT ) ) );
		$cart = $this->source->update_line( $cart['id'], self::SHIRT, 0 );

		$this->assertSame( array(), $cart['lines'] );
		$this->assertSame( 0, $cart['count'] );
	}

	public function test_gio_trong_khong_thanh_toan_duoc(): void {
		$cart = $this->source->add_lines( null, array( $this->line( self::SHIRT ) ) );
		$this->assertSame( 'http://localhost:8888/thanh-toan-demo/', $this->source->checkout_url( $cart['id'] ) );

		$this->source->update_line( $cart['id'], self::SHIRT, 0 );
		$this->expectException( Cart_Exception::class );
		$this->source->checkout_url( $cart['id'] );
	}

	public function test_gio_het_han_sau_muoi_ngay(): void {
		$cart                 = $this->source->add_lines( null, array( $this->line( self::SHIRT ) ) );
		Lua_Test_Store::$now += 10 * 86400 + 1;

		$this->assertNull( $this->source->get_cart( $cart['id'] ) );
	}

	public function test_ma_gio_khong_nam_tran_trong_kho(): void {
		$cart = $this->source->add_lines( null, array( $this->line( self::SHIRT ) ) );

		$this->assertTrue( $this->source->is_cart_id( $cart['id'] ) );
		$this->assertStringNotContainsString( $cart['id'], implode( ' ', array_keys( Lua_Test_Store::$items ) ) );
		$this->assertFalse( $this->source->is_cart_id( 'mock-../../abc' ) );
	}

	public function test_chi_nhan_yeu_cau_tu_chinh_trang_nay(): void {
		$from = static fn( string $origin ): bool => is_same_origin( new WP_REST_Request( array( 'origin' => $origin ) ), true );

		$this->assertTrue( $from( 'http://localhost:8888' ) );
		$this->assertFalse( $from( 'https://localhost:8888' ), 'khác giao thức' );
		$this->assertFalse( $from( 'http://localhost:9999' ), 'khác cổng' );
		$this->assertFalse( $from( 'http://localhost:8888.ke-xau.vn' ), 'tên miền giống' );
		$this->assertFalse( $from( 'null' ) );
		$this->assertFalse( is_same_origin( new WP_REST_Request(), true ), 'sửa giỏ mà thiếu Origin' );
		$this->assertTrue( is_same_origin( new WP_REST_Request(), false ), 'đọc giỏ thì trình duyệt không gửi Origin' );
	}
}

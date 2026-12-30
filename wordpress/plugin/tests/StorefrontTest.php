<?php
/**
 * Test cách đọc câu trả lời của Storefront API. Không gọi mạng.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Tests;

use LuaAtelier\Shopify\Cart_Exception;
use LuaAtelier\Shopify\Storefront_Client;
use LuaAtelier\Shopify\Storefront_Source;
use PHPUnit\Framework\TestCase;

use function LuaAtelier\Shopify\clean_domain;
use function LuaAtelier\Shopify\format_money;

final class StorefrontTest extends TestCase {

	private const CART_ID = 'gid://shopify/Cart/abc?key=bi-mat';

	private function source( array $data ): Storefront_Source {
		$client = $this->createStub( Storefront_Client::class );
		$client->method( 'query' )->willReturn( $data );

		return new Storefront_Source( $client );
	}

	private function cart( array $lines ): array {
		return array(
			'id'            => self::CART_ID,
			'totalQuantity' => array_sum( array_column( $lines, 'quantity' ) ),
			'cost'          => array( 'subtotalAmount' => $this->money( '4900000.0' ) ),
			'lines'         => array( 'nodes' => $lines ),
		);
	}

	private function money( string $amount ): array {
		return array(
			'amount'       => $amount,
			'currencyCode' => 'VND',
		);
	}

	private function line( int $id, int $quantity, string $variant = 'M / Kem' ): array {
		return array(
			'id'          => "gid://shopify/CartLine/$id?cart=abc",
			'quantity'    => $quantity,
			'cost'        => array( 'totalAmount' => $this->money( '4900000.0' ) ),
			'merchandise' => array(
				'id'      => "gid://shopify/ProductVariant/$id",
				'title'   => $variant,
				'price'   => $this->money( '2450000.0' ),
				'image'   => null,
				'product' => array(
					'handle'         => 'ao-lua-co-do',
					'title'          => 'Áo lụa cổ đổ',
					'onlineStoreUrl' => null,
				),
			),
		);
	}

	public function test_gop_nhieu_san_pham_vao_mot_truy_van(): void {
		$query = Storefront_Source::products_query( 2 );

		$this->assertStringContainsString( '$h0: String!, $h1: String!', $query );
		$this->assertStringContainsString( 'p1: product(handle: $h1)', $query );
		$this->assertSame( 1, substr_count( $query, 'query Products' ) );
	}

	public function test_gio_hang_va_link_mang_gio_sang_cua_hang(): void {
		$cart = $this->source( array( 'cart' => $this->cart( array( $this->line( 11, 2 ), $this->line( 12, 1, 'Default Title' ) ) ) ) )->get_cart( self::CART_ID );

		$this->assertSame( 3, $cart['count'] );
		$this->assertSame( "4.900.000\u{00A0}₫", $cart['subtotal'] );
		$this->assertSame( '', $cart['lines'][1]['variant'], '"Default Title" không phải thứ để khách đọc.' );
		$this->assertSame( 'https://lua-test.myshopify.com/cart/11:2,12:1?storefront=true', $cart['shop_url'] );
	}

	public function test_canh_bao_cua_shopify_thanh_cau_bao_cho_khach(): void {
		$cart = $this->source(
			array(
				'result' => array(
					'cart'       => $this->cart( array( $this->line( 11, 2 ) ) ),
					'userErrors' => array(),
					'warnings'   => array(
						array(
							'code'    => 'MERCHANDISE_NOT_ENOUGH_STOCK',
							'message' => 'Chỉ còn 2 món.',
						),
					),
				),
			)
		)->update_line( self::CART_ID, 'dòng', 5 );

		$this->assertSame( array( 'Chỉ còn 2 món.' ), $cart['notices'] );
	}

	public function test_loi_cua_shopify_duoc_escape(): void {
		$source = $this->source(
			array(
				'result' => array(
					'cart'       => null,
					'userErrors' => array(
						array(
							'code'    => 'INVALID',
							'message' => '<b>Không hợp lệ</b>',
						),
					),
					'warnings'   => array(),
				),
			)
		);

		$this->expectException( Cart_Exception::class );
		$this->expectExceptionMessage( '&lt;b&gt;Không hợp lệ&lt;/b&gt;' );
		$source->add_lines( null, array() );
	}

	public function test_gio_het_han_tra_ve_null(): void {
		$this->assertNull( $this->source( array( 'cart' => null ) )->get_cart( self::CART_ID ) );
	}

	public function test_chi_nhan_ma_gio_cua_shopify(): void {
		$source = $this->source( array() );

		$this->assertTrue( $source->is_cart_id( self::CART_ID ) );
		$this->assertFalse( $source->is_cart_id( 'mock-0123' ) );
		$this->assertFalse( $source->is_cart_id( 'gid://shopify/Order/1' ) );
		$this->assertFalse( $source->is_cart_id( 'gid://shopify/Cart/a"b' ) );
	}

	public function test_token_chi_duoc_gui_toi_myshopify(): void {
		$this->assertSame( 'lua-atelier-dev.myshopify.com', clean_domain( ' Lua-Atelier-Dev.myshopify.com ' ) );
		foreach ( array( '', 'https://a.myshopify.com', 'a.myshopify.com.ke-xau.vn', 'ke-xau.vn/a.myshopify.com', "a.myshopify.com\n", 'a.b.myshopify.com', 'admin.shopify.com' ) as $domain ) {
			$expected = "a.myshopify.com\n" === $domain ? 'a.myshopify.com' : '';
			$this->assertSame( $expected, clean_domain( $domain ), $domain );
		}
	}

	public function test_dinh_dang_tien(): void {
		$this->assertSame( "2.450.000\u{00A0}₫", format_money( '2450000.0' ) );
		$this->assertSame( "0\u{00A0}₫", format_money( 0 ) );
		$this->assertSame( "12,50\u{00A0}USD", format_money( '12.5', 'USD' ) );
	}
}

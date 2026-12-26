<?php
/**
 * Test bảng chữ cái và thứ tự sắp xếp tiếng Việt. Không cần nạp WordPress.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Tests;

use PHPUnit\Framework\TestCase;

use function LuaAtelier\letter_code;
use function LuaAtelier\sort_key;
use function LuaAtelier\strip_tones;

require_once dirname( __DIR__ ) . '/includes/vietnamese.php';

final class VietnameseTest extends TestCase {

	public function test_bo_dau_thanh_nhung_giu_chu_cai(): void {
		$this->assertSame( 'bô kêt', strip_tones( 'Bồ kết' ) );
		$this->assertSame( 'đât set trăng', strip_tones( 'Đất sét trắng' ) );
	}

	public function test_d_va_đ_la_hai_chu_khac_nhau(): void {
		$this->assertNotSame( letter_code( 'D' ), letter_code( 'Đ' ) );
		$this->assertSame( letter_code( 'đ' ), letter_code( 'Đ' ) );
	}

	public function test_dau_thanh_khong_doi_chu_cai(): void {
		$this->assertSame( letter_code( 'a' ), letter_code( 'Ạ' ) );
		$this->assertSame( letter_code( 'ơ' ), letter_code( 'Ỡ' ) );
	}

	public function test_ky_tu_la_khong_co_ma(): void {
		foreach ( array( '', ' ', '1', '%', 'ab', "'" ) as $value ) {
			$this->assertSame( '', letter_code( $value ) );
		}
	}

	public function test_xep_theo_bang_chu_cai_tieng_viet(): void {
		$names    = array( 'Vitamin C', 'Đất sét trắng', 'Dầu dừa', 'Bồ kết', 'Bơ hạt mỡ', 'Ceramide', 'Bí đao', 'Allantoin' );
		$expected = array( 'Allantoin', 'Bí đao', 'Bồ kết', 'Bơ hạt mỡ', 'Ceramide', 'Dầu dừa', 'Đất sét trắng', 'Vitamin C' );

		usort( $names, static fn( string $a, string $b ): int => strcmp( sort_key( $a ), sort_key( $b ) ) );

		$this->assertSame( $expected, $names );
	}

	public function test_ten_ngan_dung_truoc_ten_dai(): void {
		$this->assertLessThan( 0, strcmp( sort_key( 'Lá' ), sort_key( 'Lá sen' ) ) );
	}
}

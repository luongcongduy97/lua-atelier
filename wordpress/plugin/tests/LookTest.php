<?php
/**
 * Test chỗ đặt nhãn của Shop the look, chạy trên chính các bộ ảnh mẫu.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function LuaAtelier\distance_to_line;
use function LuaAtelier\place_label;

use const LuaAtelier\LABEL_HEIGHT;
use const LuaAtelier\LABEL_MARGIN;
use const LuaAtelier\LABEL_WIDTH;

final class LookTest extends TestCase {

	public static function looks(): array {
		$looks = json_decode( file_get_contents( dirname( __DIR__ ) . '/seed/looks.json' ), true );

		return array_combine( array_column( $looks, 'slug' ), array_map( static fn( array $look ): array => array( $look['hotspots'] ), $looks ) );
	}

	/** Khung nhãn theo phần trăm: trái, trên, phải, dưới. */
	private function box( array $place ): array {
		$left = 'left' === $place['side'] ? LABEL_MARGIN : 100 - LABEL_MARGIN - LABEL_WIDTH;
		$top  = 'top' === $place['edge'] ? $place['offset'] : 100 - $place['offset'] - LABEL_HEIGHT;

		return array( $left, $top, $left + LABEL_WIDTH, $top + LABEL_HEIGHT );
	}

	#[DataProvider( 'looks' )]
	public function test_nhan_nam_gon_trong_anh_va_khong_che_diem_nao( array $hotspots ): void {
		foreach ( $hotspots as $spot ) {
			list( $left, $top, $right, $bottom ) = $this->box( place_label( $spot, $hotspots ) );

			$this->assertGreaterThanOrEqual( 0, $top, $spot['label'] );
			$this->assertLessThanOrEqual( 100, $bottom, $spot['label'] );
			foreach ( $hotspots as $other ) {
				$inside = $other['x'] > $left && $other['x'] < $right && $other['y'] > $top && $other['y'] < $bottom;
				$this->assertFalse( $inside, "Nhãn {$spot['label']} che điểm {$other['label']}" );
			}
		}
	}

	#[DataProvider( 'looks' )]
	public function test_soi_chi_noi_dung_diem_voi_canh_nhan( array $hotspots ): void {
		foreach ( $hotspots as $spot ) {
			$place                       = place_label( $spot, $hotspots );
			list( $left, $top, $right, ) = $this->box( $place );
			preg_match_all( '/-?[\d.]+/', $place['path'], $numbers );
			$numbers = array_map( 'floatval', $numbers[0] );

			// Khung SVG cao 125 với ảnh 4:5, nên toạ độ dọc nhân thêm 1,25.
			$this->assertEqualsWithDelta( array( $spot['x'], $spot['y'] * 1.25 ), array_slice( $numbers, 0, 2 ), 0.06 );
			list( $end_x, $end_y ) = array_slice( $numbers, -2 );
			$this->assertGreaterThan( $left, $end_x );
			$this->assertLessThan( $right, $end_x );
			$this->assertEqualsWithDelta( ( 'top' === $place['edge'] ? $top : $top + LABEL_HEIGHT ) * 1.25, $end_y, 0.06 );
		}
	}

	public function test_khoang_cach_toi_doan_thang(): void {
		$point = static fn( float $x, float $y ): array => array( 'x' => $x, 'y' => $y ); // phpcs:ignore

		$this->assertSame( 5.0, distance_to_line( $point( 5, 5 ), $point( 0, 0 ), $point( 10, 0 ) ), 'ở giữa đoạn' );
		$this->assertSame( 5.0, distance_to_line( $point( 13, 4 ), $point( 0, 0 ), $point( 10, 0 ) ), 'quá đầu đoạn' );
		$this->assertSame( 5.0, distance_to_line( $point( 3, 4 ), $point( 0, 0 ), $point( 0, 0 ) ), 'đoạn dài bằng 0' );
	}

	public function test_diem_o_goc_anh_van_co_cho_dat_nhan(): void {
		foreach ( array( 0, 100 ) as $x ) {
			foreach ( array( 0, 100 ) as $y ) {
				$spot = array(
					'x' => $x,
					'y' => $y,
				);
				$this->assertNotEmpty( place_label( $spot, array( $spot ) ) );
			}
		}
	}
}

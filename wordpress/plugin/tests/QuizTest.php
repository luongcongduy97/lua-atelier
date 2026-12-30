<?php
/**
 * Test trắc nghiệm da: chấm điểm và chu trình.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Tests;

use LuaAtelier\Shopify\Mock_Source;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function LuaAtelier\clean_answers;
use function LuaAtelier\quiz_questions;
use function LuaAtelier\quiz_results;
use function LuaAtelier\routine_for;
use function LuaAtelier\score_quiz;

final class QuizTest extends TestCase {

	private function answers( string $wash, string $noon, string $cold, string $product, string $weather ): array {
		return array(
			'rua-mat'   => $wash,
			'giua-trua' => $noon,
			'may-lanh'  => $cold,
			'doi-kem'   => $product,
			'troi-doi'  => $weather,
		);
	}

	public function test_bon_loai_da(): void {
		$this->assertSame( 'dau', score_quiz( $this->answers( 'bong', 'khap', 'bong', 'khong', 'khong' ) ) );
		$this->assertSame( 'kho', score_quiz( $this->answers( 'cang', 'khong', 'kho', 'khong', 'khong' ) ) );
		$this->assertSame( 'hon-hop', score_quiz( $this->answers( 'chu-t', 'chu-t', 'ma', 'khong', 'khong' ) ) );
		$this->assertSame( 'nhay-cam', score_quiz( $this->answers( 'bong', 'khap', 'bong', 'hay', 'hay' ) ), 'Da dầu nhưng dễ kích ứng thì ưu tiên dịu.' );
	}

	public function test_hoi_nhay_cam_thi_chua_tinh_la_da_nhay_cam(): void {
		$this->assertSame( 'kho', score_quiz( $this->answers( 'cang', 'khong', 'kho', 'thinh', 'thinh' ) ) );
		$this->assertSame( 'kho', score_quiz( $this->answers( 'cang', 'khong', 'kho', 'hay', 'khong' ) ) );
		$this->assertSame( 'nhay-cam', score_quiz( $this->answers( 'cang', 'khong', 'kho', 'hay', 'thinh' ) ) );
	}

	public function test_hoa_diem_la_da_hon_hop(): void {
		$this->assertSame( 'hon-hop', score_quiz( $this->answers( 'em', 'khong', 'bong', 'khong', 'khong' ) ) );
	}

	public function test_moi_to_hop_deu_ra_mot_ket_qua_co_that(): void {
		$combinations = array( array() );
		foreach ( quiz_questions() as $id => $question ) {
			$next = array();
			foreach ( $combinations as $answers ) {
				foreach ( array_keys( $question['answers'] ) as $answer ) {
					$next[] = $answers + array( $id => $answer );
				}
			}
			$combinations = $next;
		}

		$seen = array();
		foreach ( $combinations as $answers ) {
			$seen[ score_quiz( $answers ) ] = true;
		}
		$this->assertCount( 324, $combinations );
		$this->assertEqualsCanonicalizing( array_keys( quiz_results() ), array_keys( $seen ) );
	}

	public function test_thieu_cau_hoac_cau_la_thi_chua_cham(): void {
		$answers = $this->answers( 'bong', 'khap', 'bong', 'khong', 'khong' );
		$this->assertSame( $answers, clean_answers( $answers + array( 'la' => 'x' ) ) );

		unset( $answers['troi-doi'] );
		$this->assertNull( score_quiz( $answers ) );
		$this->assertNull( score_quiz( clean_answers( array( 'troi-doi' => '<script>' ) + $answers ) ) );
		$this->assertSame( array(), clean_answers( 'không phải mảng' ) );
		$this->assertSame( array(), clean_answers( array( 'rua-mat' => array( 'bong' ) ) ) );
	}

	/** Bảng chu trình trong docs/ARCHITECTURE.md. */
	public static function routines(): array {
		return array(
			'dầu'      => array( 'dau', 'gel-rua-mat-tra-xanh', 'tinh-chat-niacinamide-la-sen', 'gel-duong-bi-dao' ),
			'hỗn hợp'  => array( 'hon-hop', 'sua-rua-mat-gao-nep', 'tinh-chat-niacinamide-la-sen', 'gel-duong-bi-dao' ),
			'khô'      => array( 'kho', 'sua-rua-mat-gao-nep', 'tinh-chat-rau-ma-b5', 'kem-duong-ceramide-to-tam' ),
			'nhạy cảm' => array( 'nhay-cam', 'sua-rua-mat-gao-nep', 'tinh-chat-rau-ma-b5', 'gel-duong-bi-dao' ),
		);
	}

	#[DataProvider( 'routines' )]
	public function test_chu_trinh_dung_nhu_tai_lieu( string $skin_type, string ...$expected ): void {
		$catalog    = ( new Mock_Source() )->catalog();
		$expected[] = 'kem-chong-nang-nang-tong';

		$this->assertSame( $expected, array_column( routine_for( $skin_type, $catalog ), 'handle' ) );
		// Thứ tự danh mục của Shopify khác của file JSON, nên kết quả không được phụ thuộc thứ tự.
		$this->assertSame( $expected, array_column( routine_for( $skin_type, array_reverse( $catalog ) ), 'handle' ) );
	}

	public function test_buoc_khong_co_san_pham_thi_bo_qua(): void {
		$this->assertSame( array(), routine_for( 'kho', array() ) );
	}
}

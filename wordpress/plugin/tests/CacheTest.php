<?php
/**
 * Test cache sản phẩm: khi nào hỏi Shopify, khi nào dùng bản cũ.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Tests;

use LuaAtelier\Shopify\Shopify_Exception;
use Lua_Test_Store;
use PHPUnit\Framework\TestCase;

use function LuaAtelier\Shopify\remember;

final class CacheTest extends TestCase {

	/**
	 * Danh sách tên ở mỗi lần hỏi.
	 *
	 * @var array<int, string[]>
	 */
	private array $calls = array();

	protected function setUp(): void {
		Lua_Test_Store::$items = array();
		$this->calls           = array();
	}

	private function read( array $names, array $answer ): array {
		return remember(
			$names,
			function ( array $names ) use ( $answer ): array {
				$this->calls[] = $names;

				return $answer;
			}
		);
	}

	private function read_while_down( array $names ): array {
		return remember(
			$names,
			function ( array $names ): array {
				$this->calls[] = $names;
				throw new Shopify_Exception( 'tắt' );
			}
		);
	}

	public function test_trong_muoi_phut_khong_hoi_lai(): void {
		$this->read( array( 'a' ), array( 'a' => 'giá cũ' ) );
		Lua_Test_Store::$now += 599;

		$this->assertSame( array( 'a' => 'giá cũ' ), $this->read( array( 'a' ), array( 'a' => 'giá mới' ) ) );
		$this->assertCount( 1, $this->calls );
	}

	public function test_qua_muoi_phut_thi_lay_gia_moi(): void {
		$this->read( array( 'a' ), array( 'a' => 'giá cũ' ) );
		Lua_Test_Store::$now += 601;

		$this->assertSame( array( 'a' => 'giá mới' ), $this->read( array( 'a' ), array( 'a' => 'giá mới' ) ) );
	}

	public function test_chi_hoi_nhung_mon_con_thieu_va_gop_mot_lan(): void {
		$this->read( array( 'a' ), array( 'a' => 1 ) );
		$this->read( array( 'a', 'b', 'c' ), array( 'b' => 2, 'c' => 3 ) );

		$this->assertSame( array( array( 'a' ), array( 'b', 'c' ) ), $this->calls );
	}

	public function test_shopify_loi_thi_dung_ban_cu(): void {
		$this->read( array( 'a' ), array( 'a' => 'giá cũ' ) );
		Lua_Test_Store::$now += 3600;

		$this->assertSame( array( 'a' => 'giá cũ' ), $this->read_while_down( array( 'a' ) ) );
	}

	public function test_ban_cu_qua_mot_ngay_thi_bo(): void {
		$this->read( array( 'a' ), array( 'a' => 'giá cũ' ) );
		Lua_Test_Store::$now += 86401;

		$this->assertSame( array(), $this->read_while_down( array( 'a' ) ) );
	}

	public function test_sau_khi_loi_thi_nghi_ba_muoi_giay(): void {
		$this->read_while_down( array( 'a' ) );
		$this->read( array( 'a' ), array( 'a' => 1 ) );
		$this->assertCount( 1, $this->calls );

		Lua_Test_Store::$now += 31;
		$this->assertSame( array( 'a' => 1 ), $this->read( array( 'a' ), array( 'a' => 1 ) ) );
	}

	public function test_mon_khong_ton_tai_khac_voi_chua_biet(): void {
		$this->assertSame( array( 'a' => null ), $this->read( array( 'a' ), array() ) );
		$this->assertSame( array( 'a' => null ), $this->read( array( 'a' ), array() ) );
		$this->assertCount( 1, $this->calls, 'Món không tồn tại cũng phải được nhớ.' );
	}
}

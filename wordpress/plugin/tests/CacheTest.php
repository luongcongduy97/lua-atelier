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

use function LuaAtelier\Shopify\expire;
use function LuaAtelier\Shopify\flush_products;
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

	public function test_co_tin_bao_thi_hoi_lai_ngay_nhung_van_giu_ban_cu(): void {
		$this->read( array( 'a', 'b' ), array( 'a' => 'giá cũ', 'b' => 'b' ) );
		Lua_Test_Store::$now += 60;
		expire( array( 'a', 'chưa từng lưu' ) );

		$this->assertSame( array( 'a' => 'giá cũ' ), $this->read_while_down( array( 'a' ) ), 'Shopify lỗi đúng lúc đó thì vẫn còn bản cũ.' );
		Lua_Test_Store::$now += 31;
		$this->calls          = array();
		$this->read( array( 'a', 'b' ), array( 'a' => 'giá mới' ) );
		$this->assertSame( array( array( 'a' ) ), $this->calls, 'Món khác không bị hỏi lại.' );
	}

	public function test_api_con_tra_gia_cu_ngay_sau_tin_bao_thi_hoi_lai_mot_lan_nua(): void {
		$this->read( array( 'a' ), array( 'a' => 'giá cũ' ) );
		Lua_Test_Store::$now += 60;
		expire( array( 'a' ) );

		Lua_Test_Store::$now += 2;
		$this->read( array( 'a' ), array( 'a' => 'giá cũ' ) );
		Lua_Test_Store::$now += 5;
		$this->read( array( 'a' ), array( 'a' => 'giá mới' ) );
		$this->assertCount( 2, $this->calls, 'Trong 20 giây đầu không hỏi dồn dập.' );

		Lua_Test_Store::$now += 15;
		$this->assertSame( array( 'a' => 'giá mới' ), $this->read( array( 'a' ), array( 'a' => 'giá mới' ) ) );
		Lua_Test_Store::$now += 500;
		$this->read( array( 'a' ), array() );
		$this->assertCount( 3, $this->calls, 'Sau đó trở lại nhịp 10 phút.' );
	}

	public function test_lam_moi_tat_ca(): void {
		$this->read( array( 'a', 'b' ), array( 'a' => 1, 'b' => 2 ) );
		Lua_Test_Store::$now += 60;
		flush_products();
		Lua_Test_Store::$now += 1;

		$this->assertSame( array( 'a' => 3, 'b' => 4 ), $this->read( array( 'a', 'b' ), array( 'a' => 3, 'b' => 4 ) ) );
	}
}

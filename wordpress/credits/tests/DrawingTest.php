<?php
/**
 * Mở khóa, quyền tải và kho file riêng.
 *
 * @package LuaCredits
 */

namespace LuaCredits\Tests;

use LuaCredits\Ledger_Exception;
use function LuaCredits\cost_meta;
use function LuaCredits\drawing_file;
use function LuaCredits\file_access;
use function LuaCredits\file_meta;
use function LuaCredits\has_unlocked;
use function LuaCredits\history;
use function LuaCredits\log_download;
use function LuaCredits\reason_text;
use function LuaCredits\recent_downloads;
use function LuaCredits\set_drawing_file;
use function LuaCredits\store_file;
use function LuaCredits\stored_path;
use function LuaCredits\unlock;
use function LuaCredits\unlock_count;
use function LuaCredits\unlocked_files;

final class DrawingTest extends CreditsTestCase {

	public function test_unlock_charges_once(): void {
		$user    = $this->customer( 5 );
		$drawing = $this->drawing();

		$this->assertSame( 'done', unlock( $user, $drawing, 'full', 2, 'Áo lụa' )['status'] );
		$this->assertSame( 'duplicate', unlock( $user, $drawing, 'full', 2, 'Áo lụa' )['status'] );

		$this->assertBalance( 3, $user );
		$this->assertTrue( has_unlocked( $user, $drawing, 'full' ) );
		$this->assertFalse( has_unlocked( $user, $drawing, 'basic' ) );
		$this->assertCount( 1, unlocked_files( $user ) );
		$this->assertStringContainsString( 'Áo lụa', reason_text( history( $user )[0] ) );
	}

	public function test_unlock_without_enough_credits_changes_nothing(): void {
		$user    = $this->customer( 1 );
		$drawing = $this->drawing();

		$this->assertSame( 'short', unlock( $user, $drawing, 'full', 2, 'Áo' )['status'] );
		$this->assertBalance( 1, $user );
		$this->assertFalse( has_unlocked( $user, $drawing, 'full' ) );
	}

	/** Trừ tín dụng xong mà không ghi được việc mở khóa thì phải trả lại tín dụng. */
	public function test_failed_unlock_gives_the_credits_back(): void {
		global $wpdb;
		$user    = $this->customer( 5 );
		$drawing = $this->drawing();

		$break = static fn( string $sql ): string => str_starts_with( $sql, 'INSERT INTO `luatest_lua_credit_unlocks`' ) ? 'INSERT INTO no_such_table VALUES (1)' : $sql;
		add_filter( 'query', $break );
		$shown = $wpdb->suppress_errors( true );
		try {
			unlock( $user, $drawing, 'full', 2, 'Áo' );
			$this->fail( 'Phải ném lỗi.' );
		} catch ( Ledger_Exception $error ) {
			$this->assertStringContainsString( 'no_such_table', $error->getMessage() );
		} finally {
			$wpdb->suppress_errors( $shown );
			remove_filter( 'query', $break );
		}

		$this->assertBalance( 5, $user );
		$this->assertSame( 'done', unlock( $user, $drawing, 'full', 2, 'Áo' )['status'], 'Lần thử lại phải được.' );
	}

	public function test_free_file_cannot_be_charged(): void {
		$this->expectException( Ledger_Exception::class );
		unlock( $this->customer( 5 ), $this->drawing(), 'basic', 0, 'Áo' );
	}

	public function test_twenty_clicks_on_one_drawing_charge_once(): void {
		$user    = $this->customer( 10 );
		$drawing = $this->drawing();

		$results = $this->at_once( array_fill( 0, 20, array( 'unlock', $user, $drawing, 2 ) ) );

		$this->assertSame( array( 'done' => 1, 'duplicate' => 19 ), $results );
		$this->assertBalance( 8, $user );
		$this->assertSame( 1, unlock_count( $drawing ) );
	}

	public function test_twenty_drawings_at_once_cannot_overspend(): void {
		$user = $this->customer( 2 );

		$results = $this->at_once( array_map( static fn( int $i ): array => array( 'unlock', $user, 900000 + $i, 2 ), range( 1, 20 ) ) );

		$this->assertSame( array( 'done' => 1, 'short' => 19 ), $results );
		$this->assertBalance( 0, $user );
		$this->assertCount( 1, unlocked_files( $user ) );
	}

	public function test_access_follows_the_customer(): void {
		$user    = $this->customer( 1 );
		$drawing = $this->drawing( 2 );

		$this->assertSame( 'sign-in', file_access( 0, $drawing, 'basic' ) );
		$this->assertSame( 'ready', file_access( $user, $drawing, 'basic' ) );
		$this->assertSame( 'short', file_access( $user, $drawing, 'full' ) );

		\LuaCredits\record( $user, 1, 'adjust', "more:$user" );
		$this->assertSame( 'unlock', file_access( $user, $drawing, 'full' ) );

		unlock( $user, $drawing, 'full', 2, 'Áo' );
		$this->assertSame( 'ready', file_access( $user, $drawing, 'full' ) );
		$this->assertSame( 'missing', file_access( $user, $drawing, 'other' ) );
	}

	/** Yêu cầu của khách: sau này muốn bản miễn phí cũng tốn tín dụng thì chỉ đổi một ô. */
	public function test_one_field_turns_the_free_file_into_a_paid_one(): void {
		$user    = $this->customer( 5 );
		$drawing = $this->drawing();
		$this->assertSame( 'ready', file_access( $user, $drawing, 'basic' ) );

		update_post_meta( $drawing, cost_meta( 'basic' ), 1 );

		$this->assertSame( 'unlock', file_access( $user, $drawing, 'basic' ) );
	}

	public function test_unpublished_drawing_is_only_for_those_who_paid(): void {
		$paid    = $this->customer( 2 );
		$other   = $this->customer( 2 );
		$drawing = $this->drawing();
		unlock( $paid, $drawing, 'full', 2, 'Áo' );

		wp_update_post( array( 'ID' => $drawing, 'post_status' => 'draft' ) );

		$this->assertSame( 'ready', file_access( $paid, $drawing, 'full' ) );
		$this->assertSame( 'missing', file_access( $other, $drawing, 'full' ) );
		$this->assertSame( 'missing', file_access( $other, $drawing, 'basic' ) );
	}

	public function test_only_the_last_day_counts_towards_the_limit(): void {
		global $wpdb;
		$user    = $this->customer();
		$drawing = $this->drawing();

		log_download( $user, $drawing, 'basic' );
		log_download( $user, $drawing, 'basic' );
		$this->assertSame( 2, recent_downloads( $user ) );

		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET created_at = %s WHERE user_id = %d LIMIT 1', \LuaCredits\downloads_table(), gmdate( 'Y-m-d H:i:s', time() - 90000 ), $user ) );
		$this->assertSame( 1, recent_downloads( $user ) );
	}

	public function test_storage_takes_real_images_only(): void {
		$stored = store_file( $this->png( 60, 80 ), false );
		$this->assertSame( array( 'image/png', 60, 80 ), array( $stored['type'], $stored['width'], $stored['height'] ) );
		$this->assertStringStartsWith( LUA_PRIVATE_DIR, stored_path( $stored['name'] ) );

		$fake = tempnam( sys_get_temp_dir(), 'lua' ) . '.png';
		file_put_contents( $fake, '<?php echo "xin chao";' );
		$this->assertSame( 'lua_credits_type', store_file( $fake, false )->get_error_code() );

		file_put_contents( $fake, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>' );
		$this->assertSame( 'lua_credits_type', store_file( $fake, false )->get_error_code() );

		$this->assertSame( 'lua_credits_large', store_file( $this->png( 5001, 2 ), false )->get_error_code() );
		$this->assertSame( 'lua_credits_type', store_file( '/khong/co', false )->get_error_code() );
	}

	/** Lỡ nơi nào đó ghi được vào trường này thì cũng không đọc ra file ngoài kho. */
	public function test_storage_never_leaves_its_folder(): void {
		$name = store_file( $this->png(), false )['name'];

		foreach ( array( '../wp-config.php', '/etc/passwd', "$name\n", "../luatest-private/$name", '.htaccess', '' ) as $bad ) {
			$this->assertSame( '', stored_path( $bad ), $bad );
		}

		$drawing = $this->drawing();
		update_post_meta( $drawing, file_meta( 'full' ), array( 'name' => '../../../etc/passwd', 'type' => 'image/png' ) );
		$this->assertNull( drawing_file( $drawing, 'full' ) );
	}

	public function test_files_go_away_with_the_drawing(): void {
		$drawing = $this->drawing();
		$first   = stored_path( drawing_file( $drawing, 'full' )['name'] );

		set_drawing_file( $drawing, 'full', store_file( $this->png(), false ) );
		$second = stored_path( drawing_file( $drawing, 'full' )['name'] );
		$this->assertFileDoesNotExist( $first );
		$this->assertFileExists( $second );

		wp_trash_post( $drawing );
		$this->assertFileExists( $second );
		wp_delete_post( $drawing, true );
		$this->assertFileDoesNotExist( $second );
	}

	public function test_writers_cannot_change_prices(): void {
		$drawing = $this->drawing();
		$roles   = array( 'author' => false, 'editor' => false, 'customer' => false, 'shop_manager' => true, 'administrator' => true );

		foreach ( $roles as $role => $allowed ) {
			$user = $this->customer();
			get_userdata( $user )->set_role( $role );
			$this->assertSame( $allowed, user_can( $user, 'edit_post', $drawing ), $role );
		}
	}
}

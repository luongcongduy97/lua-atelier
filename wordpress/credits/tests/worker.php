<?php
/**
 * Một yêu cầu độc lập, có kết nối database riêng. Các test chạy đồng thời mở nhiều tiến trình này.
 *
 * Tham số: giờ bắt đầu (để mọi tiến trình cùng xuất phát), rồi một trong hai việc:
 *   record <ID người dùng> <số tín dụng> <ref>
 *   unlock <ID người dùng> <ID bản vẽ> <giá>
 *
 * @package LuaCredits
 */

// SHORTINIT chỉ nạp phần database của WordPress, nên tiến trình khởi động nhanh và chạy sát nhau.
define( 'SHORTINIT', true );
require __DIR__ . '/config.php';
require ABSPATH . 'wp-settings.php';
require dirname( __DIR__ ) . '/includes/schema.php';
require dirname( __DIR__ ) . '/includes/ledger.php';
require dirname( __DIR__ ) . '/includes/unlocks.php';

list( , $start, $job, $user_id, $second, $third ) = $argv;

time_sleep_until( max( microtime( true ) + 0.001, (float) $start ) );

$result = 'unlock' === $job
	? LuaCredits\unlock( (int) $user_id, (int) $second, 'full', (int) $third, 'Test' )
	: LuaCredits\record( (int) $user_id, (int) $second, 'adjust', $third );

echo $result['status'];

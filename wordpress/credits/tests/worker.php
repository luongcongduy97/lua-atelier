<?php
/**
 * Một yêu cầu độc lập, có kết nối database riêng. Các test chạy đồng thời mở nhiều tiến trình này.
 *
 * Tham số: ID người dùng, số tín dụng, ref, giờ bắt đầu (để mọi tiến trình cùng xuất phát).
 *
 * @package LuaCredits
 */

// SHORTINIT chỉ nạp phần database của WordPress, nên tiến trình khởi động nhanh và chạy sát nhau.
define( 'SHORTINIT', true );
require __DIR__ . '/config.php';
require ABSPATH . 'wp-settings.php';
require dirname( __DIR__ ) . '/includes/schema.php';
require dirname( __DIR__ ) . '/includes/ledger.php';

list( , $user_id, $amount, $ref, $start ) = $argv;

time_sleep_until( max( microtime( true ) + 0.001, (float) $start ) );

echo LuaCredits\record( (int) $user_id, (int) $amount, 'adjust', $ref )['status'];

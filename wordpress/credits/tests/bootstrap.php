<?php
/**
 * Nạp WordPress và WooCommerce thật, trên MySQL thật. Thứ cần kiểm ở đây là giao dịch và khóa dòng,
 * bản giả không có hai thứ đó.
 *
 * @package LuaCredits
 */

foreach ( array( 'install.php', 'install-plugins.php' ) as $step ) {
	$lines = array();
	exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . "/$step" ) . ' 2>&1', $lines, $status );
	if ( 0 !== $status ) {
		fwrite( STDERR, "Không cài được WordPress cho test ($step):\n" . implode( "\n", $lines ) . "\n" );
		exit( 1 );
	}
}

require __DIR__ . '/config.php';
require ABSPATH . 'wp-settings.php';

// Test không gửi thư.
add_filter( 'pre_wp_mail', '__return_true' );

require __DIR__ . '/CreditsTestCase.php';

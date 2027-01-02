<?php
/**
 * Bước hai của việc cài: tạo bảng của WooCommerce và của plugin. Tách khỏi bootstrap.php vì lần nạp đầu
 * tiên, khi chưa có bảng, WooCommerce in ra nhiều cảnh báo vô hại che mất kết quả test.
 *
 * @package LuaCredits
 */

require __DIR__ . '/config.php';
require ABSPATH . 'wp-settings.php';

WC_Install::install();
LuaCredits\install_tables();

$options = array(
	'woocommerce_currency'                       => 'VND',
	'woocommerce_price_num_decimals'             => '0',
	'woocommerce_coming_soon'                    => 'no',
	'woocommerce_enable_myaccount_registration'  => 'yes',
	'woocommerce_registration_generate_password' => 'no',
);
foreach ( $options as $name => $value ) {
	update_option( $name, $value );
}

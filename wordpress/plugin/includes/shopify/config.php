<?php
/**
 * Cấu hình cửa hàng, đọc từ hằng số trong wp-config.php.
 *
 * Giá trị thật nằm trong .env. Lệnh `npm start` chép sang .wp-env.override.json và wp-env ghi
 * thành hằng số. Cả hai file đều không commit.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

/**
 * Đọc một hằng số dạng chuỗi.
 *
 * @param string $name     Tên hằng số.
 * @param string $fallback Giá trị khi chưa đặt.
 */
function setting( string $name, string $fallback = '' ): string {
	$value = defined( $name ) ? trim( (string) constant( $name ) ) : '';

	return '' === $value ? $fallback : $value;
}

/**
 * Tên miền của cửa hàng, hoặc rỗng khi chưa điền đúng.
 */
function shop_domain(): string {
	return clean_domain( setting( 'SHOPIFY_STORE_DOMAIN' ) );
}

/**
 * Chỉ nhận đúng dạng ten-cua-hang.myshopify.com. Token được gửi tới tên miền này, nên một giá trị
 * gõ nhầm hoặc bị sửa không được phép đưa token đi nơi khác.
 *
 * @param string $domain Giá trị trong cấu hình.
 */
function clean_domain( string $domain ): string {
	$domain = strtolower( trim( $domain ) );

	return preg_match( '/^[a-z0-9][a-z0-9-]*\.myshopify\.com$/D', $domain ) ? $domain : '';
}

/**
 * Chế độ đang chạy: 'live' hoặc 'mock'.
 *
 * `auto` chọn live khi có đủ tên miền và token. Đặt hẳn `live` mà thiếu token thì vẫn là live
 * và báo lỗi, để không ai tưởng nhầm dữ liệu giả là dữ liệu thật.
 */
function mode(): string {
	$mode = setting( 'LUA_SHOPIFY_MODE', 'auto' );

	if ( in_array( $mode, array( 'live', 'mock' ), true ) ) {
		return $mode;
	}

	return '' !== shop_domain() && '' !== setting( 'SHOPIFY_STOREFRONT_PRIVATE_TOKEN' ) ? 'live' : 'mock';
}

/**
 * Địa chỉ trên cửa hàng Shopify. Rỗng khi chạy dữ liệu giả, vì chưa có cửa hàng để dẫn tới.
 *
 * @param string $path Đường dẫn bắt đầu bằng dấu /.
 */
function shop_url( string $path = '/' ): string {
	return 'live' === mode() && '' !== shop_domain() ? 'https://' . shop_domain() . $path : '';
}

/**
 * Nguồn dữ liệu đang dùng.
 *
 * @return Product_Source&Cart_Source
 */
function source() {
	static $source = null;

	return $source ??= 'live' === mode() ? new Storefront_Source( new Storefront_Client() ) : new Mock_Source();
}

/**
 * "2450000.0" thành "2.450.000 ₫".
 *
 * @param string|float|int $amount   Số tiền.
 * @param string           $currency Mã tiền tệ.
 */
function format_money( $amount, string $currency = 'VND' ): string {
	return 'VND' === $currency
		? number_format( (float) $amount, 0, ',', '.' ) . "\u{00A0}₫"
		: number_format( (float) $amount, 2, ',', '.' ) . "\u{00A0}" . $currency;
}

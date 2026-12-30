<?php
/**
 * Lệnh kiểm tra kết nối với cửa hàng.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Kiểm tra kết nối với Shopify và nói rõ thiếu gì.
 */
class Shop_Command {

	/**
	 * Kiểm tra token, kênh bán và quyền đọc metafield. Không in token.
	 *
	 * ## OPTIONS
	 *
	 * [--flush]
	 * : Xóa cache sản phẩm trước khi kiểm tra, để trang hiện giá mới ngay.
	 *
	 * @param string[]             $args       Không dùng.
	 * @param array<string, mixed> $assoc_args Tham số dạng --ten.
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		if ( WP_CLI\Utils\get_flag_value( $assoc_args, 'flush', false ) ) {
			flush_products();
			WP_CLI::log( 'Đã xóa cache sản phẩm.' );
		}

		if ( 'mock' === mode() ) {
			WP_CLI::success( sprintf( 'Đang chạy dữ liệu giả, %d sản phẩm. Muốn nối cửa hàng thật thì điền SHOPIFY_STORE_DOMAIN và SHOPIFY_STOREFRONT_PRIVATE_TOKEN vào .env rồi chạy lại npm start.', count( source()->catalog() ) ) );
			return;
		}

		WP_CLI::log( 'Cửa hàng: ' . ( shop_domain() ? shop_domain() : 'chưa điền, hoặc không có dạng ten-cua-hang.myshopify.com' ) );

		try {
			$catalog = source()->catalog();
		} catch ( Shopify_Exception $error ) {
			WP_CLI::error( $error->getMessage() . "\nHay gặp: chép nhầm public token thay vì private token, hoặc token thiếu quyền." );
		}

		if ( ! $catalog ) {
			WP_CLI::error( 'Token dùng được nhưng không thấy sản phẩm nào. Bạn đưa sản phẩm lên kênh Headless ở trang Products nhé.' );
		}
		WP_CLI::log( sprintf( 'Sản phẩm trên kênh Headless: %d', count( $catalog ) ) );

		$expected = array_column( ( new Mock_Source() )->catalog(), 'title', 'handle' );
		$missing  = array_diff_key( $expected, array_column( $catalog, null, 'handle' ) );
		if ( $missing ) {
			WP_CLI::warning( 'Chưa có trên kênh Headless: ' . implode( ', ', $missing ) );
		}
		if ( ! array_filter( array_column( $catalog, 'ingredients' ) ) ) {
			WP_CLI::warning( 'Không đọc được thành phần của sản phẩm. Bật quyền đọc metaobject (unauthenticated_read_metaobjects) cho storefront trong kênh Headless.' );
		}
		$this->check_app();

		if ( ! $missing ) {
			WP_CLI::success( 'Kết nối tốt, đủ mọi sản phẩm mẫu.' );
		}
	}

	/**
	 * App dùng để đồng bộ: có cấp được token không và có đủ quyền không.
	 */
	private function check_app(): void {
		if ( ! Admin_Client::is_configured() ) {
			WP_CLI::log( 'App đồng bộ: chưa có SHOPIFY_CLIENT_ID và SHOPIFY_CLIENT_SECRET. Tạp chí và giỏ hàng vẫn chạy, chỉ chưa có phần đồng bộ.' );
			return;
		}

		try {
			$data = ( new Admin_Client() )->query( '{ currentAppInstallation { app { title } accessScopes { handle } } }' )['currentAppInstallation'];
		} catch ( Shopify_Exception $error ) {
			WP_CLI::warning( 'App đồng bộ: ' . $error->getMessage() );
			return;
		}

		WP_CLI::log( 'App đồng bộ: ' . $data['app']['title'] );
		if ( ! in_array( 'write_products', array_column( $data['accessScopes'], 'handle' ), true ) ) {
			WP_CLI::warning( 'App chưa có quyền write_products. Chạy lại npm run sync, rồi đồng ý quyền mới trong trang quản trị cửa hàng.' );
		}
	}
}

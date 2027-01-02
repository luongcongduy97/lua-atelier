<?php
/**
 * Lệnh chuẩn bị trang demo.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Cài đặt WooCommerce cho việc bán gói tín dụng, tạo trang, ba gói mẫu và sáu bản vẽ mẫu.
 *
 * Mọi thứ tạo ra được đánh dấu bằng trường ẩn `_lua_credits_seed`, nên chạy lại không tạo trùng.
 */
final class Setup_Command {

	private const KEY = '_lua_credits_seed';

	/**
	 * Chuẩn bị trang demo. Chạy lại bao nhiêu lần cũng không tạo trùng.
	 *
	 * ## EXAMPLES
	 *
	 *     wp lua-credits setup
	 */
	public function __invoke(): void {
		// Lệnh đổi tiền tệ và tắt các cách trả tiền khác, nên không được chạy trên cửa hàng thật.
		if ( ! is_demo() ) {
			WP_CLI::error( 'Lệnh này chỉ chạy ở môi trường local, vì nó đổi cài đặt của WooCommerce.' );
		}

		$this->install_language();
		$this->set_options();
		$this->set_pages();
		$created = $this->create_packs();

		// Đường dẫn vừa đổi: đăng ký lại loại nội dung và các mục tài khoản, rồi dựng lại bảng đường dẫn.
		register_drawings();
		WC()->query->init_query_vars();
		WC()->query->add_endpoints();
		flush_rewrite_rules();

		$drawings = $this->create_drawings();

		WP_CLI::success( sprintf( 'Xong phần tín dụng. Tạo mới %d gói và %d bản vẽ. Thư viện: %s', $created, $drawings, drawings_url() ) );
	}

	/**
	 * Gói tiếng Việt của WooCommerce.
	 */
	private function install_language(): void {
		$locale = get_locale();
		if ( 'en_US' !== $locale ) {
			WP_CLI::runcommand( "language plugin install woocommerce $locale", array( 'exit_error' => false ) );
		}
	}

	/**
	 * Cài đặt của WooCommerce.
	 */
	private function set_options(): void {
		$options = array(
			// Cửa hàng mới mặc định ở chế độ "sắp mở", khách chỉ thấy một trang chờ.
			'woocommerce_coming_soon'                      => 'no',

			'woocommerce_currency'                         => 'VND',
			'woocommerce_currency_pos'                     => 'right_space',
			'woocommerce_price_thousand_sep'               => '.',
			'woocommerce_price_decimal_sep'                => ',',
			'woocommerce_price_num_decimals'               => '0',
			'woocommerce_default_country'                  => 'VN',
			'woocommerce_calc_taxes'                       => 'no',
			'woocommerce_ship_to_countries'                => 'disabled',
			'woocommerce_enable_coupons'                   => 'no',

			// Tín dụng phải có tài khoản để cộng vào. Khách tự đặt mật khẩu, vì bản demo không gửi được email.
			'woocommerce_enable_guest_checkout'            => 'no',
			'woocommerce_enable_signup_and_login_from_checkout' => 'no',
			'woocommerce_enable_myaccount_registration'    => 'yes',
			'woocommerce_registration_generate_username'   => 'yes',
			'woocommerce_registration_generate_password'   => 'no',

			// Câu mặc định là tiếng Anh và dẫn tới trang chính sách chưa đăng.
			'woocommerce_registration_privacy_policy_text' => 'Email của bạn dùng để đăng nhập và được in lên file bạn tải về. Đây là bản demo, dữ liệu chỉ nằm trên máy đang chạy trang này.',
			'woocommerce_checkout_privacy_policy_text'     => 'Đây là đơn hàng thử. Bạn không bị trừ tiền thật.',

			'woocommerce_checkout_phone_field'             => 'hidden',
			'woocommerce_checkout_company_field'           => 'hidden',
			'woocommerce_checkout_address_2_field'         => 'hidden',

			'woocommerce_myaccount_orders_endpoint'        => 'don-hang',
			'woocommerce_myaccount_view_order_endpoint'    => 'xem-don-hang',
			'woocommerce_myaccount_edit_account_endpoint'  => 'thong-tin',
			'woocommerce_myaccount_lost_password_endpoint' => 'quen-mat-khau',
			'woocommerce_logout_endpoint'                  => 'dang-xuat',
			'woocommerce_checkout_order_received_endpoint' => 'da-nhan',
			'woocommerce_checkout_pay_endpoint'            => 'tra-tien',
			'lua_credits_endpoint'                         => 'tin-dung',
			'lua_credits_my_drawings_endpoint'             => 'ban-ve-cua-toi',
			'lua_credits_drawings_slug'                    => 'ban-ve',

			// Không gửi số liệu về WooCommerce.com, không gợi ý mua tiện ích.
			'woocommerce_allow_tracking'                   => 'no',
			'woocommerce_show_marketplace_suggestions'     => 'no',
			'woocommerce_feature_order_attribution_enabled' => 'no',
			'woocommerce_task_list_hidden'                 => 'yes',
			'woocommerce_onboarding_profile'               => array( 'skipped' => true ),
		);

		foreach ( $options as $name => $value ) {
			update_option( $name, $value );
		}
		delete_transient( '_wc_activation_redirect' );
	}

	/**
	 * Các trang. WooCommerce tự tạo trang với tên tiếng Anh, nên đổi tên chứ không tạo thêm.
	 *
	 * Trang giỏ hàng và trang cửa hàng của WooCommerce không dùng tới. Bỏ vào thùng rác để không có hai
	 * giỏ hàng trên cùng một trang web.
	 */
	private function set_pages(): void {
		$this->rename_page( 'myaccount', 'tai-khoan', 'Tài khoản' );
		$this->rename_page( 'checkout', 'thanh-toan', 'Thanh toán' );
		$this->use_light_checkout( (int) get_option( 'woocommerce_checkout_page_id' ) );

		// Nhận ra trang của WooCommerce bằng nội dung, không bằng đường dẫn: bản tiếng Việt đặt tên khác.
		foreach ( array( 'cart', 'shop' ) as $name ) {
			$id      = (int) get_option( "woocommerce_{$name}_page_id" );
			$content = $id > 0 ? trim( (string) get_post_field( 'post_content', $id ) ) : '';
			if ( $id > 0 && ( 'cart' === $name ? str_contains( $content, 'woocommerce/cart' ) : '' === $content ) ) {
				wp_trash_post( $id );
			}
			update_option( "woocommerce_{$name}_page_id", 0 );
		}

		if ( ! $this->find( 'packs-page', 'page' ) ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => 'mua-tin-dung',
					'post_title'   => 'Mua tín dụng',
					'post_excerpt' => 'Mua một gói, rồi dùng dần để tải bản vẽ. Tín dụng không hết hạn.',
					'post_content' => '<!-- wp:lua-credits/packs /-->',
				)
			);
			update_post_meta( $id, self::KEY, 'packs-page' );
			update_option( PACKS_PAGE_OPTION, $id );
		}
	}

	/**
	 * Đổi tên một trang do WooCommerce tạo. Trang đã được đặt tên khác thì giữ nguyên.
	 *
	 * @param string $name  Tên trong WooCommerce: myaccount hoặc checkout.
	 * @param string $slug  Đường dẫn mới.
	 * @param string $title Tên mới.
	 */
	private function rename_page( string $name, string $slug, string $title ): void {
		$id = (int) get_option( "woocommerce_{$name}_page_id" );
		if ( $id <= 0 || ! get_post( $id ) ) {
			WP_CLI::error( "WooCommerce chưa có trang $name. Chạy: npm run wp -- wc tool run install_pages --user=1" );
		}
		if ( in_array( get_post_field( 'post_name', $id ), array( 'my-account', 'checkout' ), true ) ) {
			wp_update_post(
				array(
					'ID'         => $id,
					'post_name'  => $slug,
					'post_title' => $title,
				)
			);
		}
	}

	/**
	 * Dùng trang thanh toán kiểu cũ (shortcode).
	 *
	 * Trang dạng khối của WooCommerce tải 882KB JavaScript và chỉ được 73 điểm Lighthouse trên điện
	 * thoại. Kiểu cũ tải 100KB, được 98 điểm, mà ở đây chỉ bán một món và hỏi bốn ô. Plugin chạy được
	 * với cả hai: muốn đổi lại thì sửa trang và chèn khối Checkout, lệnh này không ghi đè lần nữa.
	 *
	 * @param int $page_id ID trang thanh toán.
	 */
	private function use_light_checkout( int $page_id ): void {
		if ( get_post_meta( $page_id, self::KEY, true ) ) {
			return;
		}

		wp_update_post(
			array(
				'ID'           => $page_id,
				'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
			)
		);
		update_post_meta( $page_id, self::KEY, 'checkout-page' );
	}

	/**
	 * Ba gói mẫu. Gói lớn hơn thì mỗi tín dụng rẻ hơn.
	 */
	private function create_packs(): int {
		$packs = array(
			array( 5, 99000, 'Đủ cho vài bản vẽ đầu tiên.' ),
			array( 12, 199000, 'Cho một tủ đồ nhỏ tự may.' ),
			array( 30, 449000, 'Cho xưởng may hoặc lớp học.' ),
		);

		$created = 0;
		foreach ( $packs as list( $credits, $price, $about ) ) {
			if ( $this->find( "pack-$credits", 'product' ) ) {
				continue;
			}

			$product = new \WC_Product_Simple();
			$product->set_name( "Gói $credits tín dụng" );
			$product->set_slug( "goi-$credits-tin-dung" );
			$product->set_regular_price( (string) $price );
			$product->set_short_description( $about );
			$product->set_virtual( true );
			$product->set_catalog_visibility( 'hidden' );
			$product->update_meta_data( CREDITS_META, $credits );
			$product->update_meta_data( self::KEY, "pack-$credits" );
			$product->save();
			++$created;
		}

		return $created;
	}

	/**
	 * Sáu bản vẽ mẫu. Bản cơ bản miễn phí, bản đầy đủ tốn tín dụng.
	 */
	private function create_drawings(): int {
		$folder  = dirname( __DIR__ ) . '/samples';
		$created = 0;

		foreach ( wp_json_file_decode( "$folder/drawings.json", array( 'associative' => true ) ) as $index => $item ) {
			$id = $this->find( "drawing-{$item['slug']}", DRAWING );
			if ( ! $id ) {
				$id = wp_insert_post(
					wp_slash(
						array(
							'post_type'    => DRAWING,
							'post_status'  => 'publish',
							'post_name'    => $item['slug'],
							'post_title'   => $item['title'],
							'post_excerpt' => $item['excerpt'],
							'post_content' => implode( "\n\n", $item['content'] ),
							// Cách nhau một phút để thứ tự trong thư viện giống thứ tự trong file.
							'post_date'    => wp_date( 'Y-m-d H:i:s', time() - ( $index + 1 ) * MINUTE_IN_SECONDS ),
						)
					)
				);
				update_post_meta( $id, self::KEY, "drawing-{$item['slug']}" );
				update_post_meta( $id, cost_meta( 'basic' ), 0 );
				update_post_meta( $id, cost_meta( 'full' ), $item['cost'] );
				++$created;
			}

			$this->restore_sample_files( $id, $folder . '/' . $item['slug'] );
		}

		return $created;
	}

	/**
	 * Chép file mẫu còn thiếu. Kho nằm ngoài database, nên xóa thư mục .wp-private thì bản vẽ vẫn còn mà file
	 * đã mất. File bạn tự tải lên thay thì giữ nguyên.
	 *
	 * @param int    $id   ID bản vẽ.
	 * @param string $path Đường dẫn file mẫu, chưa có phần đuôi.
	 */
	private function restore_sample_files( int $id, string $path ): void {
		if ( 'trash' === get_post_status( $id ) ) {
			return;
		}

		foreach ( KINDS as $kind ) {
			if ( drawing_file( $id, $kind ) ) {
				continue;
			}
			$stored = store_file( "$path-$kind.png", false );
			if ( is_wp_error( $stored ) ) {
				WP_CLI::error( get_the_title( $id ) . ': ' . $stored->get_error_message() );
			}
			set_drawing_file( $id, $kind, $stored );
		}

		if ( ! has_post_thumbnail( $id ) ) {
			$preview = make_preview( $id, stored_path( drawing_file( $id, 'full' )['name'] ) );
			if ( is_wp_error( $preview ) ) {
				WP_CLI::warning( get_the_title( $id ) . ': ' . $preview->get_error_message() );
			}
		}
	}

	/**
	 * Tìm mục đã tạo, kể cả trong thùng rác: bạn đã xóa thì lệnh không tự dựng lại.
	 *
	 * @param string $key       Dấu nhận biết.
	 * @param string $post_type Loại nội dung.
	 */
	private function find( string $key, string $post_type ): int {
		$ids = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'trash' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		return (int) ( $ids[0] ?? 0 );
	}
}

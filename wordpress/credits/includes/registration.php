<?php
/**
 * Chặn đăng ký hàng loạt. File miễn phí chỉ cần tài khoản là tải được, nên tài khoản ảo có lý do để tồn tại.
 *
 * Hai lớp: một ô bẫy mà người không thấy nhưng máy hay điền, và giới hạn số tài khoản mỗi giờ từ một
 * địa chỉ mạng. Trang thật nên thêm xác nhận email.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

const TRAP_FIELD       = 'lua_website';
const MIN_PASSWORD     = 8;
const SIGNUPS_PER_HOUR = 5;
const SIGNUP_WINDOW    = HOUR_IN_SECONDS;

/**
 * Nói trước độ dài mật khẩu, đừng để khách gửi xong mới biết.
 */
function password_hint(): void {
	/* translators: %d: number of characters. */
	echo '<p class="lua-credits-hint">' . esc_html( sprintf( __( 'Use at least %d characters.', 'lua-credits' ), MIN_PASSWORD ) ) . '</p>';
}
add_action( 'woocommerce_register_form', __NAMESPACE__ . '\password_hint', 5 );

/**
 * Mật khẩu quá ngắn thì báo lỗi. WooCommerce chỉ chấm độ mạnh bằng JavaScript, tắt JavaScript là qua được.
 *
 * @param \WP_Error $errors   Lỗi đã có.
 * @param string    $password Mật khẩu khách vừa gõ.
 */
function check_password( \WP_Error $errors, string $password ): void {
	if ( '' !== $password && mb_strlen( $password ) < MIN_PASSWORD ) {
		/* translators: %d: number of characters. */
		$errors->add( 'lua_credits_password', sprintf( __( 'The password needs at least %d characters.', 'lua-credits' ), MIN_PASSWORD ) );
	}
}

/**
 * Đổi mật khẩu ở trang tài khoản cũng theo luật đó.
 */
add_action(
	'woocommerce_save_account_details_errors',
	static function ( \WP_Error $errors ): void {
		check_password( $errors, (string) wp_unslash( $_POST['password_1'] ?? '' ) ); // phpcs:ignore WordPress.Security -- WooCommerce đã kiểm tra nonce. Mật khẩu không được sửa chữ nào, và chỉ dùng để đếm.
	}
);

/**
 * Ô bẫy. Ẩn khỏi mắt, khỏi phím Tab và khỏi trình đọc màn hình.
 */
function trap_field(): void {
	printf(
		'<p class="lua-credits-trap" aria-hidden="true" style="position:absolute;left:-9999px"><label>%1$s <input type="text" name="%2$s" value="" tabindex="-1" autocomplete="off"></label></p>',
		esc_html__( 'Leave this empty', 'lua-credits' ),
		esc_attr( TRAP_FIELD )
	);
}
add_action( 'woocommerce_register_form', __NAMESPACE__ . '\trap_field' );

/**
 * Tên bộ đếm của địa chỉ mạng đang gọi. Chỉ lưu bản băm có muối, không lưu địa chỉ.
 *
 * Chỉ tin REMOTE_ADDR. Header X-Forwarded-For do người gọi tự ghi được, tin nó thì giới hạn thành vô dụng.
 */
function signup_counter(): string {
	$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

	return 'lua_signups_' . substr( wp_hash( $address ), 0, 20 );
}

/**
 * Kiểm tra trước khi tạo tài khoản. WooCommerce đã kiểm tra nonce của biểu mẫu.
 *
 * @param \WP_Error $errors   Lỗi đã có.
 * @param string    $username Tên đăng nhập, không dùng.
 * @param string    $password Mật khẩu.
 */
function check_signup( $errors, $username = '', $password = '' ) {
	$trap = isset( $_POST[ TRAP_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ TRAP_FIELD ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( '' !== $trap ) {
		$errors->add( 'lua_credits_trap', __( 'The account could not be created. Please try again.', 'lua-credits' ) );
	} elseif ( (int) get_transient( signup_counter() ) >= signups_allowed() ) {
		$errors->add( 'lua_credits_too_many', __( 'Too many accounts were created from this network. Please try again in an hour.', 'lua-credits' ) );
	}

	check_password( $errors, (string) $password );

	return $errors;
}
add_filter( 'woocommerce_process_registration_errors', __NAMESPACE__ . '\check_signup', 10, 3 );

/**
 * Số tài khoản cho phép mỗi giờ. Văn phòng hay trường học dùng chung một địa chỉ có thể cần nhiều hơn.
 */
function signups_allowed(): int {
	return (int) apply_filters( 'lua_credits_signups_per_hour', SIGNUPS_PER_HOUR );
}

/**
 * Tài khoản mới: đếm một lượt, và mở sẵn sổ tín dụng để có mã tài khoản.
 *
 * @param int $user_id ID người dùng.
 */
function after_signup( $user_id ): void {
	$counter = signup_counter();
	set_transient( $counter, (int) get_transient( $counter ) + 1, SIGNUP_WINDOW );

	try {
		account( (int) $user_id );
	} catch ( Ledger_Exception $error ) {
		// Không chặn việc đăng ký: sổ sẽ tự mở ở lần xem số dư đầu tiên.
		wc_get_logger()->error( $error->getMessage(), array( 'source' => 'lua-credits' ) );
	}
}
add_action( 'woocommerce_created_customer', __NAMESPACE__ . '\after_signup' );

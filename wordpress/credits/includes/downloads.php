<?php
/**
 * Hai việc khách làm được với một file: mở khóa và tải về.
 *
 * Cả hai là biểu mẫu POST tới admin-post.php, có nonce, chạy được khi không có JavaScript. Không dùng
 * link GET: trình duyệt và phần mềm diệt virus hay tự mở trước link, khách sẽ mất tín dụng mà không bấm gì.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

const DOWNLOADS_PER_DAY = 20;

/**
 * Giới hạn tải trong 24 giờ.
 */
function download_limit(): int {
	return (int) apply_filters( 'lua_credits_downloads_per_day', DOWNLOADS_PER_DAY );
}

/**
 * Tên nonce. Gắn với đúng việc, đúng bản vẽ, đúng file.
 *
 * @param string $action     unlock hoặc download.
 * @param int    $drawing_id ID bản vẽ.
 * @param string $kind       basic hoặc full.
 */
function file_nonce( string $action, int $drawing_id, string $kind ): string {
	return "lua_credits_{$action}_{$drawing_id}_{$kind}";
}

/**
 * Câu báo sau mỗi việc. Khóa nằm trên địa chỉ, câu chữ nằm ở đây, nên không ai tự viết câu lên trang được.
 *
 * @return array<string, array{type: string, text: string}>
 */
function file_notices(): array {
	return array(
		'unlocked' => array(
			'type' => 'success',
			'text' => __( 'Unlocked. You can download it now, and again whenever you need it.', 'lua-credits' ),
		),
		'short'    => array(
			'type' => 'error',
			'text' => __( 'You do not have enough credits. Nothing was taken from your balance.', 'lua-credits' ),
		),
		'changed'  => array(
			'type' => 'error',
			'text' => __( 'The price has just changed, so nothing was taken from your balance. Check the new price below.', 'lua-credits' ),
		),
		'limit'    => array(
			'type' => 'error',
			/* translators: %s: number of downloads. */
			'text' => sprintf( __( 'You have reached the limit of %s downloads in 24 hours. Please come back later.', 'lua-credits' ), number_format_i18n( download_limit() ) ),
		),
		'error'    => array(
			'type' => 'error',
			'text' => __( 'Something went wrong on our side. Your credits are safe. Please try again.', 'lua-credits' ),
		),
	);
}

/**
 * Câu báo của lượt xem này, nếu có.
 *
 * @return array{type: string, text: string}|null
 */
function current_notice(): ?array {
	$key = isset( $_GET['lua-result'] ) ? sanitize_key( wp_unslash( $_GET['lua-result'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chỉ chọn câu để hiện.

	return file_notices()[ $key ] ?? null;
}

/**
 * Đọc và kiểm tra yêu cầu. Chưa đăng nhập, sai nonce hay file không tồn tại thì dừng luôn ở đây.
 *
 * @param string $action unlock hoặc download.
 * @return array{0: int, 1: string, 2: string} ID bản vẽ, loại file, quyền hiện tại.
 */
function read_file_request( string $action ): array {
	$drawing_id = absint( $_POST['drawing'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce được kiểm tra ngay dưới.
	$kind       = sanitize_key( $_POST['kind'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( sign_in_url( $drawing_id ) );
		exit;
	}
	check_admin_referer( file_nonce( $action, $drawing_id, $kind ) );

	$access = file_access( get_current_user_id(), $drawing_id, $kind );
	if ( 'missing' === $access ) {
		wp_die( esc_html__( 'This file is no longer available.', 'lua-credits' ), '', array( 'response' => 404 ) );
	}

	return array( $drawing_id, $kind, $access );
}

/**
 * Quay lại nơi khách vừa bấm: trang bản vẽ hoặc danh sách trong tài khoản.
 *
 * @param int    $drawing_id ID bản vẽ.
 * @param string $result     Khóa trong file_notices().
 */
function back_to_files( int $drawing_id, string $result ): void {
	$from = ! empty( $_POST['from-account'] ) ? wc_get_account_endpoint_url( DRAWINGS_ENDPOINT ) : get_permalink( $drawing_id ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Đã kiểm tra trong read_file_request().

	wp_safe_redirect( add_query_arg( 'lua-result', $result, $from ) . '#files' );
	exit;
}

/**
 * Mở khóa.
 *
 * Giá luôn đọc từ database. Con số trong biểu mẫu chỉ để so: khách mở trang lúc giá 2, bấm nút lúc giá đã
 * là 5, thì dừng lại và cho họ xem giá mới.
 */
function handle_unlock(): void {
	list( $drawing_id, $kind, $access ) = read_file_request( 'unlock' );

	if ( 'ready' === $access ) {
		back_to_files( $drawing_id, 'unlocked' );
	}

	$cost = file_cost( $drawing_id, $kind );
	if ( absint( $_POST['cost'] ?? 0 ) !== $cost ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Đã kiểm tra trong read_file_request().
		back_to_files( $drawing_id, 'changed' );
	}

	try {
		$result = unlock( get_current_user_id(), $drawing_id, $kind, $cost, get_post_field( 'post_title', $drawing_id ) )['status'];
	} catch ( \Throwable $error ) {
		wc_get_logger()->error( $error->getMessage(), array( 'source' => 'lua-credits' ) );
		back_to_files( $drawing_id, 'error' );
	}

	back_to_files( $drawing_id, 'short' === $result ? 'short' : 'unlocked' );
}
add_action( 'admin_post_lua_credits_unlock', __NAMESPACE__ . '\handle_unlock' );
add_action( 'admin_post_nopriv_lua_credits_unlock', __NAMESPACE__ . '\handle_unlock' );

/**
 * Giao file.
 */
function handle_download(): void {
	list( $drawing_id, $kind, $access ) = read_file_request( 'download' );
	$user_id                            = get_current_user_id();

	if ( 'ready' !== $access ) {
		back_to_files( $drawing_id, 'short' === $access ? 'short' : 'changed' );
	}
	if ( recent_downloads( $user_id ) >= download_limit() ) {
		back_to_files( $drawing_id, 'limit' );
	}

	$file = drawing_file( $drawing_id, $kind );
	try {
		log_download( $user_id, $drawing_id, $kind );
	} catch ( Ledger_Exception $error ) {
		wc_get_logger()->error( $error->getMessage(), array( 'source' => 'lua-credits' ) );
		back_to_files( $drawing_id, 'error' );
	}

	$slug = sanitize_title( get_post_field( 'post_name', $drawing_id ), 'drawing-' . $drawing_id );
	send_file( stored_path( $file['name'] ), $file['type'], "$slug-$kind." . FILE_TYPES[ $file['type'] ] );
}
add_action( 'admin_post_lua_credits_download', __NAMESPACE__ . '\handle_download' );
add_action( 'admin_post_nopriv_lua_credits_download', __NAMESPACE__ . '\handle_download' );

/**
 * Gửi file xuống trình duyệt rồi kết thúc.
 *
 * @param string $path Đường dẫn trong kho.
 * @param string $type Loại file.
 * @param string $name Tên khách nhận được.
 */
function send_file( string $path, string $type, string $name ): void {
	// Plugin khác lỡ in ra một dấu cách trước đó thì file tải về sẽ hỏng.
	while ( ob_get_level() ) {
		ob_end_clean();
	}

	nocache_headers();
	header( 'Cache-Control: private, no-store' );
	header( "Content-Type: $type" );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex' );

	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Đọc từng phần, không nạp cả file vào bộ nhớ.
	exit;
}

/**
 * Nút hợp với quyền của người đang xem: đăng ký, tải về, mở khóa hoặc mua thêm.
 *
 * @param int    $drawing_id   ID bản vẽ.
 * @param string $kind         basic hoặc full.
 * @param bool   $from_account Nút nằm trong trang tài khoản.
 */
function render_file_action( int $drawing_id, string $kind, bool $from_account = false ): void {
	$user_id = get_current_user_id();
	$access  = file_access( $user_id, $drawing_id, $kind );
	$cost    = file_cost( $drawing_id, $kind );
	$name    = kind_label( $kind ) . ', ' . get_the_title( $drawing_id );

	if ( 'sign-in' === $access ) {
		printf(
			'<a class="wp-element-button" href="%s">%s</a>',
			esc_url( sign_in_url( $drawing_id ) ),
			esc_html( $cost ? __( 'Sign up to unlock', 'lua-credits' ) : __( 'Sign up to download', 'lua-credits' ) )
		);
		return;
	}
	if ( 'short' === $access ) {
		printf(
			'<a class="wp-element-button" href="%s">%s</a><p class="lua-file-note">%s</p>',
			esc_url( add_query_arg( RETURN_VAR, $drawing_id, packs_url() ) ),
			esc_html__( 'Buy credits', 'lua-credits' ),
			/* translators: %s: number of credits, for example "2 credits". */
			esc_html( sprintf( __( 'You need %s more.', 'lua-credits' ), credits_text( $cost - balance( $user_id ) ) ) )
		);
		return;
	}
	if ( 'missing' === $access ) {
		echo '<p class="lua-file-note">' . esc_html__( 'No longer available', 'lua-credits' ) . '</p>';
		return;
	}

	$action = 'ready' === $access ? 'download' : 'unlock';
	/* translators: %s: price, for example "2 credits". */
	$text = 'ready' === $access ? __( 'Download', 'lua-credits' ) : sprintf( __( 'Unlock for %s', 'lua-credits' ), credits_text( $cost ) );
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="<?php echo esc_attr( "lua_credits_$action" ); ?>">
		<input type="hidden" name="drawing" value="<?php echo esc_attr( (string) $drawing_id ); ?>">
		<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
		<?php if ( 'unlock' === $action ) : ?>
			<input type="hidden" name="cost" value="<?php echo esc_attr( (string) $cost ); ?>">
		<?php endif; ?>
		<?php if ( $from_account ) : ?>
			<input type="hidden" name="from-account" value="1">
		<?php endif; ?>
		<?php wp_nonce_field( file_nonce( $action, $drawing_id, $kind ), '_wpnonce', false ); ?>
		<button type="submit" class="wp-element-button">
			<?php echo esc_html( $text ); ?><span class="screen-reader-text">: <?php echo esc_html( $name ); ?></span>
		</button>
	</form>
	<?php
}

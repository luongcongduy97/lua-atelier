<?php
/**
 * Mục Tín dụng và mục Bản vẽ của tôi trong trang tài khoản của WooCommerce.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/** Tên trong mã. Phần hiện trên địa chỉ đổi được, xem credits_slug(). */
const CREDITS_ENDPOINT = 'lua-credits';

const DRAWINGS_ENDPOINT = 'lua-drawings';

const HISTORY_PER_PAGE = 20;

/**
 * Phần cuối địa chỉ, ví dụ /tai-khoan/tin-dung/.
 */
function credits_slug(): string {
	return sanitize_title( get_option( 'lua_credits_endpoint', 'credits' ) );
}

/**
 * Phần cuối địa chỉ của mục Bản vẽ của tôi.
 */
function my_drawings_slug(): string {
	return sanitize_title( get_option( 'lua_credits_my_drawings_endpoint', 'my-drawings' ) );
}

/**
 * Khai báo mục mới với WooCommerce. WooCommerce tự tạo luật đường dẫn từ danh sách này.
 */
add_filter(
	'woocommerce_get_query_vars',
	static fn( array $vars ): array => $vars + array(
		CREDITS_ENDPOINT  => credits_slug(),
		DRAWINGS_ENDPOINT => my_drawings_slug(),
	)
);
add_filter( 'woocommerce_endpoint_' . DRAWINGS_ENDPOINT . '_title', static fn(): string => __( 'My drawings', 'lua-credits' ) );
add_filter( 'woocommerce_endpoint_' . CREDITS_ENDPOINT . '_title', static fn(): string => __( 'Credits', 'lua-credits' ) );

/**
 * Trang chỉ bán gói tín dụng thì trang tài khoản gọn lại: bỏ Bảng điều khiển, File tải và Địa chỉ của
 * WooCommerce. Trang có bán thứ khác thì trả về false qua bộ lọc để giữ đủ các mục.
 */
function is_simple_account(): bool {
	return (bool) apply_filters( 'lua_credits_simple_account', (bool) get_option( PACKS_PAGE_OPTION ) );
}

/**
 * Các mục của trang tài khoản.
 *
 * @param array<string, string> $items Các mục.
 */
function account_menu( $items ) {
	$credits = array(
		CREDITS_ENDPOINT  => __( 'Credits', 'lua-credits' ),
		DRAWINGS_ENDPOINT => __( 'My drawings', 'lua-credits' ),
	);
	if ( ! is_simple_account() ) {
		return array_slice( $items, 0, 1, true ) + $credits + array_slice( $items, 1, null, true );
	}

	unset( $items['dashboard'], $items['downloads'], $items['edit-address'] );
	if ( isset( $items['edit-account'] ) ) {
		$items['edit-account'] = __( 'Name and password', 'lua-credits' );
	}

	return $credits + $items;
}
add_filter( 'woocommerce_account_menu_items', __NAMESPACE__ . '\account_menu' );
add_filter( 'woocommerce_endpoint_edit-account_title', static fn( $title ) => is_simple_account() ? __( 'Name and password', 'lua-credits' ) : $title );

/**
 * Mở trang tài khoản là thấy ngay số dư, không phải qua Bảng điều khiển.
 */
function open_credits_first(): void {
	if ( is_user_logged_in() && is_account_page() && ! is_wc_endpoint_url() && is_simple_account() ) {
		wp_safe_redirect( wc_get_account_endpoint_url( CREDITS_ENDPOINT ) );
		exit;
	}
}
add_action( 'template_redirect', __NAMESPACE__ . '\open_credits_first', 20 );

/**
 * "12 credits", có dấu phân cách nghìn theo ngôn ngữ.
 *
 * @param int $amount Số tín dụng.
 */
function credits_text( int $amount ): string {
	/* translators: %s: number of credits. */
	return sprintf( _n( '%s credit', '%s credits', $amount, 'lua-credits' ), number_format_i18n( $amount ) );
}

/**
 * Lý do của một dòng trong sổ, viết cho khách đọc.
 *
 * @param object $entry Dòng trong sổ.
 */
function reason_text( object $entry ): string {
	$order = (int) $entry->order_id;

	$text = match ( $entry->reason ) {
		/* translators: %d: order number. */
		'purchase' => sprintf( __( 'Bought a pack, order #%d', 'lua-credits' ), $order ),
		/* translators: %d: order number. */
		'refund'   => sprintf( __( 'Refund of order #%d', 'lua-credits' ), $order ),
		/* translators: %s: drawing title. */
		'unlock'   => sprintf( __( 'Unlocked “%s”', 'lua-credits' ), $entry->note ),
		'adjust'   => '' === $entry->note ? __( 'Adjusted by the shop', 'lua-credits' ) : $entry->note,
		default    => $entry->note,
	};

	/**
	 * Cho phần khác của plugin thêm lý do riêng, ví dụ mở khóa một file.
	 *
	 * @param string $text  Câu sẽ in ra.
	 * @param object $entry Dòng trong sổ.
	 */
	return (string) apply_filters( 'lua_credits_reason', $text, $entry );
}

/**
 * Số có dấu: +12 hoặc −3. Dùng dấu trừ thật, trình đọc màn hình hay bỏ qua dấu gạch nối.
 *
 * @param int $amount Số tín dụng.
 */
function signed( int $amount ): string {
	return ( $amount < 0 ? '−' : '+' ) . number_format_i18n( abs( $amount ) );
}

/**
 * Ngày giờ theo múi giờ của trang. Sổ lưu giờ UTC.
 *
 * @param string $utc Y-m-d H:i:s.
 */
function local_time( string $utc ): string {
	return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $utc . ' UTC' ) );
}

/**
 * Nội dung mục Tín dụng: số dư, mã tài khoản và lịch sử.
 *
 * @param string $page Trang của lịch sử, lấy từ địa chỉ.
 */
function render_credits_tab( $page ): void {
	$user_id = get_current_user_id();
	$account = account( $user_id );
	$pages   = (int) ceil( history_count( $user_id ) / HISTORY_PER_PAGE );
	$page    = max( 1, absint( $page ) );
	$entries = history( $user_id, HISTORY_PER_PAGE, ( $page - 1 ) * HISTORY_PER_PAGE );
	?>
	<div class="lua-credits-summary">
		<p class="lua-credits-balance">
			<strong><?php echo esc_html( number_format_i18n( $account['balance'] ) ); ?></strong>
			<?php echo esc_html( _n( 'credit left', 'credits left', $account['balance'], 'lua-credits' ) ); ?>
		</p>
		<p><a class="wp-element-button" href="<?php echo esc_url( packs_url() ); ?>"><?php esc_html_e( 'Buy credits', 'lua-credits' ); ?></a></p>
		<p class="lua-credits-code">
			<?php esc_html_e( 'Account code', 'lua-credits' ); ?>
			<code><?php echo esc_html( $account['code'] ); ?></code>
		</p>
	</div>

	<h2><?php esc_html_e( 'History', 'lua-credits' ); ?></h2>
	<?php if ( ! $entries ) : ?>
		<p><?php esc_html_e( 'Nothing here yet. Credits you buy or spend will show up in this list.', 'lua-credits' ); ?></p>
		<?php
		return;
	endif;
	?>
	<table class="lua-credits-history">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Date', 'lua-credits' ); ?></th>
				<th scope="col"><?php esc_html_e( 'What happened', 'lua-credits' ); ?></th>
				<th scope="col" class="is-number"><?php esc_html_e( 'Credits', 'lua-credits' ); ?></th>
				<th scope="col" class="is-number"><?php esc_html_e( 'Balance', 'lua-credits' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $entries as $entry ) : ?>
				<tr>
					<td data-label="<?php esc_attr_e( 'Date', 'lua-credits' ); ?>"><?php echo esc_html( local_time( $entry->created_at ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'What happened', 'lua-credits' ); ?>"><?php echo esc_html( reason_text( $entry ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Credits', 'lua-credits' ); ?>" class="is-number"><?php echo esc_html( signed( (int) $entry->amount ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Balance', 'lua-credits' ); ?>" class="is-number"><?php echo esc_html( number_format_i18n( $entry->balance_after ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( $pages > 1 ) : ?>
		<nav class="lua-credits-pages" aria-label="<?php esc_attr_e( 'History pages', 'lua-credits' ); ?>">
			<?php if ( $page > 1 ) : ?>
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( CREDITS_ENDPOINT ) . ( $page > 2 ? ( $page - 1 ) . '/' : '' ) ); ?>"><?php esc_html_e( 'Newer', 'lua-credits' ); ?></a>
			<?php endif; ?>
			<?php if ( $page < $pages ) : ?>
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( CREDITS_ENDPOINT ) . ( $page + 1 ) . '/' ); ?>"><?php esc_html_e( 'Older', 'lua-credits' ); ?></a>
			<?php endif; ?>
		</nav>
		<?php
	endif;
}
add_action( 'woocommerce_account_' . CREDITS_ENDPOINT . '_endpoint', __NAMESPACE__ . '\render_credits_tab' );

/**
 * Mục Bản vẽ của tôi: những file đã mở khóa, tải lại lúc nào cũng được.
 */
function render_my_drawings(): void {
	$files  = unlocked_files( get_current_user_id() );
	$notice = current_notice();
	?>
	<section id="files" class="lua-files">
		<?php if ( $notice ) : ?>
			<p class="lua-files-notice is-<?php echo esc_attr( $notice['type'] ); ?>" role="<?php echo 'error' === $notice['type'] ? 'alert' : 'status'; ?>"><?php echo esc_html( $notice['text'] ); ?></p>
		<?php endif; ?>

		<?php if ( ! $files ) : ?>
			<p><?php esc_html_e( 'You have not unlocked any drawings yet. Free files do not show up here.', 'lua-credits' ); ?></p>
		<?php else : ?>
			<ul>
				<?php foreach ( $files as $file ) : ?>
					<?php
					$drawing_id = (int) $file->drawing_id;
					$title      = get_the_title( $drawing_id );
					?>
					<li>
						<div>
							<h2>
								<?php if ( is_open_drawing( $drawing_id ) ) : ?>
									<a href="<?php echo esc_url( get_permalink( $drawing_id ) ); ?>"><?php echo esc_html( $title ); ?></a>
								<?php else : ?>
									<?php echo esc_html( '' === $title ? __( 'Deleted drawing', 'lua-credits' ) : $title ); ?>
								<?php endif; ?>
							</h2>
							<p class="lua-file-note">
								<?php
								/* translators: 1: file name, for example "Full version", 2: price, 3: date. */
								echo esc_html( sprintf( __( '%1$s, %2$s, unlocked on %3$s', 'lua-credits' ), kind_label( $file->kind ), credits_text( (int) $file->credits ), local_time( $file->created_at ) ) );
								?>
							</p>
						</div>
						<div class="lua-file-action"><?php render_file_action( $drawing_id, $file->kind, true ); ?></div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<p><a href="<?php echo esc_url( drawings_url() ); ?>"><?php esc_html_e( 'Browse drawings', 'lua-credits' ); ?></a></p>
	</section>
	<?php
}
add_action( 'woocommerce_account_' . DRAWINGS_ENDPOINT . '_endpoint', __NAMESPACE__ . '\render_my_drawings' );

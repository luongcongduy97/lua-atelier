<?php
/**
 * Trang WooCommerce → Credits: tìm một tài khoản, xem lịch sử, cộng hoặc trừ bằng tay.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

const ADMIN_PAGE = 'lua-credits';

/** Quyền quản lý cửa hàng của WooCommerce. Người viết bài không có quyền này. */
const ADMIN_CAP = 'manage_woocommerce';

/** Chặn gõ nhầm thừa vài số không. */
const MAX_ADJUSTMENT = 10000;

/**
 * Thêm mục vào menu WooCommerce.
 */
function admin_menu(): void {
	add_submenu_page( 'woocommerce', __( 'Credits', 'lua-credits' ), __( 'Credits', 'lua-credits' ), ADMIN_CAP, ADMIN_PAGE, __NAMESPACE__ . '\render_admin_page' );
}
add_action( 'admin_menu', __NAMESPACE__ . '\admin_menu', 60 );

/**
 * Địa chỉ trang quản trị của một tài khoản.
 *
 * @param int                   $user_id ID người dùng, 0 là danh sách.
 * @param array<string, string> $args    Tham số thêm.
 */
function admin_url_for( int $user_id = 0, array $args = array() ): string {
	return add_query_arg( array_filter( array( 'user_id' => $user_id ) ) + $args, admin_url( 'admin.php?page=' . ADMIN_PAGE ) );
}

/**
 * Tìm tài khoản theo mã, email hoặc tên. Để trống thì lấy những tài khoản mở gần đây.
 *
 * @param string $search Từ khóa.
 * @return object[] user_id, balance, code, user_email, display_name.
 */
function find_accounts( string $search ): array {
	global $wpdb;

	$like = '%' . $wpdb->esc_like( $search ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT a.user_id, a.balance, a.code, u.user_email, u.display_name
			FROM %i a JOIN %i u ON u.ID = a.user_id
			WHERE a.code LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s
			ORDER BY a.created_at DESC LIMIT 50',
			accounts_table(),
			$wpdb->users,
			$like,
			$like,
			$like
		)
	);
}

/**
 * Chọn giữa danh sách và trang của một người.
 */
function render_admin_page(): void {
	$user_id = absint( $_GET['user_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chỉ để xem.
	$user    = $user_id ? get_userdata( $user_id ) : false;

	echo '<div class="wrap">';
	if ( $user ) {
		render_account_screen( $user );
	} else {
		render_account_list();
	}
	echo '</div>';
}

/**
 * Danh sách tài khoản và ô tìm.
 */
function render_account_list(): void {
	$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$accounts = find_accounts( $search );
	?>
	<h1><?php esc_html_e( 'Credits', 'lua-credits' ); ?></h1>
	<form method="get">
		<input type="hidden" name="page" value="<?php echo esc_attr( ADMIN_PAGE ); ?>">
		<p>
			<label for="lua-credits-search"><?php esc_html_e( 'Account code, email or name', 'lua-credits' ); ?></label>
			<input type="search" id="lua-credits-search" name="s" value="<?php echo esc_attr( $search ); ?>">
			<?php submit_button( __( 'Search', 'lua-credits' ), 'secondary', '', false ); ?>
		</p>
	</form>
	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Customer', 'lua-credits' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Email', 'lua-credits' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Account code', 'lua-credits' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Balance', 'lua-credits' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! $accounts ) : ?>
				<tr><td colspan="4"><?php esc_html_e( 'No accounts found. An account opens when a customer signs up or first looks at their balance.', 'lua-credits' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $accounts as $account ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( admin_url_for( (int) $account->user_id ) ); ?>"><strong><?php echo esc_html( $account->display_name ); ?></strong></a></td>
					<td><?php echo esc_html( $account->user_email ); ?></td>
					<td><code><?php echo esc_html( $account->code ); ?></code></td>
					<td><?php echo esc_html( number_format_i18n( $account->balance ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Số dư, biểu mẫu cộng trừ và lịch sử của một người.
 *
 * @param \WP_User $user Người dùng.
 */
function render_account_screen( \WP_User $user ): void {
	$account = account( $user->ID );
	$results = array(
		'done'    => array( 'success', __( 'Balance updated.', 'lua-credits' ) ),
		'repeat'  => array( 'info', __( 'This change was already saved, so nothing was added twice.', 'lua-credits' ) ),
		'short'   => array( 'error', __( 'The customer does not have that many credits. Nothing was changed.', 'lua-credits' ) ),
		'invalid' => array( 'error', __( 'Enter a whole number other than 0 and a reason.', 'lua-credits' ) ),
		'error'   => array( 'error', __( 'The database refused the change. Nothing was saved. See the WooCommerce log.', 'lua-credits' ) ),
	);
	$result  = $results[ sanitize_key( $_GET['result'] ?? '' ) ] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<p><a href="<?php echo esc_url( admin_url_for() ); ?>">&larr; <?php esc_html_e( 'All accounts', 'lua-credits' ); ?></a></p>
	<h1><?php echo esc_html( $user->display_name ); ?></h1>
	<?php
	if ( $result ) {
		wp_admin_notice( esc_html( $result[1] ), array( 'type' => $result[0] ) );
	}
	?>
	<p>
		<?php echo esc_html( $user->user_email ); ?> ·
		<code><?php echo esc_html( $account['code'] ); ?></code> ·
		<strong><?php echo esc_html( credits_text( $account['balance'] ) ); ?></strong>
	</p>

	<h2><?php esc_html_e( 'Add or remove credits', 'lua-credits' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="lua_credits_adjust">
		<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
		<?php // Mỗi lần mở trang có một mã riêng. Bấm hai lần hoặc gửi lại biểu mẫu thì mã trùng, sổ không ghi thêm. ?>
		<input type="hidden" name="request_id" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
		<?php wp_nonce_field( 'lua_credits_adjust_' . $user->ID ); ?>
		<table class="form-table">
			<tr>
				<th scope="row"><label for="lua-credits-amount"><?php esc_html_e( 'Credits', 'lua-credits' ); ?></label></th>
				<td>
					<input type="number" id="lua-credits-amount" name="amount" step="1" min="<?php echo esc_attr( (string) -MAX_ADJUSTMENT ); ?>" max="<?php echo esc_attr( (string) MAX_ADJUSTMENT ); ?>" required aria-describedby="lua-credits-amount-help">
					<p class="description" id="lua-credits-amount-help"><?php esc_html_e( 'Use a minus sign to remove credits, for example -3.', 'lua-credits' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="lua-credits-note"><?php esc_html_e( 'Reason', 'lua-credits' ); ?></label></th>
				<td>
					<input type="text" id="lua-credits-note" name="note" class="regular-text" maxlength="200" required aria-describedby="lua-credits-note-help">
					<p class="description" id="lua-credits-note-help"><?php esc_html_e( 'The customer sees this in their history.', 'lua-credits' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'Save change', 'lua-credits' ) ); ?>
	</form>

	<h2><?php esc_html_e( 'History', 'lua-credits' ); ?></h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Date', 'lua-credits' ); ?></th>
				<th scope="col"><?php esc_html_e( 'What happened', 'lua-credits' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Credits', 'lua-credits' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Balance', 'lua-credits' ); ?></th>
				<th scope="col"><?php esc_html_e( 'By', 'lua-credits' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( history( $user->ID, 100 ) as $entry ) : ?>
				<?php
				$order = $entry->order_id ? wc_get_order( $entry->order_id ) : null;
				$actor = $entry->actor_id ? get_userdata( (int) $entry->actor_id ) : null;
				?>
				<tr>
					<td><?php echo esc_html( local_time( $entry->created_at ) ); ?></td>
					<td>
						<?php if ( $order ) : ?>
							<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>"><?php echo esc_html( reason_text( $entry ) ); ?></a>
						<?php else : ?>
							<?php echo esc_html( reason_text( $entry ) ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( signed( (int) $entry->amount ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $entry->balance_after ) ); ?></td>
					<td><?php echo esc_html( $actor ? $actor->display_name : '–' ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Lưu một lần cộng trừ bằng tay, rồi chuyển về trang của người đó.
 */
function save_adjustment(): void {
	$user_id = absint( $_POST['user_id'] ?? 0 );
	if ( ! current_user_can( ADMIN_CAP ) ) {
		wp_die( esc_html__( 'You are not allowed to change credits.', 'lua-credits' ), 403 );
	}
	check_admin_referer( 'lua_credits_adjust_' . $user_id );

	$amount  = filter_var( wp_unslash( $_POST['amount'] ?? '' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => -MAX_ADJUSTMENT, 'max_range' => MAX_ADJUSTMENT ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Arrays
	$note    = sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) );
	$request = sanitize_key( $_POST['request_id'] ?? '' );

	if ( ! $amount || '' === $note || ! wp_is_uuid( $request ) || ! get_userdata( $user_id ) ) {
		$result = 'invalid';
	} else {
		try {
			$status = record(
				$user_id,
				$amount,
				'adjust',
				"adjust:$request",
				array(
					'actor_id' => get_current_user_id(),
					'note'     => $note,
				)
			)['status'];
			$result = 'duplicate' === $status ? 'repeat' : $status;
		} catch ( Ledger_Exception $error ) {
			wc_get_logger()->error( $error->getMessage(), array( 'source' => 'lua-credits' ) );
			$result = 'error';
		}
	}

	wp_safe_redirect( admin_url_for( $user_id, array( 'result' => $result ) ) );
	exit;
}
add_action( 'admin_post_lua_credits_adjust', __NAMESPACE__ . '\save_adjustment' );

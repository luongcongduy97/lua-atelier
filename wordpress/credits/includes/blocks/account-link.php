<?php
/**
 * Link tới tài khoản: kèm số dư khi đã đăng nhập.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

$user_id = get_current_user_id();
$url     = wc_get_page_permalink( 'myaccount' );
$text    = __( 'Account', 'lua-credits' );

if ( $user_id ) {
	try {
		$text = credits_text( balance( $user_id ) );
		$url  = wc_get_account_endpoint_url( CREDITS_ENDPOINT );
	} catch ( Ledger_Exception $error ) {
		// Đầu trang có mặt ở mọi trang: thà mất con số còn hơn hỏng cả trang.
		wc_get_logger()->error( $error->getMessage(), array( 'source' => 'lua-credits' ) );
	}
}
?>
<p <?php echo get_block_wrapper_attributes( array( 'class' => 'lua-credits-link' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<a href="<?php echo esc_url( $url ); ?>">
		<?php if ( $user_id ) : ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Your account:', 'lua-credits' ); ?></span>
		<?php endif; ?>
		<?php echo esc_html( $text ); ?>
	</a>
</p>

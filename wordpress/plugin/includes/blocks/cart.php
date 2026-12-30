<?php
/**
 * Giỏ hàng đầy đủ, đặt trong trang /gio-hang/.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

Shopify\enqueue_cart_script();
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'lua-cart' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> data-wp-interactive="<?php echo esc_attr( Shopify\STORE ); ?>" data-wp-init="callbacks.load">
	<noscript><p><?php esc_html_e( 'Giỏ hàng cần JavaScript. Bạn bật lại JavaScript rồi tải lại trang nhé.', 'lua-atelier' ); ?></p></noscript>
	<?php echo Shopify\cart_contents(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>

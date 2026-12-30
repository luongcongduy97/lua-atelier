<?php
/**
 * Nút "Giỏ (0)" trên đầu trang. Là link thật tới trang giỏ hàng, nên không có JavaScript vẫn đi được.
 * Có JavaScript thì bấm vào sẽ mở ngăn kéo.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

Shopify\enqueue_cart_script();
?>
<p <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?> data-wp-interactive="<?php echo esc_attr( Shopify\STORE ); ?>" data-wp-init="callbacks.start" data-wp-on-window--pageshow="callbacks.restore">
	<a href="<?php echo esc_url( home_url( '/gio-hang/' ) ); ?>" data-wp-on--click="actions.open"><?php esc_html_e( 'Giỏ', 'lua-atelier' ); ?> (<span data-wp-text="state.count">0</span>)</a>
</p>

<?php
/**
 * Mục "Lưu ý" của một thành phần.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$caution = (string) get_post_meta( $post_id, 'lua_caution', true );

if ( '' === $caution ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<h2><?php esc_html_e( 'Lưu ý', 'lua-atelier' ); ?></h2>
	<?php echo wp_kses_post( wpautop( esc_html( $caution ) ) ); ?>
</section>

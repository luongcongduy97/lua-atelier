<?php
/**
 * Một dòng ghi nguồn dưới ảnh đại diện.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$image_id = (int) get_post_thumbnail_id( $post_id );
$credit   = $image_id ? (string) get_post_meta( $image_id, 'lua_credit', true ) : '';

if ( '' === $credit ) {
	return;
}

$license = (string) get_post_meta( $image_id, 'lua_license', true );
$source  = (string) get_post_meta( $image_id, 'lua_source_url', true );
$text    = '' === $license ? $credit : "$credit. $license";
?>
<p <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php esc_html_e( 'Ảnh:', 'lua-atelier' ); ?>
	<?php if ( '' !== $source ) : ?>
		<a href="<?php echo esc_url( $source ); ?>" rel="noopener"><?php echo esc_html( $text ); ?></a>
	<?php else : ?>
		<?php echo esc_html( $text ); ?>
	<?php endif; ?>
</p>

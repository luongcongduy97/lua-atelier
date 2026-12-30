<?php
/**
 * Danh sách món đồ trong bộ ảnh: chọn size, mua lẻ hoặc mua trọn bộ.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$hotspots = get_post_meta( $post_id, 'lua_hotspots', true );
if ( ! is_array( $hotspots ) || ! $hotspots ) {
	return;
}

$html = Shopify\render_bundle(
	array_map(
		static fn( array $spot ): array => array(
			'handle' => $spot['handle'],
			'title'  => $spot['label'],
		),
		$hotspots
	)
);
if ( '' === $html ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<h2><?php esc_html_e( 'Trong bộ ảnh', 'lua-atelier' ); ?></h2>
	<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</section>

<?php
/**
 * Tên các món đồ trong bộ ảnh. Giai đoạn 4 sẽ biến chúng thành điểm bấm trên ảnh.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$hotspots = get_post_meta( $post_id, 'lua_hotspots', true );

if ( ! is_array( $hotspots ) || ! $hotspots ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<h2><?php esc_html_e( 'Trong bộ ảnh', 'lua-atelier' ); ?></h2>
	<ul>
		<?php foreach ( $hotspots as $hotspot ) : ?>
			<li><?php echo esc_html( $hotspot['label'] ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>

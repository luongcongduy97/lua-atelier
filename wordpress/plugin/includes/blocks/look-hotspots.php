<?php
/**
 * Điểm bấm phủ lên ảnh chính của bộ ảnh. Khối này đặt ngay sau ảnh, trong cùng một khung.
 *
 * Mỗi điểm là một nút thật, nên dùng được bằng phím Tab và Enter. Điểm đầu tiên mở sẵn để người
 * xem hiểu ngay rằng ảnh bấm được, kể cả khi không có JavaScript.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$hotspots = get_post_meta( $post_id, 'lua_hotspots', true );
if ( ! is_array( $hotspots ) || ! $hotspots || ! has_post_thumbnail( $post_id ) ) {
	return;
}

$products = Shopify\get_products( array_column( $hotspots, 'handle' ) );
// Món cửa hàng không còn bán thì bỏ điểm bấm. Chưa hỏi được Shopify thì vẫn giữ.
$hotspots = array_values( array_filter( $hotspots, static fn( array $spot ): bool => ! array_key_exists( $spot['handle'], $products ) || $products[ $spot['handle'] ] ) );
if ( ! $hotspots ) {
	return;
}

$image = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'full' );
$ratio = $image && $image[1] ? $image[2] / $image[1] : 1.25;

enqueue_look_script( $hotspots[0]['handle'] );
?>
<ul <?php echo get_block_wrapper_attributes( array( 'class' => 'lua-hotspots' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> data-wp-interactive="lua-atelier/look" aria-label="<?php esc_attr_e( 'Món đồ trong ảnh', 'lua-atelier' ); ?>">
	<?php
	foreach ( $hotspots as $index => $spot ) :
		$place    = place_label( $spot, $hotspots, $ratio );
		$label_id = 'nhan-' . $spot['handle'];
		$product  = $products[ $spot['handle'] ] ?? null;
		?>
		<li
			class="lua-hotspot<?php echo 0 === $index ? ' is-active' : ''; ?>"
			<?php echo wp_interactivity_data_wp_context( array( 'handle' => $spot['handle'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			data-wp-class--is-active="state.isActive"
			data-wp-on--keydown="actions.closeOnEscape"
		>
			<svg class="lua-thread" viewBox="0 0 100 <?php echo (float) ( 100 * $ratio ); ?>" aria-hidden="true" focusable="false"><path pathLength="1" d="<?php echo esc_attr( $place['path'] ); ?>"/><path pathLength="1" d="<?php echo esc_attr( $place['path'] ); ?>"/></svg>
			<button
				type="button"
				class="lua-dot"
				style="left:<?php echo (float) $spot['x']; ?>%;top:<?php echo (float) $spot['y']; ?>%"
				aria-label="<?php echo esc_attr( $spot['label'] ); ?>"
				aria-controls="<?php echo esc_attr( $label_id ); ?>"
				aria-expanded="<?php echo 0 === $index ? 'true' : 'false'; ?>"
				data-wp-bind--aria-expanded="state.isActive"
				data-wp-on--click="actions.toggle"
			></button>
			<div
				id="<?php echo esc_attr( $label_id ); ?>"
				class="lua-hotspot-label"
				style="<?php echo esc_attr( $place['side'] . ':' . LABEL_MARGIN . '%;' . $place['edge'] . ':' . $place['offset'] . '%' ); ?>"
				<?php echo 0 === $index ? '' : 'hidden'; ?>
				data-wp-bind--hidden="!state.isActive"
			>
				<p class="lua-product-title"><?php echo esc_html( $spot['label'] ); ?></p>
				<?php if ( $product ) : ?>
					<p><?php echo esc_html( $product['price'] ); ?></p>
				<?php endif; ?>
				<a href="#mon-<?php echo esc_attr( $spot['handle'] ); ?>" data-wp-on--click="actions.goToItem"><?php esc_html_e( 'Chọn món này', 'lua-atelier' ); ?></a>
			</div>
		</li>
	<?php endforeach; ?>
</ul>

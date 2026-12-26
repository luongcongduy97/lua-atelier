<?php
/**
 * Mục "Nguồn tham khảo" của một thành phần.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$sources = get_post_meta( $post_id, 'lua_sources', true );

if ( ! is_array( $sources ) || ! $sources ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<h2><?php esc_html_e( 'Nguồn tham khảo', 'lua-atelier' ); ?></h2>
	<ul>
		<?php foreach ( $sources as $source ) : ?>
			<li>
				<?php if ( '' !== $source['url'] ) : ?>
					<a href="<?php echo esc_url( $source['url'] ); ?>" rel="noopener"><?php echo esc_html( $source['title'] ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $source['title'] ); ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>

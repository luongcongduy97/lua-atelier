<?php
/**
 * Sản phẩm có chứa một thành phần. Dữ liệu đến từ metafield `custom.ingredients` bên Shopify.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$handles = Shopify\handles_with_ingredient( (string) get_post_field( 'post_name', $post_id ) );
$html    = $handles ? Shopify\render_products(
	array_map(
		static fn( string $handle ): array => array(
			'handle' => $handle,
			'title'  => '',
		),
		array_slice( $handles, 0, 4 )
	)
) : '';

if ( '' === $html ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<h2><?php esc_html_e( 'Sản phẩm có thành phần này', 'lua-atelier' ); ?></h2>
	<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</section>

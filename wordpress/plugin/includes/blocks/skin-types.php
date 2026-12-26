<?php
/**
 * Các loại da hợp với một thành phần.
 *
 * Không dùng được khối Post Terms có sẵn: nó bỏ qua taxonomy không có trang riêng.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$terms = get_the_terms( $post_id, SKIN_TYPE );

if ( ! is_array( $terms ) ) {
	return;
}

$links = array_map(
	static fn( \WP_Term $term ): string => sprintf( '<a href="%s">%s</a>', esc_url( get_term_link( $term ) ), esc_html( $term->name ) ),
	$terms
);
?>
<p <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo wp_kses_post( implode( ', ', $links ) ); ?></p>

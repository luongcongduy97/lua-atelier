<?php
/**
 * Link tới các chuyên mục con. Ở trang chuyên mục con thì hiện các mục cùng cấp.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

if ( ! is_category() ) {
	return;
}

$current  = get_queried_object();
$parent   = $current->parent ? get_category( $current->parent ) : $current;
$children = get_categories(
	array(
		'parent'     => $parent->term_id,
		'hide_empty' => false,
		'orderby'    => 'term_id',
	)
);

if ( ! $children ) {
	return;
}
?>
<nav <?php echo get_block_wrapper_attributes( array( 'aria-label' => $parent->name ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<ul>
		<li>
			<a href="<?php echo esc_url( get_category_link( $parent ) ); ?>"<?php echo $parent->term_id === $current->term_id ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Tất cả', 'lua-atelier' ); ?></a>
		</li>
		<?php foreach ( $children as $child ) : ?>
			<li>
				<a href="<?php echo esc_url( get_category_link( $child ) ); ?>"<?php echo $child->term_id === $current->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $child->name ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>

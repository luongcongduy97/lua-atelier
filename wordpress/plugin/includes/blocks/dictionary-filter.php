<?php
/**
 * Bộ lọc từ điển.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$filters    = current_filters();
$available  = available_letter_codes( $filters['skin_type'] );
$skin_types = get_terms(
	array(
		'taxonomy' => SKIN_TYPE,
		'orderby'  => 'term_id',
	)
);
$total      = is_post_type_archive( INGREDIENT ) ? (int) $GLOBALS['wp_query']->found_posts : 0;
$summary    = describe_filters();
?>
<div <?php echo get_block_wrapper_attributes( array( 'id' => FILTER_ANCHOR ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<nav aria-label="<?php esc_attr_e( 'Lọc theo chữ cái', 'lua-atelier' ); ?>">
		<ul class="lua-letters">
			<li>
				<a href="<?php echo esc_url( dictionary_url( '', $filters['skin_type'] ) ); ?>"<?php echo '' === $filters['letter'] ? ' aria-current="true"' : ''; ?>><?php esc_html_e( 'Tất cả', 'lua-atelier' ); ?></a>
			</li>
			<?php
			foreach ( mb_str_split( LETTERS ) as $letter ) :
				$has_items = isset( $available[ letter_code( $letter ) ] );
				if ( ! $has_items && str_contains( FOREIGN_LETTERS, $letter ) ) {
					continue;
				}
				$label = mb_strtoupper( $letter, 'UTF-8' );
				?>
				<li>
					<?php if ( $has_items || $letter === $filters['letter'] ) : ?>
						<a href="<?php echo esc_url( dictionary_url( $letter, $filters['skin_type'] ) ); ?>"<?php echo $letter === $filters['letter'] ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $label ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<nav aria-label="<?php esc_attr_e( 'Lọc theo loại da', 'lua-atelier' ); ?>">
		<ul class="lua-skin-types">
			<li>
				<a href="<?php echo esc_url( dictionary_url( $filters['letter'] ) ); ?>"<?php echo '' === $filters['skin_type'] ? ' aria-current="true"' : ''; ?>><?php esc_html_e( 'Mọi loại da', 'lua-atelier' ); ?></a>
			</li>
			<?php foreach ( is_array( $skin_types ) ? $skin_types : array() as $skin_type ) : ?>
				<li>
					<a href="<?php echo esc_url( dictionary_url( $filters['letter'], $skin_type->slug ) ); ?>"<?php echo $skin_type->slug === $filters['skin_type'] ? ' aria-current="true"' : ''; ?>>
						<?php
						/* translators: %s: loại da viết thường, ví dụ "khô" */
						echo esc_html( sprintf( __( 'Da %s', 'lua-atelier' ), mb_strtolower( $skin_type->name, 'UTF-8' ) ) );
						?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<p class="lua-filter-summary">
		<?php
		/* translators: %s: số lượng thành phần */
		echo esc_html( sprintf( __( '%s thành phần', 'lua-atelier' ), number_format_i18n( $total ) ) );
		if ( '' !== $summary ) {
			echo esc_html( ', ' . $summary );
			?>
			<a href="<?php echo esc_url( dictionary_url() ); ?>"><?php esc_html_e( 'Bỏ lọc', 'lua-atelier' ); ?></a>
			<?php
		}
		?>
	</p>
</div>

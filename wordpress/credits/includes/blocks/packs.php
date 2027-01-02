<?php
/**
 * Danh sách gói tín dụng.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

$packs   = packs();
$drawing = return_drawing();
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'lua-credits-packs' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
<?php if ( is_demo() ) : ?>
	<p class="lua-credits-demo-note"><?php echo esc_html( demo_notice() ); ?></p>
<?php endif; ?>
<?php if ( $drawing ) : ?>
	<p class="lua-credits-return">
		<?php
		/* translators: %s: drawing title. */
		echo esc_html( sprintf( __( 'After paying, you can go straight back to “%s”.', 'lua-credits' ), get_the_title( $drawing ) ) );
		?>
	</p>
<?php endif; ?>
<?php if ( ! $packs ) : ?>
	<p><?php esc_html_e( 'No packs are on sale right now.', 'lua-credits' ); ?></p>
<?php else : ?>
	<ul>
		<?php
		foreach ( $packs as $pack ) :
			$credits = pack_credits( $pack );
			$price   = (float) wc_get_price_to_display( $pack );
			$label   = credits_text( $credits );
			?>
			<li>
				<h2><?php echo esc_html( $label ); ?></h2>
				<p class="lua-credits-price"><?php echo wp_kses_post( wc_price( $price ) ); ?></p>
				<p class="lua-credits-unit">
					<?php
					/* translators: %s: price of one credit. */
					echo wp_kses_post( sprintf( __( '%s per credit', 'lua-credits' ), wc_price( $price / $credits ) ) );
					?>
				</p>
				<?php if ( $pack->get_short_description() ) : ?>
					<p class="lua-credits-about"><?php echo esc_html( wp_strip_all_tags( $pack->get_short_description() ) ); ?></p>
				<?php endif; ?>
				<p>
					<?php
					/* translators: %s: pack size, for example "12 credits". */
					$buy_text = sprintf( __( 'Buy %s', 'lua-credits' ), $label );
					?>
					<a class="wp-element-button" rel="nofollow" href="<?php echo esc_url( buy_url( $pack, $drawing ) ); ?>"><?php echo esc_html( $buy_text ); ?></a>
				</p>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
</div>

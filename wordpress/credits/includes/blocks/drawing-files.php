<?php
/**
 * Khung tải về của một bản vẽ: hai file, giá và nút bấm.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

$drawing_id = (int) get_the_ID();
$user_id    = get_current_user_id();
$notice     = current_notice();
$files      = array_filter( array_combine( KINDS, array_map( static fn( string $kind ): ?array => drawing_file( $drawing_id, $kind ), KINDS ) ) );

if ( DRAWING !== get_post_type( $drawing_id ) ) {
	return;
}
?>
<section id="files" aria-labelledby="lua-files-title" class="lua-files wp-block-lua-credits-drawing-files">
	<h2 id="lua-files-title"><?php esc_html_e( 'Download', 'lua-credits' ); ?></h2>

	<?php if ( $notice ) : ?>
		<p class="lua-files-notice is-<?php echo esc_attr( $notice['type'] ); ?>" role="<?php echo 'error' === $notice['type'] ? 'alert' : 'status'; ?>"><?php echo esc_html( $notice['text'] ); ?></p>
	<?php endif; ?>

	<?php if ( ! $files ) : ?>
		<p><?php esc_html_e( 'The files are not ready yet.', 'lua-credits' ); ?></p>
	<?php else : ?>
		<ul>
			<?php foreach ( $files as $kind => $file ) : ?>
				<?php $cost = file_cost( $drawing_id, $kind ); ?>
				<li>
					<div>
						<h3><?php echo esc_html( kind_label( $kind ) ); ?></h3>
						<p class="lua-file-cost">
							<?php
							if ( $user_id && $cost && has_unlocked( $user_id, $drawing_id, $kind ) ) {
								esc_html_e( 'Unlocked', 'lua-credits' );
							} else {
								echo esc_html( $cost ? credits_text( $cost ) : __( 'Free', 'lua-credits' ) );
							}
							?>
						</p>
						<p class="lua-file-note">
							<?php
							/* translators: 1: file type, 2: width in pixels, 3: height in pixels, 4: file size. */
							echo esc_html( sprintf( __( '%1$s, %2$s × %3$s pixels, %4$s', 'lua-credits' ), strtoupper( FILE_TYPES[ $file['type'] ] ), number_format_i18n( $file['width'] ), number_format_i18n( $file['height'] ), size_format( $file['size'] ) ) );
							?>
						</p>
					</div>
					<div class="lua-file-action"><?php render_file_action( $drawing_id, $kind ); ?></div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $user_id ) : ?>
			<p class="lua-file-note">
				<?php
				/* translators: %s: balance, for example "12 credits". */
				echo esc_html( sprintf( __( 'You have %s.', 'lua-credits' ), credits_text( balance( $user_id ) ) ) );
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>
</section>

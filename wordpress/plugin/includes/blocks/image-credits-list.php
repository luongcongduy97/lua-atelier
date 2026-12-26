<?php
/**
 * Trang Nguồn ảnh: tự lấy từ thư viện nên không bao giờ thiếu ảnh mới thêm.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$images = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image',
		'posts_per_page' => 200,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'meta_key'       => 'lua_credit', // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);

if ( ! $images ) {
	return;
}
?>
<ul <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php
	foreach ( $images as $image ) :
		$source  = (string) get_post_meta( $image->ID, 'lua_source_url', true );
		$license = (string) get_post_meta( $image->ID, 'lua_license', true );
		?>
		<li>
			<?php echo wp_get_attachment_image( $image->ID, 'medium', false, array( 'sizes' => '96px' ) ); ?>
			<div>
				<strong><?php echo esc_html( $image->post_title ); ?></strong>
				<p><?php echo esc_html( get_post_meta( $image->ID, 'lua_credit', true ) ); ?></p>
				<?php if ( '' !== $image->post_content ) : ?>
					<p><?php echo esc_html( $image->post_content ); ?></p>
				<?php endif; ?>
				<p>
					<?php echo esc_html( $license ); ?>
					<?php if ( '' !== $source ) : ?>
						<a href="<?php echo esc_url( $source ); ?>" rel="noopener">
							<?php
							/* translators: %s: tên ảnh */
							echo wp_kses( sprintf( __( 'Xem bản gốc<span class="screen-reader-text">: %s</span>', 'lua-atelier' ), esc_html( $image->post_title ) ), array( 'span' => array( 'class' => array() ) ) );
							?>
						</a>
					<?php endif; ?>
				</p>
			</div>
		</li>
	<?php endforeach; ?>
</ul>

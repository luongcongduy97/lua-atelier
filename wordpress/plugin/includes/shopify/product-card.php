<?php
/**
 * Một thẻ sản phẩm, dùng chung cho khối Sản phẩm và trang thành phần.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

/**
 * In danh sách thẻ sản phẩm.
 *
 * @param array<int, array{handle: string, title: string}> $items Món cần hiện, theo thứ tự. Tên là bản lưu trong bài.
 */
function render_products( array $items ): string {
	$products = get_products( array_column( $items, 'handle' ) );
	$is_live  = 'live' === mode();
	$cards    = array();

	foreach ( $items as $item ) {
		$handle = $item['handle'];
		if ( ! empty( $products[ $handle ] ) ) {
			$cards[] = product_card( $products[ $handle ] );
		} elseif ( ! array_key_exists( $handle, $products ) && '' !== $item['title'] ) {
			// Chưa hỏi được Shopify: hiện tên đã lưu trong bài và link tới cửa hàng.
			$cards[] = sprintf(
				'<p class="lua-product-title">%s</p><p class="lua-product-note">%s</p>',
				title_link( $item['title'], shop_url( "/products/$handle" ) ),
				esc_html__( 'Giá đang tạm chưa xem được.', 'lua-atelier' )
			);
		} elseif ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			// Món đã bị gỡ khỏi cửa hàng. Người đọc không cần biết, người viết thì cần.
			$cards[] = '<p class="lua-product-note">' . esc_html(
				sprintf(
					/* translators: %s: tên sản phẩm. */
					$is_live ? __( '“%s” không có trên kênh Headless. Người đọc sẽ không thấy món này.', 'lua-atelier' ) : __( '“%s” không có trong dữ liệu giả. Người đọc sẽ không thấy món này.', 'lua-atelier' ),
					$item['title']
				)
			) . '</p>';
		}
	}

	if ( ! $cards ) {
		return '';
	}

	enqueue_cart_script();

	return sprintf(
		'<ul class="lua-products%s" data-wp-interactive="%s">%s</ul>',
		1 === count( $cards ) ? ' is-single' : '',
		esc_attr( STORE ),
		'<li class="lua-product">' . implode( '</li><li class="lua-product">', $cards ) . '</li>'
	);
}

/**
 * Tên sản phẩm, có link khi có cửa hàng để dẫn tới.
 *
 * @param string $title Tên.
 * @param string $url   Địa chỉ, hoặc rỗng.
 */
function title_link( string $title, string $url ): string {
	return '' === $url ? esc_html( $title ) : sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $title ) );
}

/**
 * HTML bên trong một thẻ.
 *
 * @param array $product Sản phẩm ở dạng chung.
 */
function product_card( array $product ): string {
	$image     = $product['image'];
	$variants  = $product['variants'];
	$available = array_values( array_filter( $variants, static fn( array $variant ): bool => $variant['available'] ) );
	$context   = array( 'variantId' => $available[0]['id'] ?? '' );

	ob_start();
	?>
	<div class="lua-product-image">
		<?php if ( $image ) : ?>
			<img
				src="<?php echo esc_url( $image['src'] ); ?>"
				srcset="<?php echo esc_url( $image['src'] ); ?> 1x, <?php echo esc_url( $image['src_large'] ); ?> 2x"
				alt="<?php echo esc_attr( $image['alt'] ); ?>"
				width="<?php echo (int) $image['width']; ?>"
				height="<?php echo (int) $image['height']; ?>"
				loading="lazy"
				decoding="async"
			>
		<?php endif; ?>
	</div>
	<div class="lua-product-text" <?php echo wp_interactivity_data_wp_context( $context, STORE ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<p class="lua-product-title"><?php echo title_link( $product['title'], $product['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		<p class="lua-product-price">
			<?php
			/* translators: %s: giá thấp nhất. */
			echo esc_html( $product['price_varies'] ? sprintf( __( 'Từ %s', 'lua-atelier' ), $product['price'] ) : $product['price'] );
			?>
		</p>

		<?php if ( ! $available ) : ?>
			<p class="lua-product-note"><?php esc_html_e( 'Hết hàng', 'lua-atelier' ); ?></p>
		<?php else : ?>
			<?php if ( count( $variants ) > 1 ) : ?>
				<label class="lua-product-options">
					<?php /* translators: %s: tên sản phẩm. */ ?>
					<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Phân loại của %s', 'lua-atelier' ), $product['title'] ) ); ?></span>
					<select>
						<?php foreach ( $variants as $variant ) : ?>
							<option value="<?php echo esc_attr( $variant['id'] ); ?>" <?php disabled( ! $variant['available'] ); ?> <?php selected( $variant['id'], $context['variantId'] ); ?>>
								<?php
								echo esc_html(
									$variant['title']
									. ( $product['price_varies'] ? ', ' . $variant['price'] : '' )
									. ( $variant['available'] ? '' : __( ' (hết hàng)', 'lua-atelier' ) )
								);
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<button type="button" class="lua-product-add wp-element-button" data-wp-on--click="actions.add" data-wp-bind--aria-disabled="state.isBusy">
				<?php esc_html_e( 'Thêm vào giỏ', 'lua-atelier' ); ?><span class="screen-reader-text">: <?php echo esc_html( $product['title'] ); ?></span>
			</button>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

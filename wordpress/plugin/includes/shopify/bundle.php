<?php
/**
 * Một bộ sản phẩm: chọn từng món, mua lẻ hoặc mua trọn bộ trong một lần bấm.
 *
 * Dùng cho Shop the look và kết quả trắc nghiệm da. Khác với thẻ sản phẩm trong bài, ở đây không
 * chọn sẵn size: mua cả bộ mà mặc định size S thì khách rất dễ mua nhầm.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

/**
 * In một bộ sản phẩm.
 *
 * @param array<int, array{handle: string, title: string, step?: string, note?: string}> $items Các món theo thứ tự.
 * @param bool                                                                           $with_images Có ảnh nhỏ hay không.
 */
function render_bundle( array $items, bool $with_images = false ): string {
	$products = get_products( array_column( $items, 'handle' ) );
	$rows     = array();
	$buyable  = array();
	$known    = 0;

	foreach ( $items as $item ) {
		$handle  = $item['handle'];
		$product = $products[ $handle ] ?? null;
		if ( ! $product && array_key_exists( $handle, $products ) ) {
			continue; // Cửa hàng không còn bán món này.
		}

		if ( $product ) {
			++$known;
		}
		if ( $product && $product['available'] ) {
			$buyable[] = $product;
		}
		$rows[] = bundle_row( $item, $product, $with_images );
	}

	if ( ! $rows ) {
		return '';
	}
	if ( ! $known ) {
		$rows[] = '<li class="lua-product-note">' . esc_html__( 'Giá đang tạm chưa xem được.', 'lua-atelier' ) . '</li>';
	}

	enqueue_cart_script();

	return sprintf(
		'<div class="lua-bundle%s" data-wp-interactive="%s" %s data-wp-on--change="actions.clearError"><ul>%s</ul>%s<p class="lua-bundle-error" role="alert" data-wp-text="context.error"></p></div>',
		$with_images ? ' has-images' : '',
		esc_attr( STORE ),
		wp_interactivity_data_wp_context( array( 'error' => '' ) ),
		implode( '', $rows ),
		count( $buyable ) > 1 ? buy_all_button( $buyable, count( $buyable ) === count( $items ) ) : ''
	);
}

/**
 * Một dòng trong bộ.
 *
 * @param array      $item        Món, như mô tả ở render_bundle().
 * @param array|null $product     Sản phẩm, hoặc null khi chưa hỏi được Shopify.
 * @param bool       $with_images Có ảnh nhỏ hay không.
 */
function bundle_row( array $item, ?array $product, bool $with_images ): string {
	$title    = $product['title'] ?? $item['title'];
	$url      = $product ? $product['url'] : shop_url( '/products/' . $item['handle'] );
	$variants = $product['variants'] ?? array();
	$single   = 1 === count( $variants );

	ob_start();
	?>
	<li id="mon-<?php echo esc_attr( $item['handle'] ); ?>" class="lua-product lua-bundle-item" <?php echo $single ? 'data-variant-id="' . esc_attr( $variants[0]['id'] ) . '"' : ''; ?>>
		<?php if ( $with_images && $product && $product['image'] ) : ?>
			<img class="lua-bundle-image" src="<?php echo esc_url( $product['image']['src'] ); ?>" alt="" width="<?php echo (int) $product['image']['width']; ?>" height="<?php echo (int) $product['image']['height']; ?>" loading="lazy" decoding="async">
		<?php endif; ?>
		<div class="lua-bundle-text">
			<?php if ( isset( $item['step'] ) ) : ?>
				<p class="lua-bundle-step"><?php echo esc_html( $item['step'] ); ?></p>
			<?php endif; ?>
			<p class="lua-product-title"><?php echo title_link( $title, $url ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<?php if ( $product ) : ?>
				<p class="lua-product-price">
					<?php
					/* translators: %s: giá thấp nhất. */
					echo esc_html( $product['price_varies'] ? sprintf( __( 'Từ %s', 'lua-atelier' ), $product['price'] ) : $product['price'] );
					?>
				</p>
			<?php endif; ?>
			<?php if ( isset( $item['note'] ) ) : ?>
				<p class="lua-product-note"><?php echo esc_html( $item['note'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $product && ! $product['available'] ) : ?>
			<p class="lua-product-note"><?php esc_html_e( 'Hết hàng', 'lua-atelier' ); ?></p>
		<?php elseif ( $product ) : ?>
			<div class="lua-bundle-actions">
				<?php echo $single ? '' : variant_select( $product ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<button type="button" class="lua-outline-button" data-wp-on--click="actions.add" data-wp-bind--aria-disabled="state.isBusy">
					<?php esc_html_e( 'Thêm', 'lua-atelier' ); ?><span class="screen-reader-text"> <?php echo esc_html( $title ); ?> <?php esc_html_e( 'vào giỏ', 'lua-atelier' ); ?></span>
				</button>
			</div>
		<?php endif; ?>
	</li>
	<?php
	return (string) ob_get_clean();
}

/**
 * Nút mua trọn bộ, kèm tổng tiền.
 *
 * @param array $products    Các sản phẩm còn hàng.
 * @param bool  $is_complete Cả bộ đều còn hàng hay không.
 */
function buy_all_button( array $products, bool $is_complete ): string {
	$total = format_money( array_sum( array_column( $products, 'amount' ) ) );
	$label = $is_complete
		? __( 'Mua trọn bộ', 'lua-atelier' )
		/* translators: %d: số món. */
		: sprintf( __( 'Mua %d món còn hàng', 'lua-atelier' ), count( $products ) );

	return sprintf(
		'<button type="button" class="wp-element-button lua-buy-all" data-wp-on--click="actions.addAll" data-wp-bind--aria-disabled="state.isBusy">%s <span>%s</span></button>',
		esc_html( $label ),
		/* translators: %s: tổng tiền thấp nhất. */
		esc_html( array_filter( array_column( $products, 'price_varies' ) ) ? sprintf( __( 'từ %s', 'lua-atelier' ), $total ) : $total )
	);
}

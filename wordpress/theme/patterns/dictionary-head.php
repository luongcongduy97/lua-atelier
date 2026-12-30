<?php
/**
 * Title: Đầu trang Từ điển
 * Slug: lua-atelier/dictionary-head
 * Categories: lua-atelier
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

?>
<!-- wp:group {"className":"lua-page-head","layout":{"type":"default"}} -->
<div class="wp-block-group lua-page-head">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Từ điển thành phần', 'lua-atelier' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"dan"} -->
<p class="has-dan-font-size"><?php esc_html_e( 'Tra tên lạ trên hũ kem: nó làm gì, hợp với da nào, cần để ý điều gì.', 'lua-atelier' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Chưa rõ da mình thuộc loại nào?', 'lua-atelier' ); ?> <a href="<?php echo esc_url( home_url( '/trac-nghiem-da/' ) ); ?>"><?php esc_html_e( 'Làm trắc nghiệm da', 'lua-atelier' ); ?></a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

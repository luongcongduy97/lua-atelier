<?php
/**
 * Title: Trang chủ: Bản vẽ
 * Slug: lua-atelier/home-drawings
 * Categories: lua-atelier
 * Inserter: no
 *
 * Chỉ có khi plugin lua-credits đang chạy và đã có bản vẽ.
 *
 * @package LuaAtelierTheme
 */

use function LuaAtelier\Theme\drawings_link;

if ( '' === drawings_link() ) {
	return;
}
?>
<!-- wp:group {"tagName":"section","align":"full","className":"lua-section","layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group alignfull lua-section">
<!-- wp:heading -->
<h2 class="wp-block-heading"><a href="<?php echo esc_url( drawings_link() ); ?>"><?php esc_html_e( 'Bản vẽ để tự may', 'lua-atelier' ); ?></a></h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":7,"query":{"perPage":3,"postType":"lua_drawing","inherit":false},"className":"lua-grid lua-drawings"} -->
<div class="wp-block-query lua-grid lua-drawings"><!-- wp:post-template -->
<!-- wp:pattern {"slug":"lua-atelier/drawing-card"} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
</section>
<!-- /wp:group -->

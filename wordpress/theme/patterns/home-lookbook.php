<?php
/**
 * Title: Trang chủ: Lookbook
 * Slug: lua-atelier/home-lookbook
 * Categories: lua-atelier
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

?>
<!-- wp:group {"tagName":"section","align":"full","className":"lua-section lua-strip-section","layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group alignfull lua-section lua-strip-section">
<!-- wp:heading -->
<h2 class="wp-block-heading"><a href="<?php echo esc_url( home_url( '/lookbook/' ) ); ?>"><?php esc_html_e( 'Lookbook', 'lua-atelier' ); ?></a></h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":4,"query":{"perPage":4,"postType":"lua_look","inherit":false},"align":"full","className":"lua-strip"} -->
<div class="wp-block-query alignfull lua-strip"><!-- wp:post-template -->
<!-- wp:group {"tagName":"article","className":"lua-card","layout":{"type":"default"}} -->
<article class="wp-block-group lua-card">
<!-- wp:post-featured-image {"aspectRatio":"4/5","sizeSlug":"full","className":"is-strip"} /-->

<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"tieu-de-nho"} /-->
</article>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
</section>
<!-- /wp:group -->

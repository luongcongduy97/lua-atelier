<?php
/**
 * Title: Trang chủ: Cẩm nang
 * Slug: lua-atelier/home-guides
 * Categories: lua-atelier
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

use function LuaAtelier\Theme\term_ids;

?>
<!-- wp:group {"tagName":"section","align":"full","className":"lua-section lua-guides","layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group alignfull lua-section lua-guides">
<!-- wp:heading -->
<h2 class="wp-block-heading"><a href="<?php echo esc_url( home_url( '/cam-nang/' ) ); ?>"><?php esc_html_e( 'Cẩm nang', 'lua-atelier' ); ?></a></h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":6,"query":{"perPage":5,"postType":"post","sticky":"exclude","inherit":false,"taxQuery":{"include":{"lua_format":<?php echo wp_json_encode( term_ids( 'cam-nang', 'lua_format' ) ); ?>}}},"className":"lua-rows"} -->
<div class="wp-block-query lua-rows"><!-- wp:post-template -->
<!-- wp:group {"tagName":"article","className":"lua-row","layout":{"type":"default"}} -->
<article class="wp-block-group lua-row">
<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"tieu-de-nho"} /-->

<!-- wp:pattern {"slug":"lua-atelier/post-meta"} /-->
</article>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
</section>
<!-- /wp:group -->

<?php
/**
 * Title: Trang chủ: Thời trang
 * Slug: lua-atelier/home-fashion
 * Categories: lua-atelier
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

use function LuaAtelier\Theme\term_ids;

?>
<!-- wp:group {"align":"full","tagName":"section","className":"lua-section","layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group alignfull lua-section">
<!-- wp:heading -->
<h2 class="wp-block-heading"><a href="<?php echo esc_url( home_url( '/chuyen-muc/thoi-trang/' ) ); ?>"><?php esc_html_e( 'Thời trang', 'lua-atelier' ); ?></a></h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":3,"query":{"perPage":3,"postType":"post","sticky":"exclude","inherit":false,"taxQuery":{"include":{"category":<?php echo wp_json_encode( term_ids( 'thoi-trang' ) ); ?>}}},"className":"lua-trio is-lead-last"} -->
<div class="wp-block-query lua-trio is-lead-last"><!-- wp:post-template -->
<!-- wp:pattern {"slug":"lua-atelier/card"} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
</section>
<!-- /wp:group -->

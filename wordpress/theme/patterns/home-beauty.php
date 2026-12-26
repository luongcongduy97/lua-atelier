<?php
/**
 * Title: Trang chủ: Làm đẹp
 * Slug: lua-atelier/home-beauty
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
<h2 class="wp-block-heading"><a href="<?php echo esc_url( home_url( '/chuyen-muc/lam-dep/' ) ); ?>"><?php esc_html_e( 'Làm đẹp', 'lua-atelier' ); ?></a></h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":2,"query":{"perPage":3,"postType":"post","sticky":"exclude","inherit":false,"taxQuery":{"include":{"category":<?php echo wp_json_encode( term_ids( 'lam-dep' ) ); ?>}}},"className":"lua-trio is-lead-first"} -->
<div class="wp-block-query lua-trio is-lead-first"><!-- wp:post-template -->
<!-- wp:pattern {"slug":"lua-atelier/card"} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
</section>
<!-- /wp:group -->

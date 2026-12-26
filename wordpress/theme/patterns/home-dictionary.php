<?php
/**
 * Title: Trang chủ: Từ điển thành phần
 * Slug: lua-atelier/home-dictionary
 * Categories: lua-atelier
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

?>
<!-- wp:group {"tagName":"section","align":"full","className":"lua-section lua-names-section","backgroundColor":"kem-dam","layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group alignfull lua-section lua-names-section has-kem-dam-background-color has-background">
<!-- wp:heading {"fontSize":"tieu-de-nho"} -->
<h2 class="wp-block-heading has-tieu-de-nho-font-size"><a href="<?php echo esc_url( home_url( '/thanh-phan/' ) ); ?>"><?php esc_html_e( 'Từ điển thành phần', 'lua-atelier' ); ?></a></h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":5,"query":{"perPage":40,"postType":"lua_ingredient","inherit":false},"className":"lua-names"} -->
<div class="wp-block-query lua-names"><!-- wp:post-template -->
<!-- wp:post-title {"level":0,"isLink":true} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
</section>
<!-- /wp:group -->

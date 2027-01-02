<?php
/**
 * Title: Đầu trang
 * Slug: lua-atelier/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

use function LuaAtelier\Theme\main_menu;

?>
<!-- wp:group {"align":"full","className":"lua-header","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull lua-header">
<!-- wp:navigation {"overlayMenu":"mobile","overlay":"navigation-overlay","hasIcon":false,"className":"lua-nav","ariaLabel":"<?php esc_attr_e( 'Menu chính', 'lua-atelier' ); ?>","layout":{"type":"flex","justifyContent":"left"}} -->
<?php echo main_menu(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<!-- /wp:navigation -->

<!-- wp:site-title {"level":0} /-->

<!-- wp:group {"className":"lua-header-tools","layout":{"type":"default"}} -->
<div class="wp-block-group lua-header-tools">
<!-- wp:paragraph {"className":"lua-header-search"} -->
<p class="lua-header-search"><a href="<?php echo esc_url( home_url( '/?s=' ) ); ?>"><?php esc_html_e( 'Tìm kiếm', 'lua-atelier' ); ?></a></p>
<!-- /wp:paragraph -->

<!-- wp:lua-credits/account-link /-->

<!-- wp:lua-atelier/cart-button /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<?php
/**
 * Title: Menu điện thoại
 * Slug: lua-atelier/navigation-overlay
 * Categories: navigation
 * Block Types: core/template-part/navigation-overlay
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

use function LuaAtelier\Theme\account_menu;
use function LuaAtelier\Theme\drawings_link;
use function LuaAtelier\Theme\main_menu;
use function LuaAtelier\Theme\menu_link;

?>
<!-- wp:group {"className":"lua-overlay","layout":{"type":"default"}} -->
<div class="wp-block-group lua-overlay">
<!-- wp:navigation-overlay-close {"displayMode":"text","text":"<?php esc_attr_e( 'Đóng', 'lua-atelier' ); ?>"} /-->

<!-- wp:navigation {"overlayMenu":"never","className":"lua-overlay-main","ariaLabel":"<?php esc_attr_e( 'Mục chính', 'lua-atelier' ); ?>","layout":{"type":"flex","orientation":"vertical"}} -->
<?php echo main_menu(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<!-- /wp:navigation -->

<!-- wp:navigation {"overlayMenu":"never","className":"lua-overlay-more","ariaLabel":"<?php esc_attr_e( 'Mục khác', 'lua-atelier' ); ?>","layout":{"type":"flex","orientation":"vertical"}} -->
<?php
// phpcs:disable WordPress.Security.EscapeOutput
echo menu_link( __( 'Cẩm nang', 'lua-atelier' ), '/cam-nang/' )
	. menu_link( __( 'Trắc nghiệm da', 'lua-atelier' ), '/trac-nghiem-da/' )
	. menu_link( __( 'Câu chuyện của Lụa', 'lua-atelier' ), '/cau-chuyen/' )
	. ( drawings_link() ? menu_link( __( 'Bản vẽ', 'lua-atelier' ), drawings_link() ) : '' )
	. account_menu()
	. menu_link( __( 'Tìm kiếm', 'lua-atelier' ), '/?s=' );
// phpcs:enable
?>
<!-- /wp:navigation -->
</div>
<!-- /wp:group -->

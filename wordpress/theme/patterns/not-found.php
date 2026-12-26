<?php
/**
 * Title: Không tìm thấy trang
 * Slug: lua-atelier/not-found
 * Categories: lua-atelier
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

?>
<!-- wp:group {"className":"lua-page-head","layout":{"type":"default"}} -->
<div class="wp-block-group lua-page-head">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Trang này không còn ở đây', 'lua-atelier' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"dan"} -->
<p class="has-dan-font-size">
<?php
printf(
	/* translators: 1: link trang chủ, 2: link từ điển */
	wp_kses( __( 'Có thể đường dẫn gõ thiếu, hoặc bài đã đổi tên. Bạn tìm thử bên dưới, <a href="%1$s">về trang chủ</a> hoặc <a href="%2$s">mở từ điển thành phần</a>.', 'lua-atelier' ), array( 'a' => array( 'href' => array() ) ) ),
	esc_url( home_url( '/' ) ),
	esc_url( home_url( '/thanh-phan/' ) )
);
?>
</p>
<!-- /wp:paragraph -->

<!-- wp:pattern {"slug":"lua-atelier/search-form"} /-->
</div>
<!-- /wp:group -->

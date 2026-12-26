<?php
/**
 * Title: Tìm kiếm: không có kết quả
 * Slug: lua-atelier/search-empty
 * Categories: lua-atelier
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

?>
<?php if ( '' === trim( get_search_query( false ) ) ) : ?>
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Gõ một từ rồi bấm Tìm. Ví dụ: lụa, rau má, giày bệt.', 'lua-atelier' ); ?></p>
<!-- /wp:paragraph -->
<?php else : ?>
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Không tìm thấy gì. Thử một từ ngắn hơn, hoặc kiểm tra lại dấu.', 'lua-atelier' ); ?></p>
<!-- /wp:paragraph -->
<?php endif; ?>

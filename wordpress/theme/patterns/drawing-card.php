<?php
/**
 * Title: Thẻ bản vẽ
 * Slug: lua-atelier/drawing-card
 * Categories: lua-atelier
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

// Trang danh sách có một tiêu đề cấp 1 ở trên, trang chủ thì thẻ nằm dưới tiêu đề cấp 2.
$lua_level = is_front_page() ? 3 : 2;
?>
<!-- wp:group {"tagName":"article","className":"lua-card lua-drawing-card","layout":{"type":"default"}} -->
<article class="wp-block-group lua-card lua-drawing-card">
<!-- wp:post-featured-image {"aspectRatio":"3/4","sizeSlug":"full","className":"is-card"} /-->

<!-- wp:group {"className":"lua-card-text","layout":{"type":"default"}} -->
<div class="wp-block-group lua-card-text">
<!-- wp:post-title {"level":<?php echo (int) $lua_level; ?>,"isLink":true,"fontSize":"tieu-de-nho"} /-->

<!-- wp:lua-credits/drawing-cost /-->
</div>
<!-- /wp:group -->
</article>
<!-- /wp:group -->

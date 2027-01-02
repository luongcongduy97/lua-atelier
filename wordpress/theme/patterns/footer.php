<?php
/**
 * Title: Chân trang
 * Slug: lua-atelier/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 *
 * @package LuaAtelierTheme
 */

use function LuaAtelier\Theme\drawings_link;

$lua_drawings = drawings_link();
$lua_columns  = array(
	__( 'Tạp chí', 'lua-atelier' )      => array(
		'/chuyen-muc/lam-dep/'    => __( 'Làm đẹp', 'lua-atelier' ),
		'/chuyen-muc/thoi-trang/' => __( 'Thời trang', 'lua-atelier' ),
		'/cam-nang/'              => __( 'Cẩm nang', 'lua-atelier' ),
		'/lookbook/'              => __( 'Lookbook', 'lua-atelier' ),
	),
	__( 'Tra cứu', 'lua-atelier' )      => array(
		'/thanh-phan/'     => __( 'Từ điển thành phần', 'lua-atelier' ),
		'/trac-nghiem-da/' => __( 'Trắc nghiệm da', 'lua-atelier' ),
		'/?s='             => __( 'Tìm kiếm', 'lua-atelier' ),
	) + ( $lua_drawings ? array( wp_make_link_relative( $lua_drawings ) => __( 'Bản vẽ để tự may', 'lua-atelier' ) ) : array() ),
	__( 'Về chúng tôi', 'lua-atelier' ) => array(
		'/cau-chuyen/' => __( 'Câu chuyện của Lụa', 'lua-atelier' ),
		'/nguon-anh/'  => __( 'Nguồn ảnh', 'lua-atelier' ),
	),
);
?>
<!-- wp:group {"align":"full","className":"lua-footer","backgroundColor":"nau-den","textColor":"kem","layout":{"type":"constrained","contentSize":"1280px"}} -->
<div class="wp-block-group alignfull lua-footer has-kem-color has-nau-den-background-color has-text-color has-background">
<!-- wp:group {"className":"lua-footer-grid","layout":{"type":"default"}} -->
<div class="wp-block-group lua-footer-grid">
<!-- wp:paragraph {"className":"lua-footer-brand","fontFamily":"serif"} -->
<p class="lua-footer-brand has-serif-font-family"><?php esc_html_e( 'Đọc trước, mua sau.', 'lua-atelier' ); ?></p>
<!-- /wp:paragraph -->
<?php foreach ( $lua_columns as $lua_heading => $lua_links ) : ?>
<!-- wp:group {"className":"lua-footer-column","layout":{"type":"default"}} -->
<div class="wp-block-group lua-footer-column">
<!-- wp:heading {"level":2,"className":"lua-footer-heading"} -->
<h2 class="wp-block-heading lua-footer-heading"><?php echo esc_html( $lua_heading ); ?></h2>
<!-- /wp:heading -->

<!-- wp:list {"className":"lua-plain-list"} -->
<ul class="wp-block-list lua-plain-list">
	<?php
	foreach ( $lua_links as $lua_path => $lua_label ) :
		?>
	<!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( $lua_path ) ); ?>"><?php echo esc_html( $lua_label ); ?></a></li>
<!-- /wp:list-item --><?php endforeach; ?></ul>
<!-- /wp:list -->
</div>
<!-- /wp:group -->
<?php endforeach; ?>
</div>
<!-- /wp:group -->

<!-- wp:paragraph {"className":"lua-footer-note","fontSize":"nho"} -->
<p class="lua-footer-note has-nho-font-size"><?php esc_html_e( 'Lụa Atelier là thương hiệu hư cấu, dựng cho một dự án học tập. Nội dung về da là thông tin chung, không thay cho lời khuyên của bác sĩ.', 'lua-atelier' ); ?></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

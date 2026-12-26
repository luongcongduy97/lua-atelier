<?php
/**
 * Các khối (block) riêng, viết hoàn toàn bằng PHP.
 *
 * Từ WordPress 7.0, `autoRegister` cho phép khối chỉ có PHP hiện trong trình soạn
 * thảo mà không cần JavaScript hay bước build. Những khối này chỉ đọc dữ liệu rồi in
 * ra HTML nên như vậy là đủ. Khối Sản phẩm ở giai đoạn 3 cần ô chọn sản phẩm nên sẽ
 * dùng @wordpress/scripts.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

/**
 * Đăng ký khối. Mỗi khối có một file hiển thị trong includes/blocks.
 */
function register_blocks(): void {
	$blocks = array(
		'dictionary-filter'  => array(
			'title'       => __( 'Bộ lọc từ điển', 'lua-atelier' ),
			'description' => __( 'Lọc thành phần theo chữ cái và loại da.', 'lua-atelier' ),
			'icon'        => 'filter',
		),
		'skin-types'         => array(
			'title'        => __( 'Loại da phù hợp', 'lua-atelier' ),
			'description'  => __( 'Các loại da của một thành phần, link về từ điển đã lọc.', 'lua-atelier' ),
			'icon'         => 'groups',
			'uses_context' => array( 'postId' ),
		),
		'ingredient-caution' => array(
			'title'        => __( 'Lưu ý của thành phần', 'lua-atelier' ),
			'description'  => __( 'Hiện trường Lưu ý. Ẩn khi để trống.', 'lua-atelier' ),
			'icon'         => 'info-outline',
			'uses_context' => array( 'postId' ),
		),
		'ingredient-sources' => array(
			'title'        => __( 'Nguồn tham khảo', 'lua-atelier' ),
			'description'  => __( 'Danh sách nguồn của thành phần. Ẩn khi để trống.', 'lua-atelier' ),
			'icon'         => 'admin-links',
			'uses_context' => array( 'postId' ),
		),
		'look-items'         => array(
			'title'        => __( 'Món đồ trong ảnh', 'lua-atelier' ),
			'description'  => __( 'Tên các món đã gắn điểm bấm. Ẩn khi để trống.', 'lua-atelier' ),
			'icon'         => 'tag',
			'uses_context' => array( 'postId' ),
		),
		'section-nav'        => array(
			'title'       => __( 'Chuyên mục con', 'lua-atelier' ),
			'description' => __( 'Link tới các chuyên mục con của chuyên mục đang xem.', 'lua-atelier' ),
			'icon'        => 'category',
		),
		'image-credit'       => array(
			'title'        => __( 'Nguồn ảnh đại diện', 'lua-atelier' ),
			'description'  => __( 'Một dòng ghi nguồn của ảnh đại diện.', 'lua-atelier' ),
			'icon'         => 'camera',
			'uses_context' => array( 'postId' ),
		),
		'image-credits-list' => array(
			'title'       => __( 'Danh sách nguồn ảnh', 'lua-atelier' ),
			'description' => __( 'Mọi ảnh trong thư viện có ghi nguồn, kèm giấy phép.', 'lua-atelier' ),
			'icon'        => 'images-alt2',
		),
	);

	foreach ( $blocks as $name => $settings ) {
		register_block_type(
			"lua-atelier/$name",
			$settings + array(
				'category'        => 'theme',
				'supports'        => array(
					'autoRegister' => true,
					'html'         => false,
					'spacing'      => array( 'margin' => true ),
				),
				'render_callback' => static fn( array $attributes, string $content, \WP_Block $block ): string => render_block_file( $name, $block ),
			)
		);
	}
}
add_action( 'init', __NAMESPACE__ . '\register_blocks' );

/**
 * Chạy file hiển thị của một khối và trả về HTML.
 *
 * @param string    $name  Tên khối, luôn lấy từ danh sách ở trên.
 * @param \WP_Block $block Khối đang hiển thị.
 */
function render_block_file( string $name, \WP_Block $block ): string {
	$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );

	ob_start();
	require __DIR__ . "/blocks/$name.php";
	$html = trim( (string) ob_get_clean() );

	// Khối rỗng là đúng ý trên trang thật, nhưng trong trình soạn thảo thì cần thấy để chọn.
	if ( '' === $html && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<p>' . esc_html( $block->block_type->title ) . '</p>';
	}

	return $html;
}

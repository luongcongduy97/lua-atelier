<?php
/**
 * Các khối (block) riêng, viết hoàn toàn bằng PHP.
 *
 * Từ WordPress 7.0, `autoRegister` cho phép khối chỉ có PHP hiện trong trình soạn
 * thảo mà không cần JavaScript hay bước build. Những khối này chỉ đọc dữ liệu rồi in
 * ra HTML nên như vậy là đủ. Riêng khối Sản phẩm cần ô chọn sản phẩm nên có thêm phần
 * JavaScript trong src/products, build bằng @wordpress/scripts.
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
		'dictionary-filter'   => array(
			'title'       => __( 'Bộ lọc từ điển', 'lua-atelier' ),
			'description' => __( 'Lọc thành phần theo chữ cái và loại da.', 'lua-atelier' ),
			'icon'        => 'filter',
		),
		'skin-types'          => array(
			'title'        => __( 'Loại da phù hợp', 'lua-atelier' ),
			'description'  => __( 'Các loại da của một thành phần, link về từ điển đã lọc.', 'lua-atelier' ),
			'icon'         => 'groups',
			'uses_context' => array( 'postId' ),
		),
		'ingredient-caution'  => array(
			'title'        => __( 'Lưu ý của thành phần', 'lua-atelier' ),
			'description'  => __( 'Hiện trường Lưu ý. Ẩn khi để trống.', 'lua-atelier' ),
			'icon'         => 'info-outline',
			'uses_context' => array( 'postId' ),
		),
		'ingredient-sources'  => array(
			'title'        => __( 'Nguồn tham khảo', 'lua-atelier' ),
			'description'  => __( 'Danh sách nguồn của thành phần. Ẩn khi để trống.', 'lua-atelier' ),
			'icon'         => 'admin-links',
			'uses_context' => array( 'postId' ),
		),
		'look-items'          => array(
			'title'        => __( 'Món đồ trong ảnh', 'lua-atelier' ),
			'description'  => __( 'Các món đã gắn điểm bấm, kèm chọn size và mua trọn bộ. Ẩn khi để trống.', 'lua-atelier' ),
			'icon'         => 'tag',
			'uses_context' => array( 'postId' ),
		),
		'look-hotspots'       => array(
			'title'        => __( 'Điểm bấm trên ảnh', 'lua-atelier' ),
			'description'  => __( 'Đặt ngay sau ảnh đại diện, trong cùng một nhóm.', 'lua-atelier' ),
			'icon'         => 'location',
			'uses_context' => array( 'postId' ),
		),
		'skin-quiz'           => array(
			'title'       => __( 'Trắc nghiệm da', 'lua-atelier' ),
			'description' => __( 'Câu hỏi và kết quả, dùng cho trang /trac-nghiem-da/.', 'lua-atelier' ),
			'icon'        => 'forms',
		),
		'section-nav'         => array(
			'title'       => __( 'Chuyên mục con', 'lua-atelier' ),
			'description' => __( 'Link tới các chuyên mục con của chuyên mục đang xem.', 'lua-atelier' ),
			'icon'        => 'category',
		),
		'image-credit'        => array(
			'title'        => __( 'Nguồn ảnh đại diện', 'lua-atelier' ),
			'description'  => __( 'Một dòng ghi nguồn của ảnh đại diện.', 'lua-atelier' ),
			'icon'         => 'camera',
			'uses_context' => array( 'postId' ),
		),
		'image-credits-list'  => array(
			'title'       => __( 'Danh sách nguồn ảnh', 'lua-atelier' ),
			'description' => __( 'Mọi ảnh trong thư viện có ghi nguồn, kèm giấy phép.', 'lua-atelier' ),
			'icon'        => 'images-alt2',
		),
		'ingredient-products' => array(
			'title'        => __( 'Sản phẩm có thành phần này', 'lua-atelier' ),
			'description'  => __( 'Sản phẩm của cửa hàng có chứa thành phần đang xem. Ẩn khi không có.', 'lua-atelier' ),
			'icon'         => 'cart',
			'uses_context' => array( 'postId' ),
		),
		'cart-button'         => array(
			'title'       => __( 'Nút giỏ hàng', 'lua-atelier' ),
			'description' => __( 'Mở ngăn kéo giỏ hàng, kèm số món.', 'lua-atelier' ),
			'icon'        => 'cart',
		),
		'cart'                => array(
			'title'       => __( 'Giỏ hàng', 'lua-atelier' ),
			'description' => __( 'Giỏ hàng đầy đủ, dùng cho trang /gio-hang/.', 'lua-atelier' ),
			'icon'        => 'cart',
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
 * Khối Sản phẩm. Chưa build thì vẫn đăng ký phần PHP, để bài viết hiện đủ; chỉ ô chọn sản phẩm
 * trong trình soạn thảo là chưa có.
 */
function register_products_block(): void {
	$directory = dirname( __DIR__ );
	$settings  = array(
		'render_callback' => static function ( array $attributes ): string {
			$html = Shopify\render_products( clean_product_list( $attributes['products'] ) );

			return '' === $html ? '' : sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html );
		},
	);

	if ( file_exists( "$directory/build/products/block.json" ) ) {
		register_block_type( "$directory/build/products", $settings );
		return;
	}

	$metadata = wp_json_file_decode( "$directory/src/products/block.json", array( 'associative' => true ) );
	register_block_type( $metadata['name'], $settings + array_intersect_key( $metadata, array_flip( array( 'title', 'attributes', 'supports' ) ) ) );
	add_action(
		'admin_notices',
		static function (): void {
			wp_admin_notice( __( 'Khối Sản phẩm Shopify chưa được build. Chạy <code>npm run build</code> trong thư mục dự án.', 'lua-atelier' ), array( 'type' => 'warning' ) );
		}
	);
}
add_action( 'init', __NAMESPACE__ . '\register_products_block' );

/**
 * Lọc danh sách sản phẩm lưu trong bài. Người viết có thể sửa tay mã khối nên không tin sẵn.
 *
 * @param mixed $items Thuộc tính `products`.
 * @return array<int, array{handle: string, title: string}>
 */
function clean_product_list( $items ): array {
	$clean = array();
	foreach ( is_array( $items ) ? $items : array() as $item ) {
		$handle = sanitize_title( $item['handle'] ?? '' );
		if ( '' !== $handle ) {
			$clean[] = array(
				'handle' => $handle,
				'title'  => sanitize_text_field( $item['title'] ?? '' ),
			);
		}
	}

	return $clean;
}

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

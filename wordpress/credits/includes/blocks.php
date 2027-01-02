<?php
/**
 * Bốn khối chỉ có PHP: danh sách gói tín dụng, link tài khoản trên đầu trang, khung tải về của bản vẽ và
 * dòng giá trên thẻ bản vẽ.
 *
 * `autoRegister` (từ WordPress 7.0) cho phép khối hiện trong trình soạn thảo mà không cần build.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/**
 * Đăng ký khối.
 */
function register_blocks(): void {
	$shared = array(
		'category' => 'woocommerce',
		'supports' => array(
			'autoRegister' => true,
			'html'         => false,
			'spacing'      => array( 'margin' => true ),
		),
	);

	register_block_type(
		'lua-credits/packs',
		$shared + array(
			'title'           => __( 'Credit packs', 'lua-credits' ),
			'description'     => __( 'All credit packs on sale, each with a buy button.', 'lua-credits' ),
			'icon'            => 'tickets-alt',
			'render_callback' => static fn(): string => render( 'packs' ),
		)
	);
	register_block_type(
		'lua-credits/account-link',
		$shared + array(
			'title'           => __( 'Account link', 'lua-credits' ),
			'description'     => __( 'Link to the account page, with the credit balance when logged in.', 'lua-credits' ),
			'icon'            => 'admin-users',
			'render_callback' => static fn(): string => render( 'account-link' ),
		)
	);
	register_block_type(
		'lua-credits/drawing-files',
		$shared + array(
			'title'           => __( 'Drawing downloads', 'lua-credits' ),
			'description'     => __( 'The files of a drawing, with their prices and buttons.', 'lua-credits' ),
			'icon'            => 'download',
			'uses_context'    => array( 'postId' ),
			'render_callback' => static fn(): string => render( 'drawing-files' ),
		)
	);
	register_block_type(
		'lua-credits/drawing-cost',
		$shared + array(
			'title'           => __( 'Drawing price', 'lua-credits' ),
			'description'     => __( 'One line with the price of each file, for lists of drawings.', 'lua-credits' ),
			'icon'            => 'tag',
			'uses_context'    => array( 'postId' ),
			'render_callback' => static fn(): string => render( 'drawing-cost' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_blocks' );

/**
 * Chạy file hiển thị của một khối.
 *
 * @param string $name Tên khối, luôn lấy từ các tên ở trên.
 */
function render( string $name ): string {
	ob_start();
	require __DIR__ . "/blocks/$name.php";

	return trim( (string) ob_get_clean() );
}

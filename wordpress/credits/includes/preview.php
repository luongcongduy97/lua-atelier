<?php
/**
 * Tự tạo ảnh xem thử từ file gốc: thu nhỏ, và in chữ "Xem thử" lặp khắp ảnh.
 *
 * Ảnh này công khai, ai cũng lưu được, nên phải đủ nhỏ và đủ nhiều chữ để không thay được file thật.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

const PREVIEW_WIDTH  = 900;
const PREVIEW_HEIGHT = 1200;

/** Phông có đủ dấu tiếng Việt, giấy phép OFL nằm cạnh file. */
function font_path(): string {
	return dirname( __DIR__ ) . '/assets/fonts/BeVietnamPro-Medium.ttf';
}

/**
 * Tạo ảnh xem thử và đặt làm ảnh đại diện của bản vẽ.
 *
 * Việc thu nhỏ giao cho WordPress: nó tự chọn Imagick hoặc GD, tùy thư viện nào trên máy đọc được loại ảnh
 * này. Ảnh đã nhỏ rồi mới in chữ bằng GD, nên không tốn bộ nhớ.
 *
 * @param int    $drawing_id ID bản vẽ.
 * @param string $path       Đường dẫn file gốc trong kho.
 * @return int|\WP_Error ID ảnh trong thư viện.
 */
function make_preview( int $drawing_id, string $path ) {
	if ( ! function_exists( 'imagettftext' ) || ! function_exists( 'imagewebp' ) ) {
		return new \WP_Error( 'lua_credits_gd', __( 'This server cannot draw text on images, so the preview could not be made. Please choose a preview image by hand.', 'lua-credits' ) );
	}

	$editor = wp_get_image_editor( $path );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$editor->resize( PREVIEW_WIDTH, PREVIEW_HEIGHT );
	$small = $editor->save( wp_tempnam( 'lua-preview' ) . '.png', 'image/png' );
	if ( is_wp_error( $small ) ) {
		return $small;
	}

	$image = imagecreatefrompng( $small['path'] );
	wp_delete_file( $small['path'] );
	imagepalettetotruecolor( $image ); // WebP không nhận ảnh bảng màu.
	stamp_preview( $image, mb_strtoupper( __( 'Preview', 'lua-credits' ) ) );
	ob_start();
	imagewebp( $image, null, 82 );
	$bytes = ob_get_clean();

	$slug   = sanitize_title( get_post_field( 'post_name', $drawing_id ), 'drawing-' . $drawing_id );
	$upload = wp_upload_bits( "$slug-preview.webp", null, $bytes );
	if ( $upload['error'] ) {
		return new \WP_Error( 'lua_credits_preview', $upload['error'] );
	}

	$title = get_post_field( 'post_title', $drawing_id );
	$id    = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/webp',
			'post_title'     => $title,
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$drawing_id,
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	/* translators: %s: drawing title. */
	update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sprintf( __( 'Small preview of the drawing “%s”', 'lua-credits' ), $title ) ) );
	set_post_thumbnail( $drawing_id, $id );

	return $id;
}

/**
 * In một chữ lặp chéo khắp ảnh. Chữ tối có viền sáng, nên đọc được cả trên nền trắng lẫn chỗ nét vẽ dày.
 *
 * @param \GdImage $image Ảnh.
 * @param string   $text  Chữ.
 */
function stamp_preview( \GdImage $image, string $text ): void {
	$width  = imagesx( $image );
	$height = imagesy( $image );
	$size   = max( 11, $width / 30 );
	$light  = imagecolorallocatealpha( $image, 255, 255, 255, 70 );
	$dark   = imagecolorallocatealpha( $image, 154, 44, 79, 78 );
	$box    = imagettfbbox( $size, 0, font_path(), $text );
	$step   = ( $box[2] - $box[0] ) * 1.7;
	$shift  = 0;

	for ( $y = $size * 2; $y < $height + $step; $y += $size * 5.4 ) {
		for ( $x = -$shift; $x < $width; $x += $step ) {
			foreach ( array( array( -1, 0 ), array( 1, 0 ), array( 0, -1 ), array( 0, 1 ) ) as $offset ) {
				imagettftext( $image, $size, 24, (int) $x + $offset[0], (int) $y + $offset[1], $light, font_path(), $text );
			}
			imagettftext( $image, $size, 24, (int) $x, (int) $y, $dark, font_path(), $text );
		}
		$shift = $shift ? 0 : $step / 2;
	}
}

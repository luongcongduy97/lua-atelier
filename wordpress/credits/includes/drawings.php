<?php
/**
 * Bản vẽ: một loại nội dung có hai file, mỗi file một giá.
 *
 * Giá 0 là miễn phí, chỉ cần đăng nhập. Vì giá nằm ở từng file nên muốn bản cơ bản tốn tín dụng thì chỉ
 * cần đổi một con số, không phải sửa mã.
 *
 * Loại nội dung này đăng ký ở đây, không ở plugin tạp chí, để plugin tín dụng cài riêng được cho trang khác.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

const DRAWING = 'lua_drawing';

/** Hai file của một bản vẽ. Tên này nằm trong database và trong biểu mẫu, không đổi. */
const KINDS = array( 'basic', 'full' );

/**
 * Trường lưu thông tin file, xem store_file(). Bắt đầu bằng gạch dưới nên không hiện trong REST hay
 * trong khung Trường tùy chỉnh.
 *
 * @param string $kind basic hoặc full.
 */
function file_meta( string $kind ): string {
	return "_lua_file_$kind";
}

/**
 * Trường lưu giá.
 *
 * @param string $kind basic hoặc full.
 */
function cost_meta( string $kind ): string {
	return "_lua_cost_$kind";
}

/**
 * Đăng ký loại nội dung.
 *
 * `capability_type => product`: chỉ người quản lý cửa hàng mới đặt được giá và thay file. Người viết bài
 * của trang không có quyền này.
 */
function register_drawings(): void {
	register_post_type(
		DRAWING,
		array(
			'labels'          => array(
				'name'               => __( 'Drawings', 'lua-credits' ),
				'singular_name'      => __( 'Drawing', 'lua-credits' ),
				'add_new'            => __( 'Add drawing', 'lua-credits' ),
				'add_new_item'       => __( 'Add drawing', 'lua-credits' ),
				'edit_item'          => __( 'Edit drawing', 'lua-credits' ),
				'view_item'          => __( 'View drawing', 'lua-credits' ),
				'search_items'       => __( 'Search drawings', 'lua-credits' ),
				'not_found'          => __( 'No drawings yet.', 'lua-credits' ),
				'all_items'          => __( 'All drawings', 'lua-credits' ),
				'featured_image'     => __( 'Preview image', 'lua-credits' ),
				'set_featured_image' => __( 'Choose a preview image', 'lua-credits' ),
			),
			'description'     => __( 'Drawings to download. Some files are free, others are unlocked with credits.', 'lua-credits' ),
			'public'          => true,
			'show_in_rest'    => true,
			'menu_icon'       => 'dashicons-media-document',
			'menu_position'   => 56,
			'has_archive'     => drawings_slug(),
			'rewrite'         => array(
				'slug'       => drawings_slug(),
				'with_front' => false,
			),
			'capability_type' => 'product',
			'map_meta_cap'    => true,
			'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_drawings' );

/**
 * Phần đầu địa chỉ, ví dụ /ban-ve/.
 */
function drawings_slug(): string {
	return sanitize_title( get_option( 'lua_credits_drawings_slug', 'drawings' ) );
}

/**
 * Địa chỉ thư viện.
 */
function drawings_url(): string {
	return (string) get_post_type_archive_link( DRAWING );
}

/**
 * Tên của một loại file, viết cho khách đọc.
 *
 * @param string $kind basic hoặc full.
 */
function kind_label( string $kind ): string {
	return 'full' === $kind ? __( 'Full version', 'lua-credits' ) : __( 'Basic version', 'lua-credits' );
}

/**
 * Thông tin file, hoặc null khi bản vẽ chưa có file này.
 *
 * @param int    $drawing_id ID bản vẽ.
 * @param string $kind       basic hoặc full.
 * @return array{name: string, type: string, size: int, width: int, height: int}|null
 */
function drawing_file( int $drawing_id, string $kind ): ?array {
	$file = in_array( $kind, KINDS, true ) ? get_post_meta( $drawing_id, file_meta( $kind ), true ) : null;

	return is_array( $file ) && '' !== stored_path( (string) ( $file['name'] ?? '' ) ) ? $file : null;
}

/**
 * Giá của một file.
 *
 * @param int    $drawing_id ID bản vẽ.
 * @param string $kind       basic hoặc full.
 */
function file_cost( int $drawing_id, string $kind ): int {
	return absint( get_post_meta( $drawing_id, cost_meta( $kind ), true ) );
}

/**
 * Người này làm gì được với file này. Trang web, nút bấm và phần giao file đều hỏi hàm này, nên không có
 * chuyện nút hiện một đằng mà server xử một nẻo.
 *
 * @param int    $user_id    ID người dùng, 0 là chưa đăng nhập.
 * @param int    $drawing_id ID bản vẽ.
 * @param string $kind       basic hoặc full.
 * @return string missing (không có gì để tải), sign-in (cần đăng nhập), ready (tải được ngay),
 *                unlock (đủ tín dụng để mở khóa) hoặc short (thiếu tín dụng).
 */
function file_access( int $user_id, int $drawing_id, string $kind ): string {
	if ( DRAWING !== get_post_type( $drawing_id ) || ! drawing_file( $drawing_id, $kind ) ) {
		return 'missing';
	}

	// Đã trả tín dụng thì vẫn tải được, kể cả khi bản vẽ đã gỡ khỏi trang.
	if ( $user_id && has_unlocked( $user_id, $drawing_id, $kind ) ) {
		return 'ready';
	}
	if ( 'publish' !== get_post_status( $drawing_id ) || post_password_required( $drawing_id ) ) {
		return 'missing';
	}
	if ( ! $user_id ) {
		return 'sign-in';
	}

	$cost = file_cost( $drawing_id, $kind );
	if ( 0 === $cost ) {
		return 'ready';
	}

	return balance( $user_id ) >= $cost ? 'unlock' : 'short';
}

/**
 * Gắn file mới vào bản vẽ, rồi mới xóa file cũ. Làm ngược lại mà hỏng giữa chừng thì mất cả hai.
 *
 * @param int    $post_id ID bản vẽ.
 * @param string $kind    basic hoặc full.
 * @param array  $stored  Kết quả của store_file().
 */
function set_drawing_file( int $post_id, string $kind, array $stored ): void {
	$old = drawing_file( $post_id, $kind );
	update_post_meta( $post_id, file_meta( $kind ), $stored );
	if ( $old ) {
		delete_stored( $old['name'] );
	}
}

/**
 * Xóa hẳn một bản vẽ thì xóa luôn file gốc. Bỏ vào thùng rác thì chưa.
 *
 * @param int $post_id ID bài.
 */
function delete_drawing_files( $post_id ): void {
	if ( DRAWING !== get_post_type( $post_id ) ) {
		return;
	}
	foreach ( KINDS as $kind ) {
		$file = drawing_file( $post_id, $kind );
		if ( $file ) {
			delete_stored( $file['name'] );
		}
	}
}
add_action( 'before_delete_post', __NAMESPACE__ . '\delete_drawing_files' );

/**
 * Câu tóm tắt giá cho trang danh sách, ví dụ "Bản cơ bản miễn phí. Bản đầy đủ 2 tín dụng."
 *
 * @param int $drawing_id ID bản vẽ.
 * @return string[] Mỗi file một câu.
 */
function cost_lines( int $drawing_id ): array {
	$lines = array();
	foreach ( KINDS as $kind ) {
		if ( drawing_file( $drawing_id, $kind ) ) {
			$cost    = file_cost( $drawing_id, $kind );
			$lines[] = kind_label( $kind ) . ': ' . ( $cost ? credits_text( $cost ) : __( 'free', 'lua-credits' ) );
		}
	}

	return $lines;
}

/**
 * Trang dùng theme khác, không có mẫu riêng cho bản vẽ, thì khung tải về tự nối vào sau nội dung.
 *
 * @param string $content Nội dung bài.
 */
function append_files( $content ) {
	return is_singular( DRAWING ) && in_the_loop() && is_main_query() && apply_filters( 'lua_credits_append_files', true )
		? $content . render( 'drawing-files' )
		: $content;
}
add_filter( 'the_content', __NAMESPACE__ . '\append_files' );

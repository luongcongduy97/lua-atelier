<?php
/**
 * Kho file riêng: nơi cất file gốc. Không file nào ở đây có link, khách chỉ nhận được file qua
 * downloads.php, sau khi đã kiểm tra quyền.
 *
 * Ba lớp, hỏng một lớp thì vẫn còn hai:
 *   1. Thư mục nằm ngoài thư mục web, khai bằng hằng số LUA_PRIVATE_DIR.
 *   2. Chưa khai thì dùng wp-content/lua-private, có .htaccess chặn. Chỉ Apache đọc file này.
 *   3. Tên file là chuỗi ngẫu nhiên, không đoán được.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/** Các loại ảnh nhận vào. Giai đoạn sau phải đóng dấu lên được nên không nhận PDF hay SVG. */
const FILE_TYPES = array(
	'image/png'  => 'png',
	'image/jpeg' => 'jpg',
	'image/webp' => 'webp',
);

/** Cạnh dài nhất. Ảnh 5000 × 5000 mở ra đã chiếm khoảng 400MB bộ nhớ khi đóng dấu. */
const MAX_SIDE = 5000;

/**
 * Đường dẫn kho, không có dấu / ở cuối.
 */
function storage_dir(): string {
	return untrailingslashit( defined( 'LUA_PRIVATE_DIR' ) && LUA_PRIVATE_DIR ? LUA_PRIVATE_DIR : WP_CONTENT_DIR . '/lua-private' );
}

/**
 * Tạo kho nếu chưa có, kèm các file chặn.
 *
 * @return true|\WP_Error
 */
function prepare_storage() {
	$dir = storage_dir();
	if ( ! wp_mkdir_p( $dir ) || ! wp_is_writable( $dir ) ) {
		return new \WP_Error( 'lua_credits_storage', __( 'The private folder cannot be written to. Check its permissions.', 'lua-credits' ) );
	}

	foreach ( array( '.htaccess' => "Require all denied\n", 'index.php' => "<?php // Silence is golden.\n" ) as $name => $text ) { // phpcs:ignore WordPress.Arrays
		if ( ! file_exists( "$dir/$name" ) ) {
			file_put_contents( "$dir/$name", $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- WP_Filesystem có thể đòi mật khẩu FTP.
		}
	}

	return true;
}

/**
 * Kiểm tra một ảnh rồi cất vào kho.
 *
 * Loại file lấy từ nội dung, không tin tên file hay loại do trình duyệt khai: đổi tên shell.php thành
 * anh.png không lọt qua được.
 *
 * @param string $source   Đường dẫn file tạm.
 * @param bool   $uploaded File do người dùng tải lên. Nếu không thì là file mẫu, chép chứ không chuyển.
 * @return array{name: string, type: string, size: int, width: int, height: int}|\WP_Error
 */
function store_file( string $source, bool $uploaded ) {
	$image = is_readable( $source ) ? @getimagesize( $source ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors -- File hỏng thì PHP cảnh báo, ta trả lỗi riêng.
	$type  = $image ? $image['mime'] : '';

	if ( ! isset( FILE_TYPES[ $type ] ) || mime_content_type( $source ) !== $type ) {
		return new \WP_Error( 'lua_credits_type', __( 'Use a PNG, JPG or WebP image.', 'lua-credits' ) );
	}
	if ( max( $image[0], $image[1] ) > MAX_SIDE ) {
		/* translators: %s: number of pixels. */
		return new \WP_Error( 'lua_credits_large', sprintf( __( 'The image is too large. The longest side can be %s pixels at most.', 'lua-credits' ), number_format_i18n( MAX_SIDE ) ) );
	}

	$ready = prepare_storage();
	if ( is_wp_error( $ready ) ) {
		return $ready;
	}

	$name   = wp_generate_uuid4() . '.' . FILE_TYPES[ $type ];
	$target = storage_dir() . '/' . $name;
	$moved  = $uploaded ? move_uploaded_file( $source, $target ) : copy( $source, $target ); // phpcs:ignore Generic.PHP.ForbiddenFunctions -- wp_handle_upload() chỉ biết cất vào uploads, là thư mục công khai.
	if ( ! $moved ) {
		return new \WP_Error( 'lua_credits_storage', __( 'The file could not be saved.', 'lua-credits' ) );
	}
	chmod( $target, 0640 ); // phpcs:ignore WordPress.WP.AlternativeFunctions

	return array(
		'name'   => $name,
		'type'   => $type,
		'size'   => (int) filesize( $target ),
		'width'  => (int) $image[0],
		'height' => (int) $image[1],
	);
}

/**
 * Đường dẫn đầy đủ của một file trong kho, hoặc rỗng.
 *
 * Tên lấy từ database nhưng vẫn kiểm tra: lỡ nơi nào đó ghi được `../wp-config.php` vào đây thì cũng
 * không đọc ra được.
 *
 * @param string $name Tên file trong kho.
 */
function stored_path( string $name ): string {
	if ( ! preg_match( '/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}\.(png|jpg|webp)$/D', $name ) ) {
		return '';
	}

	$path = storage_dir() . '/' . $name;

	return is_file( $path ) ? $path : '';
}

/**
 * Xóa một file khỏi kho.
 *
 * @param string $name Tên file trong kho.
 */
function delete_stored( string $name ): void {
	$path = stored_path( $name );
	if ( '' !== $path ) {
		wp_delete_file( $path );
	}
}

/**
 * Địa chỉ mà người ngoài có thể dùng để mở kho, hoặc rỗng khi kho nằm ngoài thư mục web.
 */
function storage_url(): string {
	$dir  = wp_normalize_path( (string) realpath( storage_dir() ) );
	$root = wp_normalize_path( (string) realpath( WP_CONTENT_DIR ) );

	return '' !== $dir && str_starts_with( "$dir/", "$root/" ) ? content_url( substr( $dir, strlen( $root ) ) ) : '';
}

/**
 * Mục kiểm tra trong Công cụ → Tình trạng trang web: thử mở kho như một người ngoài.
 *
 * .htaccess không có tác dụng trên Nginx, và không có gì báo cho chủ trang biết điều đó. Cách chắc chắn
 * duy nhất là gọi thử.
 *
 * @return array<string, mixed>
 */
function check_storage(): array {
	$result = array(
		'label'       => __( 'Paid files cannot be opened with a direct link', 'lua-credits' ),
		'status'      => 'good',
		'badge'       => array(
			'label' => __( 'Security', 'lua-credits' ),
			'color' => 'blue',
		),
		'description' => '<p>' . esc_html__( 'The private folder is outside the public part of the site, or the server refuses to open it.', 'lua-credits' ) . '</p>',
		'test'        => 'lua_credits_storage',
	);

	$url = storage_url();
	if ( '' === $url || is_wp_error( prepare_storage() ) ) {
		return $result;
	}

	$probe = 'probe-' . wp_generate_password( 12, false ) . '.txt';
	file_put_contents( storage_dir() . "/$probe", 'probe' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$answer = wp_remote_get( "$url/$probe", array( 'sslverify' => false ) );
	wp_delete_file( storage_dir() . "/$probe" );

	if ( 'probe' === wp_remote_retrieve_body( $answer ) ) {
		$result['label']       = __( 'Anyone can open paid files with a direct link', 'lua-credits' );
		$result['status']      = 'critical';
		$result['description'] = '<p>' . esc_html__( 'The server ignores the .htaccess file in the private folder. This is normal on Nginx. Move the folder outside the public part of the site and set LUA_PRIVATE_DIR in wp-config.php.', 'lua-credits' ) . '</p>';
	} elseif ( is_wp_error( $answer ) ) {
		$result['label']       = __( 'Could not check whether paid files are private', 'lua-credits' );
		$result['status']      = 'recommended';
		$result['description'] = '<p>' . esc_html( $answer->get_error_message() ) . '</p>';
	}

	return $result;
}

add_filter(
	'site_status_tests',
	static function ( array $tests ): array {
		$tests['direct']['lua_credits_storage'] = array(
			'label' => __( 'Private files', 'lua-credits' ),
			'test'  => __NAMESPACE__ . '\check_storage',
		);

		return $tests;
	}
);

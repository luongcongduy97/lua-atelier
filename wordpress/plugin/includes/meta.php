<?php
/**
 * Khai báo các trường riêng: kiểu dữ liệu, cách làm sạch và ai được sửa.
 *
 * Dù dữ liệu đến từ khung nhập trong trang quản trị, từ REST API hay từ WP-CLI,
 * `update_post_meta()` đều chạy qua `sanitize_callback` khai báo ở đây.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

/**
 * Đăng ký trường với WordPress.
 */
function register_meta_fields(): void {
	// Chỉ người sửa được bài đó mới sửa được trường của nó qua REST API.
	$can_edit = static fn( $allowed, string $meta_key, int $post_id ): bool => current_user_can( 'edit_post', $post_id );

	register_post_meta(
		INGREDIENT,
		'lua_inci',
		array(
			'type'              => 'string',
			'label'             => __( 'Tên INCI', 'lua-atelier' ),
			'description'       => __( 'Tên quốc tế ghi trên bao bì mỹ phẩm.', 'lua-atelier' ),
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => $can_edit,
		)
	);

	register_post_meta(
		INGREDIENT,
		'lua_caution',
		array(
			'type'              => 'string',
			'label'             => __( 'Lưu ý', 'lua-atelier' ),
			'description'       => __( 'Điều cần để ý khi dùng.', 'lua-atelier' ),
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_textarea_field',
			'auth_callback'     => $can_edit,
		)
	);

	register_post_meta(
		INGREDIENT,
		'lua_sources',
		array(
			'type'              => 'array',
			'description'       => __( 'Nguồn tham khảo.', 'lua-atelier' ),
			'single'            => true,
			'default'           => array(),
			'show_in_rest'      => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'title' => array( 'type' => 'string' ),
							'url'   => array( 'type' => 'string' ),
						),
					),
				),
			),
			'sanitize_callback' => __NAMESPACE__ . '\sanitize_sources',
			'auth_callback'     => $can_edit,
		)
	);

	register_post_meta(
		LOOK,
		'lua_hotspots',
		array(
			'type'              => 'array',
			'description'       => __( 'Điểm bấm trên ảnh chính. x và y là phần trăm tính từ góc trên bên trái.', 'lua-atelier' ),
			'single'            => true,
			'default'           => array(),
			'show_in_rest'      => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'x'      => array(
								'type'    => 'number',
								'minimum' => 0,
								'maximum' => 100,
							),
							'y'      => array(
								'type'    => 'number',
								'minimum' => 0,
								'maximum' => 100,
							),
							'handle' => array( 'type' => 'string' ),
							'label'  => array( 'type' => 'string' ),
						),
					),
				),
			),
			'sanitize_callback' => __NAMESPACE__ . '\sanitize_hotspots',
			'auth_callback'     => $can_edit,
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_meta_fields' );

/**
 * Làm sạch danh sách điểm bấm. Dòng thiếu handle hoặc thiếu nhãn bị bỏ.
 *
 * @param mixed $value Dữ liệu chưa tin được.
 * @return array<int, array{x: float, y: float, handle: string, label: string}>
 */
function sanitize_hotspots( $value ): array {
	$clean = array();

	foreach ( is_array( $value ) ? $value : array() as $row ) {
		$row    = is_array( $row ) ? $row : array();
		$handle = sanitize_title( (string) ( $row['handle'] ?? '' ) );
		$label  = sanitize_text_field( (string) ( $row['label'] ?? '' ) );

		if ( '' === $handle || '' === $label ) {
			continue;
		}

		$clean[] = array(
			'x'      => clamp_percent( $row['x'] ?? 0 ),
			'y'      => clamp_percent( $row['y'] ?? 0 ),
			'handle' => $handle,
			'label'  => $label,
		);
	}

	return $clean;
}

/**
 * Ép về số từ 0 đến 100, một chữ số thập phân. Chấp nhận dấu phẩy thập phân kiểu Việt Nam.
 *
 * @param mixed $value Giá trị nhập vào.
 */
function clamp_percent( $value ): float {
	$number = (float) str_replace( ',', '.', is_scalar( $value ) ? (string) $value : '0' );

	return round( min( 100, max( 0, $number ) ), 1 );
}

/**
 * Làm sạch danh sách nguồn. Dòng không có tên bị bỏ; link chỉ nhận http và https.
 *
 * @param mixed $value Dữ liệu chưa tin được.
 * @return array<int, array{title: string, url: string}>
 */
function sanitize_sources( $value ): array {
	$clean = array();

	foreach ( is_array( $value ) ? $value : array() as $row ) {
		$row   = is_array( $row ) ? $row : array();
		$title = sanitize_text_field( (string) ( $row['title'] ?? '' ) );

		if ( '' === $title ) {
			continue;
		}

		$clean[] = array(
			'title' => $title,
			'url'   => esc_url_raw( (string) ( $row['url'] ?? '' ), array( 'http', 'https' ) ),
		);
	}

	return $clean;
}

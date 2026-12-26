<?php
/**
 * Nguồn và giấy phép của từng ảnh, lưu ngay trên tệp trong thư viện.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

/**
 * Các trường ghi nguồn: khóa => nhãn.
 *
 * @return array<string, string>
 */
function credit_fields(): array {
	return array(
		'lua_credit'     => __( 'Nguồn ảnh', 'lua-atelier' ),
		'lua_license'    => __( 'Giấy phép', 'lua-atelier' ),
		'lua_source_url' => __( 'Link nguồn', 'lua-atelier' ),
	);
}

/**
 * Đăng ký trường cho tệp đính kèm.
 */
function register_credit_meta(): void {
	foreach ( credit_fields() as $key => $label ) {
		register_post_meta(
			'attachment',
			$key,
			array(
				'type'              => 'string',
				'label'             => $label,
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'lua_source_url' === $key ? 'sanitize_url' : 'sanitize_text_field',
				'auth_callback'     => static fn( $allowed, string $meta_key, int $post_id ): bool => current_user_can( 'edit_post', $post_id ),
			)
		);
	}
}
add_action( 'init', __NAMESPACE__ . '\register_credit_meta' );

/**
 * Thêm ô nhập vào màn hình chi tiết ảnh trong thư viện.
 *
 * @param array<string, array> $fields Các ô có sẵn.
 * @param \WP_Post             $post   Tệp đang xem.
 * @return array<string, array>
 */
function add_credit_inputs( array $fields, \WP_Post $post ): array {
	foreach ( credit_fields() as $key => $label ) {
		$fields[ $key ] = array(
			'label' => $label,
			'input' => 'text',
			'value' => get_post_meta( $post->ID, $key, true ),
		);
	}

	return $fields;
}
add_filter( 'attachment_fields_to_edit', __NAMESPACE__ . '\add_credit_inputs', 10, 2 );

/**
 * Lưu ô nhập. WordPress đã kiểm tra nonce trước khi gọi filter này; quyền thì kiểm tra lại.
 *
 * @param array<string, mixed> $post       Dữ liệu tệp.
 * @param array<string, mixed> $attachment Giá trị các ô, chưa làm sạch.
 * @return array<string, mixed>
 */
function save_credit_inputs( array $post, array $attachment ): array {
	if ( current_user_can( 'edit_post', $post['ID'] ) ) {
		foreach ( array_keys( credit_fields() ) as $key ) {
			if ( isset( $attachment[ $key ] ) && is_string( $attachment[ $key ] ) ) {
				update_post_meta( $post['ID'], $key, $attachment[ $key ] );
			}
		}
	}

	return $post;
}
add_filter( 'attachment_fields_to_save', __NAMESPACE__ . '\save_credit_inputs', 10, 2 );

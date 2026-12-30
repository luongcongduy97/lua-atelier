<?php
/**
 * Gửi GraphQL tới Storefront API.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

// Shopify_Exception chỉ được ghi vào nhật ký, không bao giờ in ra trang.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

/**
 * Chỉ lo việc gửi, nhận và nhận ra lỗi. Không biết gì về sản phẩm hay giỏ hàng.
 */
class Storefront_Client {

	/** Giây. Đọc sản phẩm chỉ chờ ngắn, vì đã có bản cũ trong cache để thay. */
	public const READ_TIMEOUT = 3;

	/** Giây. Thao tác giỏ hàng không có gì thay được nên chờ lâu hơn. */
	public const CART_TIMEOUT = 8;

	/**
	 * Gửi một truy vấn và trả về phần `data`.
	 *
	 * @param string               $query     Truy vấn GraphQL.
	 * @param array<string, mixed> $variables Biến.
	 * @param int                  $timeout   Số giây chờ tối đa.
	 * @param bool                 $for_buyer true khi yêu cầu đến từ thao tác của khách.
	 * @throws Shopify_Exception Khi không nhận được dữ liệu dùng được.
	 */
	public function query( string $query, array $variables, int $timeout, bool $for_buyer = false ): array {
		$token = setting( 'SHOPIFY_STOREFRONT_PRIVATE_TOKEN' );

		if ( '' === shop_domain() || '' === $token ) {
			throw new Shopify_Exception( 'Thiếu SHOPIFY_STORE_DOMAIN hoặc SHOPIFY_STOREFRONT_PRIVATE_TOKEN.' );
		}

		$headers = array(
			'Content-Type'                     => 'application/json',
			'Shopify-Storefront-Private-Token' => $token,
		);
		$ip      = $for_buyer ? self::buyer_ip() : '';
		if ( '' !== $ip ) {
			$headers['Shopify-Storefront-Buyer-IP'] = $ip;
		}

		$response = wp_remote_post(
			sprintf( 'https://%s/api/%s/graphql.json', shop_domain(), rawurlencode( setting( 'SHOPIFY_API_VERSION', '2026-10' ) ) ),
			array(
				'timeout'     => $timeout,
				'redirection' => 0, // Không theo chuyển hướng, để token không bị gửi sang nơi khác.
				'headers'     => $headers,
				'body'        => wp_json_encode(
					array(
						'query'     => $query,
						'variables' => (object) $variables,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new Shopify_Exception( 'Không gọi được Shopify: ' . $response->get_error_message() );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( wp_remote_retrieve_body( $response ), true );
		$errors = is_array( $body ) ? ( $body['errors'] ?? array() ) : array();

		// Shopify trả mã 200 cả khi truy vấn sai, nên phải xem thêm mục errors.
		if ( 200 !== $status || $errors || ! is_array( $body['data'] ?? null ) ) {
			$detail = is_array( $errors ) ? implode( '; ', array_column( $errors, 'message' ) ) : (string) $errors;
			throw new Shopify_Exception( "Shopify trả mã $status" . ( '' === $detail ? '' : ": $detail" ) );
		}

		return $body['data'];
	}

	/**
	 * IP của khách, để Shopify phân biệt từng người thay vì dồn hết vào IP của máy chủ.
	 * IP nội bộ (khi chạy trên máy mình) không có ý nghĩa với Shopify nên bỏ qua.
	 */
	private static function buyer_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		return (string) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}
}

<?php
/**
 * Gửi GraphQL tới Admin API, để ghi danh sách bài viết liên quan vào sản phẩm.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

// Shopify_Exception chỉ được ghi vào nhật ký hoặc in trong Terminal, không bao giờ in ra trang.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

/**
 * Không có token cố định. Mỗi lần cần, đổi Client ID và Client secret lấy một token sống 24 giờ
 * (client credentials grant). Token chỉ giữ trong bộ nhớ của lượt chạy này, không ghi vào database.
 */
class Admin_Client {

	private const TIMEOUT = 10;

	/** Lỗi hay gặp khi xin token, theo tài liệu Shopify. */
	private const TOKEN_ERRORS = array(
		'shop_not_permitted'          => 'App và cửa hàng không cùng một tổ chức trong Dev Dashboard.',
		'application_cannot_be_found' => 'SHOPIFY_CLIENT_ID chưa đúng. Chép lại Client ID ở trang Settings của app.',
		'app_not_installed'           => 'App chưa được cài vào cửa hàng. Vào Dev Dashboard, mở app rồi bấm Install app.',
	);

	/**
	 * Token của lượt chạy này.
	 *
	 * @var string
	 */
	private string $token = '';

	/**
	 * Đã điền đủ thông tin app chưa.
	 */
	public static function is_configured(): bool {
		return '' !== shop_domain() && '' !== setting( 'SHOPIFY_CLIENT_ID' ) && '' !== setting( 'SHOPIFY_CLIENT_SECRET' );
	}

	/**
	 * Gửi một truy vấn và trả về phần `data`.
	 *
	 * @param string               $query     Truy vấn GraphQL.
	 * @param array<string, mixed> $variables Biến.
	 * @throws Shopify_Exception Khi không nhận được dữ liệu dùng được.
	 */
	public function query( string $query, array $variables = array() ): array {
		$body   = $this->post(
			sprintf( '/admin/api/%s/graphql.json', rawurlencode( setting( 'SHOPIFY_API_VERSION', '2026-10' ) ) ),
			array(
				'Content-Type'           => 'application/json',
				'X-Shopify-Access-Token' => $this->token(),
			),
			wp_json_encode(
				array(
					'query'     => $query,
					'variables' => (object) $variables,
				)
			)
		);
		$errors = $body['errors'] ?? array();

		if ( $errors || ! is_array( $body['data'] ?? null ) ) {
			throw new Shopify_Exception( 'Admin API từ chối: ' . ( is_array( $errors ) ? implode( '; ', array_column( $errors, 'message' ) ) : $errors ) );
		}

		return $body['data'];
	}

	/**
	 * Lấy token, mỗi lượt chạy chỉ xin một lần.
	 *
	 * @throws Shopify_Exception Khi Shopify không cấp.
	 */
	private function token(): string {
		if ( '' === $this->token ) {
			if ( ! self::is_configured() ) {
				throw new Shopify_Exception( 'Thiếu SHOPIFY_CLIENT_ID hoặc SHOPIFY_CLIENT_SECRET.' );
			}

			$body        = $this->post(
				'/admin/oauth/access_token',
				array( 'Content-Type' => 'application/x-www-form-urlencoded' ),
				http_build_query(
					array(
						'grant_type'    => 'client_credentials',
						'client_id'     => setting( 'SHOPIFY_CLIENT_ID' ),
						'client_secret' => setting( 'SHOPIFY_CLIENT_SECRET' ),
					)
				)
			);
			$this->token = is_string( $body['access_token'] ?? null ) ? $body['access_token'] : '';

			if ( '' === $this->token ) {
				throw new Shopify_Exception( 'Shopify không cấp token.' );
			}
		}

		return $this->token;
	}

	/**
	 * Gửi POST tới cửa hàng.
	 *
	 * @param string                $path    Đường dẫn.
	 * @param array<string, string> $headers Header.
	 * @param string                $body    Nội dung.
	 * @throws Shopify_Exception Khi không gọi được hoặc bị từ chối.
	 */
	private function post( string $path, array $headers, string $body ): array {
		$response = wp_remote_post(
			'https://' . shop_domain() . $path,
			array(
				'timeout'     => self::TIMEOUT,
				'redirection' => 0, // Không theo chuyển hướng, để secret không bị gửi sang nơi khác.
				'headers'     => $headers + array( 'Accept' => 'application/json' ),
				'body'        => $body,
			)
		);
		if ( is_wp_error( $response ) ) {
			throw new Shopify_Exception( 'Không gọi được Shopify: ' . $response->get_error_message() );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$text   = wp_remote_retrieve_body( $response );
		if ( 200 !== $status ) {
			foreach ( self::TOKEN_ERRORS as $code => $advice ) {
				if ( str_contains( $text, $code ) ) {
					throw new Shopify_Exception( $advice );
				}
			}
			throw new Shopify_Exception( "Shopify trả mã $status." . ( in_array( $status, array( 400, 401 ), true ) ? ' Kiểm tra lại Client ID và Client secret.' : '' ) );
		}

		$data = json_decode( $text, true );

		return is_array( $data ) ? $data : array();
	}
}

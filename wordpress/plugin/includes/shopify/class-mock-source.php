<?php
/**
 * Nguồn giả: đọc data/products.json trong plugin, giỏ hàng nằm trong transient.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

/**
 * Cư xử giống Shopify ở những điểm giao diện cần: hết hàng, thiếu hàng, giỏ hết hạn.
 */
class Mock_Source implements Product_Source, Cart_Source {

	private const CART_LIFETIME = 10 * DAY_IN_SECONDS;

	/**
	 * {@inheritDoc}
	 *
	 * @param string[] $handles Handle.
	 */
	public function products( array $handles ): array {
		return array_map( array( self::class, 'to_product' ), array_intersect_key( self::data(), array_flip( $handles ) ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function catalog(): array {
		return array_map(
			static fn( array $item ): array => array(
				'handle'       => $item['handle'],
				'title'        => $item['title'],
				'price'        => format_money( min( array_column( $item['variants'], 'price' ) ) ),
				'image'        => self::to_image( $item['image'] ),
				'ingredients'  => $item['ingredients'],
				'skin_types'   => $item['skin_types'],
				'routine_step' => $item['routine_step'],
			),
			array_values( self::data() )
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $cart_id Mã giỏ.
	 */
	public function get_cart( string $cart_id ): ?array {
		$quantities = get_transient( self::key( $cart_id ) );

		return is_array( $quantities ) ? $this->to_cart( $cart_id, $quantities ) : null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string|null $cart_id Mã giỏ, hoặc null.
	 * @param array       $lines   Các dòng cần thêm.
	 * @throws Cart_Exception Khi không thêm được món nào.
	 */
	public function add_lines( ?string $cart_id, array $lines ): array {
		$cart_id  ??= 'mock-' . bin2hex( random_bytes( 16 ) );
		$quantities = get_transient( self::key( $cart_id ) );
		$quantities = is_array( $quantities ) ? $quantities : array();
		$notices    = array();

		$errors = array();
		foreach ( $lines as $line ) {
			$id = $line['variant_id'];
			try {
				$quantities[ $id ] = self::clamp( $id, ( $quantities[ $id ] ?? 0 ) + $line['quantity'], $notices );
			} catch ( Cart_Exception $error ) {
				$errors[] = $error;
			}
		}

		// Mua trọn bộ mà một món hết hàng: các món còn lại vẫn vào giỏ, món hết thì báo tên.
		if ( count( $errors ) === count( $lines ) ) {
			throw $errors[0];
		}
		foreach ( $errors as $error ) {
			$notices[] = html_entity_decode( $error->getMessage(), ENT_QUOTES );
		}

		return $this->save( $cart_id, $quantities, $notices );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $cart_id  Mã giỏ.
	 * @param string $line_id  Mã dòng, ở nguồn này là mã biến thể.
	 * @param int    $quantity Số lượng mới.
	 * @throws Cart_Exception Khi giỏ không còn dòng đó.
	 */
	public function update_line( string $cart_id, string $line_id, int $quantity ): array {
		$quantities = get_transient( self::key( $cart_id ) );
		if ( ! is_array( $quantities ) || ! isset( $quantities[ $line_id ] ) ) {
			throw new Cart_Exception( esc_html__( 'Món này không còn trong giỏ.', 'lua-atelier' ) );
		}

		$notices = array();
		if ( 0 === $quantity ) {
			unset( $quantities[ $line_id ] );
		} else {
			$quantities[ $line_id ] = self::clamp( $line_id, $quantity, $notices );
		}

		return $this->save( $cart_id, $quantities, $notices );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $cart_id Mã giỏ.
	 * @throws Cart_Exception Khi giỏ trống.
	 */
	public function checkout_url( string $cart_id ): string {
		if ( ! get_transient( self::key( $cart_id ) ) ) {
			throw new Cart_Exception( esc_html__( 'Giỏ hàng đang trống.', 'lua-atelier' ) );
		}

		return home_url( '/thanh-toan-demo/' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $cart_id Mã giỏ.
	 */
	public function is_cart_id( string $cart_id ): bool {
		return (bool) preg_match( '/^mock-[0-9a-f]{32}$/', $cart_id );
	}

	/**
	 * Danh mục trong file JSON, khóa là handle.
	 *
	 * @return array<string, array>
	 */
	private static function data(): array {
		static $data = null;

		return $data ??= array_column( wp_json_file_decode( dirname( __DIR__, 2 ) . '/data/products.json', array( 'associative' => true ) ), null, 'handle' );
	}

	/**
	 * Mọi biến thể, khóa là mã biến thể, kèm tên sản phẩm.
	 *
	 * @return array<string, array>
	 */
	private static function variants(): array {
		static $variants = null;

		if ( null === $variants ) {
			$variants = array();
			foreach ( self::data() as $item ) {
				foreach ( $item['variants'] as $variant ) {
					$variants[ $variant['id'] ] = array( 'product' => $item['title'] ) + $variant;
				}
			}
		}

		return $variants;
	}

	/**
	 * Giới hạn số lượng theo tồn kho và ghi câu báo nếu phải giảm.
	 *
	 * @param string   $variant_id Mã biến thể.
	 * @param int      $quantity   Số lượng khách muốn.
	 * @param string[] $notices    Nơi thêm câu báo.
	 * @throws Cart_Exception Khi món không tồn tại hoặc đã hết.
	 */
	private static function clamp( string $variant_id, int $quantity, array &$notices ): int {
		$variant = self::variants()[ $variant_id ] ?? null;

		if ( ! $variant ) {
			throw new Cart_Exception( esc_html__( 'Không tìm thấy món này.', 'lua-atelier' ) );
		}
		if ( 0 === $variant['stock'] ) {
			/* translators: %s: tên sản phẩm. */
			throw new Cart_Exception( esc_html( sprintf( __( '%s đã hết hàng.', 'lua-atelier' ), $variant['product'] ) ) );
		}
		if ( $quantity > $variant['stock'] ) {
			/* translators: 1: tên sản phẩm, 2: số lượng còn. */
			$notices[] = sprintf( __( '%1$s chỉ còn %2$d món.', 'lua-atelier' ), $variant['product'], $variant['stock'] );
		}

		return min( $quantity, $variant['stock'] );
	}

	/**
	 * Lưu giỏ và trả về dạng chung.
	 *
	 * @param string             $cart_id    Mã giỏ.
	 * @param array<string, int> $quantities Mã biến thể => số lượng.
	 * @param string[]           $notices    Câu báo cho khách.
	 */
	private function save( string $cart_id, array $quantities, array $notices ): array {
		set_transient( self::key( $cart_id ), $quantities, self::CART_LIFETIME );

		return array( 'notices' => $notices ) + $this->to_cart( $cart_id, $quantities );
	}

	/**
	 * Tên transient. Băm mã giỏ để ai đọc được database cũng không lấy được giỏ của khách.
	 *
	 * @param string $cart_id Mã giỏ.
	 */
	private static function key( string $cart_id ): string {
		return 'lua_cart_' . hash( 'sha256', $cart_id );
	}

	/**
	 * Đổi ảnh về dạng chung.
	 *
	 * @param array{file: string, alt: string} $image Ảnh trong file JSON.
	 */
	private static function to_image( array $image ): array {
		$src = self::image_url( $image['file'] );

		return array(
			'src'       => $src,
			'src_large' => $src,
			'width'     => 600,
			'height'    => 750,
			'alt'       => $image['alt'],
		);
	}

	/**
	 * Địa chỉ một ảnh trong thư mục data.
	 *
	 * @param string $file Tên file.
	 */
	private static function image_url( string $file ): string {
		return plugins_url( 'data/images/' . $file, dirname( __DIR__, 2 ) . '/lua-atelier.php' );
	}

	/**
	 * Đổi sản phẩm về dạng chung.
	 *
	 * @param array $item Sản phẩm trong file JSON.
	 */
	private static function to_product( array $item ): array {
		$prices = array_column( $item['variants'], 'price' );

		return array(
			'handle'       => $item['handle'],
			'title'        => $item['title'],
			'url'          => '',
			'available'    => array_sum( array_column( $item['variants'], 'stock' ) ) > 0,
			'options'      => $item['options'],
			'price'        => format_money( min( $prices ) ),
			'amount'       => (float) min( $prices ),
			'price_varies' => min( $prices ) !== max( $prices ),
			'image'        => self::to_image( $item['image'] ),
			'variants'     => array_map(
				static fn( array $variant ): array => array(
					'id'        => $variant['id'],
					'title'     => $variant['title'],
					'price'     => format_money( $variant['price'] ),
					'available' => $variant['stock'] > 0,
				),
				$item['variants']
			),
		);
	}

	/**
	 * Đổi giỏ hàng về dạng chung.
	 *
	 * @param string             $cart_id    Mã giỏ.
	 * @param array<string, int> $quantities Mã biến thể => số lượng.
	 */
	private function to_cart( string $cart_id, array $quantities ): array {
		$lines    = array();
		$subtotal = 0;

		// Bỏ qua món đã bị xóa khỏi file JSON sau khi khách cho vào giỏ.
		foreach ( array_intersect_key( $quantities, self::variants() ) as $id => $quantity ) {
			$variant   = self::variants()[ $id ];
			$subtotal += $variant['price'] * $quantity;
			$lines[]   = array(
				'id'         => $id,
				'variant_id' => $id,
				'title'      => $variant['product'],
				'variant'    => $variant['title'],
				'quantity'   => $quantity,
				'price'      => format_money( $variant['price'] ),
				'total'      => format_money( $variant['price'] * $quantity ),
				'image'      => self::image_url( $variant['image'] ),
				'url'        => '',
			);
		}

		return array(
			'id'       => $cart_id,
			'count'    => array_sum( array_column( $lines, 'quantity' ) ),
			'subtotal' => format_money( $subtotal ),
			'shop_url' => '',
			'lines'    => $lines,
			'notices'  => array(),
		);
	}
}

<?php
/**
 * Nguồn thật: Storefront API của Shopify.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

/**
 * Đổi câu trả lời của Shopify về dạng chung khai trong interfaces.php.
 */
class Storefront_Source implements Product_Source, Cart_Source {

	/** Cửa hàng chỉ bán ở Việt Nam, nên giá và chữ luôn lấy theo ngữ cảnh này. */
	private const CONTEXT = '@inContext(country: VN, language: VI)';

	private const IMAGE = 'altText width height small: url(transform: { maxWidth: 360, preferredContentType: WEBP }) large: url(transform: { maxWidth: 720, preferredContentType: WEBP })';

	private const PRODUCT = '
		fragment ProductFields on Product {
			handle title availableForSale onlineStoreUrl
			featuredImage { ' . self::IMAGE . ' }
			priceRange { minVariantPrice { amount currencyCode } maxVariantPrice { amount } }
			options { name }
			variants(first: 100) { nodes { id title availableForSale price { amount currencyCode } } }
		}';

	/** Danh mục gọn. 100 sản phẩm là giới hạn đã biết, xem docs/ARCHITECTURE.md. */
	public const CATALOG_QUERY = '
		query Catalog ' . self::CONTEXT . ' {
			products(first: 100, sortKey: TITLE) {
				nodes {
					handle title
					featuredImage { ' . self::IMAGE . ' }
					priceRange { minVariantPrice { amount currencyCode } }
					ingredients: metafield(namespace: "custom", key: "ingredients") { ...Handles }
					skinTypes: metafield(namespace: "custom", key: "skin_types") { ...Handles }
					routineStep: metafield(namespace: "custom", key: "routine_step") { value }
				}
			}
		}
		fragment Handles on Metafield { references(first: 30) { nodes { ... on Metaobject { handle } } } }';

	private const CART = '
		fragment CartFields on Cart {
			id totalQuantity
			cost { subtotalAmount { amount currencyCode } }
			lines(first: 100) {
				nodes {
					id quantity
					cost { totalAmount { amount currencyCode } }
					merchandise {
						... on ProductVariant {
							id title price { amount currencyCode }
							image { altText width height small: url(transform: { maxWidth: 240, preferredContentType: WEBP }) }
							product { handle title onlineStoreUrl }
						}
					}
				}
			}
		}';

	public const CART_QUERY     = 'query Cart($id: ID!) ' . self::CONTEXT . ' { cart(id: $id) { ...CartFields } }' . self::CART;
	public const CREATE_CART    = 'mutation CreateCart($input: CartInput!) ' . self::CONTEXT . ' { result: cartCreate(input: $input) { cart { ...CartFields } userErrors { code message } warnings { code message } } }' . self::CART;
	public const ADD_LINES      = 'mutation AddLines($id: ID!, $lines: [CartLineInput!]!) ' . self::CONTEXT . ' { result: cartLinesAdd(cartId: $id, lines: $lines) { cart { ...CartFields } userErrors { code message } warnings { code message } } }' . self::CART;
	public const UPDATE_LINES   = 'mutation UpdateLines($id: ID!, $lines: [CartLineUpdateInput!]!) ' . self::CONTEXT . ' { result: cartLinesUpdate(cartId: $id, lines: $lines) { cart { ...CartFields } userErrors { code message } warnings { code message } } }' . self::CART;
	public const REMOVE_LINES   = 'mutation RemoveLines($id: ID!, $lines: [ID!]!) ' . self::CONTEXT . ' { result: cartLinesRemove(cartId: $id, lineIds: $lines) { cart { ...CartFields } userErrors { code message } warnings { code message } } }' . self::CART;
	public const CHECKOUT_QUERY = 'query Checkout($id: ID!) ' . self::CONTEXT . ' { cart(id: $id) { checkoutUrl totalQuantity } }';

	/**
	 * Nơi gửi truy vấn.
	 *
	 * @var Storefront_Client
	 */
	private Storefront_Client $client;

	/**
	 * Nhận client từ ngoài để test thay được.
	 *
	 * @param Storefront_Client $client Nơi gửi truy vấn.
	 */
	public function __construct( Storefront_Client $client ) {
		$this->client = $client;
	}

	/**
	 * Truy vấn cho nhiều handle: mỗi sản phẩm một bí danh p0, p1... trong cùng một yêu cầu.
	 *
	 * @param int $count Số sản phẩm.
	 */
	public static function products_query( int $count ): string {
		$parameters = array();
		$fields     = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$parameters[] = "\$h$i: String!";
			$fields[]     = "p$i: product(handle: \$h$i) { ...ProductFields }";
		}

		return 'query Products(' . implode( ', ', $parameters ) . ') ' . self::CONTEXT . ' { ' . implode( ' ', $fields ) . ' }' . self::PRODUCT;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string[] $handles Handle.
	 */
	public function products( array $handles ): array {
		$handles   = array_values( $handles );
		$variables = array();
		foreach ( $handles as $i => $handle ) {
			$variables[ "h$i" ] = $handle;
		}

		$data     = $this->client->query( self::products_query( count( $handles ) ), $variables, Storefront_Client::READ_TIMEOUT );
		$products = array();
		foreach ( $handles as $i => $handle ) {
			if ( $data[ "p$i" ] ?? null ) {
				$products[ $handle ] = self::to_product( $data[ "p$i" ] );
			}
		}

		return $products;
	}

	/**
	 * {@inheritDoc}
	 */
	public function catalog(): array {
		$data    = $this->client->query( self::CATALOG_QUERY, array(), Storefront_Client::READ_TIMEOUT );
		$handles = static fn( ?array $metafield ): array => array_values( array_filter( array_column( $metafield['references']['nodes'] ?? array(), 'handle' ) ) );

		return array_map(
			static fn( array $node ): array => array(
				'handle'       => $node['handle'],
				'title'        => $node['title'],
				'price'        => self::money( $node['priceRange']['minVariantPrice'] ),
				'image'        => self::to_image( $node['featuredImage'], $node['title'] ),
				'ingredients'  => $handles( $node['ingredients'] ),
				'skin_types'   => $handles( $node['skinTypes'] ),
				'routine_step' => $node['routineStep']['value'] ?? '',
			),
			$data['products']['nodes']
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $cart_id Mã giỏ.
	 */
	public function get_cart( string $cart_id ): ?array {
		$data = $this->client->query( self::CART_QUERY, array( 'id' => $cart_id ), Storefront_Client::CART_TIMEOUT, true );

		return $data['cart'] ? self::to_cart( $data['cart'] ) : null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string|null $cart_id Mã giỏ, hoặc null.
	 * @param array       $lines   Các dòng cần thêm.
	 */
	public function add_lines( ?string $cart_id, array $lines ): array {
		$input = array_map(
			static fn( array $line ): array => array(
				'merchandiseId' => $line['variant_id'],
				'quantity'      => $line['quantity'],
			),
			$lines
		);

		if ( null === $cart_id ) {
			return $this->mutate(
				self::CREATE_CART,
				array(
					'input' => array(
						'lines'         => $input,
						'buyerIdentity' => array( 'countryCode' => 'VN' ),
					),
				)
			);
		}

		return $this->mutate(
			self::ADD_LINES,
			array(
				'id'    => $cart_id,
				'lines' => $input,
			)
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $cart_id  Mã giỏ.
	 * @param string $line_id  Mã dòng.
	 * @param int    $quantity Số lượng mới.
	 */
	public function update_line( string $cart_id, string $line_id, int $quantity ): array {
		if ( 0 === $quantity ) {
			return $this->mutate(
				self::REMOVE_LINES,
				array(
					'id'    => $cart_id,
					'lines' => array( $line_id ),
				)
			);
		}

		return $this->mutate(
			self::UPDATE_LINES,
			array(
				'id'    => $cart_id,
				'lines' => array(
					array(
						'id'       => $line_id,
						'quantity' => $quantity,
					),
				),
			)
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $cart_id Mã giỏ.
	 * @throws Cart_Exception Khi giỏ trống hoặc đã hết hạn.
	 */
	public function checkout_url( string $cart_id ): string {
		$data = $this->client->query( self::CHECKOUT_QUERY, array( 'id' => $cart_id ), Storefront_Client::CART_TIMEOUT, true );

		if ( empty( $data['cart']['totalQuantity'] ) ) {
			throw new Cart_Exception( esc_html__( 'Giỏ hàng đang trống.', 'lua-atelier' ) );
		}

		return $data['cart']['checkoutUrl'];
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $cart_id Mã giỏ.
	 */
	public function is_cart_id( string $cart_id ): bool {
		return strlen( $cart_id ) < 500 && (bool) preg_match( '#^gid://shopify/Cart/[^\s"\'<>]+$#', $cart_id );
	}

	/**
	 * Chạy một thao tác giỏ hàng và đổi lỗi của Shopify thành câu khách hiểu được.
	 *
	 * @param string               $query     Mutation, kết quả đặt tên là `result`.
	 * @param array<string, mixed> $variables Biến.
	 * @throws Cart_Exception Khi Shopify từ chối.
	 */
	private function mutate( string $query, array $variables ): array {
		$result = $this->client->query( $query, $variables, Storefront_Client::CART_TIMEOUT, true )['result'];

		if ( $result['userErrors'] || ! $result['cart'] ) {
			// Câu của Shopify đã theo ngôn ngữ của cửa hàng (xem CONTEXT). esc_html vì nó sẽ được in ra.
			throw new Cart_Exception( esc_html( $result['userErrors'][0]['message'] ?? __( 'Chưa cập nhật được giỏ hàng.', 'lua-atelier' ) ) );
		}

		$cart            = self::to_cart( $result['cart'] );
		$cart['notices'] = array_values( array_unique( array_column( $result['warnings'], 'message' ) ) );

		return $cart;
	}

	/**
	 * Số tiền kèm định dạng.
	 *
	 * @param array{amount: string, currencyCode: string} $money MoneyV2 của Shopify.
	 */
	private static function money( array $money ): string {
		return format_money( $money['amount'], $money['currencyCode'] );
	}

	/**
	 * Đổi ảnh về dạng chung.
	 *
	 * @param array|null $image Ảnh của Shopify.
	 * @param string     $title Tên sản phẩm, dùng khi ảnh chưa có alt.
	 */
	private static function to_image( ?array $image, string $title ): ?array {
		return $image ? array(
			'src'       => $image['small'],
			'src_large' => $image['large'] ?? $image['small'],
			'width'     => (int) $image['width'],
			'height'    => (int) $image['height'],
			'alt'       => $image['altText'] ? $image['altText'] : $title,
		) : null;
	}

	/**
	 * Đổi sản phẩm về dạng chung.
	 *
	 * @param array $node Sản phẩm của Shopify.
	 */
	private static function to_product( array $node ): array {
		$min = $node['priceRange']['minVariantPrice'];

		return array(
			'handle'       => $node['handle'],
			'title'        => $node['title'],
			'url'          => $node['onlineStoreUrl'] ? $node['onlineStoreUrl'] : shop_url( '/products/' . $node['handle'] ),
			'available'    => $node['availableForSale'],
			'options'      => array_column( $node['options'], 'name' ),
			'price'        => self::money( $min ),
			'amount'       => (float) $min['amount'],
			'price_varies' => (float) $min['amount'] !== (float) $node['priceRange']['maxVariantPrice']['amount'],
			'image'        => self::to_image( $node['featuredImage'], $node['title'] ),
			'variants'     => array_map(
				static fn( array $variant ): array => array(
					'id'        => $variant['id'],
					'title'     => 'Default Title' === $variant['title'] ? '' : $variant['title'],
					'price'     => self::money( $variant['price'] ),
					'available' => $variant['availableForSale'],
				),
				$node['variants']['nodes']
			),
		);
	}

	/**
	 * Đổi giỏ hàng về dạng chung.
	 *
	 * @param array $cart Giỏ của Shopify.
	 */
	private static function to_cart( array $cart ): array {
		$lines = array_map(
			static fn( array $line ): array => array(
				'id'         => $line['id'],
				'variant_id' => $line['merchandise']['id'],
				'title'      => $line['merchandise']['product']['title'],
				'variant'    => 'Default Title' === $line['merchandise']['title'] ? '' : $line['merchandise']['title'],
				'quantity'   => (int) $line['quantity'],
				'price'      => self::money( $line['merchandise']['price'] ),
				'total'      => self::money( $line['cost']['totalAmount'] ),
				'image'      => $line['merchandise']['image']['small'] ?? '',
				'url'        => (string) $line['merchandise']['product']['onlineStoreUrl'],
			),
			$cart['lines']['nodes']
		);

		return array(
			'id'       => $cart['id'],
			'count'    => (int) $cart['totalQuantity'],
			'subtotal' => self::money( $cart['cost']['subtotalAmount'] ),
			'shop_url' => self::permalink( $lines ),
			'lines'    => $lines,
			'notices'  => array(),
		);
	}

	/**
	 * Link mang các món trong giỏ sang giỏ của cửa hàng Shopify, vì hai giỏ không tự nhập làm một.
	 *
	 * @param array $lines Các dòng ở dạng chung.
	 */
	private static function permalink( array $lines ): string {
		$items = array_map(
			static fn( array $line ): string => preg_replace( '/\D/', '', strrchr( $line['variant_id'], '/' ) ) . ':' . $line['quantity'],
			$lines
		);

		return $items ? shop_url( '/cart/' . implode( ',', $items ) . '?storefront=true' ) : '';
	}
}

<?php
/**
 * Hợp đồng giữa phần còn lại của plugin và nguồn dữ liệu cửa hàng.
 *
 * Có hai nguồn: Mock_Source (file JSON trong plugin) và Storefront_Source (Shopify). Khối, giỏ
 * hàng và REST chỉ biết các interface này, nên không có chỗ nào phải hỏi "đang chạy thật hay giả".
 *
 * Một sản phẩm luôn có dạng:
 *   handle, title, url (rỗng khi chưa có cửa hàng), available, options (tên các lựa chọn),
 *   price (đã định dạng), amount (con số, của biến thể rẻ nhất), price_varies,
 *   image => ( src, src_large, width, height, alt ) hoặc null,
 *   variants => danh sách ( id, title, price, available ).
 *
 * @package LuaAtelier
 */

// Bốn khai báo ngắn này là một hợp đồng, đọc chung một chỗ dễ hiểu hơn tách bốn file.
// phpcs:disable Generic.Files.OneObjectStructurePerFile, WordPress.Files.FileName

namespace LuaAtelier\Shopify;

defined( 'ABSPATH' ) || exit;

/** Shopify không trả lời được hoặc từ chối. Thông điệp dành cho nhật ký, không in cho khách. */
class Shopify_Exception extends \RuntimeException {}

/** Yêu cầu của khách không thực hiện được, ví dụ món vừa hết. Thông điệp in được cho khách. */
class Cart_Exception extends \RuntimeException {}

interface Product_Source {
	/**
	 * Lấy nhiều sản phẩm trong một lần gọi.
	 *
	 * @param string[] $handles Handle.
	 * @return array<string, array> Handle => sản phẩm. Handle không tồn tại thì không có mặt.
	 * @throws Shopify_Exception Khi nguồn không trả lời được.
	 */
	public function products( array $handles ): array;

	/**
	 * Danh mục gọn, đủ để chọn và lọc: handle, title, price, image, ingredients, skin_types, routine_step.
	 *
	 * @return array<int, array>
	 * @throws Shopify_Exception Khi nguồn không trả lời được.
	 */
	public function catalog(): array;
}

/**
 * Giỏ hàng luôn có dạng: id, count, subtotal (đã định dạng), shop_url,
 *   lines => danh sách ( id, variant_id, title, variant, quantity, price, total, image, url ),
 *   notices => câu thông báo cho khách, ví dụ Shopify tự giảm số lượng vì thiếu hàng.
 */
interface Cart_Source {
	/**
	 * Đọc giỏ. Trả về null khi giỏ đã hết hạn hoặc không tồn tại.
	 *
	 * @param string $cart_id Mã giỏ.
	 */
	public function get_cart( string $cart_id ): ?array;

	/**
	 * Thêm các dòng. Chưa có giỏ thì tạo mới.
	 *
	 * @param string|null                                          $cart_id Mã giỏ, hoặc null.
	 * @param array<int, array{variant_id: string, quantity: int}> $lines   Các dòng cần thêm.
	 */
	public function add_lines( ?string $cart_id, array $lines ): array;

	/**
	 * Đổi số lượng một dòng. Số lượng 0 là bỏ dòng đó.
	 *
	 * @param string $cart_id  Mã giỏ.
	 * @param string $line_id  Mã dòng.
	 * @param int    $quantity Số lượng mới.
	 */
	public function update_line( string $cart_id, string $line_id, int $quantity ): array;

	/**
	 * Địa chỉ trang thanh toán, chỉ lấy lúc khách bấm nút.
	 *
	 * @param string $cart_id Mã giỏ.
	 */
	public function checkout_url( string $cart_id ): string;

	/**
	 * Mã giỏ lấy từ cookie có đúng dạng của nguồn này không.
	 *
	 * @param string $cart_id Mã giỏ.
	 */
	public function is_cart_id( string $cart_id ): bool;
}

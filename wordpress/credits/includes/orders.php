<?php
/**
 * Từ đơn hàng sang sổ tín dụng: cộng khi đơn hoàn tất, lấy lại khi hoàn tiền.
 *
 * Cộng ở trạng thái "hoàn tất" chứ không ở "đã trả tiền". Thẻ thì hai việc xảy ra cùng lúc, còn
 * chuyển khoản thì người quản trị bấm hoàn tất khi thấy tiền về. Một chỗ xử lý cho cả hai.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

/**
 * Chép số tín dụng của gói vào dòng đơn lúc mua. Sau này gói đổi từ 12 xuống 10 tín dụng thì đơn cũ
 * vẫn là 12.
 *
 * @param \WC_Order_Item_Product $item   Dòng đơn hàng.
 * @param string                 $key    Khóa dòng trong giỏ.
 * @param array                  $values Dòng trong giỏ.
 */
function copy_credits_to_order( $item, $key, $values ): void {
	$credits = pack_credits( $values['data'] ?? null );
	if ( $credits ) {
		$item->update_meta_data( CREDITS_META, $credits );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', __NAMESPACE__ . '\copy_credits_to_order', 10, 3 );

/**
 * WooCommerce chỉ tự hoàn tất đơn có sản phẩm vừa ảo vừa tải về. Gói tín dụng không có file tải, nên
 * không có bộ lọc này thì đơn trả tiền xong vẫn nằm ở "đang xử lý" và khách không nhận được gì.
 *
 * @param bool        $needs   Có cần người xử lý không.
 * @param \WC_Product $product Sản phẩm.
 */
function pack_needs_no_processing( $needs, $product ) {
	return pack_credits( $product ) ? false : $needs;
}
add_filter( 'woocommerce_order_item_needs_processing', __NAMESPACE__ . '\pack_needs_no_processing', 10, 2 );

/**
 * Tổng tín dụng của một đơn.
 *
 * Đơn do người quản trị tạo tay không đi qua giỏ nên chưa có số chép sẵn, lúc đó đọc từ sản phẩm.
 *
 * @param \WC_Order $order Đơn hàng.
 */
function order_credits( \WC_Order $order ): int {
	$total = 0;
	foreach ( $order->get_items() as $item ) {
		if ( $item instanceof \WC_Order_Item_Product ) {
			$copied = $item->get_meta( CREDITS_META );
			$total += $item->get_quantity() * ( '' === $copied ? pack_credits( $item->get_product() ) : absint( $copied ) );
		}
	}

	return $total;
}

/**
 * Phần tín dụng ứng với số tiền đã hoàn.
 *
 * Làm tròn trên tổng đã hoàn, không trên từng lần. Hoàn ba lần một phần ba của gói 5 tín dụng thì ba
 * lần cộng lại vẫn đúng 5, không phải 6.
 *
 * @param int   $credits  Tín dụng của đơn.
 * @param float $refunded Tổng tiền đã hoàn.
 * @param float $total    Tổng tiền của đơn.
 */
function refunded_share( int $credits, float $refunded, float $total ): int {
	if ( $total <= 0 || $refunded <= 0 ) {
		return 0;
	}

	return (int) round( $credits * min( 1, $refunded / $total ) );
}

/**
 * Cộng tín dụng của một đơn. Gọi lại bao nhiêu lần cũng chỉ cộng một lần, nhờ `ref` là order:{id}.
 *
 * @param int            $order_id ID đơn.
 * @param \WC_Order|null $order    Đơn hàng, nếu đã có sẵn.
 */
function award_order( $order_id, $order = null ): void {
	$order   = $order instanceof \WC_Order ? $order : wc_get_order( $order_id );
	$credits = $order ? order_credits( $order ) : 0;
	if ( ! $credits ) {
		return;
	}

	if ( ! $order->get_customer_id() ) {
		$order->add_order_note( __( 'No credits were added: this order is not linked to an account. Choose the customer, then run the order action “Add purchased credits”.', 'lua-credits' ) );
		return;
	}

	// Đơn hoàn tiền một phần rồi mới hoàn tất thì chỉ cộng phần còn lại.
	$credits -= refunded_share( $credits, (float) $order->get_total_refunded(), (float) $order->get_total() );
	if ( $credits <= 0 ) {
		return;
	}

	try {
		$result = record( $order->get_customer_id(), $credits, 'purchase', 'order:' . $order->get_id(), array( 'order_id' => $order->get_id() ) );
	} catch ( \Throwable $error ) {
		report_failure( $order, $error );
		return;
	}

	if ( 'done' === $result['status'] ) {
		$order->add_order_note(
			/* translators: 1: number of credits, 2: new balance. */
			sprintf( __( 'Added %1$s credits. New balance: %2$s.', 'lua-credits' ), number_format_i18n( $credits ), number_format_i18n( $result['balance'] ) )
		);
	}
}
add_action( 'woocommerce_order_status_completed', __NAMESPACE__ . '\award_order', 10, 2 );

/**
 * Lấy lại tín dụng khi hoàn tiền, theo tỉ lệ số tiền. Khách đã tiêu bớt thì lấy phần còn.
 *
 * Không được để lỗi thoát ra khỏi hàm này: WooCommerce sẽ xóa luôn bản ghi hoàn tiền, trong khi tiền
 * đã trả lại cho khách.
 *
 * @param int $order_id  ID đơn.
 * @param int $refund_id ID lần hoàn tiền.
 */
function reclaim_refund( $order_id, $refund_id ): void {
	$order  = wc_get_order( $order_id );
	$refund = wc_get_order( $refund_id );
	if ( ! $order instanceof \WC_Order || ! $refund instanceof \WC_Order_Refund ) {
		return;
	}

	try {
		// Đơn chưa từng được cộng thì không có gì để lấy lại.
		$awarded = entry( "order:$order_id" );
		if ( ! $awarded ) {
			return;
		}

		$credits = order_credits( $order );
		$total   = (float) $order->get_total();
		$after   = (float) $order->get_total_refunded();
		$take    = refunded_share( $credits, $after, $total ) - refunded_share( $credits, $after - (float) $refund->get_amount(), $total );
		if ( $take <= 0 ) {
			return;
		}

		$result = record(
			(int) $awarded->user_id,
			-$take,
			'refund',
			"refund:$refund_id",
			array(
				'order_id' => $order_id,
				'actor_id' => get_current_user_id(),
				'partial'  => true,
			)
		);
	} catch ( \Throwable $error ) {
		report_failure( $order, $error );
		return;
	}

	$taken = abs( $result['amount'] );
	if ( 'duplicate' === $result['status'] ) {
		return;
	}
	if ( $taken < $take ) {
		$order->add_order_note(
			/* translators: 1: credits taken back, 2: credits that should have been taken back. */
			sprintf( __( 'Took back %1$s of %2$s credits. The customer had already spent the rest.', 'lua-credits' ), number_format_i18n( $taken ), number_format_i18n( $take ) )
		);
		return;
	}
	$order->add_order_note(
		/* translators: 1: number of credits, 2: new balance. */
		sprintf( __( 'Took back %1$s credits. New balance: %2$s.', 'lua-credits' ), number_format_i18n( $taken ), number_format_i18n( $result['balance'] ) )
	);
}
add_action( 'woocommerce_order_refunded', __NAMESPACE__ . '\reclaim_refund', 10, 2 );

/**
 * Ghi lỗi vào nhật ký và vào đơn hàng, để người quản trị thấy mà xử lý.
 *
 * @param \WC_Order  $order Đơn hàng.
 * @param \Throwable $error Lỗi.
 */
function report_failure( \WC_Order $order, \Throwable $error ): void {
	wc_get_logger()->error(
		sprintf( 'Order #%d: %s', $order->get_id(), $error->getMessage() ),
		array( 'source' => 'lua-credits' )
	);
	$order->add_order_note( __( 'The credit balance could not be updated. Check the log, then run the order action “Add purchased credits” or adjust the balance by hand.', 'lua-credits' ) );
}

/**
 * Trong trang quản trị đơn hàng, hiện "Tín dụng: 12" thay cho tên trường trong mã. Khách không thấy
 * trường này vì tên bắt đầu bằng gạch dưới.
 */
add_filter( 'woocommerce_order_item_display_meta_key', static fn( $label, $meta ) => CREDITS_META === $meta->key ? __( 'Credits', 'lua-credits' ) : $label, 10, 2 );

/**
 * Thêm việc "Cộng tín dụng đã mua" vào khung Thao tác của đơn hàng. Bấm nhiều lần không cộng thêm.
 *
 * @param array<string, string> $actions Các việc có sẵn.
 * @param \WC_Order|null        $order   Đơn đang mở.
 */
function order_action( $actions, $order = null ) {
	if ( $order instanceof \WC_Order && $order->has_status( 'completed' ) && order_credits( $order ) ) {
		$actions['lua_credits_award'] = __( 'Add purchased credits (safe to repeat)', 'lua-credits' );
	}

	return $actions;
}
add_filter( 'woocommerce_order_actions', __NAMESPACE__ . '\order_action', 10, 2 );
add_action( 'woocommerce_order_action_lua_credits_award', static fn( \WC_Order $order ) => award_order( $order->get_id(), $order ) );

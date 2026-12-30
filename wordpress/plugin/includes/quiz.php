<?php
/**
 * Trắc nghiệm da: câu hỏi, cách chấm điểm và chu trình gợi ý.
 *
 * Form gửi bằng GET rồi server chấm điểm và chuyển sang /trac-nghiem-da/?ket-qua=kho. Nhờ vậy
 * trang chạy được khi không có JavaScript, và link kết quả chỉ chứa loại da chứ không chứa câu trả lời.
 *
 * Đây là gợi ý mua sắm, không phải chẩn đoán. Không câu nào hỏi về bệnh.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

const QUIZ_PAGE   = 'trac-nghiem-da';
const ANSWER_VAR  = 'tra-loi';
const RESULT_VAR  = 'ket-qua';
const SENSITIVE   = 'nhay-cam';
const COMBINATION = 'hon-hop';

/** Từ mức này thì coi là da nhạy cảm, dù dầu hay khô: chu trình phải dịu trước đã. */
const SENSITIVE_FROM = 4;

/** Bốn bước của chu trình, theo thứ tự dùng. Khóa trùng với metafield `custom.routine_step`. */
const ROUTINE_STEPS = array(
	'lam-sach'   => array( 'Làm sạch', 'Sáng và tối' ),
	'dac-tri'    => array( 'Đặc trị', 'Buổi tối, trước kem dưỡng' ),
	'duong-am'   => array( 'Dưỡng ẩm', 'Sáng và tối, khi da còn hơi ẩm' ),
	'chong-nang' => array( 'Chống nắng', 'Buổi sáng, bước cuối cùng' ),
);

/**
 * Câu hỏi. Mỗi lựa chọn cộng điểm cho một hoặc nhiều loại da.
 *
 * @return array<string, array{question: string, answers: array<string, array{0: string, 1: array<string, int>}>}>
 */
function quiz_questions(): array {
	return array(
		'rua-mat'   => array(
			'question' => __( 'Rửa mặt xong nửa tiếng, chưa bôi gì, da bạn thế nào?', 'lua-atelier' ),
			'answers'  => array(
				'cang'  => array( __( 'Căng, có chỗ bong vảy', 'lua-atelier' ), array( 'kho' => 2 ) ),
				'chu-t' => array( __( 'Trán và mũi bóng lên, má thì không', 'lua-atelier' ), array( 'hon-hop' => 2 ) ),
				'bong'  => array( __( 'Bóng đều khắp mặt', 'lua-atelier' ), array( 'dau' => 2 ) ),
				'em'    => array( __( 'Dễ chịu, không có gì đặc biệt', 'lua-atelier' ), array( 'hon-hop' => 1 ) ),
			),
		),
		'giua-trua' => array(
			'question' => __( 'Giữa trưa, thấm giấy lên mặt thì dầu ở đâu?', 'lua-atelier' ),
			'answers'  => array(
				'khong' => array( __( 'Gần như không có', 'lua-atelier' ), array( 'kho' => 2 ) ),
				'chu-t' => array( __( 'Trán, mũi và cằm', 'lua-atelier' ), array( 'hon-hop' => 2 ) ),
				'khap'  => array( __( 'Chỗ nào cũng có', 'lua-atelier' ), array( 'dau' => 2 ) ),
			),
		),
		'may-lanh'  => array(
			'question' => __( 'Ngồi máy lạnh cả ngày thì sao?', 'lua-atelier' ),
			'answers'  => array(
				'kho'  => array( __( 'Căng và khô khắp mặt', 'lua-atelier' ), array( 'kho' => 2 ) ),
				'ma'   => array( __( 'Má khô, trán vẫn bóng', 'lua-atelier' ), array( 'hon-hop' => 2 ) ),
				'bong' => array( __( 'Vẫn bóng như thường', 'lua-atelier' ), array( 'dau' => 2 ) ),
			),
		),
		'doi-kem'   => array(
			'question' => __( 'Khi đổi sang một sản phẩm mới, da có đỏ, rát hoặc ngứa không?', 'lua-atelier' ),
			'answers'  => array(
				'hay'   => array( __( 'Hay bị', 'lua-atelier' ), array( SENSITIVE => 3 ) ),
				'thinh' => array( __( 'Thỉnh thoảng', 'lua-atelier' ), array( SENSITIVE => 1 ) ),
				'khong' => array( __( 'Hầu như không', 'lua-atelier' ), array() ),
			),
		),
		'troi-doi'  => array(
			'question' => __( 'Khi trời chuyển nóng, chuyển lạnh hoặc nhiều bụi thì sao?', 'lua-atelier' ),
			'answers'  => array(
				'hay'   => array( __( 'Da ửng đỏ, nóng rát ngay', 'lua-atelier' ), array( SENSITIVE => 3 ) ),
				'thinh' => array( __( 'Đôi khi hơi khó chịu', 'lua-atelier' ), array( SENSITIVE => 1 ) ),
				'khong' => array( __( 'Không thấy khác', 'lua-atelier' ), array() ),
			),
		),
	);
}

/**
 * Mô tả từng kết quả.
 *
 * @return array<string, array{title: string, text: string}>
 */
function quiz_results(): array {
	return array(
		'dau'       => array(
			'title' => __( 'Da bạn thiên về da dầu', 'lua-atelier' ),
			'text'  => __( 'Da tiết nhiều dầu nên dễ bóng và lộ lỗ chân lông. Rửa dịu hai lần một ngày là đủ. Rửa quá tay da càng thiếu nước, và vẫn cần dưỡng ẩm bằng một lớp gel mỏng.', 'lua-atelier' ),
		),
		'kho'       => array(
			'title' => __( 'Da bạn thiên về da khô', 'lua-atelier' ),
			'text'  => __( 'Da vừa thiếu nước vừa thiếu lớp dầu giữ nước, nên căng sau khi rửa mặt. Ưu tiên sữa rửa mặt dịu và kem có ceramide, thoa khi da còn hơi ẩm.', 'lua-atelier' ),
		),
		COMBINATION => array(
			'title' => __( 'Da bạn thiên về da hỗn hợp', 'lua-atelier' ),
			'text'  => __( 'Trán, mũi và cằm có dầu, má thì bình thường hoặc hơi khô. Chọn sản phẩm nhẹ cho cả mặt, rồi thoa thêm một lớp mỏng ở má khi trời hanh.', 'lua-atelier' ),
		),
		SENSITIVE   => array(
			'title' => __( 'Da bạn thiên về da nhạy cảm', 'lua-atelier' ),
			'text'  => __( 'Da dễ đỏ hoặc rát khi đổi sản phẩm hay thời tiết. Dùng ít món, thêm từng món một, và để ý xem da phản ứng với món nào.', 'lua-atelier' ),
		),
	);
}

/**
 * Lọc câu trả lời gửi lên: chỉ giữ câu hỏi và lựa chọn có thật.
 *
 * @param mixed $raw Dữ liệu chưa tin được.
 * @return array<string, string> Câu hỏi => lựa chọn.
 */
function clean_answers( $raw ): array {
	$clean = array();
	foreach ( quiz_questions() as $id => $question ) {
		$answer = is_array( $raw ) ? ( $raw[ $id ] ?? '' ) : '';
		if ( is_string( $answer ) && isset( $question['answers'][ $answer ] ) ) {
			$clean[ $id ] = $answer;
		}
	}

	return $clean;
}

/**
 * Chấm điểm. Trả về null khi chưa trả lời đủ.
 *
 * Nhạy cảm xét trước: da vừa dầu vừa dễ kích ứng thì cần món dịu hơn là món kiềm dầu. Sau đó lấy loại
 * nhiều điểm nhất. Hòa nhau nghĩa là mỗi vùng một kiểu, tức là da hỗn hợp.
 *
 * @param array<string, string> $answers Kết quả của clean_answers().
 */
function score_quiz( array $answers ): ?string {
	$questions = quiz_questions();
	if ( count( $answers ) < count( $questions ) ) {
		return null;
	}

	$scores = array(
		'dau'       => 0,
		'kho'       => 0,
		COMBINATION => 0,
		SENSITIVE   => 0,
	);
	foreach ( $answers as $id => $answer ) {
		foreach ( $questions[ $id ]['answers'][ $answer ][1] as $type => $points ) {
			$scores[ $type ] += $points;
		}
	}

	if ( $scores[ SENSITIVE ] >= SENSITIVE_FROM ) {
		return SENSITIVE;
	}
	unset( $scores[ SENSITIVE ] );

	$winners = array_keys( $scores, max( $scores ), true );

	return 1 === count( $winners ) ? $winners[0] : COMBINATION;
}

/**
 * Chu trình cho một loại da: mỗi bước một sản phẩm.
 *
 * @param string            $skin_type Loại da.
 * @param array<int, array> $catalog   Danh mục gọn, xem Product_Source::catalog().
 * @return array<string, array> Bước => sản phẩm. Bước không có sản phẩm hợp thì vắng mặt.
 */
function routine_for( string $skin_type, array $catalog ): array {
	$routine = array();
	foreach ( array_keys( ROUTINE_STEPS ) as $step ) {
		foreach ( $catalog as $item ) {
			if ( $step === $item['routine_step'] && in_array( $skin_type, $item['skin_types'], true ) ) {
				$routine[ $step ] = $item;
				break;
			}
		}
	}

	return $routine;
}

/**
 * Loại da trên đường dẫn, hoặc rỗng.
 */
function requested_result(): string {
	$result = isset( $_GET[ RESULT_VAR ] ) && is_string( $_GET[ RESULT_VAR ] ) ? sanitize_title( wp_unslash( $_GET[ RESULT_VAR ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- chỉ đọc.

	return isset( quiz_results()[ $result ] ) ? $result : '';
}

/**
 * Câu trả lời trên đường dẫn, đã lọc. Null khi form chưa gửi.
 */
function requested_answers(): ?array {
	// Chỉ đọc để hiện kết quả, không ghi gì, nên không cần nonce. clean_answers() lọc theo danh sách có sẵn.
	// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	return isset( $_GET[ ANSWER_VAR ] ) ? clean_answers( wp_unslash( $_GET[ ANSWER_VAR ] ) ) : null;
}

/**
 * Trả lời đủ thì chuyển sang trang kết quả. Thiếu thì để trang hiện lại form kèm lời nhắc.
 */
function redirect_to_result(): void {
	if ( ! is_page( QUIZ_PAGE ) ) {
		return;
	}

	$result = score_quiz( requested_answers() ?? array() );
	if ( $result ) {
		wp_safe_redirect( add_query_arg( RESULT_VAR, $result, get_permalink() ) . '#' . RESULT_VAR );
		exit;
	}
}
add_action( 'template_redirect', __NAMESPACE__ . '\redirect_to_result' );

/**
 * Tên tab và lịch sử trình duyệt ghi rõ kết quả.
 *
 * @param array $parts Các phần của tiêu đề.
 */
function result_document_title( array $parts ): array {
	$result = is_page( QUIZ_PAGE ) ? requested_result() : '';
	if ( '' !== $result ) {
		$parts['title'] = quiz_results()[ $result ]['title'];
	}

	return $parts;
}
add_filter( 'document_title_parts', __NAMESPACE__ . '\result_document_title' );

<?php
/**
 * Shop the look: tính chỗ đặt nhãn và đường chỉ nối điểm bấm với nhãn.
 *
 * Tính ở server một lần khi dựng trang. Trình duyệt chỉ bật tắt, không phải đo đạc gì.
 * Mọi con số tính theo phần trăm của ảnh, nên đúng ở mọi cỡ màn hình.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

/** Khung nhãn ước theo điện thoại 390px, nơi nhãn chiếm nhiều chỗ nhất. */
const LABEL_WIDTH  = 50;
const LABEL_HEIGHT = 22;
const LABEL_MARGIN = 5;

/** Khoảng trống quanh mỗi điểm bấm mà nhãn không được lấn vào. */
const DOT_CLEARANCE = 6;

/** Sợi chỉ dài cỡ này nhìn đẹp nhất: đủ để thấy đường cong, không băng qua cả ảnh. */
const THREAD_LENGTH = 32;

/**
 * Chỗ đặt nhãn cho một điểm bấm.
 *
 * Thử lần lượt các chỗ ở hai bên ảnh. Tránh trước hết việc nhãn che điểm khác, rồi tới việc sợi chỉ
 * đi ngang điểm khác. Còn lại thì lấy chỗ có sợi chỉ dài gần THREAD_LENGTH nhất.
 *
 * @param array{x: float, y: float}             $point Điểm đang xét.
 * @param array<int, array{x: float, y: float}> $all   Mọi điểm trên ảnh, gồm cả điểm đang xét.
 * @param float                                 $ratio Chiều cao ảnh chia chiều rộng.
 * @return array{side: string, edge: string, offset: float, path: string}
 *         side: left hoặc right. edge: top hoặc bottom, cạnh nhãn mà sợi chỉ chạm vào.
 *         offset: vị trí cạnh đó, tính từ chính phía edge. path: đường chỉ cho SVG rộng 100,
 *         cao 100 × $ratio.
 */
function place_label( array $point, array $all, float $ratio = 1.25 ): array {
	$best       = array();
	$best_score = INF;

	foreach ( array( 'left', 'right' ) as $side ) {
		$left   = 'left' === $side ? LABEL_MARGIN : 100 - LABEL_MARGIN - LABEL_WIDTH;
		$thread = 'left' === $side ? $left + 18 : $left + LABEL_WIDTH - 18;

		for ( $y = LABEL_MARGIN; $y <= 100 - LABEL_MARGIN; $y += 3 ) {
			// Nhãn nằm dưới điểm thì sợi chỉ chạm cạnh trên, nằm trên điểm thì chạm cạnh dưới.
			$edge = $y > $point['y'] ? 'top' : 'bottom';
			$top  = 'top' === $edge ? $y : $y - LABEL_HEIGHT;
			if ( $top < LABEL_MARGIN || $top + LABEL_HEIGHT > 100 - LABEL_MARGIN ) {
				continue;
			}

			$covered = count(
				array_filter(
					$all,
					static fn( array $dot ): bool =>
						$dot['x'] > $left - DOT_CLEARANCE && $dot['x'] < $left + LABEL_WIDTH + DOT_CLEARANCE
						&& $dot['y'] > $top - DOT_CLEARANCE && $dot['y'] < $top + LABEL_HEIGHT + DOT_CLEARANCE
				)
			);
			$crossed = count(
				array_filter(
					$all,
					static fn( array $dot ): bool => $dot !== $point && distance_to_line(
						$dot,
						$point,
						array(
							'x' => $thread,
							'y' => $y,
						)
					) < DOT_CLEARANCE
				)
			);
			$score   = $covered * 1000 + $crossed * 100 + abs( hypot( $thread - $point['x'], ( $y - $point['y'] ) * $ratio ) - THREAD_LENGTH );

			if ( $score < $best_score ) {
				$best_score = $score;
				$best       = array(
					'side'   => $side,
					'edge'   => $edge,
					'offset' => (float) ( 'top' === $edge ? $y : 100 - $y ),
					'path'   => thread_path( $point['x'], $point['y'] * $ratio, $thread, $y * $ratio ),
				);
			}
		}
	}

	return $best;
}

/**
 * Khoảng cách từ một điểm tới đoạn thẳng nối hai điểm khác.
 *
 * @param array{x: float, y: float} $dot  Điểm cần đo.
 * @param array{x: float, y: float} $from Đầu đoạn thẳng.
 * @param array{x: float, y: float} $to   Cuối đoạn thẳng.
 */
function distance_to_line( array $dot, array $from, array $to ): float {
	$dx     = $to['x'] - $from['x'];
	$dy     = $to['y'] - $from['y'];
	$length = $dx ** 2 + $dy ** 2;
	$along  = $length > 0 ? max( 0, min( 1, ( ( $dot['x'] - $from['x'] ) * $dx + ( $dot['y'] - $from['y'] ) * $dy ) / $length ) ) : 0;

	return hypot( $dot['x'] - $from['x'] - $along * $dx, $dot['y'] - $from['y'] - $along * $dy );
}

/**
 * Đường cong mềm như sợi chỉ buông, từ điểm bấm tới nhãn.
 *
 * @param float $x1 Ngang của điểm bấm.
 * @param float $y1 Dọc của điểm bấm.
 * @param float $x2 Ngang của đầu kia.
 * @param float $y2 Dọc của đầu kia.
 */
function thread_path( float $x1, float $y1, float $x2, float $y2 ): string {
	$lift = $y2 > $y1 ? -6 : 6;

	return sprintf(
		'M%s %sC%s %s %s %s %s %s',
		...array_map(
			static fn( float $number ): string => (string) round( $number, 1 ),
			array( $x1, $y1, $x1 + ( $x2 - $x1 ) * 0.45, $y1 + $lift, $x2 + ( $x1 - $x2 ) * 0.4, $y2 - ( $y2 - $y1 ) * 0.25, $x2, $y2 )
		)
	);
}

/**
 * Nạp script của điểm bấm.
 *
 * @param string $active Handle của món mở sẵn.
 */
function enqueue_look_script( string $active ): void {
	$file = dirname( __DIR__ ) . '/assets/look.js';

	wp_enqueue_script_module( 'lua-atelier/look', plugins_url( 'assets/look.js', dirname( __DIR__ ) . '/lua-atelier.php' ), array( '@wordpress/interactivity' ), (string) filemtime( $file ) );
	wp_interactivity_state( 'lua-atelier/look', array( 'active' => $active ) );
}

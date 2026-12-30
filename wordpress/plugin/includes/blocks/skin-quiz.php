<?php
/**
 * Trắc nghiệm da: form câu hỏi, hoặc kết quả khi đường dẫn có ?ket-qua=.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

$result = requested_result();
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
<?php
if ( '' !== $result ) :
	$text    = quiz_results()[ $result ];
	$routine = routine_for( $result, Shopify\get_catalog() );
	$items   = array();
	foreach ( array_keys( $routine ) as $index => $step ) {
		$items[] = array(
			'handle' => $routine[ $step ]['handle'],
			'title'  => $routine[ $step ]['title'],
			'step'   => ( $index + 1 ) . '. ' . ROUTINE_STEPS[ $step ][0],
			'note'   => ROUTINE_STEPS[ $step ][1],
		);
	}
	$bundle = Shopify\render_bundle( $items, true );
	?>
	<div class="lua-quiz-result">
		<div class="lua-quiz-summary">
			<h2 id="<?php echo esc_attr( RESULT_VAR ); ?>" tabindex="-1"><?php echo esc_html( $text['title'] ); ?></h2>
			<p><?php echo esc_html( $text['text'] ); ?></p>
			<p><a href="<?php echo esc_url( dictionary_url( '', $result ) ); ?>"><?php esc_html_e( 'Xem thành phần hợp với da này', 'lua-atelier' ); ?></a></p>
			<p class="lua-quiz-note"><?php esc_html_e( 'Đây là gợi ý từ năm câu trả lời, không thay cho lời khuyên của bác sĩ da liễu. Món nào mới, bạn thử ở một vùng nhỏ sau tai trong hai ngày trước khi dùng cho cả mặt.', 'lua-atelier' ); ?></p>
			<p><a href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Làm lại từ đầu', 'lua-atelier' ); ?></a></p>
		</div>
		<section class="lua-quiz-routine">
			<h2><?php esc_html_e( 'Chu trình cho da bạn', 'lua-atelier' ); ?></h2>
			<?php if ( '' !== $bundle ) : ?>
				<?php echo $bundle; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Chưa lấy được sản phẩm từ cửa hàng. Bạn thử lại sau ít phút nhé.', 'lua-atelier' ); ?></p>
			<?php endif; ?>
		</section>
	</div>
	<?php
else :
	$answers = requested_answers();
	$number  = 0;
	?>
	<form method="get" action="<?php echo esc_url( get_permalink() ); ?>" class="lua-quiz">
		<?php if ( null !== $answers ) : ?>
			<p class="lua-quiz-error" role="alert"><?php esc_html_e( 'Còn câu chưa trả lời. Bạn chọn nốt giúp nhé.', 'lua-atelier' ); ?></p>
		<?php endif; ?>
		<?php foreach ( quiz_questions() as $question_id => $question ) : ?>
			<fieldset>
				<legend><span><?php echo (int) ++$number; ?>.</span> <?php echo esc_html( $question['question'] ); ?></legend>
				<?php foreach ( $question['answers'] as $answer_id => $answer ) : ?>
					<label>
						<input
							type="radio" required
							name="<?php echo esc_attr( ANSWER_VAR . "[$question_id]" ); ?>"
							value="<?php echo esc_attr( $answer_id ); ?>"
							<?php checked( $answers[ $question_id ] ?? '', $answer_id ); ?>
						>
						<span><?php echo esc_html( $answer[0] ); ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>
		<?php endforeach; ?>
		<button type="submit" class="wp-element-button"><?php esc_html_e( 'Xem kết quả', 'lua-atelier' ); ?></button>
	</form>
<?php endif; ?>
</div>

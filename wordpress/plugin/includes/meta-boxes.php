<?php
/**
 * Khung nhập liệu trong trang soạn thảo.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

const NONCE_ACTION = 'lua_save_fields';
const NONCE_NAME   = 'lua_fields_nonce';

/** Số dòng trống có sẵn để nhập thêm điểm bấm. */
const BLANK_HOTSPOT_ROWS = 3;

/**
 * Thêm khung vào màn hình soạn thảo.
 */
function add_meta_boxes(): void {
	add_meta_box( 'lua-ingredient', __( 'Thông tin thành phần', 'lua-atelier' ), __NAMESPACE__ . '\render_ingredient_box', INGREDIENT, 'normal', 'high' );
	add_meta_box( 'lua-look', __( 'Điểm bấm trên ảnh chính', 'lua-atelier' ), __NAMESPACE__ . '\render_look_box', LOOK, 'normal', 'high' );
}
add_action( 'add_meta_boxes', __NAMESPACE__ . '\add_meta_boxes' );

/**
 * Khung của thành phần. Nguồn tham khảo nhập mỗi dòng một nguồn, dạng "Tên | link".
 *
 * @param \WP_Post $post Bài đang sửa.
 */
function render_ingredient_box( \WP_Post $post ): void {
	wp_nonce_field( NONCE_ACTION, NONCE_NAME );

	$lines = array_map(
		static fn( array $source ): string => '' === $source['url'] ? $source['title'] : $source['title'] . ' | ' . $source['url'],
		get_post_meta( $post->ID, 'lua_sources', true )
	);
	?>
	<p>
		<label for="lua-inci"><strong><?php esc_html_e( 'Tên INCI', 'lua-atelier' ); ?></strong></label><br>
		<input type="text" id="lua-inci" name="lua_inci" class="large-text" value="<?php echo esc_attr( get_post_meta( $post->ID, 'lua_inci', true ) ); ?>">
	</p>
	<p>
		<label for="lua-caution"><strong><?php esc_html_e( 'Lưu ý', 'lua-atelier' ); ?></strong></label><br>
		<textarea id="lua-caution" name="lua_caution" class="large-text" rows="3"><?php echo esc_textarea( get_post_meta( $post->ID, 'lua_caution', true ) ); ?></textarea>
	</p>
	<p>
		<label for="lua-sources"><strong><?php esc_html_e( 'Nguồn tham khảo', 'lua-atelier' ); ?></strong></label><br>
		<textarea id="lua-sources" name="lua_sources" class="large-text code" rows="4" aria-describedby="lua-sources-help"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
		<span id="lua-sources-help" class="description"><?php esc_html_e( 'Mỗi dòng một nguồn: Tên nguồn | https://…', 'lua-atelier' ); ?></span>
	</p>
	<?php
}

/**
 * Khung điểm bấm. Để trống một dòng rồi lưu là xóa dòng đó.
 *
 * @param \WP_Post $post Bài đang sửa.
 */
function render_look_box( \WP_Post $post ): void {
	wp_nonce_field( NONCE_ACTION, NONCE_NAME );

	$rows = get_post_meta( $post->ID, 'lua_hotspots', true );
	$rows = array_merge(
		$rows,
		array_fill(
			0,
			BLANK_HOTSPOT_ROWS,
			array(
				'x'      => '',
				'y'      => '',
				'handle' => '',
				'label'  => '',
			)
		)
	);

	$columns = array(
		'label'  => __( 'Tên món đồ', 'lua-atelier' ),
		'handle' => __( 'Handle sản phẩm', 'lua-atelier' ),
		'x'      => __( 'Ngang (%)', 'lua-atelier' ),
		'y'      => __( 'Dọc (%)', 'lua-atelier' ),
	);
	?>
	<p class="description"><?php esc_html_e( 'Vị trí tính từ góc trên bên trái của ảnh. Xóa trống tên và handle rồi lưu để bỏ một dòng.', 'lua-atelier' ); ?></p>
	<table class="widefat striped">
		<thead>
			<tr>
				<?php foreach ( $columns as $heading ) : ?>
					<th scope="col"><?php echo esc_html( $heading ); ?></th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $index => $row ) : ?>
				<tr>
					<?php foreach ( $columns as $key => $heading ) : ?>
						<td>
							<input
								name="<?php echo esc_attr( "lua_hotspots[$index][$key]" ); ?>"
								value="<?php echo esc_attr( $row[ $key ] ); ?>"
								aria-label="<?php echo esc_attr( sprintf( /* translators: 1: tên cột, 2: số thứ tự dòng */ __( '%1$s, dòng %2$d', 'lua-atelier' ), $heading, $index + 1 ) ); ?>"
								<?php if ( in_array( $key, array( 'x', 'y' ), true ) ) : ?>
									type="number" min="0" max="100" step="0.1" class="small-text"
								<?php else : ?>
									type="text" class="widefat"
								<?php endif; ?>
							>
						</td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Lưu các trường. Ba lớp kiểm tra trước khi ghi:
 *
 * 1. Nonce: yêu cầu này đến từ đúng form của mình, không phải trang khác giả mạo.
 * 2. Quyền: người gửi được phép sửa đúng bài này.
 * 3. Làm sạch: `update_post_meta()` chạy qua `sanitize_callback` trong meta.php.
 *
 * @param int $post_id ID bài đang lưu.
 */
function save_fields( int $post_id ): void {
	$nonce = isset( $_POST[ NONCE_NAME ] ) ? sanitize_text_field( wp_unslash( $_POST[ NONCE_NAME ] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, NONCE_ACTION ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// `sanitize_callback` trong meta.php làm sạch ngay khi ghi. wp_slash() ở đây vì
	// update_post_meta() tự bỏ một lớp gạch chéo trước khi lưu.
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( INGREDIENT === get_post_type( $post_id ) ) {
		foreach ( array( 'lua_inci', 'lua_caution' ) as $key ) {
			if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
				update_post_meta( $post_id, $key, wp_slash( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
		if ( isset( $_POST['lua_sources'] ) && is_string( $_POST['lua_sources'] ) ) {
			update_post_meta( $post_id, 'lua_sources', wp_slash( parse_source_lines( wp_unslash( $_POST['lua_sources'] ) ) ) );
		}
	}

	if ( LOOK === get_post_type( $post_id ) && isset( $_POST['lua_hotspots'] ) && is_array( $_POST['lua_hotspots'] ) ) {
		update_post_meta( $post_id, 'lua_hotspots', wp_slash( wp_unslash( $_POST['lua_hotspots'] ) ) );
	}
	// phpcs:enable
}
add_action( 'save_post', __NAMESPACE__ . '\save_fields' );

/**
 * Đổi "Tên | link" từng dòng thành danh sách nguồn.
 *
 * @param string $text Nội dung ô nhập.
 * @return array<int, array{title: string, url: string}>
 */
function parse_source_lines( string $text ): array {
	$sources = array();

	foreach ( explode( "\n", $text ) as $line ) {
		$parts     = array_map( 'trim', explode( '|', $line, 2 ) );
		$sources[] = array(
			'title' => $parts[0],
			'url'   => $parts[1] ?? '',
		);
	}

	return $sources;
}

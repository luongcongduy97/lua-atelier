<?php
/**
 * Trang sửa bản vẽ: tải file lên, đặt giá, và các cột trong danh sách.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

const EDITOR_NONCE = 'lua_credits_drawing_files';

/** Chặn gõ nhầm. */
const MAX_COST = 1000;

/**
 * Bản vẽ dùng trang sửa kiểu cũ. Trình soạn thảo khối lưu xong không tải lại trang, nên khung file bên dưới
 * vẫn ghi "chưa có file" dù đã tải lên.
 */
add_filter( 'use_block_editor_for_post_type', static fn( $enabled, $type ) => DRAWING === $type ? false : $enabled, 10, 2 );

/** Không có dòng này thì trình duyệt chỉ gửi tên file, không gửi nội dung. */
add_action(
	'post_edit_form_tag',
	static function ( $post ): void {
		if ( $post && DRAWING === $post->post_type ) {
			echo ' enctype="multipart/form-data"';
		}
	}
);

add_action(
	'add_meta_boxes_' . DRAWING,
	static fn() => add_meta_box( 'lua-drawing-files', __( 'Files and prices', 'lua-credits' ), __NAMESPACE__ . '\render_file_box', DRAWING, 'normal', 'high' )
);

/**
 * Khung file và giá.
 *
 * @param \WP_Post $post Bản vẽ.
 */
function render_file_box( \WP_Post $post ): void {
	wp_nonce_field( EDITOR_NONCE, EDITOR_NONCE );
	?>
	<p><?php esc_html_e( 'The files are kept in a private folder. Customers only get them through this site.', 'lua-credits' ); ?></p>
	<table class="form-table">
		<?php foreach ( KINDS as $kind ) : ?>
			<?php $file = drawing_file( $post->ID, $kind ); ?>
			<tr>
				<th scope="row"><?php echo esc_html( kind_label( $kind ) ); ?></th>
				<td>
					<p>
						<?php
						if ( $file ) {
							/* translators: 1: width in pixels, 2: height in pixels, 3: file size. */
							echo esc_html( sprintf( __( 'Current file: %1$d × %2$d pixels, %3$s', 'lua-credits' ), $file['width'], $file['height'], size_format( $file['size'] ) ) );
						} else {
							esc_html_e( 'No file yet.', 'lua-credits' );
						}
						?>
					</p>
					<p>
						<label for="lua-file-<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $file ? __( 'Replace with', 'lua-credits' ) : __( 'Choose a file', 'lua-credits' ) ); ?></label>
						<input type="file" id="lua-file-<?php echo esc_attr( $kind ); ?>" name="lua_file_<?php echo esc_attr( $kind ); ?>" accept="<?php echo esc_attr( implode( ',', array_keys( FILE_TYPES ) ) ); ?>">
					</p>
					<p>
						<label for="lua-cost-<?php echo esc_attr( $kind ); ?>"><?php esc_html_e( 'Price in credits', 'lua-credits' ); ?></label>
						<input type="number" class="small-text" id="lua-cost-<?php echo esc_attr( $kind ); ?>" name="lua_cost_<?php echo esc_attr( $kind ); ?>" min="0" max="<?php echo esc_attr( (string) MAX_COST ); ?>" step="1" value="<?php echo esc_attr( (string) file_cost( $post->ID, $kind ) ); ?>">
						<span class="description"><?php esc_html_e( '0 means free for anyone with an account.', 'lua-credits' ); ?></span>
					</p>
				</td>
			</tr>
		<?php endforeach; ?>
	</table>
	<p class="description">
		<?php
		/* translators: 1: number of pixels, 2: file size. */
		echo esc_html( sprintf( __( 'PNG, JPG or WebP, up to %1$s pixels on the longest side and %2$s. If you do not choose a preview image, one is made from the full version.', 'lua-credits' ), number_format_i18n( MAX_SIDE ), size_format( wp_max_upload_size() ) ) );
		?>
	</p>
	<?php
}

/**
 * Lưu giá và file.
 *
 * @param int $post_id ID bản vẽ.
 */
function save_drawing( $post_id ): void {
	$nonce = isset( $_POST[ EDITOR_NONCE ] ) ? sanitize_key( wp_unslash( $_POST[ EDITOR_NONCE ] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, EDITOR_NONCE ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	foreach ( KINDS as $kind ) {
		update_post_meta( $post_id, cost_meta( $kind ), min( MAX_COST, absint( $_POST[ "lua_cost_$kind" ] ?? 0 ) ) );

		$error = absint( $_FILES[ "lua_file_$kind" ]['error'] ?? UPLOAD_ERR_NO_FILE );
		if ( UPLOAD_ERR_NO_FILE === $error ) {
			continue;
		}

		// Đường dẫn tạm do PHP đặt ra, không phải do người dùng gõ. store_file() kiểm tra nội dung file.
		$stored = UPLOAD_ERR_OK === $error && isset( $_FILES[ "lua_file_$kind" ]['tmp_name'] )
			? store_file( $_FILES[ "lua_file_$kind" ]['tmp_name'], true ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			: new \WP_Error( 'lua_credits_upload', __( 'The upload did not finish. The file may be larger than the server allows.', 'lua-credits' ) );

		if ( is_wp_error( $stored ) ) {
			editor_problem( kind_label( $kind ) . ': ' . $stored->get_error_message() );
			continue;
		}

		set_drawing_file( $post_id, $kind, $stored );
	}

	$full = drawing_file( $post_id, 'full' );
	if ( $full && ! has_post_thumbnail( $post_id ) ) {
		$preview = make_preview( $post_id, stored_path( $full['name'] ) );
		if ( is_wp_error( $preview ) ) {
			editor_problem( $preview->get_error_message() );
		}
	}
}
add_action( 'save_post_' . DRAWING, __NAMESPACE__ . '\save_drawing' );

/**
 * Nhớ một lỗi để hiện ở lượt tải trang sau: WordPress chuyển trang ngay khi lưu xong.
 *
 * @param string $text Câu báo lỗi.
 */
function editor_problem( string $text ): void {
	$key        = 'lua_drawing_problems_' . get_current_user_id();
	$problems   = (array) get_transient( $key );
	$problems[] = $text;
	set_transient( $key, array_filter( $problems ), MINUTE_IN_SECONDS );
}

add_action(
	'admin_notices',
	static function (): void {
		$key = 'lua_drawing_problems_' . get_current_user_id();
		foreach ( array_filter( (array) get_transient( $key ) ) as $problem ) {
			wp_admin_notice( esc_html( $problem ), array( 'type' => 'error' ) );
		}
		delete_transient( $key );
	}
);

/**
 * Hai cột thêm trong danh sách: giá, và số người đã mở khóa.
 */
add_filter(
	'manage_' . DRAWING . '_posts_columns',
	static fn( array $columns ): array => array_slice( $columns, 0, 2, true )
		+ array(
			'lua_prices'  => __( 'Prices', 'lua-credits' ),
			'lua_unlocks' => __( 'Unlocked', 'lua-credits' ),
		)
		+ array_slice( $columns, 2, null, true )
);
add_action(
	'manage_' . DRAWING . '_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		if ( 'lua_prices' === $column ) {
			$lines = cost_lines( $post_id );
			echo $lines ? implode( '<br>', array_map( 'esc_html', $lines ) ) : esc_html__( 'No files yet', 'lua-credits' ); // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'lua_unlocks' === $column ) {
			echo esc_html( number_format_i18n( unlock_count( $post_id ) ) );
		}
	},
	10,
	2
);

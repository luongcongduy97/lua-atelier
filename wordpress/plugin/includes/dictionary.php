<?php
/**
 * Từ điển thành phần: sắp xếp theo bảng chữ cái tiếng Việt, lọc theo chữ cái và loại da.
 *
 * Bộ lọc là các đường link bình thường (/thanh-phan/?chu=r&loai-da=kho). Nhờ vậy nó
 * chạy được khi không có JavaScript, gửi link cho người khác được, và nút Quay lại
 * của trình duyệt hoạt động đúng.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

defined( 'ABSPATH' ) || exit;

const SORT_META     = '_lua_sort_key';
const LETTER_VAR    = 'chu';
const SKIN_TYPE_VAR = 'loai-da';
const FILTER_ANCHOR = 'bo-loc';

/** Tham số WP_Query để xếp theo bảng chữ cái tiếng Việt. */
const ALPHABETICAL = array(
	'meta_key' => SORT_META,
	'orderby'  => array(
		'meta_value' => 'ASC',
		'title'      => 'ASC',
	),
);

/**
 * Cho WordPress biết hai tham số mới trên đường dẫn.
 *
 * @param string[] $vars Các tham số WordPress đã nhận.
 * @return string[]
 */
function add_query_vars( array $vars ): array {
	return array_merge( $vars, array( LETTER_VAR, SKIN_TYPE_VAR ) );
}
add_filter( 'query_vars', __NAMESPACE__ . '\add_query_vars' );

/**
 * Tính lại khóa sắp xếp mỗi khi lưu một thành phần.
 *
 * @param int      $post_id ID thành phần.
 * @param \WP_Post $post    Thành phần.
 */
function save_sort_key( int $post_id, \WP_Post $post ): void {
	update_post_meta( $post_id, SORT_META, sort_key( $post->post_title ) );
}
add_action( 'save_post_' . INGREDIENT, __NAMESPACE__ . '\save_sort_key', 10, 2 );

/**
 * Bộ lọc đang chọn. Giá trị lạ bị bỏ qua, coi như không lọc.
 *
 * @return array{letter: string, skin_type: string} Chữ cái viết thường và slug loại da, hoặc chuỗi rỗng.
 */
function current_filters(): array {
	$letter    = get_query_var( LETTER_VAR );
	$letter    = is_string( $letter ) ? mb_strtolower( $letter, 'UTF-8' ) : '';
	$skin_type = get_query_var( SKIN_TYPE_VAR );
	$skin_type = is_string( $skin_type ) ? sanitize_title( $skin_type ) : '';

	return array(
		'letter'    => in_array( $letter, mb_str_split( LETTERS ), true ) ? $letter : '',
		'skin_type' => '' !== $skin_type && term_exists( $skin_type, SKIN_TYPE ) ? $skin_type : '',
	);
}

/**
 * Link của từ điển với một bộ lọc. Dấu # đưa trình duyệt (và vị trí Tab) về đúng
 * thanh lọc sau khi tải trang, người dùng bàn phím không phải đi lại từ đầu trang.
 *
 * @param string $letter    Chữ cái, hoặc rỗng.
 * @param string $skin_type Slug loại da, hoặc rỗng.
 */
function dictionary_url( string $letter = '', string $skin_type = '' ): string {
	$args = array_filter(
		array(
			LETTER_VAR    => rawurlencode( $letter ),
			SKIN_TYPE_VAR => $skin_type,
		)
	);

	return add_query_arg( $args, get_post_type_archive_link( INGREDIENT ) ) . '#' . FILTER_ANCHOR;
}

/**
 * Điều kiện lọc theo loại da cho WP_Query.
 *
 * @param string $skin_type Slug loại da.
 * @return array<int, array<string, string>>
 */
function skin_type_query( string $skin_type ): array {
	return array(
		array(
			'taxonomy' => SKIN_TYPE,
			'field'    => 'slug',
			'terms'    => $skin_type,
		),
	);
}

/**
 * Sửa truy vấn chính của trang từ điển trước khi nó chạy.
 *
 * @param \WP_Query $query Truy vấn sắp chạy.
 */
function filter_dictionary_query( \WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( INGREDIENT ) ) {
		return;
	}

	$filters = current_filters();

	$query->set( 'posts_per_page', 60 );
	foreach ( ALPHABETICAL as $key => $value ) {
		$query->set( $key, $value );
	}

	if ( '' !== $filters['letter'] ) {
		$query->set(
			'meta_query',
			array(
				array(
					'key'     => SORT_META,
					'value'   => '^' . letter_code( $filters['letter'] ),
					'compare' => 'REGEXP',
				),
			)
		);
	}

	if ( '' !== $filters['skin_type'] ) {
		$query->set( 'tax_query', skin_type_query( $filters['skin_type'] ) );
	}
}
add_action( 'pre_get_posts', __NAMESPACE__ . '\filter_dictionary_query' );

/**
 * Khối Danh sách bài nào hiện thành phần (ví dụ ở trang chủ) cũng xếp theo bảng chữ cái.
 *
 * @param array $query Tham số của WP_Query.
 * @return array
 */
function sort_ingredient_loops( array $query ): array {
	return INGREDIENT === ( $query['post_type'] ?? '' ) ? array_merge( $query, ALPHABETICAL ) : $query;
}
add_filter( 'query_loop_block_query_vars', __NAMESPACE__ . '\sort_ingredient_loops' );

/**
 * Những chữ cái có ít nhất một thành phần, tính trong loại da đang chọn.
 *
 * @param string $skin_type Slug loại da, hoặc rỗng.
 * @return array<string, true> Khóa là mã chữ cái ("01" đến "33").
 */
function available_letter_codes( string $skin_type ): array {
	$ids = get_posts(
		array(
			'post_type'              => INGREDIENT,
			'posts_per_page'         => 500,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'tax_query'              => '' === $skin_type ? array() : skin_type_query( $skin_type ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	update_meta_cache( 'post', $ids );

	$codes = array();
	foreach ( $ids as $id ) {
		$codes[ substr( (string) get_post_meta( $id, SORT_META, true ), 0, 2 ) ] = true;
	}

	return $codes;
}

/**
 * Link của một loại da là từ điển đã lọc theo loại da đó.
 *
 * @param string   $url      Link mặc định.
 * @param \WP_Term $term     Loại da.
 * @param string   $taxonomy Tên taxonomy.
 */
function skin_type_link( string $url, \WP_Term $term, string $taxonomy ): string {
	return SKIN_TYPE === $taxonomy ? dictionary_url( '', $term->slug ) : $url;
}
add_filter( 'term_link', __NAMESPACE__ . '\skin_type_link', 10, 3 );

/**
 * Mô tả bộ lọc bằng chữ: "chữ R, da khô". Dùng cho tiêu đề trang và dòng kết quả.
 */
function describe_filters(): string {
	$filters = current_filters();
	$parts   = array();

	if ( '' !== $filters['letter'] ) {
		/* translators: %s: một chữ cái viết hoa */
		$parts[] = sprintf( __( 'chữ %s', 'lua-atelier' ), mb_strtoupper( $filters['letter'], 'UTF-8' ) );
	}
	if ( '' !== $filters['skin_type'] ) {
		$term = get_term_by( 'slug', $filters['skin_type'], SKIN_TYPE );
		/* translators: %s: loại da viết thường, ví dụ "khô" */
		$parts[] = sprintf( __( 'da %s', 'lua-atelier' ), mb_strtolower( $term->name, 'UTF-8' ) );
	}

	return implode( ', ', $parts );
}

/**
 * Đưa bộ lọc vào thẻ <title>, để trình đọc màn hình đọc lên ngay khi trang tải xong.
 *
 * @param array<string, string> $parts Các phần của tiêu đề.
 * @return array<string, string>
 */
function filter_document_title( array $parts ): array {
	if ( is_post_type_archive( INGREDIENT ) && '' !== describe_filters() ) {
		$parts['title'] .= ': ' . describe_filters();
	}

	return $parts;
}
add_filter( 'document_title_parts', __NAMESPACE__ . '\filter_document_title' );

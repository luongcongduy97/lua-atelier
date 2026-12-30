<?php
/**
 * Lệnh nạp nội dung mẫu.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Nạp nội dung mẫu tiếng Việt từ thư mục seed.
 *
 * Mỗi mục được đánh dấu bằng trường ẩn `_lua_seed_key`. Lần chạy sau tìm theo dấu
 * này chứ không theo đường dẫn, nên đổi slug xong chạy lại vẫn không tạo bản trùng.
 */
class Seed_Command {

	private const KEY = '_lua_seed_key';

	/**
	 * Ghi đè nội dung đã có hay không.
	 *
	 * @var bool
	 */
	private bool $force = false;

	/**
	 * Số mục theo kết quả.
	 *
	 * @var array<string, int>
	 */
	private array $count = array(
		'created' => 0,
		'updated' => 0,
		'kept'    => 0,
	);

	/**
	 * Nạp nội dung mẫu. Chạy lại bao nhiêu lần cũng không tạo trùng.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Ghi đè các mục mẫu đã có bằng nội dung gốc. Sửa đổi của bạn trên các mục đó sẽ mất.
	 *
	 * ## EXAMPLES
	 *
	 *     wp lua seed
	 *     wp lua seed --force
	 *
	 * @param string[]             $args       Không dùng.
	 * @param array<string, mixed> $assoc_args Tham số dạng --ten.
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		if ( 'production' === wp_get_environment_type() ) {
			WP_CLI::confirm( 'Đây là trang thật (production). Vẫn nạp nội dung mẫu?', $assoc_args );
		}

		$this->force = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false );

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';

		$this->set_options();
		$this->trash_default_content();

		$terms  = $this->seed_terms();
		$images = $this->seed_images();
		$this->seed_posts( $terms, $images );
		$this->seed_looks( $images );
		$this->seed_ingredients( $terms );
		$this->seed_pages();

		flush_rewrite_rules();

		WP_CLI::success(
			sprintf(
				'Xong. Tạo mới %d, ghi đè %d, giữ nguyên %d.',
				$this->count['created'],
				$this->count['updated'],
				$this->count['kept']
			)
		);
	}

	/**
	 * Cài đặt trang: tên, múi giờ, đường dẫn theo sitemap.
	 */
	private function set_options(): void {
		$options = array(
			'blogname'               => 'Lụa Atelier',
			'blogdescription'        => 'Tạp chí làm đẹp và thời trang: cách chọn, cách dùng và những câu chuyện quanh tấm lụa.',
			'timezone_string'        => 'Asia/Ho_Chi_Minh',
			'date_format'            => 'j/n/Y',
			'time_format'            => 'H:i',
			'posts_per_page'         => 12,
			'default_comment_status' => 'closed',
			'default_ping_status'    => 'closed',
			'show_on_front'          => 'posts',
		);
		foreach ( $options as $name => $value ) {
			update_option( $name, $value );
		}

		// Tải gói tiếng Việt cho chữ có sẵn của WordPress. Đã có thì hàm này không tải lại.
		if ( wp_download_language_pack( 'vi' ) ) {
			update_option( 'WPLANG', 'vi' );
		} else {
			WP_CLI::warning( 'Không tải được gói tiếng Việt. Kiểm tra mạng rồi chạy lại lệnh này.' );
		}

		set_permalinks();
	}

	/**
	 * Bỏ bài "Hello world!" và trang mẫu của WordPress vào thùng rác, nếu chưa ai sửa.
	 */
	private function trash_default_content(): void {
		foreach ( array( 1, 2 ) as $id ) {
			$post = get_post( $id );
			if ( $post && in_array( $post->post_name, array( 'hello-world', 'sample-page' ), true ) && $post->post_date_gmt === $post->post_modified_gmt ) {
				wp_trash_post( $id );
			}
		}
	}

	/**
	 * Chuyên mục, dạng bài, loại da.
	 *
	 * @return array<string, int> "taxonomy:slug" => ID.
	 */
	private function seed_terms(): array {
		$ids = array();

		foreach ( $this->read_json( 'terms.json' ) as $term ) {
			$taxonomy = $term['taxonomy'];
			$args     = array(
				'slug'        => $term['slug'],
				'description' => $term['description'] ?? '',
				'parent'      => $ids[ $taxonomy . ':' . ( $term['parent'] ?? '' ) ] ?? 0,
			);
			$existing = get_term_by( 'slug', $term['slug'], $taxonomy );

			if ( ! $existing ) {
				$result = wp_insert_term( $term['name'], $taxonomy, $args );
				$this->tally( 'created' );
			} elseif ( $this->force ) {
				$result = wp_update_term( $existing->term_id, $taxonomy, array( 'name' => $term['name'] ) + $args );
				$this->tally( 'updated' );
			} else {
				$result = array( 'term_id' => $existing->term_id );
				$this->tally( 'kept' );
			}

			if ( is_wp_error( $result ) ) {
				WP_CLI::error( "Không tạo được {$term['name']}: " . $result->get_error_message() );
			}
			$ids[ $taxonomy . ':' . $term['slug'] ] = (int) $result['term_id'];
		}

		return $ids;
	}

	/**
	 * Ảnh kèm alt và nguồn.
	 *
	 * @return array<string, int> Tên file => ID.
	 */
	private function seed_images(): array {
		$ids = array();

		foreach ( $this->read_json( 'images.json' ) as $image ) {
			$key = 'image:' . $image['file'];
			$id  = $this->find( $key, 'attachment' );

			if ( ! $id ) {
				// media_handle_sideload() di chuyển file, nên đưa cho nó một bản chép tạm.
				$temp = wp_tempnam( $image['file'] );
				copy( $this->path( 'images/' . $image['file'] ), $temp );

				$id = media_handle_sideload(
					array(
						'name'     => $image['file'],
						'tmp_name' => $temp,
					),
					0,
					null,
					array( 'post_title' => $image['title'] )
				);
				if ( is_wp_error( $id ) ) {
					WP_CLI::error( "Không nạp được {$image['file']}: " . $id->get_error_message() );
				}
				$this->tally( 'created' );
			} elseif ( $this->restore_file( $id, $image['file'] ) || $this->force ) {
				$this->tally( 'updated' );
			} else {
				$this->tally( 'kept' );
				$ids[ $image['file'] ] = $id;
				continue;
			}

			wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_title'   => $image['title'],
						'post_content' => $image['note'] ?? '',
					)
				)
			);
			$this->save_meta(
				$id,
				array(
					self::KEY                  => $key,
					'_wp_attachment_image_alt' => $image['alt'],
					'lua_credit'               => $image['credit'],
					'lua_license'              => $image['license'],
					'lua_source_url'           => $image['source_url'] ?? '',
				)
			);
			$ids[ $image['file'] ] = $id;
		}

		return $ids;
	}

	/**
	 * Chép lại file ảnh nếu nó không còn trên đĩa, ví dụ sau khi wp-env tải lại WordPress.
	 *
	 * @param int    $id   ID ảnh.
	 * @param string $file Tên file trong seed/images.
	 * @return bool Có phải chép lại hay không.
	 */
	private function restore_file( int $id, string $file ): bool {
		$target = get_attached_file( $id );
		if ( ! $target || file_exists( $target ) ) {
			return false;
		}

		wp_mkdir_p( dirname( $target ) );
		copy( $this->path( 'images/' . $file ), $target );
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $target ) );

		return true;
	}

	/**
	 * Bài viết.
	 *
	 * @param array<string, int> $terms  Kết quả của seed_terms().
	 * @param array<string, int> $images Kết quả của seed_images().
	 */
	private function seed_posts( array $terms, array $images ): void {
		foreach ( $this->read_json( 'posts.json' ) as $item ) {
			$id = $this->save_post(
				'post:' . $item['slug'],
				array(
					'post_type'    => 'post',
					'post_name'    => $item['slug'],
					'post_title'   => $item['title'],
					'post_excerpt' => $item['excerpt'],
					'post_content' => $this->read( 'posts/' . $item['slug'] . '.html' ),
					'post_date'    => $item['date'],
				),
				array( '_thumbnail_id' => $images[ $item['image'] ] )
			);
			if ( ! $id ) {
				continue;
			}

			wp_set_post_terms( $id, array( $terms[ 'category:' . $item['category'] ] ), 'category' );
			wp_set_post_terms( $id, array( $terms[ FORMAT . ':' . $item['format'] ] ), FORMAT );
			if ( ! empty( $item['sticky'] ) ) {
				stick_post( $id );
			}
		}
	}

	/**
	 * Lookbook, kèm dữ liệu điểm bấm.
	 *
	 * @param array<string, int> $images Kết quả của seed_images().
	 */
	private function seed_looks( array $images ): void {
		foreach ( $this->read_json( 'looks.json' ) as $item ) {
			$this->save_post(
				'look:' . $item['slug'],
				array(
					'post_type'    => LOOK,
					'post_name'    => $item['slug'],
					'post_title'   => $item['title'],
					'post_excerpt' => $item['excerpt'],
					'post_content' => $this->paragraphs( $item['content'] ),
					'post_date'    => $item['date'],
				),
				array(
					'_thumbnail_id' => $images[ $item['image'] ],
					'lua_hotspots'  => $item['hotspots'],
				)
			);
		}
	}

	/**
	 * Từ điển thành phần.
	 *
	 * @param array<string, int> $terms Kết quả của seed_terms().
	 */
	private function seed_ingredients( array $terms ): void {
		foreach ( $this->read_json( 'ingredients.json' ) as $item ) {
			$id = $this->save_post(
				'ingredient:' . $item['slug'],
				array(
					'post_type'    => INGREDIENT,
					'post_name'    => $item['slug'],
					'post_title'   => $item['title'],
					'post_excerpt' => $item['excerpt'],
					'post_content' => $this->paragraphs( $item['content'] ),
				),
				array(
					'lua_inci'    => $item['inci'],
					'lua_caution' => $item['caution'],
					'lua_sources' => $item['sources'],
				)
			);
			if ( $id ) {
				wp_set_post_terms( $id, array_map( static fn( string $slug ): int => $terms[ SKIN_TYPE . ':' . $slug ], $item['skin_types'] ), SKIN_TYPE );
			}
		}
	}

	/**
	 * Trang tĩnh.
	 */
	private function seed_pages(): void {
		foreach ( $this->read_json( 'pages.json' ) as $item ) {
			$this->save_post(
				'page:' . $item['slug'],
				array(
					'post_type'    => 'page',
					'post_name'    => $item['slug'],
					'post_title'   => $item['title'],
					'post_excerpt' => $item['excerpt'],
					'post_content' => $this->read( 'pages/' . $item['slug'] . '.html' ),
				)
			);
		}
	}

	/**
	 * Tạo mới, ghi đè hoặc giữ nguyên một bài.
	 *
	 * @param string               $key  Dấu nhận biết.
	 * @param array<string, mixed> $data Dữ liệu cho wp_insert_post().
	 * @param array<string, mixed> $meta Trường riêng.
	 * @return int ID nếu vừa ghi, 0 nếu giữ nguyên.
	 */
	private function save_post( string $key, array $data, array $meta = array() ): int {
		$existing = $this->find( $key, $data['post_type'] );

		if ( $existing && ! $this->force ) {
			$this->tally( 'kept' );
			return 0;
		}

		$id = wp_insert_post(
			wp_slash(
				$data + array(
					'ID'          => $existing,
					'post_status' => 'publish',
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( "Không lưu được {$data['post_title']}: " . $id->get_error_message() );
		}

		$this->save_meta( $id, array( self::KEY => $key ) + $meta );
		$this->tally( $existing ? 'updated' : 'created' );

		return $id;
	}

	/**
	 * Tìm mục đã nạp, kể cả khi đang nằm trong thùng rác: đã bỏ thì không tự dựng lại.
	 *
	 * @param string $key       Dấu nhận biết.
	 * @param string $post_type Loại nội dung.
	 */
	private function find( string $key, string $post_type ): int {
		$ids = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'inherit', 'trash' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::KEY,
				'meta_value'     => $key,
			)
		);

		return (int) ( $ids[0] ?? 0 );
	}

	/**
	 * Ghi các trường. wp_slash() cần thiết vì update_post_meta() tự bỏ một lớp gạch chéo.
	 *
	 * @param int                  $id   ID bài.
	 * @param array<string, mixed> $meta Khóa => giá trị.
	 */
	private function save_meta( int $id, array $meta ): void {
		foreach ( $meta as $key => $value ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
	}

	/**
	 * Đổi danh sách câu thành các khối. Dòng bắt đầu bằng "## " là tiêu đề.
	 *
	 * @param string[] $lines Các đoạn văn.
	 */
	private function paragraphs( array $lines ): string {
		$html = array();
		foreach ( $lines as $line ) {
			$html[] = str_starts_with( $line, '## ' )
				? "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( substr( $line, 3 ) ) . "</h2>\n<!-- /wp:heading -->"
				: "<!-- wp:paragraph -->\n<p>" . esc_html( $line ) . "</p>\n<!-- /wp:paragraph -->";
		}

		return implode( "\n\n", $html );
	}

	/**
	 * Đọc và giải mã một file JSON trong thư mục seed.
	 *
	 * @param string $file Tên file.
	 * @return array<int, array<string, mixed>>
	 */
	private function read_json( string $file ): array {
		return json_decode( $this->read( $file ), true, 32, JSON_THROW_ON_ERROR );
	}

	/**
	 * Đọc một file trong thư mục seed.
	 *
	 * @param string $file Đường dẫn tính từ thư mục seed.
	 */
	private function read( string $file ): string {
		$text = file_get_contents( $this->path( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( false === $text ) {
			WP_CLI::error( "Không đọc được seed/$file" );
		}

		return trim( $text );
	}

	/**
	 * Đường dẫn đầy đủ của một file seed.
	 *
	 * @param string $file Đường dẫn tính từ thư mục seed.
	 */
	private function path( string $file ): string {
		return dirname( __DIR__ ) . '/seed/' . $file;
	}

	/**
	 * Đếm một kết quả.
	 *
	 * @param string $result created, updated hoặc kept.
	 */
	private function tally( string $result ): void {
		++$this->count[ $result ];
	}
}

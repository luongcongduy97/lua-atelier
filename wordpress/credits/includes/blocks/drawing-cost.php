<?php
/**
 * Một dòng giá cho thẻ bản vẽ trong danh sách.
 *
 * @package LuaCredits
 */

namespace LuaCredits;

defined( 'ABSPATH' ) || exit;

$lines = cost_lines( (int) get_the_ID() );
if ( $lines ) {
	printf( '<p class="lua-drawing-cost">%s</p>', implode( '<br>', array_map( 'esc_html', $lines ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
}

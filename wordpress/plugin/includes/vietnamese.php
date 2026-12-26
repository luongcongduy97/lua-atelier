<?php
/**
 * Bảng chữ cái và thứ tự sắp xếp tiếng Việt.
 *
 * MySQL có thể coi "Đ" là "D" và "Ă" là "A" tùy bảng mã, nên không dựa vào nó để
 * sắp xếp. Mỗi chữ cái được đổi thành hai chữ số; so sánh chuỗi số thì ở đâu
 * cũng cho kết quả giống nhau.
 *
 * File này không gọi hàm nào của WordPress nên test được mà không cần nạp WordPress.
 *
 * @package LuaAtelier
 */

namespace LuaAtelier;

/**
 * Thứ tự chữ cái. F, J, W, Z không thuộc bảng chữ cái tiếng Việt nhưng có thể gặp
 * trong tên thành phần, nên vẫn có chỗ.
 */
const LETTERS = 'aăâbcdđeêfghijklmnoôơpqrstuưvwxyz';

/** Các chữ chỉ hiện trên thanh lọc khi thật sự có mục. */
const FOREIGN_LETTERS = 'fjwz';

/** Nguyên âm có dấu thanh => nguyên âm không dấu thanh. Giữ nguyên ă, â, ê, ô, ơ, ư. */
const TONE_GROUPS = array(
	'a' => 'áàảãạ',
	'ă' => 'ắằẳẵặ',
	'â' => 'ấầẩẫậ',
	'e' => 'éèẻẽẹ',
	'ê' => 'ếềểễệ',
	'i' => 'íìỉĩị',
	'o' => 'óòỏõọ',
	'ô' => 'ốồổỗộ',
	'ơ' => 'ớờởỡợ',
	'u' => 'úùủũụ',
	'ư' => 'ứừửữự',
	'y' => 'ýỳỷỹỵ',
);

/**
 * Bỏ dấu thanh, đổi về chữ thường. "Bồ kết" thành "bô kêt".
 *
 * @param string $text Chuỗi UTF-8 dạng dựng sẵn (NFC).
 */
function strip_tones( string $text ): string {
	static $map = null;

	if ( null === $map ) {
		$map = array();
		foreach ( TONE_GROUPS as $base => $toned ) {
			foreach ( mb_str_split( $toned ) as $char ) {
				$map[ $char ] = $base;
			}
		}
	}

	return strtr( mb_strtolower( $text, 'UTF-8' ), $map );
}

/**
 * Mã hai chữ số của một chữ cái, từ "01" đến "33". Trả về "" nếu không phải chữ cái.
 *
 * @param string $letter Một chữ cái, có thể viết hoa hoặc có dấu thanh.
 */
function letter_code( string $letter ): string {
	$letter = strip_tones( $letter );
	$index  = 1 === mb_strlen( $letter, 'UTF-8' ) ? mb_strpos( LETTERS, $letter, 0, 'UTF-8' ) : false;

	return false === $index ? '' : sprintf( '%02d', $index + 1 );
}

/**
 * Khóa sắp xếp của một tên. Ký tự không phải chữ cái (dấu cách, số) thành "00",
 * nên "Dầu dừa" đứng trước "Dầuu".
 *
 * @param string $text Tên cần sắp xếp.
 */
function sort_key( string $text ): string {
	$key = '';
	foreach ( mb_str_split( trim( $text ) ) as $char ) {
		$code = letter_code( $char );
		$key .= '' === $code ? '00' : $code;
	}

	return $key;
}

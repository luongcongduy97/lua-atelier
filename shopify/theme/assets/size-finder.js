/**
 * Tìm size từ số đo của khách.
 *
 * Nửa trên là phần tính toán, không đụng tới trang nên test được bằng Node
 * (shopify/tests/size-finder.test.mjs). Nửa dưới nối phần đó với hộp thoại.
 */

/** "80–84" hoặc "22,1–22,5" thành [ 80, 84 ]. Không phải khoảng số thì trả về null. */
export function parseRange( text ) {
	const match = /^\s*(\d+(?:[.,]\d+)?)\s*[–-]\s*(\d+(?:[.,]\d+)?)\s*$/.exec( text );
	return match ? [ parseNumber( match[ 1 ] ), parseNumber( match[ 2 ] ) ] : null;
}

/** Nhận cả dấu phẩy kiểu Việt Nam lẫn dấu chấm. Không phải số dương thì trả về null. */
export function parseNumber( text ) {
	const number = Number( String( text ).trim().replace( ',', '.' ) );
	return number > 0 && Number.isFinite( number ) ? number : null;
}

/**
 * Những cột hỏi được khách: mọi dòng đều là khoảng số. Cột như "Dài áo" chỉ có một con số của
 * chính món đồ nên không hỏi.
 */
export function measurableColumns( { columns, rows } ) {
	return columns
		.map( ( label, index ) => ( { label, index } ) )
		.filter( ( { index } ) => index > 0 && rows.every( ( row ) => parseRange( row[ index ] ) ) );
}

/**
 * Chọn size.
 *
 * Mỗi số đo rơi vào size nhỏ nhất còn chứa được nó; nằm giữa hai size thì lấy size lớn hơn, đúng
 * như lời dặn trong bảng size. Các số đo ra size khác nhau thì lấy size lớn nhất: áo rộng một chút
 * còn mặc được, chật thì không.
 *
 * @param {{columns: string[], rows: string[][]}} table        Bảng size, xếp từ nhỏ tới lớn.
 * @param {Object<string, number>}                measurements Tên cột => số đo (cm).
 * @return {null|{size: string, fit: 'ok'|'mixed'|'small'|'large', details: {label: string, size: string, fit: string}[]}} Null khi chưa có số đo nào.
 */
export function recommendSize( table, measurements ) {
	const sizes = table.rows.map( ( row ) => row[ 0 ] );
	const details = measurableColumns( table )
		.filter( ( { label } ) => measurements[ label ] )
		.map( ( { label, index } ) => {
			const value = measurements[ label ];
			const ranges = table.rows.map( ( row ) => parseRange( row[ index ] ) );
			const found = ranges.findIndex( ( [ , max ] ) => value <= max );

			return {
				label,
				position: found === -1 ? sizes.length - 1 : found,
				fit: found === -1 ? 'large' : value < ranges[ 0 ][ 0 ] ? 'small' : 'ok',
			};
		} );

	if ( ! details.length ) return null;

	const position = Math.max( ...details.map( ( item ) => item.position ) );
	let fit = 'ok';
	if ( details.some( ( item ) => item.fit === 'large' ) ) fit = 'large';
	else if ( details.every( ( item ) => item.fit === 'small' ) ) fit = 'small';
	else if ( details.some( ( item ) => item.position !== position ) ) fit = 'mixed';

	return {
		size: sizes[ position ],
		fit,
		details: details.map( ( item ) => ( { label: item.label, size: sizes[ item.position ], fit: item.fit } ) ),
	};
}

/** Câu trả lời cho khách. */
export function describe( { size, fit, details }, text ) {
	const fill = ( template, values ) => template.replace( /%(\w+)%/g, ( _, key ) => values[ key ] );
	const short = ( label ) => label.replace( /\s*\(.*\)$/, '' );

	if ( fit === 'mixed' ) {
		const parts = details.map( ( item, index ) => {
			const label = short( item.label );
			return fill( text.detail, { label: index ? label.toLowerCase() : label, size: item.size } );
		} );
		return fill( text.mixed, { size, details: parts.join( ', ' ) } );
	}
	if ( fit === 'large' ) {
		return fill( text.large, { size, label: short( details.find( ( item ) => item.fit === 'large' ).label ) } );
	}

	return fill( fit === 'small' ? text.small : text.result, { size } );
}

function setUp( dialog ) {
	const find = ( name ) => dialog.querySelector( `[data-size-finder-${ name }]` );
	const table = JSON.parse( find( 'table' ).textContent );
	const text = JSON.parse( find( 'text' ).textContent );
	const columns = measurableColumns( table );
	const result = find( 'result' );
	const choose = find( 'choose' );
	const sizeInput = ( size ) =>
		[ ...document.querySelectorAll( '[data-region="picker"] input[type="radio"]' ) ].find( ( input ) => input.value === size );

	if ( ! columns.length ) return;

	const inputs = columns.map( ( { label }, index ) => {
		const input = Object.assign( document.createElement( 'input' ), { type: 'text', inputMode: 'decimal', id: `so-do-${ index }`, autocomplete: 'off' } );
		const caption = Object.assign( document.createElement( 'label' ), { textContent: label, htmlFor: input.id } );
		const field = document.createElement( 'div' );
		field.append( caption, input );
		find( 'fields' ).append( field );
		return input;
	} );

	find( 'form' ).addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		const measurements = Object.fromEntries( columns.map( ( { label }, index ) => [ label, parseNumber( inputs[ index ].value ) ] ) );
		const answer = recommendSize( table, measurements );
		const input = answer && sizeInput( answer.size );

		choose.hidden = ! input;
		if ( ! answer ) {
			result.textContent = text.empty;
			inputs[ 0 ].focus();
			return;
		}

		// Shopify chỉ đánh dấu size khi nó hết ở mọi màu. Hết ở riêng một màu thì chọn xong, nút mua sẽ báo.
		const isSoldOut = input?.nextElementSibling.classList.contains( 'is-sold-out' );
		result.textContent = describe( answer, text ) + ( isSoldOut ? ` ${ text.soldOut }` : '' );
		choose.textContent = text.choose.replace( '%size%', answer.size );
		choose.dataset.size = answer.size;

		// Điện thoại thấp thì kết quả nằm dưới mép hộp thoại. Cuộn tới để khách thấy ngay.
		( input ? choose : result ).scrollIntoView( { block: 'end' } );
	} );

	// Bấm vào ô size thật trên trang, để giá, ảnh và tồn kho cập nhật như khi khách tự chọn.
	choose.addEventListener( 'click', () => {
		const input = sizeInput( choose.dataset.size );
		dialog.close();
		input.click();
		input.focus();
	} );

	document.querySelector( '[data-size-finder-open]' ).hidden = false;
}

if ( typeof document !== 'undefined' ) {
	const dialog = document.querySelector( '[data-size-finder]' );
	if ( dialog ) setUp( dialog );
}

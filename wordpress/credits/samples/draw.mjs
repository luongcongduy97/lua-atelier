/**
 * Vẽ sáu bản vẽ mẫu, mỗi bản hai file SVG:
 *   {slug}-basic.svg  hình phẳng mặt trước
 *   {slug}-full.svg   mặt trước, mặt sau, các mảnh rập, bảng số đo và khung tên
 *
 * Chạy: node wordpress/credits/samples/draw.mjs <thư mục ra>
 * File PNG trong thư mục này là các SVG đó mở bằng Chromium rồi chụp lại, với phông Be Vietnam Pro.
 *
 * Đây là hình minh họa cho bản demo. Số đo hợp lý nhưng rập chưa được may thử.
 */
import { mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const INK = '#2A1D17';
const QUIET = '#8C7767';
const ACCENT = '#9A2C4F';
const PAPER = '#FFFFFF';

const line = ( d, width = 2, extra = '' ) =>
	`<path d="${ d }" fill="none" stroke="${ INK }" stroke-width="${ width }" stroke-linecap="round" stroke-linejoin="round" ${ extra }/>`;
const dash = ( d ) => line( d, 1.1, 'stroke-dasharray="6 4"' );
const thin = ( d ) => line( d, 1.1 );
const shape = ( d, fill = PAPER ) =>
	`<path d="${ d }" fill="${ fill }" stroke="${ INK }" stroke-width="2.6" stroke-linejoin="round"/>`;
/** Vẽ nửa bên phải rồi lật sang trái. Đồ may phần lớn đối xứng. */
const mirror = ( inner ) => `${ inner }<g transform="scale(-1 1)">${ inner }</g>`;
const dot = ( x, y, r = 4 ) =>
	`<circle cx="${ x }" cy="${ y }" r="${ r }" fill="${ PAPER }" stroke="${ INK }" stroke-width="1.6"/>`;
/** Chữ có viền trắng bên dưới, nên vẫn đọc được khi nằm đè lên nét vẽ. */
const text = ( x, y, size, value, { anchor = 'start', color = INK } = {} ) =>
	`<text x="${ x }" y="${ y }" font-size="${ size }" text-anchor="${ anchor }" fill="${ color }" stroke="${ PAPER }" stroke-width="${ size / 4 }" stroke-linejoin="round" paint-order="stroke">${ value }</text>`;

/** Đường kích thước có mũi tên hai đầu. `below` là đặt chữ dưới đường ngang, để không đè lên hình. */
function measure( x1, y1, x2, y2, label, below = false ) {
	const vertical = x1 === x2;
	const arrow = ( x, y, dx, dy ) =>
		`M${ x + dx * 9 + dy * 4 } ${ y + dy * 9 + dx * 4 } L${ x } ${ y } L${ x + dx * 9 - dy * 4 } ${ y + dy * 9 - dx * 4 }`;
	const ends = vertical
		? arrow( x1, y1, 0, 1 ) + arrow( x2, y2, 0, -1 )
		: arrow( x1, y1, 1, 0 ) + arrow( x2, y2, -1, 0 );
	const [ x, y ] = [ ( x1 + x2 ) / 2, ( y1 + y2 ) / 2 ];
	const place = vertical ? `translate(${ x + 15 } ${ y }) rotate(90)` : `translate(${ x } ${ y + ( below ? 18 : -8 ) })`;

	return (
		`<path d="M${ x1 } ${ y1 } L${ x2 } ${ y2 } ${ ends }" fill="none" stroke="${ ACCENT }" stroke-width="1.3"/>` +
		`<g transform="${ place }">${ text( 0, 0, 15, label, { anchor: 'middle', color: ACCENT } ) }</g>`
	);
}

/**
 * Một mảnh rập: đường cắt liền ở ngoài, đường may đứt ở trong, mũi tên canh sợi và tên mảnh.
 * Đường cắt là nét rất dày vẽ dưới mảnh giấy, nên luôn cách đều đường may.
 */
function piece( { d, at, name, cut, grain, fold = '', marks = '' } ) {
	const [ gx, top, bottom ] = grain;
	return `<g transform="translate(${ at[ 0 ] } ${ at[ 1 ] })">
		<path d="${ d }" fill="${ PAPER }" stroke="${ INK }" stroke-width="25" stroke-linejoin="miter"/>
		<path d="${ d }" fill="${ PAPER }" stroke="${ PAPER }" stroke-width="21" stroke-linejoin="miter"/>
		<path d="${ d }" fill="${ PAPER }" stroke="${ QUIET }" stroke-width="1.5" stroke-dasharray="7 5"/>
		${ fold ? `<path d="${ fold }" fill="none" stroke="${ ACCENT }" stroke-width="2.4" stroke-dasharray="16 5 3 5"/>` : '' }
		${ marks }
		<path d="M${ gx } ${ top } V${ bottom } M${ gx - 5 } ${ top + 11 } L${ gx } ${ top } L${ gx + 5 } ${ top + 11 } M${ gx - 5 } ${ bottom - 11 } L${ gx } ${ bottom } L${ gx + 5 } ${ bottom - 11 }" fill="none" stroke="${ INK }" stroke-width="1.5"/>
		${ text( gx + 14, ( top + bottom ) / 2 - ( cut.includes( ', ' ) && bottom - top > 90 ? 14 : 4 ), 17, name ) }
		${ ( bottom - top > 90 ? cut.split( ', ' ) : [ cut ] ).map( ( part, i ) => text( gx + 14, ( top + bottom ) / 2 + ( cut.includes( ', ' ) && bottom - top > 90 ? 5 : 15 ) + i * 17, 13, part, { color: QUIET } ) ).join( '' ) }
	</g>`;
}

const GARMENTS = [
	{
		slug: 'ao-lua-co-do',
		name: 'Áo lụa cổ đổ',
		number: '01',
		height: 360,
		front: () =>
			shape( 'M-40 0 L-94 22 C-84 60 -86 96 -104 124 C-98 190 -94 240 -108 346 Q0 362 108 346 C94 240 98 190 104 124 C86 96 84 60 94 22 L40 0 Q0 74 -40 0Z' ) +
			thin( 'M-40 0 Q0 15 40 0' ) +
			thin( 'M-46 3 Q-4 104 46 3' ) +
			thin( 'M-55 7 Q4 142 55 7' ) +
			thin( 'M-64 10 Q-6 184 62 20' ) +
			thin( 'M-52 62 Q2 190 48 74' ) +
			dash( 'M-106 336 Q0 352 106 336' ) +
			mirror( dash( 'M88 24 C78 62 80 98 98 126' ) ),
		back: () =>
			shape( 'M-40 0 L-94 22 C-84 60 -86 96 -104 124 C-98 190 -94 240 -108 346 Q0 362 108 346 C94 240 98 190 104 124 C86 96 84 60 94 22 L40 0 Q0 17 -40 0Z' ) +
			dash( 'M-42 6 Q0 24 42 6' ) +
			dash( 'M-106 336 Q0 352 106 336' ) +
			mirror( dash( 'M88 24 C78 62 80 98 98 126' ) + thin( 'M52 150 L50 262' ) ),
		width: { half: 104, label: 'ngực 96 cm' },
		long: [ 0, 352, '62 cm' ],
		pieces: [
			{ d: 'M0 34 L96 0 L150 26 C132 84 136 138 170 178 C160 276 156 356 176 470 H0Z', at: [ 130, 1000 ], name: 'Thân trước', cut: 'Cắt 1, vải gập đôi, canh xéo', grain: [ 46, 230, 400 ], fold: 'M0 34 V470' },
			{ d: 'M0 14 Q40 12 56 0 L124 26 C110 84 114 138 148 178 C138 276 134 356 154 470 H0Z', at: [ 470, 1000 ], name: 'Thân sau', cut: 'Cắt 1, vải gập đôi', grain: [ 40, 230, 400 ], fold: 'M0 14 V470', marks: thin( 'M84 200 L92 310 L100 200' ) },
			{ d: 'M0 0 C60 30 130 30 190 0 V70 C130 100 60 100 0 70Z', at: [ 780, 1030 ], name: 'Nẹp cổ sau', cut: 'Cắt 2', grain: [ 34, 24, 76 ] },
			{ d: 'M0 0 H330 V46 H0Z', at: [ 780, 1210 ], name: 'Viền nách', cut: 'Cắt 2, canh xéo 45°', grain: [ 30, 6, 40 ] },
			{ d: 'M0 0 H400 V46 H0Z', at: [ 780, 1350 ], name: 'Viền gấu', cut: 'Cắt 2, canh xéo 45°', grain: [ 30, 6, 40 ] },
		],
		table: [ [ 'Ngực', 88, 92, 96, 102 ], [ 'Eo', 82, 86, 90, 96 ], [ 'Dài áo', 60, 61, 62, 63 ] ],
	},
	{
		slug: 'quan-ong-suong',
		name: 'Quần ống suông',
		number: '02',
		height: 480,
		front: () =>
			shape( 'M-70 22 C-86 60 -94 100 -96 150 L-106 470 H-12 L0 164 L12 470 H106 L96 150 C94 100 86 60 70 22Z' ) +
			shape( 'M-70 0 H70 V22 H-70Z' ) +
			thin( 'M0 22 V164' ) +
			dash( 'M14 22 V108 Q14 128 0 132' ) +
			mirror( thin( 'M62 22 L86 92' ) + thin( 'M34 22 V58' ) + thin( 'M42 22 V52' ) + dash( 'M40 60 L58 462' ) + dash( 'M12 458 H105' ) + thin( 'M48 -4 V26 M54 -4 V26' ) ) +
			dot( -6, 11, 3.6 ),
		back: () =>
			shape( 'M-70 22 C-86 60 -94 100 -96 150 L-106 470 H-12 L0 172 L12 470 H106 L96 150 C94 100 86 60 70 22Z' ) +
			shape( 'M-70 0 H70 V22 H-70Z' ) +
			thin( 'M0 0 V172' ) +
			mirror( thin( 'M36 22 L40 68' ) + thin( 'M20 84 H62 M20 89 H62' ) + dash( 'M44 98 L58 462' ) + dash( 'M12 458 H105' ) + thin( 'M30 -4 V26 M36 -4 V26' ) ),
		width: { half: 70, label: 'eo 70 cm', top: true },
		long: [ 0, 470, '102 cm' ],
		pieces: [
			{ d: 'M20 0 H128 C142 60 150 110 152 160 L164 560 H34 L30 190 C18 184 8 176 0 168 C12 120 18 60 20 0Z', at: [ 120, 975 ], name: 'Thân trước', cut: 'Cắt 2, đối xứng', grain: [ 70, 200, 440 ], marks: thin( 'M66 0 V44 M76 0 V38' ) },
			{ d: 'M40 0 H156 C172 60 180 110 182 160 L192 560 H42 L40 206 C22 200 8 188 0 176 C22 130 36 66 40 0Z', at: [ 400, 975 ], name: 'Thân sau', cut: 'Cắt 2, đối xứng', grain: [ 86, 200, 440 ], marks: thin( 'M92 0 L98 78 L104 0' ) },
			{ d: 'M0 0 H440 V56 H0Z', at: [ 720, 1000 ], name: 'Cạp quần', cut: 'Cắt 2 vải, 1 keo', grain: [ 30, 6, 50 ] },
			{ d: 'M0 0 H116 L140 90 V230 Q70 262 0 230Z', at: [ 720, 1150 ], name: 'Lót túi', cut: 'Cắt 4', grain: [ 34, 60, 190 ] },
			{ d: 'M0 0 H74 V190 Q70 226 34 232 H0Z', at: [ 960, 1150 ], name: 'Ba ghét', cut: 'Cắt 1', grain: [ 14, 40, 180 ] },
		],
		table: [ [ 'Eo', 64, 68, 72, 78 ], [ 'Mông', 90, 94, 98, 104 ], [ 'Dài quần', 100, 101, 102, 103 ] ],
	},
	{
		slug: 'vay-lua-hai-day',
		name: 'Váy lụa hai dây',
		number: '03',
		height: 500,
		front: () =>
			mirror( line( 'M36 -70 L44 4', 2.2 ) ) +
			shape( 'M-44 4 L-80 42 C-72 84 -58 112 -58 142 C-76 190 -84 224 -92 262 L-130 470 Q0 500 130 470 L92 262 C84 224 76 190 58 142 C58 112 72 84 80 42 L44 4 Q16 24 0 46 Q-16 24 -44 4Z' ) +
			mirror( dash( 'M44 11 Q18 30 0 54' ) + thin( 'M78 66 L46 74' ) + thin( 'M40 170 C52 260 62 360 66 470' ) ) +
			dash( 'M-127 460 Q0 489 127 460' ),
		back: () =>
			mirror( line( 'M36 -70 L40 60', 2.2 ) ) +
			shape( 'M-40 60 L-80 42 C-72 84 -58 112 -58 142 C-76 190 -84 224 -92 262 L-130 470 Q0 500 130 470 L92 262 C84 224 76 190 58 142 C58 112 72 84 80 42 L40 60 Q0 74 -40 60Z' ) +
			thin( 'M0 70 V484' ) +
			dash( 'M5 72 V232' ) +
			dash( 'M-127 460 Q0 489 127 460' ),
		width: { half: 80, label: 'ngực 88 cm' },
		above: 72,
		long: [ -70, 484, '118 cm' ],
		pieces: [
			{ d: 'M0 44 Q24 22 62 0 L112 46 C102 92 84 124 84 156 C106 206 116 244 126 290 L176 560 Q86 582 0 584Z', at: [ 130, 975 ], name: 'Thân trước', cut: 'Cắt 1, vải gập đôi, canh xéo', grain: [ 40, 240, 470 ], fold: 'M0 44 V584', marks: thin( 'M108 68 L66 76 L107 60' ) },
			{ d: 'M0 18 Q34 16 54 4 L112 -10 C102 50 84 92 84 124 C106 176 116 214 126 260 L176 530 Q86 552 0 554Z', at: [ 480, 1005 ], name: 'Thân sau', cut: 'Cắt 2, canh xéo', grain: [ 40, 210, 440 ] },
			{ d: 'M0 30 Q60 6 110 0 L160 44 L150 84 Q70 60 0 92Z', at: [ 830, 1000 ], name: 'Nẹp ngực', cut: 'Cắt 2', grain: [ 34, 30, 74 ] },
			{ d: 'M0 0 H360 V26 H0Z', at: [ 830, 1200 ], name: 'Dây vai', cut: 'Cắt 2, canh xéo 45°', grain: [ 24, 2, 24 ] },
			{ d: 'M0 0 H190 V60 H0Z', at: [ 830, 1330 ], name: 'Nẹp khóa giọt lệ', cut: 'Cắt 2', grain: [ 30, 8, 52 ] },
		],
		table: [ [ 'Ngực', 80, 84, 88, 94 ], [ 'Eo', 64, 68, 72, 78 ], [ 'Dài váy', 116, 117, 118, 119 ] ],
	},
	{
		slug: 'ao-khoac-linen',
		name: 'Áo khoác linen dáng dài',
		number: '04',
		height: 450,
		front: () =>
			mirror( shape( 'M96 24 C120 34 134 70 142 120 L160 286 L122 294 L98 132Z' ) + dash( 'M159 276 L121 284' ) ) +
			shape( 'M-34 0 L-98 24 C-90 70 -92 104 -98 132 C-92 220 -98 320 -108 438 H108 C98 320 92 220 98 132 C92 104 90 70 98 24 L34 0 L6 190 V438 H-6 L-34 0Z' ) +
			line( 'M6 190 V438', 2 ) +
			shape( 'M34 0 L64 62 L46 72 L58 88 L6 196 C14 120 20 60 26 2Z' ) +
			shape( 'M-34 0 L-64 62 L-46 72 L-58 88 L6 196 C-14 120 -20 60 -26 2Z' ) +
			shape( 'M-34 0 C-20 -16 20 -16 34 0 L26 6 C14 -4 -14 -4 -26 6Z' ) +
			mirror( shape( 'M34 278 H84 V298 H34Z' ) + dash( 'M30 300 V360 H88 V300' ) ) +
			dot( -4, 216, 5 ) + dot( -4, 268, 5 ) + dot( -4, 320, 5 ) +
			shape( 'M44 138 L80 132 L81 142 L45 148Z' ) +
			mirror( dash( 'M10 428 H106' ) ),
		back: () =>
			mirror( shape( 'M96 24 C120 34 134 70 142 120 L160 286 L122 294 L98 132Z' ) + dash( 'M159 276 L121 284' ) ) +
			shape( 'M-34 0 L-98 24 C-90 70 -92 104 -98 132 C-92 220 -98 320 -108 438 H108 C98 320 92 220 98 132 C92 104 90 70 98 24 L34 0 Q0 12 -34 0Z' ) +
			shape( 'M-34 0 C-20 -18 20 -18 34 0 Q0 26 -34 0Z' ) +
			thin( 'M0 14 V300' ) + line( 'M0 300 V438', 2 ) + dash( 'M8 300 V438' ) + thin( 'M0 300 L8 300' ) +
			mirror( thin( 'M90 78 C60 130 56 240 62 438' ) ) +
			dash( 'M-106 428 H106' ),
		width: { half: 98, label: 'ngực 104 cm' },
		long: [ 0, 438, '98 cm' ],
		pieces: [
			{ d: 'M30 0 L124 30 C110 84 114 130 138 166 C130 270 134 380 148 520 H0 V210 C18 130 26 70 30 0Z', at: [ 120, 985 ], name: 'Thân trước', cut: 'Cắt 2, đối xứng', grain: [ 42, 220, 440 ], marks: thin( 'M60 330 H118' ) + [ 236, 296, 356 ].map( ( y ) => dot( 14, y, 4 ) ).join( '' ) },
			{ d: 'M0 10 Q30 10 42 0 L122 26 C112 84 114 130 134 166 C126 270 130 380 144 520 H0Z', at: [ 370, 985 ], name: 'Thân sau', cut: 'Cắt 2, có xẻ', grain: [ 40, 220, 440 ], marks: thin( 'M0 380 H16 V520' ) },
			{ d: 'M0 120 C30 40 70 0 104 0 C140 0 180 40 210 120 L178 470 H36Z', at: [ 620, 985 ], name: 'Tay áo', cut: 'Cắt 2', grain: [ 92, 150, 400 ] },
			{ d: 'M0 0 H104 C120 90 96 200 70 330 L54 470 H0Z', at: [ 900, 985 ], name: 'Nẹp ve', cut: 'Cắt 2 vải, 2 keo', grain: [ 24, 120, 400 ] },
			{ d: 'M0 20 Q120 -14 240 20 L256 78 Q120 46 -16 78Z', at: [ 1110, 990 ], name: 'Lá cổ', cut: 'Cắt 2', grain: [ 44, 20, 56 ] },
			{ d: 'M0 0 H170 V190 Q166 206 150 206 H20 Q4 206 0 190Z', at: [ 1110, 1150 ], name: 'Túi', cut: 'Cắt 2', grain: [ 28, 40, 170 ] },
		],
		table: [ [ 'Ngực', 96, 100, 104, 110 ], [ 'Vai', 38, 39, 40, 42 ], [ 'Dài áo', 96, 97, 98, 99 ] ],
	},
	{
		slug: 'chan-vay-xep-ly',
		name: 'Chân váy xếp ly',
		number: '05',
		height: 400,
		front: () => {
			const pleats = [ -4, -3, -2, -1, 0, 1, 2, 3, 4 ]
				.map( ( i ) => line( `M${ i * 14 } 22 C${ i * 20 } 120 ${ i * 26 } 240 ${ i * 30 } ${ 392 - Math.abs( i ) * 2.4 }`, 1.5 ) + dash( `M${ i * 14 + 6 } 22 L${ i * 16 + 8 } 112` ) )
				.join( '' );
			return (
				shape( 'M-68 22 C-92 130 -128 260 -148 374 L-120 384 L-90 380 L-60 389 L-30 384 L0 393 L30 384 L60 389 L90 380 L120 384 L148 374 C128 260 92 130 68 22Z' ) +
				pleats +
				shape( 'M-68 0 H68 V22 H-68Z' ) +
				dash( 'M-66 5 H66' )
			);
		},
		back: () => {
			const pleats = [ -4, -3, -2, -1, 1, 2, 3, 4 ]
				.map( ( i ) => line( `M${ i * 14 } 22 C${ i * 20 } 120 ${ i * 26 } 240 ${ i * 30 } ${ 392 - Math.abs( i ) * 2.4 }`, 1.5 ) )
				.join( '' );
			return (
				shape( 'M-68 22 C-92 130 -128 260 -148 374 L-120 384 L-90 380 L-60 389 L-30 384 L0 393 L30 384 L60 389 L90 380 L120 384 L148 374 C128 260 92 130 68 22Z' ) +
				pleats +
				shape( 'M-68 0 H68 V22 H-68Z' ) +
				thin( 'M0 0 V393' ) +
				dash( 'M6 22 V150 L0 156' ) +
				dot( 8, 11, 3.6 )
			);
		},
		width: { half: 68, label: 'eo 70 cm', top: true },
		long: [ 0, 390, '76 cm' ],
		pieces: [
			{
				d: 'M0 0 H760 V470 H0Z', at: [ 120, 990 ], name: 'Thân váy', cut: 'Cắt 2, gấp ly theo đường đánh dấu', grain: [ 40, 150, 330 ],
				marks: Array.from( { length: 7 }, ( _, i ) => 200 + i * 76 ).map( ( x ) => thin( `M${ x } 0 V470` ) + dash( `M${ x + 30 } 0 V470` ) + thin( `M${ x + 28 } 14 L${ x + 4 } 38 m0 -10 v10 h10` ) ).join( '' ),
			},
			{ d: 'M0 0 H420 V60 H0Z', at: [ 950, 1000 ], name: 'Cạp váy', cut: 'Cắt 2 vải, 1 keo', grain: [ 30, 8, 52 ] },
			{ d: 'M0 0 H330 V150 H0Z', at: [ 950, 1150 ], name: 'Mẫu gấp ly', cut: 'Cắt giấy cứng, không cắt vải', grain: [ 30, 24, 126 ], marks: thin( 'M240 0 V150' ) + dash( 'M285 0 V150' ) },
		],
		table: [ [ 'Eo', 62, 66, 70, 76 ], [ 'Dài váy', 74, 75, 76, 77 ], [ 'Số ly', 18, 18, 20, 20 ] ],
	},
	{
		slug: 'tui-vai-nep-gap',
		name: 'Túi vải nếp gấp',
		number: '06',
		height: 370,
		front: () =>
			line( 'M-52 92 C-58 -36 58 -36 52 92', 9 ) +
			`<path d="M-52 92 C-58 -36 58 -36 52 92" fill="none" stroke="${ PAPER }" stroke-width="5"/>` +
			shape( 'M-112 92 L-134 330 Q-134 350 -114 350 H114 Q134 350 134 330 L112 92 Q0 104 -112 92Z' ) +
			mirror( thin( 'M84 95 C78 170 70 220 58 300' ) + thin( 'M70 96 C66 150 60 190 50 240' ) + thin( 'M38 99 C40 170 46 250 62 348' ) + thin( 'M132 318 L96 350' ) + shape( 'M44 84 H60 V128 L52 136 L44 128Z' ) ) +
			dash( 'M-111 102 Q0 114 111 102' ),
		back: () =>
			line( 'M-52 92 C-58 -36 58 -36 52 92', 9 ) +
			`<path d="M-52 92 C-58 -36 58 -36 52 92" fill="none" stroke="${ PAPER }" stroke-width="5"/>` +
			shape( 'M-112 92 L-134 330 Q-134 350 -114 350 H114 Q134 350 134 330 L112 92 Q0 104 -112 92Z' ) +
			mirror( thin( 'M132 318 L96 350' ) + shape( 'M44 84 H60 V128 L52 136 L44 128Z' ) ) +
			shape( 'M-62 170 H62 V280 Q62 290 52 290 H-52 Q-62 290 -62 280Z' ) +
			dash( 'M-57 180 H57' ) +
			dash( 'M-111 102 Q0 114 111 102' ),
		width: { half: 134, label: 'đáy 40 cm' },
		long: [ 92, 350, '34 cm' ],
		pieces: [
			{ d: 'M30 0 H330 L360 400 H318 V440 H42 V400 H0Z', at: [ 120, 1000 ], name: 'Thân túi', cut: 'Cắt 2 vải ngoài, 2 lót', grain: [ 60, 110, 330 ], marks: thin( 'M120 0 V60 M140 0 V60 M220 0 V60 M240 0 V60' ) },
			{ d: 'M0 0 H420 V54 H0Z', at: [ 600, 1005 ], name: 'Quai túi', cut: 'Cắt 2 vải, 2 keo', grain: [ 30, 6, 48 ] },
			{ d: 'M0 0 H210 V190 Q206 206 190 206 H20 Q4 206 0 190Z', at: [ 600, 1150 ], name: 'Túi trong', cut: 'Cắt 1 vải lót', grain: [ 30, 40, 170 ] },
			{ d: 'M0 0 H320 V60 H0Z', at: [ 910, 1160 ], name: 'Nẹp miệng túi', cut: 'Cắt 2', grain: [ 30, 8, 52 ] },
			{ d: 'M0 0 H54 V120 L27 150 L0 120Z', at: [ 910, 1300 ], name: 'Đỡ quai', cut: 'Cắt 4', grain: [ 18, 20, 110 ] },
		],
		table: [ [ 'Rộng đáy', 34, 36, 40, 44 ], [ 'Cao', 30, 32, 34, 38 ], [ 'Dài quai', 52, 54, 56, 60 ] ],
	},
];

const wrap = ( width, height, inner ) =>
	`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${ width } ${ height }" width="${ width }" height="${ height }" font-family="'Be Vietnam Pro', sans-serif" font-weight="500"><rect width="100%" height="100%" fill="${ PAPER }"/>${ inner }</svg>\n`;

function basic( item ) {
	const above = item.above ?? 0;
	const tall = item.height + above;
	const scale = Math.min( 1.62, 590 / tall );
	return wrap( 600, 800, `
		<rect x="18" y="18" width="564" height="764" fill="none" stroke="${ INK }" stroke-width="1.4"/>
		<g transform="translate(300 ${ 372 - ( tall * scale ) / 2 + above * scale }) scale(${ scale })">${ item.front() }</g>
		<path d="M18 716 H582" stroke="${ INK }" stroke-width="1.4"/>
		${ text( 36, 744, 20, item.name ) }
		${ text( 36, 766, 12, 'Mặt trước. Bản đầy đủ có mặt sau, rập và số đo.', { color: QUIET } ) }
		${ text( 564, 744, 13, 'LỤA ATELIER', { anchor: 'end' } ) }
		${ text( 564, 766, 12, `Số ${ item.number }`, { anchor: 'end', color: QUIET } ) }` );
}

function full( item ) {
	const above = item.above ?? 0;
	const tall = item.height + above;
	const scale = Math.min( 1.7, 680 / tall );
	const top = 110 + ( 720 - tall * scale ) / 2 + above * scale;
	const { half, label, top: onTop } = item.width;
	const [ from, to, length ] = item.long;
	const right = Math.max( half, 148 ) + 22;
	const flat = ( x, name, inner ) =>
		`<g transform="translate(${ x } ${ top }) scale(${ scale })">${ inner }</g>${ text( x, 912, 19, name, { anchor: 'middle' } ) }`;
	const grid = [];
	for ( let x = 60; x <= 1440; x += 60 ) {
		grid.push( `M${ x } 940 V1620` );
	}
	for ( let y = 940; y <= 1620; y += 60 ) {
		grid.push( `M60 ${ y } H1440` );
	}
	const rows = [ [ 'Số đo (cm)', 'S', 'M', 'L', 'XL' ], ...item.table ];

	return wrap( 1500, 2000, `
		<rect x="36" y="36" width="1428" height="1928" fill="none" stroke="${ INK }" stroke-width="2"/>
		${ flat( 430, 'Mặt trước', item.front() ) }
		${ flat( 1060, 'Mặt sau', item.back() ) }
		<g transform="translate(430 ${ top }) scale(${ scale })">
			${ measure( right, from, right, to, length ) }
			${ onTop ? measure( -half, -14, half, -14, label ) : measure( -half, item.height + 4, half, item.height + 4, label, true ) }
		</g>
		<path d="${ grid.join( ' ' ) }" fill="none" stroke="#E6DDCF" stroke-width="1"/>
		<path d="M36 940 H1464 M36 1660 H1464" stroke="${ INK }" stroke-width="2"/>
		${ item.pieces.map( piece ).join( '' ) }
		${ text( 1440, 1642, 14, 'Ô lưới 5 cm. Đường liền là đường cắt, đã chừa 1 cm. Đường đứt là đường may.', { anchor: 'end', color: QUIET } ) }
		${ rows.map( ( row, r ) => row.map( ( cell, c ) => text( c ? 300 + c * 96 : 72, 1716 + r * 44, r ? 19 : 17, cell, { anchor: c ? 'middle' : 'start', color: r ? INK : QUIET } ) ).join( '' ) + `<path d="M72 ${ 1731 + r * 44 } H730" stroke="${ QUIET }" stroke-width="1"/>` ).join( '' ) }
		<path d="M900 1660 V1964" stroke="${ INK }" stroke-width="2"/>
		${ text( 936, 1716, 17, 'LỤA ATELIER', { color: QUIET } ) }
		${ text( 936, 1772, 40, item.name ) }
		${ text( 936, 1822, 18, `Bản vẽ số ${ item.number }, tỉ lệ 1:5, khổ giấy A1` ) }
		${ text( 936, 1864, 16, 'Bản mẫu cho trang demo. Rập chưa được may thử.', { color: ACCENT } ) }` );
}

const out = process.argv[ 2 ];
if ( ! out ) {
	console.error( 'Thiếu thư mục ra. Ví dụ: node wordpress/credits/samples/draw.mjs /tmp/ban-ve' );
	process.exit( 1 );
}
mkdirSync( out, { recursive: true } );
for ( const item of GARMENTS ) {
	writeFileSync( join( out, `${ item.slug }-basic.svg` ), basic( item ) );
	writeFileSync( join( out, `${ item.slug }-full.svg` ), full( item ) );
}
console.log( `Đã vẽ ${ GARMENTS.length * 2 } file vào ${ out }` );

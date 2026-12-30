/**
 * Test phần tính size, dùng chính bảng size trong catalog.json. Chạy bằng: npm run test:js
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { describe as say, measurableColumns, parseNumber, parseRange, recommendSize } from '../theme/assets/size-finder.js';

const catalog = JSON.parse( readFileSync( new URL( '../data/catalog.json', import.meta.url ), 'utf8' ) );
const chart = ( handle ) => catalog.sizeCharts.find( ( item ) => item.handle === handle );
const size = ( handle, measurements ) => recommendSize( chart( handle ), measurements )?.size;
const fit = ( handle, measurements ) => recommendSize( chart( handle ), measurements )?.fit;

const CHEST = 'Ngực (cm)';
const WAIST = 'Eo (cm)';
const HIP = 'Mông (cm)';
const FOOT = 'Dài bàn chân (cm)';

test( 'đọc được dấu phẩy, dấu chấm và cả hai loại gạch nối', () => {
	assert.deepEqual( parseRange( '22,1–22,5' ), [ 22.1, 22.5 ] );
	assert.deepEqual( parseRange( '80-84' ), [ 80, 84 ] );
	assert.equal( parseRange( '62' ), null );
	assert.equal( parseNumber( ' 23,5 ' ), 23.5 );
	for ( const wrong of [ '', 'abc', '-5', '0', '1,2,3' ] ) assert.equal( parseNumber( wrong ), null, wrong );
} );

test( 'chỉ hỏi những số đo của người, không hỏi số đo của món đồ', () => {
	const ask = ( handle ) => measurableColumns( chart( handle ) ).map( ( { label } ) => label );
	assert.deepEqual( ask( 'ao' ), [ CHEST ] );
	assert.deepEqual( ask( 'vay' ), [ CHEST, WAIST, HIP ] );
	assert.deepEqual( ask( 'giay' ), [ FOOT ] );
} );

test( 'mọi bảng size đều hỏi được ít nhất một số đo, và các dòng xếp từ nhỏ tới lớn', () => {
	for ( const item of catalog.sizeCharts ) {
		const columns = measurableColumns( item );
		assert.ok( columns.length, item.handle );
		for ( const { index } of columns ) {
			const ranges = item.rows.map( ( row ) => parseRange( row[ index ] ) );
			ranges.forEach( ( [ min, max ], row ) => {
				assert.ok( min <= max, item.handle );
				if ( row ) assert.ok( min > ranges[ row - 1 ][ 1 ], item.handle );
			} );
		}
	}
} );

test( 'đúng mép của một size', () => {
	assert.equal( size( 'ao', { [ CHEST ]: 80 } ), 'S' );
	assert.equal( size( 'ao', { [ CHEST ]: 84 } ), 'S' );
	assert.equal( size( 'ao', { [ CHEST ]: 85 } ), 'M' );
	assert.equal( size( 'giay', { [ FOOT ]: 23.8 } ), '37' );
} );

test( 'nằm giữa hai size thì chọn size lớn hơn', () => {
	assert.equal( size( 'ao', { [ CHEST ]: 84.5 } ), 'M' );
	assert.equal( size( 'giay', { [ FOOT ]: 23.85 } ), '38' );
} );

test( 'các số đo lệch size thì lấy size lớn nhất', () => {
	const answer = recommendSize( chart( 'vay' ), { [ CHEST ]: 82, [ WAIST ]: 68, [ HIP ]: 97 } );
	assert.equal( answer.size, 'L' );
	assert.equal( answer.fit, 'mixed' );
	assert.deepEqual( answer.details.map( ( item ) => item.size ), [ 'S', 'M', 'L' ] );
} );

test( 'thiếu số đo vẫn gợi ý được, không có số nào thì thôi', () => {
	assert.equal( size( 'vay', { [ HIP ]: 92, [ WAIST ]: null } ), 'M' );
	assert.equal( recommendSize( chart( 'vay' ), {} ), null );
} );

test( 'ngoài bảng size thì nói thật', () => {
	assert.equal( fit( 'ao', { [ CHEST ]: 74 } ), 'small' );
	assert.equal( size( 'ao', { [ CHEST ]: 74 } ), 'S' );
	assert.equal( fit( 'ao', { [ CHEST ]: 110 } ), 'large' );
	assert.equal( size( 'ao', { [ CHEST ]: 110 } ), 'XL' );
	assert.equal( fit( 'quan', { [ WAIST ]: 60, [ HIP ]: 92 } ), 'mixed', 'chỉ eo nhỏ thì vẫn theo mông' );
} );

test( 'câu trả lời đọc được thành lời', () => {
	const text = { result: 'Size %size% hợp.', mixed: '%details%. Chọn %size%.', detail: '%label% vừa size %size%', small: 'nhỏ %size%', large: '%label% lớn hơn %size%' };
	const answer = ( measurements ) => say( recommendSize( chart( 'vay' ), measurements ), text );
	assert.equal( answer( { [ HIP ]: 92 } ), 'Size M hợp.' );
	assert.equal( answer( { [ WAIST ]: 68, [ HIP ]: 97 } ), 'Eo vừa size M, mông vừa size L. Chọn L.' );
	assert.equal( answer( { [ WAIST ]: 68, [ HIP ]: 120 } ), 'Mông lớn hơn XL' );
} );

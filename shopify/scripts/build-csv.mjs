/**
 * Sinh products.csv từ catalog.json. Tên cột theo file mẫu của Shopify (tra tháng 12/2026):
 * https://help.shopify.com/en/manual/products/import-export/using-csv
 *
 * Một sản phẩm chiếm nhiều dòng: dòng đầu có đủ thông tin, các dòng sau chỉ có
 * handle, biến thể và ảnh.
 */
import { writeFileSync } from 'node:fs';
import { loadCatalog, loadEnv, paths } from './catalog.mjs';

loadEnv();

// Shopify tải ảnh từ link công khai, nên repo phải công khai trước khi nhập CSV.
const IMAGE_BASE =
	process.env.LUA_IMAGE_BASE || 'https://raw.githubusercontent.com/luongcongduy97/lua-atelier/main/shopify/data/images/';

const METAFIELDS = {
	ingredients: 'Thành phần (product.metafields.custom.ingredients)',
	skin_types: 'Loại da (product.metafields.custom.skin_types)',
	routine_step: 'Bước chăm da (product.metafields.custom.routine_step)',
	material: 'Chất liệu (product.metafields.custom.material)',
	care: 'Bảo quản (product.metafields.custom.care)',
	size_chart: 'Bảng size (product.metafields.custom.size_chart)',
};

const escapeHtml = ( text ) => text.replaceAll( '&', '&amp;' ).replaceAll( '<', '&lt;' ).replaceAll( '>', '&gt;' );
const cell = ( value ) => ( /[",\n]/.test( value ) ? `"${ value.replaceAll( '"', '""' ) }"` : value );

function productColumns( product, vendor ) {
	const metafields = Object.entries( METAFIELDS ).map( ( [ key, header ] ) => {
		const value = product[ key ] ?? '';
		return [ header, Array.isArray( value ) ? value.join( '; ' ) : value ];
	} );

	return {
		Title: product.title,
		Description: product.description.map( ( text ) => `<p>${ escapeHtml( text ) }</p>` ).join( '' ),
		Vendor: vendor,
		Type: product.type,
		'Published on online store': 'TRUE',
		Status: 'Active',
		'Gift card': 'FALSE',
		'SEO description': product.description[ 0 ],
		...Object.fromEntries( metafields ),
	};
}

function variantColumns( product, variant ) {
	const options = product.options.length ? product.options : [ { name: 'Title' } ];
	const values = product.options.length ? variant.values : [ 'Default Title' ];
	const columns = {};

	options.forEach( ( option, index ) => {
		columns[ `Option${ index + 1 } name` ] = option.name;
		columns[ `Option${ index + 1 } value` ] = values[ index ];
	} );

	return {
		...columns,
		SKU: variant.sku,
		Price: String( variant.price ),
		'Charge tax': 'TRUE',
		'Inventory tracker': 'shopify',
		'Inventory quantity': String( variant.quantity ),
		'Continue selling when out of stock': 'DENY',
		'Weight value (grams)': String( product.weight ),
		'Weight unit for display': 'g',
		'Requires shipping': 'TRUE',
		'Fulfillment service': 'manual',
		'Variant image URL': product.imageOption ? IMAGE_BASE + variant.image : '',
	};
}

const HEADERS = [
	'Title', 'URL handle', 'Description', 'Vendor', 'Type', 'Published on online store', 'Status', 'SKU',
	'Option1 name', 'Option1 value', 'Option2 name', 'Option2 value',
	'Price', 'Charge tax', 'Inventory tracker', 'Inventory quantity', 'Continue selling when out of stock',
	'Weight value (grams)', 'Weight unit for display', 'Requires shipping', 'Fulfillment service',
	'Product image URL', 'Image position', 'Image alt text', 'Variant image URL', 'Gift card', 'SEO description',
	...Object.values( METAFIELDS ),
];

const { products, vendor } = loadCatalog();
const rows = products.flatMap( ( product ) =>
	Array.from( { length: Math.max( product.variants.length, product.images.length ) }, ( _, index ) => {
		const variant = product.variants[ index ];
		const image = product.images[ index ];
		const row = { 'URL handle': product.handle };

		if ( index === 0 ) Object.assign( row, productColumns( product, vendor ) );
		if ( variant ) Object.assign( row, variantColumns( product, variant ) );
		if ( image ) {
			row[ 'Product image URL' ] = IMAGE_BASE + image.file;
			row[ 'Image position' ] = String( index + 1 );
			row[ 'Image alt text' ] = image.alt;
		}

		const unknown = Object.keys( row ).filter( ( key ) => ! HEADERS.includes( key ) );
		if ( unknown.length ) throw new Error( `Thiếu cột: ${ unknown.join( ', ' ) }` );

		return HEADERS.map( ( header ) => cell( row[ header ] ?? '' ) ).join( ',' );
	} )
);

writeFileSync( paths.csv, [ HEADERS.map( cell ).join( ',' ), ...rows ].join( '\n' ) + '\n' );
console.log( `Đã ghi shopify/data/products.csv: ${ products.length } sản phẩm, ${ rows.length } dòng.` );

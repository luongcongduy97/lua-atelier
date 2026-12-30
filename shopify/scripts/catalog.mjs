/**
 * Đọc catalog.json và kiểm tra trước khi dùng.
 *
 * catalog.json là nguồn duy nhất của 24 sản phẩm. products.csv (cho Shopify) và dữ liệu giả
 * (wordpress/plugin/data/products.json) đều sinh từ file này nên không thể lệch nhau.
 * Danh sách thành phần lấy thẳng từ nội dung mẫu của WordPress, vì slug bên đó là handle bên này.
 */
import { existsSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const root = new URL( '../../', import.meta.url );

export const paths = {
	catalog: new URL( 'shopify/data/catalog.json', root ),
	csv: new URL( 'shopify/data/products.csv', root ),
	images: new URL( 'shopify/data/images/', root ),
	ingredients: new URL( 'wordpress/plugin/seed/ingredients.json', root ),
	mock: new URL( 'wordpress/plugin/data/products.json', root ),
	mockImages: new URL( 'wordpress/plugin/data/images/', root ),
	env: new URL( '.env', root ),
};

/** "Cánh sen" -> "canh-sen", giống cách đặt handle. */
export function slugify( text ) {
	return text
		.toLowerCase()
		.replaceAll( 'đ', 'd' )
		.normalize( 'NFD' )
		.replace( /[\u0300-\u036f]/g, '' )
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-|-$/g, '' );
}

/** Mọi tổ hợp lựa chọn: size × màu. Sản phẩm không có lựa chọn trả về một tổ hợp rỗng. */
function combinations( options ) {
	return options.reduce(
		( rows, option ) => rows.flatMap( ( row ) => option.values.map( ( value ) => [ ...row, value ] ) ),
		[ [] ]
	);
}

/** Thêm biến thể và danh sách ảnh vào một sản phẩm. */
function expand( product ) {
	const imageIndex = product.options.findIndex( ( option ) => option.name === product.imageOption );
	const imageFile = ( value ) => `${ product.handle }${ value ? `-${ slugify( value ) }` : '' }.jpg`;

	const variants = combinations( product.options ).map( ( values ) => {
		const title = values.join( ' / ' );
		const special = values.find( ( value ) => product.optionPrices?.[ value ] );
		const soldOut = ( product.soldOut ?? [] ).includes( title );

		return {
			values,
			title,
			sku: [ product.handle, ...values.map( slugify ) ].join( '-' ).toUpperCase(),
			price: special ? product.optionPrices[ special ] : product.price,
			quantity: soldOut ? 0 : product.stock,
			image: imageFile( values[ imageIndex ] ),
		};
	} );

	const images = [ ...new Set( variants.map( ( variant ) => variant.image ) ) ].map( ( file ) => {
		const color = product.options[ imageIndex ]?.values.find( ( value ) => imageFile( value ) === file );
		return {
			file,
			alt: `Ảnh giữ chỗ: ${ product.title }${ color ? `, ${ product.imageOption.toLowerCase() } ${ color.toLowerCase() }` : '' }`,
		};
	} );

	return { ...product, variants, images };
}

/** Báo hết lỗi trong một lần, thay vì dừng ở lỗi đầu tiên. */
function validate( catalog, ingredients ) {
	const errors = [];
	const known = {
		ingredients: new Set( ingredients.map( ( item ) => item.slug ) ),
		skin_types: new Set( catalog.skinTypes.map( ( item ) => item.handle ) ),
		charts: new Set( catalog.sizeCharts.map( ( item ) => item.handle ) ),
		types: new Set( catalog.collections.map( ( item ) => item.type ).filter( Boolean ) ),
	};
	const seen = new Set();

	for ( const product of catalog.products ) {
		const fail = ( message ) => errors.push( `${ product.handle }: ${ message }` );

		if ( seen.has( product.handle ) ) fail( 'trùng handle' );
		seen.add( product.handle );
		if ( product.handle !== slugify( product.title ) ) fail( `handle nên là ${ slugify( product.title ) }` );
		if ( ! known.types.has( product.type ) ) fail( `loại "${ product.type }" không có bộ sưu tập` );
		for ( const key of [ 'ingredients', 'skin_types' ] ) {
			for ( const handle of product[ key ] ?? [] ) {
				if ( ! known[ key ].has( handle ) ) fail( `${ key } không có "${ handle }"` );
			}
		}
		if ( product.size_chart && ! known.charts.has( product.size_chart ) ) fail( `không có bảng size "${ product.size_chart }"` );
		for ( const title of product.soldOut ?? [] ) {
			if ( ! product.variants.some( ( variant ) => variant.title === title ) ) fail( `không có biến thể "${ title }"` );
		}
		for ( const image of product.images ) {
			if ( ! existsSync( new URL( image.file, paths.images ) ) ) fail( `thiếu ảnh ${ image.file }` );
		}
	}

	if ( errors.length ) {
		throw new Error( `catalog.json có ${ errors.length } lỗi:\n- ${ errors.join( '\n- ' ) }` );
	}
}

export function loadCatalog() {
	const catalog = JSON.parse( readFileSync( paths.catalog, 'utf8' ) );
	const ingredients = JSON.parse( readFileSync( paths.ingredients, 'utf8' ) );

	catalog.products = catalog.products.map( expand );
	catalog.ingredients = ingredients.map( ( item ) => ( {
		handle: item.slug,
		name: item.title,
		inci: item.inci,
		description: item.excerpt,
	} ) );
	validate( catalog, ingredients );

	return catalog;
}

/** Đọc .env nếu có. Biến đã đặt sẵn trong Terminal được ưu tiên hơn. */
export function loadEnv() {
	if ( existsSync( paths.env ) ) {
		process.loadEnvFile( fileURLToPath( paths.env ) );
	}
}

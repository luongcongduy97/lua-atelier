/**
 * Sinh dữ liệu giả cho plugin WordPress từ catalog.json, để tạp chí chạy được khi chưa có token.
 * Cùng nguồn với products.csv nên tên, giá và biến thể không thể lệch với cửa hàng thật.
 */
import { existsSync, writeFileSync } from 'node:fs';
import { loadCatalog, paths } from './catalog.mjs';

const toWebp = ( file ) => file.replace( /\.jpg$/, '.webp' );

const { products } = loadCatalog();
const missing = products
	.flatMap( ( product ) => product.images.map( ( image ) => toWebp( image.file ) ) )
	.filter( ( file ) => ! existsSync( new URL( file, paths.mockImages ) ) );

if ( missing.length ) {
	console.error( `Thiếu ảnh 600×750 trong wordpress/plugin/data/images:\n- ${ missing.join( '\n- ' ) }` );
	process.exit( 1 );
}

const mock = products.map( ( product ) => ( {
	handle: product.handle,
	title: product.title,
	image: { file: toWebp( product.images[ 0 ].file ), alt: product.images[ 0 ].alt },
	ingredients: product.ingredients ?? [],
	skin_types: product.skin_types ?? [],
	routine_step: product.routine_step ?? '',
	options: product.options.map( ( option ) => option.name ),
	variants: product.variants.map( ( variant ) => ( {
		id: `mock:${ variant.sku }`,
		title: variant.title,
		price: variant.price,
		stock: variant.quantity,
		image: toWebp( variant.image ),
	} ) ),
} ) );

writeFileSync( paths.mock, JSON.stringify( mock, null, '\t' ) + '\n' );
console.log( `Đã ghi wordpress/plugin/data/products.json: ${ mock.length } sản phẩm.` );

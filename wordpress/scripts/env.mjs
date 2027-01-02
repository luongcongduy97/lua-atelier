/**
 * Chuẩn bị trước khi bật WordPress. Chạy tự động trong `npm start`.
 *
 * 1. Chép cấu hình Shopify từ .env sang .wp-env.override.json, để wp-env ghi thành hằng số.
 * 2. Giữ ảnh tải lên và gói ngôn ngữ trong .wp-data. Mỗi khi cấu hình đổi, wp-env xóa cả thư mục
 *    WordPress rồi tải lại, nên để hai thứ này ở chỗ mặc định thì điền token xong là mất ảnh.
 * 3. Tạo kho file riêng .wp-private. Nếu để Docker tự tạo thì trên Linux thư mục thuộc về root và
 *    WordPress không ghi được vào.
 *
 * Các file sinh ra đều bị .gitignore bỏ qua. Script chỉ in tên chế độ, không bao giờ in token.
 */
import { execFileSync } from 'node:child_process';
import {
	cpSync,
	existsSync,
	mkdirSync,
	readdirSync,
	readFileSync,
	writeFileSync,
} from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { loadEnv } from '../../shopify/scripts/catalog.mjs';

const root = fileURLToPath( new URL( '../../', import.meta.url ) );

// Chỉ gồm những gì WordPress cần. Mật khẩu xem cửa hàng không chép sang.
const KEYS = {
	LUA_SHOPIFY_MODE: 'auto',
	SHOPIFY_STORE_DOMAIN: '',
	SHOPIFY_API_VERSION: '2026-10',
	SHOPIFY_STOREFRONT_PRIVATE_TOKEN: '',
	SHOPIFY_CLIENT_ID: '',
	SHOPIFY_CLIENT_SECRET: '',
};

/** Thư mục WordPress mà wp-env đã dựng trước đây, nếu có. */
function installedWordPress() {
	const cli = join( root, 'node_modules/@wordpress/env/bin/wp-env' );
	const output = execFileSync(
		process.execPath,
		[ cli, 'status', '--json' ],
		{ cwd: root, encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] }
	);
	const { installPath } = JSON.parse( output.slice( output.indexOf( '{' ) ) );
	if ( ! existsSync( installPath ) ) {
		return null;
	}
	const folder = readdirSync( installPath ).find( ( name ) =>
		existsSync( join( installPath, name, 'wp-content' ) )
	);

	return folder ? join( installPath, folder ) : null;
}

/** Lần đầu có .wp-data thì mang dữ liệu cũ sang, trước khi wp-env kịp xóa. */
function keepLocalFiles() {
	const folders = [ 'uploads', 'languages' ].filter(
		( name ) => ! existsSync( join( root, '.wp-data', name ) )
	);
	if ( ! folders.length ) {
		return;
	}

	const wordpress = installedWordPress();
	for ( const name of folders ) {
		const target = join( root, '.wp-data', name );
		const old = wordpress && join( wordpress, 'wp-content', name );
		mkdirSync( target, { recursive: true } );
		if ( old && existsSync( old ) ) {
			cpSync( old, target, { recursive: true } );
			console.log(
				`Đã chép wp-content/${ name } sang .wp-data/${ name }.`
			);
		}
	}
}

function writeOverride() {
	const file = join( root, '.wp-env.override.json' );
	const current = existsSync( file ) ? readFileSync( file, 'utf8' ) : '{}';
	const override = JSON.parse( current );
	const config = { ...override.config };
	for ( const [ key, fallback ] of Object.entries( KEYS ) ) {
		// Luôn ghi đủ mọi khóa: bỏ trống trong .env phải xóa được giá trị cũ trong WordPress.
		config[ key ] = process.env[ key ]?.trim() || fallback;
	}

	const next = JSON.stringify( { ...override, config }, null, 2 ) + '\n';
	if ( current !== next ) {
		writeFileSync( file, next, { mode: 0o600 } );
	}

	return config;
}

loadEnv();
mkdirSync( join( root, '.wp-private' ), { recursive: true } );
try {
	keepLocalFiles();
} catch {
	// Không chạy tiếp: wp-env có thể xóa ảnh cũ trước khi ta kịp chép.
	console.error(
		'Không hỏi được wp-env đang lưu WordPress ở đâu. Kiểm tra mạng và Docker rồi chạy lại npm start.'
	);
	process.exit( 1 );
}

const {
	LUA_SHOPIFY_MODE: mode,
	SHOPIFY_STORE_DOMAIN: domain,
	SHOPIFY_STOREFRONT_PRIVATE_TOKEN: token,
} = writeOverride();
const live = mode === 'live' || ( mode !== 'mock' && domain && token );
console.log(
	live
		? `Shopify: dữ liệu thật từ ${ domain || '(chưa điền SHOPIFY_STORE_DOMAIN)' }`
		: 'Shopify: dữ liệu giả.'
);
if ( live && ! token ) {
	console.warn(
		'Chưa có SHOPIFY_STOREFRONT_PRIVATE_TOKEN trong .env, nên trang sẽ không lấy được sản phẩm.'
	);
}

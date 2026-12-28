/**
 * Chạy Shopify CLI với đúng phiên bản và đúng cửa hàng ghi trong .env.
 *
 * Dùng: npm run shopify -- <lệnh>, ví dụ npm run shopify -- theme list
 */
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { loadEnv } from './catalog.mjs';

loadEnv();

export const storeDomain = process.env.SHOPIFY_STORE_DOMAIN ?? '';

/** Khóa phiên bản để lệnh chạy giống nhau trên mọi máy. LUA_SHOPIFY_CLI chỉ dùng khi viết test. */
export const cliCommand = ( process.env.LUA_SHOPIFY_CLI || 'npx --yes @shopify/cli@5.2.9' ).split( ' ' );

if ( process.argv[ 1 ] === fileURLToPath( import.meta.url ) ) {
	if ( ! storeDomain ) {
		console.error( 'Thiếu SHOPIFY_STORE_DOMAIN. Chép .env.example thành .env rồi điền tên miền, ví dụ lua-atelier-dev.myshopify.com' );
		process.exit( 1 );
	}

	const result = spawnSync( cliCommand[ 0 ], [ ...cliCommand.slice( 1 ), ...process.argv.slice( 2 ) ], {
		stdio: 'inherit',
		// Shopify CLI đọc cờ --store từ biến môi trường này.
		env: { ...process.env, SHOPIFY_FLAG_STORE: storeDomain },
	} );
	process.exit( result.status ?? 1 );
}

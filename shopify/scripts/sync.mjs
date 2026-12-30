/**
 * Bật đồng bộ giữa Shopify và tạp chí: npm run sync
 *
 * 1. Mở cổng gác (webhook-gate.mjs) trước WordPress.
 * 2. Chạy cloudflared trong Docker để có một địa chỉ HTTPS công khai trỏ vào cổng gác.
 * 3. Ghi địa chỉ đó vào cấu hình app rồi đưa app lên Shopify: quyền, webhook, metafield, khối hiển thị.
 * 4. Đứng chờ và in ra từng tin nhận được. Bấm Ctrl+C để dừng.
 *
 * Địa chỉ công khai đổi mỗi lần chạy, nên lần nào cũng phải đưa app lên lại. Trang có tên miền riêng
 * thì điền LUA_PUBLIC_URL, script sẽ bỏ qua bước 1, 2 và 4.
 */
import { spawn, spawnSync } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { cliCommand, storeDomain } from './cli.mjs';
import { createGate, WEBHOOK_PATH } from './webhook-gate.mjs';

const CLOUDFLARED = 'cloudflare/cloudflared:2026.12.2';
const TUNNEL_TIMEOUT = 60_000;

/** Docker Desktop (Mac, Windows) tự biết host.docker.internal và với tới được 127.0.0.1. Docker trên Linux thì không. */
const isLinux = process.platform === 'linux';

const appDirectory = fileURLToPath( new URL( '../app/', import.meta.url ) );
const clientId = process.env.SHOPIFY_CLIENT_ID?.trim() ?? '';
const magazine = ( process.env.LUA_MAGAZINE_URL || 'http://localhost:8888' ).replace( /\/+$/, '' );
const publicUrl = ( process.env.LUA_PUBLIC_URL ?? '' ).trim().replace( /\/+$/, '' );

const stop = ( message ) => {
	console.error( message );
	process.exit( 1 );
};

async function checkBeforeStart() {
	if ( ! /^[0-9a-f]{32}$/.test( clientId ) ) stop( 'SHOPIFY_CLIENT_ID trong .env chưa có hoặc chưa đúng. Chép Client ID ở trang Settings của app trong Dev Dashboard.' );
	if ( ! process.env.SHOPIFY_CLIENT_SECRET?.trim() ) stop( 'Thiếu SHOPIFY_CLIENT_SECRET trong .env. Chép Client secret ở trang Settings của app.' );
	if ( ! storeDomain ) stop( 'Thiếu SHOPIFY_STORE_DOMAIN trong .env.' );

	// Gửi thử một tin không có chữ ký. Đúng ra phải bị từ chối bằng mã 401.
	const answer = await fetch( ( publicUrl || magazine ) + WEBHOOK_PATH, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' } ).catch( () => null );
	if ( ! answer ) stop( `Không gọi được ${ publicUrl || magazine }. Chạy npm start trước.` );
	if ( answer.status === 500 ) stop( 'WordPress chưa biết Client secret. Chạy lại npm start để nó đọc .env.' );
	if ( answer.status !== 401 ) stop( `WordPress trả mã ${ answer.status } thay vì 401 cho tin không có chữ ký. Kiểm tra plugin đã bật và là bản mới nhất.` );
}

/** Chờ cloudflared in ra địa chỉ công khai. */
function openTunnel( port ) {
	const name = `lua-tunnel-${ randomUUID().slice( 0, 8 ) }`;
	const command = ( process.env.LUA_TUNNEL_COMMAND || `docker run --rm --name ${ name }${ isLinux ? ' --add-host=host.docker.internal:host-gateway' : '' } ${ CLOUDFLARED }` ).split( ' ' );
	const child = spawn( command[ 0 ], [ ...command.slice( 1 ), 'tunnel', '--no-autoupdate', '--url', `http://host.docker.internal:${ port }` ], { stdio: [ 'ignore', 'pipe', 'pipe' ] } );
	const close = () => {
		child.kill();
		if ( ! process.env.LUA_TUNNEL_COMMAND ) spawnSync( 'docker', [ 'rm', '-f', name ], { stdio: 'ignore' } );
	};

	return new Promise( ( resolve, reject ) => {
		let log = '';
		const timer = setTimeout( () => reject( new Error( `Chờ quá lâu mà chưa có địa chỉ công khai.\n${ log.slice( -600 ) }` ) ), TUNNEL_TIMEOUT );
		const read = ( chunk ) => {
			log += chunk;
			const [ url ] = /https:\/\/[a-z0-9-]+\.trycloudflare\.com/.exec( log ) ?? [];
			if ( url ) {
				clearTimeout( timer );
				resolve( { url, close, child } );
			}
		};
		child.stdout.on( 'data', read );
		child.stderr.on( 'data', read );
		child.on( 'error', () => reject( new Error( 'Không chạy được Docker. Mở Docker Desktop rồi thử lại.' ) ) );
		child.on( 'exit', () => reject( new Error( `Không mở được địa chỉ công khai.\n${ log.slice( -600 ) }` ) ) );
	} ).catch( ( error ) => {
		close();
		throw error;
	} );
}

/** Điền Client ID và địa chỉ nhận tin vào cấu hình, rồi đưa app lên. */
function deploy( webhookUrl ) {
	const template = readFileSync( `${ appDirectory }app.template.toml`, 'utf8' );
	writeFileSync( `${ appDirectory }shopify.app.toml`, template.replace( '{{CLIENT_ID}}', clientId ).replace( '{{WEBHOOK_URL}}', webhookUrl ) );

	const result = spawnSync( cliCommand[ 0 ], [ ...cliCommand.slice( 1 ), 'app', 'deploy', '--allow-updates', '--path', appDirectory ], { stdio: 'inherit' } );
	return result.status === 0;
}

function printNextSteps() {
	const store = storeDomain.replace( '.myshopify.com', '' );
	console.log( `
Lần đầu thì làm thêm ba việc:
1. Cài app: mở https://dev.shopify.com/dashboard, chọn app, bấm Install app, chọn ${ storeDomain }.
2. Thêm khối vào trang sản phẩm: mở link này rồi bấm Save (Lưu).
   https://admin.shopify.com/store/${ store }/themes/current/editor?template=product&addAppBlockId=${ clientId }/related-articles&target=mainSection
3. Mở một cửa sổ Terminal khác, gửi danh sách bài viết sang Shopify: npm run shop:sync
` );
}

const RESULTS = { ok: 'đã làm mới', duplicate: 'tin trùng, bỏ qua', ignored: 'tin của cửa hàng khác, bỏ qua' };
function reportDelivery( { topic, status, body } ) {
	const time = new Date().toLocaleTimeString( 'vi-VN' );
	let result = `WordPress trả mã ${ status }`;
	if ( status === 200 ) result = RESULTS[ JSON.parse( body ).status ] ?? result;
	if ( status === 401 ) result = 'chữ ký sai, đã từ chối';
	console.log( `${ time }  ${ topic || '(không rõ chủ đề)' }  ${ result }` );
}

await checkBeforeStart();

if ( publicUrl ) {
	if ( ! publicUrl.startsWith( 'https://' ) ) stop( 'LUA_PUBLIC_URL phải bắt đầu bằng https://' );
	if ( ! deploy( publicUrl + WEBHOOK_PATH ) ) process.exit( 1 );
	printNextSteps();
} else {
	const gate = createGate( magazine, reportDelivery );
	await new Promise( ( resolve ) => gate.listen( 0, isLinux ? '0.0.0.0' : '127.0.0.1', resolve ) );

	console.log( 'Đang xin địa chỉ công khai…' );
	const tunnel = await openTunnel( gate.address().port ).catch( ( { message } ) => stop( message ) );
	const quit = ( code ) => {
		tunnel.close();
		process.exit( code );
	};
	process.on( 'SIGINT', () => quit( 0 ) );
	process.on( 'SIGTERM', () => quit( 0 ) );

	console.log( `Shopify sẽ gửi tin tới ${ tunnel.url }. Chỉ địa chỉ nhận tin được mở, trang quản trị WordPress thì không.\n` );
	if ( ! deploy( tunnel.url + WEBHOOK_PATH ) ) quit( 1 );
	printNextSteps();
	console.log( 'Đang chờ tin từ Shopify. Để cửa sổ này mở, bấm Ctrl+C để dừng.' );
	tunnel.child.on( 'exit', () => {
		console.error( 'Địa chỉ công khai vừa đóng. Chạy lại npm run sync.' );
		process.exit( 1 );
	} );
}

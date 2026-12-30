/**
 * Test cổng gác: chỉ tin báo đi qua được, và nội dung không bị đổi một byte nào.
 */
import assert from 'node:assert/strict';
import { createHmac } from 'node:crypto';
import http from 'node:http';
import { after, before, test } from 'node:test';
import { createGate, WEBHOOK_PATH } from '../scripts/webhook-gate.mjs';

const received = [];
const events = [];
let wordpress;
let gate;
let url;

const listen = ( server ) => new Promise( ( resolve ) => server.listen( 0, '127.0.0.1', () => resolve( `http://127.0.0.1:${ server.address().port }` ) ) );

before( async () => {
	wordpress = http.createServer( async ( request, response ) => {
		const chunks = [];
		for await ( const chunk of request ) chunks.push( chunk );
		received.push( { url: request.url, headers: request.headers, body: Buffer.concat( chunks ) } );
		response.writeHead( request.headers[ 'x-shopify-hmac-sha256' ] ? 200 : 401 ).end( '{"status":"ok"}' );
	} );
	gate = createGate( await listen( wordpress ), ( event ) => events.push( event ) );
	url = await listen( gate );
} );

after( () => {
	gate.close();
	wordpress.close();
} );

test( 'tin báo đi qua nguyên từng byte, chữ ký vẫn đúng', async () => {
	const body = Buffer.from( '{"handle":"ao-lua-co-do",  "title":"Áo lụa cổ đổ \\u1ed5"}\n' );
	const signature = createHmac( 'sha256', 'bi-mat' ).update( body ).digest( 'base64' );
	const answer = await fetch( url + WEBHOOK_PATH, {
		method: 'POST',
		headers: { 'X-Shopify-Hmac-Sha256': signature, 'X-Shopify-Topic': 'products/update', 'X-Shopify-Webhook-Id': 'tin-1', Cookie: 'wordpress_logged_in=x' },
		body,
	} );

	assert.equal( answer.status, 200 );
	const { headers, body: forwarded } = received.at( -1 );
	assert.deepEqual( forwarded, body );
	assert.equal( createHmac( 'sha256', 'bi-mat' ).update( forwarded ).digest( 'base64' ), headers[ 'x-shopify-hmac-sha256' ] );
	assert.equal( headers[ 'x-shopify-webhook-id' ], 'tin-1' );
	assert.equal( headers.cookie, undefined, 'chỉ chuyển header cần thiết' );
	assert.deepEqual( events.at( -1 ), { topic: 'products/update', status: 200, body: '{"status":"ok"}' } );
} );

test( 'mọi thứ khác đều bị chặn, WordPress không hề thấy', async () => {
	const before = received.length;
	const attempts = [
		[ 'GET', '/' ],
		[ 'GET', '/wp-admin/' ],
		[ 'POST', '/wp-login.php' ],
		[ 'GET', WEBHOOK_PATH ],
		[ 'POST', `${ WEBHOOK_PATH }?x=1` ],
		[ 'POST', `${ WEBHOOK_PATH }/../../../wp-login.php` ],
		[ 'POST', '/wp-json/lua/v1/cart/lines' ],
		[ 'POST', `/x/..${ WEBHOOK_PATH }x` ],
	];
	for ( const [ method, path ] of attempts ) {
		assert.equal( ( await fetch( url + path, { method } ) ).status, 404, `${ method } ${ path }` );
	}
	assert.equal( received.length, before );
} );

test( 'WordPress từ chối thì Shopify cũng nhận đúng mã đó', async () => {
	assert.equal( ( await fetch( url + WEBHOOK_PATH, { method: 'POST', body: '{}' } ) ).status, 401 );
} );

test( 'nội dung quá lớn bị chặn', async () => {
	const before = received.length;
	const answer = await fetch( url + WEBHOOK_PATH, { method: 'POST', body: 'x'.repeat( 300 * 1024 ) } ).catch( () => ( { status: 413 } ) );
	assert.equal( answer.status, 413 );
	assert.equal( received.length, before );
} );

test( 'WordPress tắt thì trả 502 để Shopify gửi lại', async () => {
	const lonely = createGate( 'http://127.0.0.1:1' );
	const address = await listen( lonely );
	assert.equal( ( await fetch( address + WEBHOOK_PATH, { method: 'POST', body: '{}' } ) ).status, 502 );
	lonely.close();
} );

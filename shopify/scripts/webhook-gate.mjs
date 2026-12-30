/**
 * Cổng gác giữa internet và WordPress trên máy bạn.
 *
 * WordPress chạy bằng wp-env dùng tài khoản admin/password, nên không được mở cả trang ra ngoài.
 * Cổng này chỉ cho đúng một loại yêu cầu đi qua: POST tới địa chỉ nhận tin của plugin. Mọi thứ khác
 * nhận 404. Chữ ký do plugin kiểm tra; cổng chuyển nội dung nguyên từng byte để chữ ký còn đúng.
 */
import http from 'node:http';

export const WEBHOOK_PATH = '/wp-json/lua/v1/shopify';

/** Tin báo chỉ vài trăm byte. Lớn hơn nhiều thì không phải của Shopify. */
const MAX_BYTES = 256 * 1024;

/** Chỉ chuyển những header plugin cần. */
const HEADERS = [ 'content-type', 'x-shopify-hmac-sha256', 'x-shopify-shop-domain', 'x-shopify-topic', 'x-shopify-webhook-id' ];

/**
 * @param {string}                                                       target Địa chỉ WordPress, ví dụ http://localhost:8888.
 * @param {(event: {topic: string, status: number, body: string}) => void} report Gọi sau mỗi tin.
 */
export function createGate( target, report = () => {} ) {
	return http.createServer( async ( request, response ) => {
		const reply = ( status ) => response.writeHead( status, { 'Content-Type': 'text/plain' } ).end();

		if ( request.method !== 'POST' || request.url !== WEBHOOK_PATH ) return reply( 404 );

		const chunks = [];
		let size = 0;
		try {
			for await ( const chunk of request ) {
				size += chunk.length;
				if ( size > MAX_BYTES ) return reply( 413 );
				chunks.push( chunk );
			}

			const body = Buffer.concat( chunks );
			const headers = Object.fromEntries( HEADERS.filter( ( name ) => request.headers[ name ] ).map( ( name ) => [ name, request.headers[ name ] ] ) );
			const answer = await fetch( target + WEBHOOK_PATH, { method: 'POST', headers, body, redirect: 'manual', signal: AbortSignal.timeout( 5000 ) } );

			reply( answer.status );
			report( { topic: request.headers[ 'x-shopify-topic' ] ?? '', status: answer.status, body: await answer.text() } );
		} catch {
			// WordPress tắt hoặc trả lời chậm. Trả lỗi để Shopify gửi lại sau.
			if ( ! response.headersSent ) reply( 502 );
			report( { topic: request.headers[ 'x-shopify-topic' ] ?? '', status: 502, body: '' } );
		}
	} );
}

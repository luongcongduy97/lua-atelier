/**
 * Giỏ hàng phía trình duyệt, viết bằng Interactivity API của WordPress.
 *
 * File này chạy thẳng, không qua bước build. Trình duyệt không giữ mã giỏ: nó nằm trong cookie
 * HttpOnly, còn ở đây chỉ có những gì cần để hiện.
 */
import {
	getContext,
	getElement,
	store,
	withSyncEvent,
} from '@wordpress/interactivity';

const COUNT_COOKIE = 'lua_cart_count';
const LEFT_FOR_CHECKOUT = 'lua-left-for-checkout';

const drawer = () => document.getElementById( 'lua-cart' );
const fill = ( text, title ) => text.replace( '%s', title );

/**
 * Gọi REST của giỏ hàng. Lỗi được ném ra kèm câu in được cho khách.
 *
 * @param {string}  method  GET, POST hoặc PATCH.
 * @param {string}  path    Phần sau /cart.
 * @param {Object}  body    Dữ liệu gửi đi.
 * @param {boolean} isRetry Đang thử lại sau khi xin nonce mới.
 */
async function request( method, path = '', body = undefined, isRetry = false ) {
	let response;
	let data;

	try {
		response = await fetch( `${ state.api }/cart${ path }`, {
			method,
			cache: 'no-store',
			credentials: 'same-origin',
			headers: {
				...( body && { 'Content-Type': 'application/json' } ),
				...( method !== 'GET' && { 'X-WP-Nonce': state.nonce } ),
			},
			body: body && JSON.stringify( body ),
		} );
		data = await response.json();
	} catch {
		throw new Error( state.text.offline );
	}

	if ( response.ok ) {
		return data;
	}
	if ( data.code === 'rest_cookie_invalid_nonce' ) {
		if ( isRetry ) {
			throw new Error( state.text.expired );
		}
		// Trang nằm trong cache lâu hơn hạn của nonce. Xin nonce mới rồi thử lại đúng một lần.
		state.nonce = ( await request( 'GET' ) ).nonce;
		return request( method, path, body, true );
	}
	throw new Error( data.message || state.text.offline );
}

function show( cart, message = '' ) {
	state.lines = cart.lines;
	state.count = cart.count;
	state.subtotal = cart.subtotal;
	state.shopUrl = cart.shop_url;
	state.isLoaded = true;
	// Câu của cửa hàng (ví dụ "chỉ còn 2 món") quan trọng hơn câu xác nhận.
	state.message = cart.notices.join( ' ' ) || message;
}

/** Các thao tác xếp hàng chờ nhau, để hai lần đổi số lượng liền nhau không ghi đè kết quả. */
let queue = Promise.resolve();
function enqueue( job ) {
	const run = async () => {
		state.isBusy = true;
		try {
			await job();
			return true;
		} catch ( error ) {
			state.message = error.message;
			return false;
		} finally {
			state.isBusy = false;
		}
	};
	queue = queue.then( run );
	return queue;
}

function openDrawer() {
	const dialog = drawer();
	if ( dialog && ! dialog.open ) {
		dialog.showModal();
	}
}

const titleOf = ( card ) =>
	card.querySelector( '.lua-product-title' ).textContent.trim();

/**
 * Mã biến thể của một thẻ. Đọc thẳng ô chọn, vì trình duyệt có thể tự khôi phục lựa chọn cũ khi
 * khách quay lại trang.
 *
 * @param {Element} card Thẻ sản phẩm.
 */
const variantOf = ( card ) =>
	card.querySelector( 'select' )?.value ?? card.dataset.variantId;

/**
 * Khách đã chọn size cho mọi món chưa. Chưa thì báo tên món và đưa con trỏ tới ô đầu tiên còn trống.
 *
 * @param {Element[]} cards   Các thẻ sản phẩm.
 * @param {Object}    context Ngữ cảnh của bộ, nơi hiện câu báo.
 */
function hasChosen( cards, context ) {
	const missing = cards.filter( ( card ) => ! variantOf( card ) );

	for ( const card of cards ) {
		card.querySelector( 'select' )?.removeAttribute( 'aria-invalid' );
	}
	for ( const card of missing ) {
		card.querySelector( 'select' ).setAttribute( 'aria-invalid', 'true' );
	}
	context.error = missing.length
		? fill( state.text.choose, missing.map( titleOf ).join( ', ' ) )
		: '';
	missing[ 0 ]?.querySelector( 'select' ).focus();

	return ! missing.length;
}

/**
 * Thêm một hoặc nhiều món trong một lần gọi, rồi mở ngăn kéo.
 *
 * @param {Element[]} cards Các thẻ sản phẩm.
 */
async function addCards( cards ) {
	const lines = cards.map( ( card ) => ( {
		variant_id: variantOf( card ),
		quantity: 1,
	} ) );
	const name =
		cards.length > 1
			? fill( state.text.items, cards.length )
			: titleOf( cards[ 0 ] );

	state.message = '';
	openDrawer();
	await enqueue( async () => {
		show(
			await request( 'POST', '/lines', { lines } ),
			fill( state.text.added, name )
		);
	} );
	if ( ! state.isLoaded ) {
		// Thêm không được mà giỏ cũng chưa tải: vẫn hiện những món đã có từ trước.
		const { message } = state;
		await callbacks.load();
		state.message = message;
	}
}

const { state, callbacks } = store( 'lua-atelier/cart', {
	state: {
		get hasLines() {
			return state.lines.length > 0;
		},
		get isEmpty() {
			return state.isLoaded && ! state.lines.length;
		},
		get lineUrl() {
			return getContext().line.url || null;
		},
		get quantityLabel() {
			return fill( state.text.quantity, getContext().line.title );
		},
		get removeLabel() {
			return fill( state.text.remove, getContext().line.title );
		},
	},

	actions: {
		*add() {
			const card = getElement().ref.closest( '.lua-product' );
			if ( state.isBusy || ! hasChosen( [ card ], getContext() ) ) {
				return;
			}
			yield addCards( [ card ] );
		},

		/**
		 * Vừa chọn size xong thì bỏ câu nhắc.
		 *
		 * @param {Event} event Sự kiện change của ô chọn.
		 */
		clearError( { target } ) {
			getContext().error = '';
			target.removeAttribute( 'aria-invalid' );
		},

		*addAll() {
			const cards = [
				...getElement()
					.ref.closest( '.lua-bundle' )
					.querySelectorAll( '.lua-product' ),
			].filter( ( card ) => card.querySelector( 'button' ) );
			if ( state.isBusy || ! hasChosen( cards, getContext() ) ) {
				return;
			}
			yield addCards( cards );
		},

		*changeQuantity() {
			const { ref } = getElement();
			const { line } = getContext();
			const quantity = Math.trunc( Number( ref.value ) );

			if ( quantity < 1 || ! ref.checkValidity() ) {
				ref.value = line.quantity;
				return;
			}
			const isDone = yield enqueue( async () => {
				show(
					await request( 'PATCH', '/lines', {
						line_id: line.id,
						quantity,
					} ),
					state.text.updated
				);
			} );
			// Shopify có thể trả về đúng số cũ vì thiếu hàng. Khi đó ô nhập không tự vẽ lại.
			const current = state.lines.find( ( { id } ) => id === line.id );
			ref.value = ( isDone && current ? current : line ).quantity;
		},

		*remove() {
			const { line } = getContext();
			const cart = getElement().ref.closest( '.lua-cart' );
			const isDone = yield enqueue( async () => {
				show(
					await request( 'PATCH', '/lines', {
						line_id: line.id,
						quantity: 0,
					} ),
					fill( state.text.removed, line.title )
				);
			} );
			if ( isDone ) {
				// Nút vừa bấm đã biến mất. Đưa con trỏ về đầu giỏ để người dùng bàn phím không bị lạc.
				const heading =
					cart.querySelector( 'h2' ) ??
					document.querySelector( 'h1' );
				heading.tabIndex = -1;
				heading.focus();
			}
		},

		*checkout() {
			if ( state.isBusy ) {
				return;
			}
			state.message = state.text.leaving;
			yield enqueue( async () => {
				const { url } = await request( 'POST', '/checkout' );
				window.sessionStorage.setItem( LEFT_FOR_CHECKOUT, '1' );
				window.location.assign( url );
			} );
		},

		open: withSyncEvent( ( event ) => {
			// Mở tab mới, hoặc đang ở trang giỏ hàng: để link chạy bình thường.
			if (
				! drawer() ||
				event.ctrlKey ||
				event.metaKey ||
				event.shiftKey
			) {
				return;
			}
			event.preventDefault();
			state.message = '';
			openDrawer();
			callbacks.load();
		} ),

		close() {
			drawer().close();
		},

		closeFromBackdrop( { target } ) {
			if ( target === drawer() ) {
				drawer().close();
			}
		},
	},

	callbacks: {
		/** Chạy khi mở trang. Đọc số món từ cookie nên không tốn lượt gọi nào. */
		start() {
			const cookie = document.cookie
				.split( '; ' )
				.find( ( item ) => item.startsWith( `${ COUNT_COOKIE }=` ) );
			state.count = Number( cookie?.split( '=' )[ 1 ] ?? 0 );

			if ( window.sessionStorage.getItem( LEFT_FOR_CHECKOUT ) ) {
				// Vừa từ trang thanh toán về: có thể đã mua xong và giỏ đã đóng.
				window.sessionStorage.removeItem( LEFT_FOR_CHECKOUT );
				callbacks.load();
			}
		},

		/**
		 * Bấm nút Quay lại thì trình duyệt dựng lại trang cũ y nguyên, kèm số món đã lỗi thời.
		 *
		 * @param {PageTransitionEvent} event Sự kiện pageshow.
		 */
		restore( event ) {
			if ( event.persisted ) {
				state.message = '';
				callbacks.start();
			}
		},

		load() {
			return enqueue( async () =>
				show( await request( 'GET' ), state.message )
			);
		},
	},
} );

/**
 * Đổi size hoặc màu trên trang sản phẩm.
 *
 * Trình duyệt không tự tính giá hay tồn kho. Nó gửi các lựa chọn cho Shopify qua Section
 * Rendering API, nhận lại HTML của section, rồi thay những vùng có data-region.
 * https://shopify.dev/docs/storefronts/themes/product-merchandising/variants/support-high-variant-products
 */
const root = document.querySelector( '[data-product]' );
let request;

/** Ô ẩn chỉ được gửi cùng form khi có JavaScript. Không có thì danh sách trong noscript lo. */
function enableVariantInput() {
	root.querySelector( '[data-variant-id]' ).name = 'id';
}

function sectionUrl() {
	const url = new URL( root.dataset.url, window.location.origin );
	const ids = [ ...root.querySelectorAll( '[data-option-value-id]:checked' ) ].map( ( input ) => input.dataset.optionValueId );

	url.searchParams.set( 'section_id', root.dataset.sectionId );
	url.searchParams.set( 'option_values', ids.join( ',' ) );

	return url;
}

function replaceRegions( html ) {
	const next = new DOMParser().parseFromString( html, 'text/html' );

	for ( const region of root.querySelectorAll( '[data-region]' ) ) {
		const fresh = next.querySelector( `[data-region="${ region.dataset.region }"]` );
		if ( fresh ) region.innerHTML = fresh.innerHTML;
	}
}

/** Ghi biến thể lên thanh địa chỉ để gửi link hoặc tải lại trang vẫn đúng lựa chọn. */
function rememberVariant() {
	const id = root.querySelector( '[data-variant-id]' ).value;
	const url = new URL( window.location.href );

	if ( id ) url.searchParams.set( 'variant', id );
	else url.searchParams.delete( 'variant' );
	window.history.replaceState( {}, '', url );
}

/** Đọc cho người dùng trình đọc màn hình: giá mới và còn hàng hay không. */
function announce() {
	const price = root.querySelector( '[data-region="price"]' ).textContent.trim();
	const button = root.querySelector( '[data-region="buy"] button' ).textContent.trim();

	root.querySelector( '[data-status]' ).textContent = `${ price }. ${ button }.`;
}

async function onChange( event ) {
	if ( ! event.target.matches( '[data-option-value-id]' ) ) return;

	const focusedId = event.target.id;
	const status = root.querySelector( '[data-status]' );
	const button = root.querySelector( '[data-region="buy"] button' );

	// Bấm nhanh nhiều size liên tiếp thì chỉ giữ lần cuối.
	request?.abort();
	request = new AbortController();
	const { signal } = request;

	// Trong lúc chờ, khóa nút mua để không thêm nhầm biến thể cũ vào giỏ.
	button.disabled = true;
	root.setAttribute( 'aria-busy', 'true' );

	try {
		const response = await fetch( sectionUrl(), { signal } );
		if ( ! response.ok ) throw new Error( `HTTP ${ response.status }` );
		const html = await response.text();
		if ( signal.aborted ) return;

		status.classList.add( 'visually-hidden' );
		replaceRegions( html );
		enableVariantInput();
		rememberVariant();
		document.getElementById( focusedId )?.focus();
		announce();
	} catch ( error ) {
		if ( error.name === 'AbortError' ) return;
		status.textContent = status.dataset.failed;
		status.classList.remove( 'visually-hidden' );
	} finally {
		if ( ! signal.aborted ) root.removeAttribute( 'aria-busy' );
	}
}

if ( root ) {
	enableVariantInput();
	root.addEventListener( 'change', onChange );
}

/**
 * Menu điện thoại cho trình duyệt chưa hiểu command/commandfor.
 * Trình duyệt mới tự mở và đóng <dialog> theo hai thuộc tính đó, không cần đoạn mã này.
 */
if ( ! ( 'commandForElement' in HTMLButtonElement.prototype ) ) {
	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( 'button[commandfor]' );
		const dialog = button && document.getElementById( button.getAttribute( 'commandfor' ) );

		if ( ! dialog ) return;
		if ( button.getAttribute( 'command' ) === 'show-modal' ) dialog.showModal();
		if ( button.getAttribute( 'command' ) === 'close' ) dialog.close();
	} );
}

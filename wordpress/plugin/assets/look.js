/**
 * Shop the look: bật tắt nhãn của từng điểm bấm trên ảnh. Vị trí nhãn và đường chỉ đã có sẵn
 * trong HTML, tính ở includes/look.php.
 */
import {
	getContext,
	getElement,
	store,
	withSyncEvent,
} from '@wordpress/interactivity';

const { state } = store( 'lua-atelier/look', {
	state: {
		get isActive() {
			return state.active === getContext().handle;
		},
	},

	actions: {
		toggle() {
			const { handle } = getContext();
			state.active = state.active === handle ? '' : handle;
		},

		/**
		 * Esc đóng nhãn và đưa con trỏ về đúng điểm vừa bấm.
		 *
		 * @param {KeyboardEvent} event Phím vừa bấm.
		 */
		closeOnEscape( event ) {
			if (
				event.key === 'Escape' &&
				state.active === getContext().handle
			) {
				state.active = '';
				getElement().ref.querySelector( 'button' ).focus();
			}
		},

		/** Đưa người xem tới dòng của món này, con trỏ đặt sẵn ở ô chọn size hoặc nút mua. */
		goToItem: withSyncEvent( ( event ) => {
			const row = document.getElementById(
				`mon-${ getContext().handle }`
			);
			const target = row?.querySelector( 'select, button, a' );
			if ( ! target ) {
				return;
			}
			event.preventDefault();
			row.scrollIntoView( { block: 'center' } );
			target.focus( { preventScroll: true } );
		} ),
	},
} );

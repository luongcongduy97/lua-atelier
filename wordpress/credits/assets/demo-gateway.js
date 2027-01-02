/**
 * Giao diện của cổng thanh toán giả trên trang thanh toán dạng khối.
 *
 * WooCommerce vẽ trang bằng React và để sẵn các thư viện trong window.wc và window.wp, nên file này
 * chạy thẳng, không cần build.
 */
( () => {
	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { createElement: el, useEffect, useState } = window.wp.element;
	const data = window.wc.wcSettings.getPaymentMethodData( 'lua_demo' );

	if ( ! data ) {
		return;
	}

	function Content( { eventRegistration, emitResponse } ) {
		const [ result, setResult ] = useState( data.results[ 0 ].value );
		const { onPaymentSetup } = eventRegistration;

		// Lúc khách bấm đặt hàng, gửi kèm kết quả đã chọn. Server đọc lại trong $_POST.
		useEffect(
			() =>
				onPaymentSetup( () => ( {
					type: emitResponse.responseTypes.SUCCESS,
					meta: { paymentMethodData: { [ data.field ]: result } },
				} ) ),
			[ onPaymentSetup, emitResponse.responseTypes.SUCCESS, result ]
		);

		return el(
			'div',
			{ className: 'lua-credits-demo' },
			el( 'p', null, data.description ),
			el(
				'fieldset',
				null,
				el( 'legend', null, data.legend ),
				data.results.map( ( { value, label } ) =>
					el(
						'label',
						{ key: value },
						el( 'input', {
							type: 'radio',
							name: data.field,
							value,
							checked: value === result,
							onChange: () => setResult( value ),
						} ),
						' ',
						label
					)
				)
			)
		);
	}

	registerPaymentMethod( {
		name: 'lua_demo',
		label: data.title,
		ariaLabel: data.title,
		content: el( Content ),
		edit: el( 'p', null, data.description ),
		canMakePayment: () => true,
		supports: { features: data.supports },
	} );
} )();

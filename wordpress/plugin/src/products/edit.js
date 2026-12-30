/**
 * Khối Sản phẩm trong trình soạn thảo: tìm, thêm, xếp thứ tự và bỏ sản phẩm.
 */
import apiFetch from '@wordpress/api-fetch';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	ComboboxControl,
	Flex,
	FlexBlock,
	Notice,
	PanelBody,
	Placeholder,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { ServerSideRender } from '@wordpress/server-side-render';

const MAX_PRODUCTS = 6;

/** Danh mục chỉ tải một lần, dù bài có nhiều khối. Lỗi thì lần sau thử lại. */
let request;
function loadCatalog() {
	request ??= apiFetch( { path: '/lua/v1/products' } ).catch( ( error ) => {
		request = undefined;
		throw error;
	} );

	return request;
}

/**
 * Ô tìm của WordPress so chữ có dấu, nên bỏ dấu cả hai bên để gõ "ao lua" vẫn ra.
 *
 * @param {string} text Chữ cần bỏ dấu.
 */
const plain = ( text ) =>
	text
		.normalize( 'NFD' )
		.replace( /[\u0300-\u036f]/g, '' )
		.replaceAll( 'đ', 'd' )
		.replaceAll( 'Đ', 'D' )
		.toLowerCase();

function Picker( { products, setProducts } ) {
	const [ catalog, setCatalog ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ search, setSearch ] = useState( '' );

	useEffect( () => {
		loadCatalog().then( setCatalog, ( { message } ) =>
			setError( message )
		);
	}, [] );

	const chosen = products.map( ( { handle } ) => handle );
	const options = ( catalog ?? [] )
		.filter(
			( { handle, title } ) =>
				! chosen.includes( handle ) &&
				plain( title ).includes( plain( search ) )
		)
		.map( ( { handle, title, price } ) => ( {
			value: handle,
			label: `${ title } (${ price })`,
		} ) );

	const add = ( handle ) => {
		const item = catalog?.find( ( product ) => product.handle === handle );
		if ( item ) {
			// Lưu cả tên, để khi không hỏi được Shopify bài viết vẫn có chữ để hiện.
			setProducts( [ ...products, { handle, title: item.title } ] );
			setSearch( '' );
		}
	};

	const move = ( index, step ) => {
		const next = [ ...products ];
		[ next[ index ], next[ index + step ] ] = [
			next[ index + step ],
			next[ index ],
		];
		setProducts( next );
	};

	return (
		<>
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			{ products.map( ( { handle, title }, index ) => (
				<Flex key={ handle }>
					<FlexBlock>{ title }</FlexBlock>
					<Button
						size="small"
						icon="arrow-up-alt2"
						label={ sprintf(
							/* translators: %s: tên sản phẩm. */
							__( 'Đưa %s lên', 'lua-atelier' ),
							title
						) }
						disabled={ index === 0 }
						accessibleWhenDisabled
						onClick={ () => move( index, -1 ) }
					/>
					<Button
						size="small"
						icon="no-alt"
						label={ sprintf(
							/* translators: %s: tên sản phẩm. */
							__( 'Bỏ %s', 'lua-atelier' ),
							title
						) }
						onClick={ () =>
							setProducts(
								products.filter(
									( item ) => item.handle !== handle
								)
							)
						}
					/>
				</Flex>
			) ) }
			<div style={ { marginTop: products.length ? 16 : 0 } }>
				{ products.length < MAX_PRODUCTS ? (
					<ComboboxControl
						__next40pxDefaultSize
						label={ __( 'Thêm sản phẩm', 'lua-atelier' ) }
						placeholder={ __(
							'Gõ tên, có dấu hay không đều được',
							'lua-atelier'
						) }
						value={ null }
						options={ options }
						isLoading={ ! catalog && ! error }
						onChange={ add }
						onFilterValueChange={ setSearch }
					/>
				) : (
					<p>
						{ __( 'Một khối hiện tối đa sáu món.', 'lua-atelier' ) }
					</p>
				) }
			</div>
		</>
	);
}

export default function Edit( { attributes, name, setAttributes } ) {
	const { products } = attributes;
	const blockProps = useBlockProps();
	const picker = (
		<Picker
			products={ products }
			setProducts={ ( next ) => setAttributes( { products: next } ) }
		/>
	);

	if ( ! products.length ) {
		return (
			<div { ...blockProps }>
				<Placeholder
					icon="cart"
					label={ __( 'Sản phẩm Shopify', 'lua-atelier' ) }
					instructions={ __(
						'Chọn món muốn nhắc trong bài. Giá và tồn kho lấy từ cửa hàng.',
						'lua-atelier'
					) }
				>
					<div style={ { width: '100%' } }>{ picker }</div>
				</Placeholder>
			</div>
		);
	}

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Sản phẩm', 'lua-atelier' ) }>
					{ picker }
				</PanelBody>
			</InspectorControls>
			{ /* inert: bản xem trước không bấm mua được và không nhận phím Tab. */ }
			<div inert="">
				<ServerSideRender
					block={ name }
					attributes={ attributes }
					skipBlockSupportAttributes
				/>
			</div>
		</div>
	);
}

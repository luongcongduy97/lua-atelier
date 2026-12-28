/**
 * Chuẩn bị dev store: metaobject, metafield, bộ sưu tập, menu và chính sách mẫu.
 *
 * Chạy lại bao nhiêu lần cũng được: thứ đã có thì giữ nguyên hoặc cập nhật, không tạo trùng.
 * Script không cầm token. Nó gọi `shopify store execute`, lệnh này dùng phiên đăng nhập bạn đã
 * tạo bằng `shopify store auth` trong trình duyệt.
 *
 * Dùng: npm run shopify:setup
 *       npm run shopify:setup -- --dry-run   (chỉ in các lệnh sẽ gửi, không chạm vào cửa hàng)
 */
import { spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { loadCatalog } from './catalog.mjs';
import { cliCommand, storeDomain } from './cli.mjs';

const DRY_RUN = process.argv.includes( '--dry-run' );
const FORCE = process.argv.includes( '--force' );
const API_VERSION = process.env.SHOPIFY_API_VERSION || '2026-10';
const MAGAZINE = ( process.env.LUA_MAGAZINE_URL || 'http://localhost:8888' ).replace( /\/$/, '' );

/** Số metaobject gửi trong một yêu cầu. Gộp để chạy nhanh, nhưng không vượt giới hạn chi phí của API. */
const BATCH_SIZE = 12;

const text = ( key, name, type = 'single_line_text_field', required = false ) => ( { key, name, type, required } );

const METAOBJECT_DEFINITIONS = [
	{
		type: 'lua_ingredient',
		name: 'Thành phần',
		fieldDefinitions: [
			text( 'name', 'Tên', undefined, true ),
			text( 'inci', 'Tên INCI' ),
			text( 'description', 'Mô tả ngắn', 'multi_line_text_field' ),
		],
	},
	{
		type: 'lua_skin_type',
		name: 'Loại da',
		fieldDefinitions: [ text( 'name', 'Tên', undefined, true ), text( 'description', 'Mô tả', 'multi_line_text_field' ) ],
	},
	{
		type: 'lua_size_chart',
		name: 'Bảng size',
		fieldDefinitions: [
			text( 'name', 'Tên', undefined, true ),
			text( 'table', 'Bảng số đo', 'json', true ),
			text( 'how_to_measure', 'Cách đo', 'multi_line_text_field' ),
		],
	},
];

/** `metaobject` là kiểu mà metafield được phép trỏ tới. Lúc gửi đi, tên kiểu được đổi thành ID. */
const METAFIELD_DEFINITIONS = [
	{ key: 'ingredients', name: 'Thành phần', type: 'list.metaobject_reference', metaobject: 'lua_ingredient' },
	{ key: 'skin_types', name: 'Loại da', type: 'list.metaobject_reference', metaobject: 'lua_skin_type' },
	{
		key: 'routine_step',
		name: 'Bước chăm da',
		type: 'single_line_text_field',
		validations: [ { name: 'choices', value: JSON.stringify( [ 'lam-sach', 'dac-tri', 'duong-am', 'chong-nang' ] ) } ],
	},
	{ key: 'material', name: 'Chất liệu', type: 'single_line_text_field' },
	{ key: 'care', name: 'Bảo quản', type: 'multi_line_text_field' },
	{
		key: 'size_chart',
		name: 'Bảng size',
		type: 'list.metaobject_reference',
		metaobject: 'lua_size_chart',
		validations: [ { name: 'list.max', value: '1' } ],
	},
];

/** Không có chính sách bảo mật: Shopify tự soạn và tự cập nhật nó ở mọi cửa hàng mới. */
const POLICIES = {
	REFUND_POLICY: [
		'Nội dung mẫu, viết cho dự án học tập. Không áp dụng cho giao dịch thật.',
		'Đổi hoặc trả trong 14 ngày kể từ khi nhận hàng, với món chưa dùng và còn đủ nhãn.',
		'Mỹ phẩm đã mở nắp, khuyên tai và đồ đã sửa theo số đo không nhận trả, trừ khi bị lỗi.',
		'Tiền được hoàn về phương thức thanh toán ban đầu trong 7 ngày làm việc.',
	],
	SHIPPING_POLICY: [
		'Nội dung mẫu, viết cho dự án học tập. Không áp dụng cho giao dịch thật.',
		'Nội thành Hà Nội và TP. Hồ Chí Minh: 1 đến 2 ngày. Tỉnh thành khác: 3 đến 5 ngày.',
		'Phí giao hiện ở bước thanh toán, trước khi bạn trả tiền.',
	],
	TERMS_OF_SERVICE: [
		'Nội dung mẫu, viết cho dự án học tập.',
		'Lụa Atelier là thương hiệu hư cấu. Mọi sản phẩm, giá và mô tả là dữ liệu mẫu, không có hàng thật để bán.',
		'Đây là cửa hàng thử nghiệm. Đừng nhập thông tin cá nhân hay thông tin thẻ thật.',
	],
};

const workDir = mkdtempSync( join( tmpdir(), 'lua-shopify-' ) );
process.on( 'exit', () => rmSync( workDir, { recursive: true, force: true } ) );

function stop( message ) {
	console.error( `\n${ message }` );
	process.exit( 1 );
}

/**
 * Gửi một yêu cầu GraphQL qua Shopify CLI. Dừng ngay nếu có lỗi, trừ khi `optional`:
 * khi đó chỉ báo là đã bỏ qua, vì các bước khác không phụ thuộc vào nó.
 */
function graphql( label, query, variables = {}, { optional = false } = {} ) {
	if ( DRY_RUN ) {
		console.log( JSON.stringify( { label, query, variables } ) );
		return null;
	}

	const queryFile = join( workDir, 'query.graphql' );
	const variableFile = join( workDir, 'variables.json' );
	writeFileSync( queryFile, query );
	writeFileSync( variableFile, JSON.stringify( variables ) );

	const args = [ 'store', 'execute', '--store', storeDomain, '--version', API_VERSION, '--query-file', queryFile, '--variable-file', variableFile, '--json', '--no-input' ];
	if ( query.trimStart().startsWith( 'mutation' ) ) args.push( '--allow-mutations' );

	const result = spawnSync( cliCommand[ 0 ], [ ...cliCommand.slice( 1 ), ...args ], { encoding: 'utf8', maxBuffer: 32 * 1024 * 1024 } );
	if ( result.error ) stop( `Không chạy được Shopify CLI: ${ result.error.message }` );
	if ( result.status !== 0 ) {
		stop( `Lỗi ở bước "${ label }":\n${ result.stderr || result.stdout }\nNếu lỗi về đăng nhập, chạy lại: npm run shopify:login` );
	}

	const { data } = JSON.parse( result.stdout );
	const problems = Object.values( data ).flatMap( ( value ) => value?.userErrors ?? [] );
	if ( problems.length ) {
		const details = problems.map( ( { field, message } ) => `- ${ field?.join( '.' ) ?? '' } ${ message }` ).join( '\n' );
		if ( ! optional ) stop( `Shopify từ chối ở bước "${ label }":\n${ details }` );
		say( `  Bỏ qua ${ label }:\n  ${ details }` );
		return null;
	}

	return data;
}

const say = ( message ) => DRY_RUN || console.log( message );

/** Chỉ chạy trên cửa hàng thử nghiệm: script ghi đè menu chính và chính sách. */
function checkStore() {
	const data = graphql( 'Kiểm tra cửa hàng', `query { shop { name currencyCode plan { partnerDevelopment publicDisplayName } } }` );
	if ( ! data ) return;

	const { name, currencyCode, plan } = data.shop;
	if ( ! plan.partnerDevelopment && ! FORCE ) {
		stop(
			`Shopify báo "${ name }" không phải dev store (gói ${ plan.publicDisplayName }). Dừng lại để không ghi đè cửa hàng thật.\nNếu chắc chắn đây là cửa hàng thử nghiệm, chạy: npm run shopify:setup -- --force`
		);
	}
	say( `Cửa hàng: ${ name }` );
	if ( currencyCode !== 'VND' ) {
		stop( `Tiền tệ đang là ${ currencyCode }. Đổi sang VND ở Settings → General trước, nếu không giá sẽ sai.` );
	}
}

/** @return {Map<string, string>} Kiểu => ID của định nghĩa. */
function createMetaobjectDefinitions() {
	const ids = new Map();

	for ( const definition of METAOBJECT_DEFINITIONS ) {
		const found = graphql( `Tìm ${ definition.type }`, `query ($type: String!) { metaobjectDefinitionByType(type: $type) { id } }`, { type: definition.type } );
		if ( found?.metaobjectDefinitionByType ) {
			ids.set( definition.type, found.metaobjectDefinitionByType.id );
			say( `  Giữ nguyên kiểu ${ definition.name }` );
			continue;
		}
		const created = graphql(
			`Tạo ${ definition.type }`,
			`mutation ($definition: MetaobjectDefinitionCreateInput!) {
				metaobjectDefinitionCreate(definition: $definition) { metaobjectDefinition { id } userErrors { field message } }
			}`,
			// PUBLIC_READ để theme Liquid và WordPress (qua Storefront API) đọc được.
			{ definition: { ...definition, displayNameKey: 'name', access: { storefront: 'PUBLIC_READ' } } }
		);
		ids.set( definition.type, created?.metaobjectDefinitionCreate.metaobjectDefinition.id ?? `gid://shopify/MetaobjectDefinition/${ definition.type }` );
		say( `  Tạo kiểu ${ definition.name }` );
	}

	return ids;
}

function upsertMetaobjects( catalog ) {
	const entry = ( type, { handle, ...fields } ) => ( {
		handle: { type, handle },
		metaobject: { fields: Object.entries( fields ).map( ( [ key, value ] ) => ( { key, value } ) ) },
	} );
	const entries = [
		...catalog.skinTypes.map( ( item ) => entry( 'lua_skin_type', item ) ),
		...catalog.ingredients.map( ( item ) => entry( 'lua_ingredient', item ) ),
		...catalog.sizeCharts.map( ( { columns, rows, ...item } ) =>
			entry( 'lua_size_chart', { ...item, table: JSON.stringify( { columns, rows } ) } )
		),
	];

	for ( let start = 0; start < entries.length; start += BATCH_SIZE ) {
		const batch = entries.slice( start, start + BATCH_SIZE );
		const parameters = batch.map( ( _, i ) => `$handle${ i }: MetaobjectHandleInput!, $metaobject${ i }: MetaobjectUpsertInput!` );
		const calls = batch.map( ( _, i ) => `item${ i }: metaobjectUpsert(handle: $handle${ i }, metaobject: $metaobject${ i }) { metaobject { id } userErrors { field message } }` );
		const variables = Object.fromEntries( batch.flatMap( ( item, i ) => [ [ `handle${ i }`, item.handle ], [ `metaobject${ i }`, item.metaobject ] ] ) );

		graphql( 'Nạp metaobject', `mutation (${ parameters.join( ', ' ) }) {\n${ calls.join( '\n' ) }\n}`, variables );
		say( `  Đã nạp ${ start + batch.length }/${ entries.length } mục` );
	}
}

/** @param {Map<string, string>} definitionIds Kết quả của createMetaobjectDefinitions(). */
function createMetafieldDefinitions( definitionIds ) {
	const data = graphql(
		'Đọc metafield đã có',
		`query { metafieldDefinitions(ownerType: PRODUCT, namespace: "custom", first: 100) { nodes { key type { name } } } }`
	);
	const existing = new Map( data?.metafieldDefinitions.nodes.map( ( node ) => [ node.key, node.type.name ] ) );

	for ( const { metaobject, validations = [], ...definition } of METAFIELD_DEFINITIONS ) {
		const currentType = existing.get( definition.key );
		if ( currentType && currentType !== definition.type ) {
			stop( `custom.${ definition.key } đang là kiểu ${ currentType }, cần ${ definition.type }. Xóa định nghĩa cũ ở Settings → Custom data → Products rồi chạy lại.` );
		}
		if ( currentType ) {
			say( `  Giữ nguyên custom.${ definition.key }` );
			continue;
		}
		// Tài liệu cho phép ghi tên kiểu (metaobject_definition_type), nhưng cửa hàng thật từ chối. ID thì được.
		const reference = metaobject ? [ { name: 'metaobject_definition_id', value: definitionIds.get( metaobject ) } ] : [];
		graphql(
			`Tạo custom.${ definition.key }`,
			`mutation ($definition: MetafieldDefinitionInput!) {
				metafieldDefinitionCreate(definition: $definition) { createdDefinition { id } userErrors { field message } }
			}`,
			{ definition: { ...definition, validations: [ ...reference, ...validations ], namespace: 'custom', ownerType: 'PRODUCT', pin: true, access: { storefront: 'PUBLIC_READ' } } }
		);
		say( `  Tạo custom.${ definition.key }` );
	}
}

/**
 * Bộ sưu tập con tự gom sản phẩm theo trường Type. Bộ sưu tập cha gom các bộ con.
 * Vì vậy chạy script trước hay sau khi nhập CSV đều được.
 *
 * @return {Map<string, string>} handle => ID
 */
function createCollections( catalog ) {
	const ids = new Map();
	const publications = graphql( 'Đọc kênh bán', `query { publications(first: 20) { nodes { id } } }` )?.publications.nodes ?? [ { id: 'gid://shopify/Publication/0' } ];
	const childrenFirst = [ ...catalog.collections ].sort( ( a, b ) => Number( Boolean( a.children ) ) - Number( Boolean( b.children ) ) );

	for ( const collection of childrenFirst ) {
		const found = graphql(
			`Tìm bộ sưu tập ${ collection.handle }`,
			`query ($handle: String!) { collectionByIdentifier(identifier: { handle: $handle }) { id } }`,
			{ handle: collection.handle }
		);
		let id = found?.collectionByIdentifier?.id;

		if ( ! id ) {
			const source = collection.children
				? { subCollections: { title: 'Các mục con', collectionIds: collection.children.map( ( handle ) => ids.get( handle ) ) } }
				: {
						source: {
							title: `Loại ${ collection.type }`,
							inclusion: {
								matchType: 'ALL',
								conditions: [ { productType: { relation: 'EQUALS', values: [ collection.type ], matchType: 'ANY' } } ],
							},
						},
				  };
			const created = graphql(
				`Tạo bộ sưu tập ${ collection.handle }`,
				`mutation ($collection: CollectionCreateInput!) {
					collectionCreate(collection: $collection) { collection { id } userErrors { field message } }
				}`,
				{
					collection: {
						title: collection.title,
						handle: collection.handle,
						descriptionHtml: `<p>${ collection.description }</p>`,
						sources: [ source ],
					},
				}
			);
			id = created?.collectionCreate.collection.id ?? `gid://shopify/Collection/${ collection.handle }`;
		}
		ids.set( collection.handle, id );

		// Tạo qua API thì bộ sưu tập chưa hiện ở kênh nào, phải đăng lên. Đăng lại lần nữa cũng không sao.
		graphql(
			`Đăng ${ collection.handle }`,
			`mutation ($id: ID!, $input: [PublicationInput!]!) { publishablePublish(id: $id, input: $input) { userErrors { field message } } }`,
			{ id, input: publications.map( ( publication ) => ( { publicationId: publication.id } ) ) }
		);
		say( `  ${ found?.collectionByIdentifier ? 'Giữ nguyên' : 'Tạo' } ${ collection.title }` );
	}

	return ids;
}

function saveMenus( catalog, ids ) {
	const collectionItem = ( handle ) => {
		const { title, children = [] } = catalog.collections.find( ( item ) => item.handle === handle );
		return { title, type: 'COLLECTION', resourceId: ids.get( handle ), items: children.map( collectionItem ) };
	};
	const magazineItem = ( title, path ) => ( { title, type: 'HTTP', url: MAGAZINE + path, items: [] } );
	const menus = [
		{
			handle: 'main-menu',
			title: 'Menu chính',
			items: [
				collectionItem( 'lam-dep' ),
				collectionItem( 'thoi-trang' ),
				magazineItem( 'Lookbook', '/lookbook/' ),
				magazineItem( 'Thành phần', '/thanh-phan/' ),
				{ title: 'Cửa hàng', type: 'CATALOG', items: [] },
			],
		},
		{
			handle: 'footer',
			title: 'Chân trang',
			items: [
				magazineItem( 'Trang chủ tạp chí', '/' ),
				magazineItem( 'Từ điển thành phần', '/thanh-phan/' ),
				magazineItem( 'Câu chuyện của Lụa', '/cau-chuyen/' ),
				{ title: 'Tìm kiếm', type: 'SEARCH', items: [] },
			],
		},
	];
	const existing = graphql( 'Đọc menu', `query { menus(first: 50) { nodes { id handle } } }` )?.menus.nodes ?? [];

	for ( const { handle, title, items } of menus ) {
		const current = existing.find( ( menu ) => menu.handle === handle );
		if ( current ) {
			graphql(
				`Cập nhật menu ${ handle }`,
				`mutation ($id: ID!, $title: String!, $items: [MenuItemUpdateInput!]!) {
					menuUpdate(id: $id, title: $title, items: $items) { menu { id } userErrors { field message } }
				}`,
				{ id: current.id, title, items }
			);
		} else {
			graphql(
				`Tạo menu ${ handle }`,
				`mutation ($title: String!, $handle: String!, $items: [MenuItemCreateInput!]!) {
					menuCreate(title: $title, handle: $handle, items: $items) { menu { id } userErrors { field message } }
				}`,
				{ title, handle, items }
			);
		}
		say( `  ${ title }` );
	}
}

function savePolicies() {
	for ( const [ type, paragraphs ] of Object.entries( POLICIES ) ) {
		const saved = graphql(
			`Chính sách ${ type }`,
			`mutation ($shopPolicy: ShopPolicyInput!) { shopPolicyUpdate(shopPolicy: $shopPolicy) { shopPolicy { id } userErrors { field message } } }`,
			{ shopPolicy: { type, body: paragraphs.map( ( paragraph ) => `<p>${ paragraph }</p>` ).join( '' ) } },
			{ optional: true }
		);
		if ( saved ) say( `  Lưu ${ type }` );
	}
}

if ( ! storeDomain && ! DRY_RUN ) {
	stop( 'Thiếu SHOPIFY_STORE_DOMAIN. Chép .env.example thành .env rồi điền tên miền, ví dụ lua-atelier-dev.myshopify.com' );
}

const catalog = loadCatalog();

checkStore();
say( '\n1/6 Kiểu metaobject' );
const definitionIds = createMetaobjectDefinitions();
say( '\n2/6 Thành phần, loại da, bảng size' );
upsertMetaobjects( catalog );
say( '\n3/6 Metafield của sản phẩm' );
createMetafieldDefinitions( definitionIds );
say( '\n4/6 Bộ sưu tập' );
const collectionIds = createCollections( catalog );
say( '\n5/6 Menu' );
saveMenus( catalog, collectionIds );
say( '\n6/6 Chính sách mẫu' );
savePolicies();
say( '\nXong. Bước tiếp theo: vào Products → Import, chọn shopify/data/products.csv.' );

import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

// Không có `save`: PHP in khối ra mỗi lần xem trang, nên giá luôn mới mà không phải sửa bài.
registerBlockType( metadata.name, { edit: Edit } );

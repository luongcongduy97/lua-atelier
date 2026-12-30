import wordpress from '@wordpress/eslint-plugin';

export default [
	...wordpress.configs.recommended,
	{
		rules: {
			// WordPress cung cấp sẵn các gói @wordpress/* khi chạy, nên chúng không nằm trong node_modules.
			'import/no-unresolved': [ 'error', { ignore: [ '^@wordpress/' ] } ],
			'import/no-extraneous-dependencies': 'off',
		},
	},
	{
		files: [ 'wordpress/scripts/**' ],
		rules: { 'no-console': 'off' },
	},
];

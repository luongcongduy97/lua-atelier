<?php
/**
 * Cấu hình WordPress cho test: cùng database với trang đang chạy nhưng bảng có tiền tố `luatest_`.
 * Dữ liệu của bạn nằm ở bảng `wp_`, test không đọc và không ghi vào đó.
 *
 * @package LuaCredits
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride

define( 'LUA_TEST_PREFIX', 'luatest_' );

define( 'ABSPATH', dirname( __DIR__, 4 ) . '/' );
define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
define( 'DB_NAME', getenv( 'WORDPRESS_DB_NAME' ) );
define( 'DB_USER', getenv( 'WORDPRESS_DB_USER' ) );
define( 'DB_PASSWORD', getenv( 'WORDPRESS_DB_PASSWORD' ) );
define( 'DB_HOST', getenv( 'WORDPRESS_DB_HOST' ) ? getenv( 'WORDPRESS_DB_HOST' ) : 'mysql' ); // Tên máy database trong wp-env.
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'AUTH_SALT', 'test' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', false );
define( 'WP_MEMORY_LIMIT', '512M' );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'DISABLE_WP_CRON', true );
// Một test chạy lại chính nó ở môi trường production để chắc rằng cổng giả biến mất.
define( 'WP_ENVIRONMENT_TYPE', getenv( 'LUA_TEST_ENVIRONMENT' ) ? getenv( 'LUA_TEST_ENVIRONMENT' ) : 'local' );

// Kho file riêng của test, không đụng tới file thật.
define( 'LUA_PRIVATE_DIR', sys_get_temp_dir() . '/luatest-private' );

$table_prefix = LUA_TEST_PREFIX;

$_SERVER['HTTP_HOST']       = 'localhost:8888';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REQUEST_METHOD']  = 'GET';
$_SERVER['REMOTE_ADDR']     = '192.0.2.1';

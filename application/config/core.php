<?php defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Default Themes
|--------------------------------------------------------------------------
|
| This determines which theme folder and template the Theme library renders
| for the admin and public areas. The application ships 'adminlte2' (admin)
| and 'public' (site) themes.
|
*/
$config['admin_theme'] = '<admin_theme>';
$config['admin_template'] = '<admin_template>';
$config['public_theme'] = '<public_theme>';
$config['public_template'] = '<public_template>';

/*
|--------------------------------------------------------------------------
| Default Limits
|--------------------------------------------------------------------------
|
| The default number of records fetched per page. 'default_limit' applies to
| standard web requests, 'cli_default_limit' to CLI commands and
| 'ajax_default_limit' to AJAX responses.
|
*/
$config['default_limit'] = 50;
$config['cli_default_limit'] = 100;
$config['ajax_default_limit'] = 25;

/*
|--------------------------------------------------------------------------
| Base Directory Path
|--------------------------------------------------------------------------
|
| Absolute filesystem path to the application root, used to build paths
| relative to the installation. Use a full server path with a trailing slash.
|
*/
$config['base_path'] = '/var/www/<domain>/';

/*
|--------------------------------------------------------------------------
| Download Key Protection
|--------------------------------------------------------------------------
|
| Optional protection for file downloads. Leave 'download_key' empty to serve
| files publicly; when set, a download is permitted only if the query
| parameter named by 'download_key_name' (default 'key') matches
| hash_hmac('sha256', $id, $download_key).
|
*/
$config['download_key'] = '<download_key>';
$config['download_key_name'] = '<download_key_name>';

/*
|--------------------------------------------------------------------------
| Upload Directory Path
|--------------------------------------------------------------------------
|
| The server directory where uploaded files are stored. Do not leave this
| BLANK or upload processing functions will not work. Use a full server path
| with a trailing slash.
|
*/
$config['upload_path'] = '/var/www/<domain>/tmp/';

/*
|--------------------------------------------------------------------------
| Upload Maximum Size
|--------------------------------------------------------------------------
|
| The maximum size (in kilobytes) an uploaded file may be. Set to zero for no
| limit. Note: Most PHP installations have their own limit, as specified in
| the php.ini file. Usually 2 MB (or 2048 KB) by default.
|
*/
$config['upload_max_size'] = 2 * 1024;

/*
|--------------------------------------------------------------------------
| Upload Allowed Types
|--------------------------------------------------------------------------
|
| The file types you allow to be uploaded. Usually the file extension can be
| used as the mime type. Can be either an array or a pipe-separated string.
| The defaults cover the common image formats.
|
*/
$config['upload_allowed_types'] = [
	'bmp',
	'gif',
	'jpg',
	'jpeg',
	'png',
	'svg',
	'webp',
];

/*
|--------------------------------------------------------------------------
| Reserved Words
|--------------------------------------------------------------------------
|
| Words reserved for controllers, method names and application folders that
| could otherwise be misinterpreted by the router. Used as stop-words when
| generating URL aliases (slugs).
|
*/
$config['reserved_words'] = [
	'admin',
	'ajax',
	'application',
	'cache',
	'assets',
	'errors',
	'logs',
	'public',
	'system',
	'tmp',
	'themes',
];

/*
|--------------------------------------------------------------------------
| Login Attempts
|--------------------------------------------------------------------------
|
| Login throttling per IP address. 'login_max_attempts' is the number of
| failed attempts allowed within a rolling window of 'login_max_time' seconds;
| older attempts are discarded. Set sensible values for your site.
|
*/
$config['login_max_time'] = 10;
$config['login_max_attempts'] = 3;

/*
|--------------------------------------------------------------------------
| Profiler
|--------------------------------------------------------------------------
|
| Permits you to enable/disable the Profiler, which will display benchmark
| and other data at the bottom of your pages for debugging and optimization
| purposes. When enabled a report will be generated and inserted at the
| bottom of your pages.
|
*/
$config['profiler'] = FALSE;

/*
|--------------------------------------------------------------------------
| Miscellaneous
|--------------------------------------------------------------------------
|
| The left and right delimiters the form validation library wraps each inline
| error message with.
|
*/
$config['error_delimeter_left'] = '';
$config['error_delimeter_right'] = '<br>';

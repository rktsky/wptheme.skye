<?php
/** Bootstrap native Yoast tests only on this checkout's disposable WordPress site. */

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 403 );
	exit;
}
$site = realpath( getenv( 'SKYE_SITE_ROOT' ) ?: '' );
$root = dirname( __DIR__, 2 );
if ( ! $site || ! str_starts_with( $site, $root . '/.git/runtime/' ) || ! is_file( dirname( $site ) . '/.skye-disposable.json' ) ) {
	throw new RuntimeException( 'Prepare the disposable site with tools/testing/setup-site.py.' );
}
$owner = json_decode( file_get_contents( dirname( $site ) . '/.skye-disposable.json' ), true, 16, JSON_THROW_ON_ERROR );
if ( $owner['repository'] !== $root || $owner['root'] !== dirname( $site ) || $owner['stage'] !== 'ready' ||
	$owner['config_sha256'] !== hash_file( 'sha256', $site . '/wp-config.php' ) ) {
	throw new RuntimeException( 'The fixture must belong to this checkout and retain its local configuration.' );
}
define( 'WP_DISABLE_FATAL_ERROR_HANDLER', true );
require $site . '/wp-load.php';
ini_set( 'display_errors', 'stderr' );
error_reporting( E_ALL );
if ( 'local' !== wp_get_environment_type() || 'sqlite' !== DB_ENGINE || realpath( DB_PATH ) !== dirname( $site ) . '/database.sqlite' ||
	realpath( get_template_directory() ) !== $root || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) ||
	! has_filter( 'pre_wp_mail', 'skye_fixture_block_mail' ) || ! has_filter( 'pre_http_request', 'skye_fixture_block_http' ) ) {
	throw new RuntimeException( 'Only the isolated Skye SQLite site with blocked transports may run Yoast checks.' );
}
if ( in_array( '--require-yoast', $argv, true ) && ! defined( 'WPSEO_VERSION' ) ) {
	throw new RuntimeException( 'Activate the original Yoast SEO plugin for this check.' );
}

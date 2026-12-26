<?php
/** Supply a neutral, locally served logo only to the disposable browser's login requests. */

if ( 'cli-server' !== PHP_SAPI || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ||
	'/wp-login.php' !== ( $_SERVER['SCRIPT_NAME'] ?? '' ) || '1' !== ( $_SERVER['HTTP_X_SKYE_TEST_LOGO'] ?? '' ) ||
	! defined( 'ABSPATH' ) || ! str_starts_with( ABSPATH, dirname( __DIR__, 2 ) . '/.git/runtime/' ) ||
	'local' !== wp_get_environment_type() ) {
	return;
}

/**
 * Exercise the logo adapter without saving settings or adding a media attachment.
 *
 * @since 2026-12-26
 * @return string Absolute URL of a local Core image distinct from the default login mark.
 */
function skye_fixture_login_logo() {
	return includes_url( 'images/media/code.svg' );
}
add_filter( 'skye_branding_logo', 'skye_fixture_login_logo', 10, 0 );

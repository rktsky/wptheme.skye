<?php
/** Verify which menu targets Core has cached before permalink resolution on both supported versions. */

require __DIR__ . '/fixtures/native-site.php';
require __DIR__ . '/fixtures/menu-terms.php';

$fixture = json_decode( file_get_contents( $owner['fixture_output'] ), true, 16, JSON_THROW_ON_ERROR );
if ( $site !== $fixture['site_root'] || wp_using_ext_object_cache() ) {
	throw new RuntimeException( 'Use the matching fixture with the request-local object cache.' );
}
$pages = array( $fixture['home'], $fixture['about'], $fixture['child'] );
$candidates = array_merge( $pages, array( $fixture['protected'], $fixture['article'], $fixture['longtext'] ) );
register_taxonomy( 'skye_probe', 'page', array( 'public' => false, 'rewrite' => false ) );
get_post( $fixture['article'] );
$probe = new Skye_Fixture_Menu_Terms( $candidates );
$prior = (object) array( 'title' => 'Provider' );
$item = (object) array( 'post_type' => 'nav_menu_item' );
if ( $prior !== $probe->prime( $prior, $item ) || null !== $probe->prime( null, $prior ) || wp_cache_get( $fixture['longtext'], 'posts' ) ) {
	throw new RuntimeException( 'Respect earlier menu results, unrelated objects and cache misses.' );
}

/**
 * Check the whole batch at the first page URL, before later items can hide a timing regression.
 *
 * @since 2026-12-26
 * @param string $url Unmodified Core page permalink.
 * @param int $id Page receiving a link.
 * @return string Original permalink so the native walker can finish.
 */
function skye_fixture_page_link( $url, $id ) {
	global $fixture, $pages, $seen;
	if ( ! $seen && in_array( $id, $pages, true ) ) {
		foreach ( $pages as $page ) {
			if ( array() !== get_object_term_cache( $page, 'skye_probe' ) ) {
				throw new RuntimeException( 'Even an empty relationship set must be cached before the first link.' );
			}
		}
		if ( false !== get_object_term_cache( $fixture['protected'], 'skye_probe' ) || false !== get_object_term_cache( $fixture['article'], 'skye_probe' ) ||
			false !== get_object_term_cache( $fixture['longtext'], 'skye_probe' ) || wp_cache_get( $fixture['longtext'], 'posts' ) ) {
			throw new RuntimeException( 'Do not warm protected pages or fetch uncached targets.' );
		}
		$seen = true;
	}
	return $url;
}

$args = skye_navigation_args();
$args['echo'] = false;
$seen = false;
add_filter( 'page_link', 'skye_fixture_page_link', 1, 2 );
try {
	$html = $probe->render( $args );
} finally {
	remove_filter( 'page_link', 'skye_fixture_page_link', 1 );
}
if ( ! $seen || ! str_contains( $html, '#simple-content' ) || false !== has_filter( 'pre_wp_setup_nav_menu_item', array( $probe, 'prime' ) ) ) {
	throw new RuntimeException( 'The native menu must render and release the temporary filter.' );
}

/**
 * Interrupt Core before item setup to exercise cleanup when another provider fails.
 *
 * @since 2026-12-26
 * @param string|null $output An earlier provider's menu, if any.
 * @return string|null Existing output or an exception for the native path.
 */
function skye_fixture_abort_menu( $output ) {
	if ( null === $output ) {
		throw new UnexpectedValueException( 'Fixture menu interrupted.' );
	}
	return $output;
}

$probe = new Skye_Fixture_Menu_Terms( $pages );
add_filter( 'pre_wp_nav_menu', 'skye_fixture_abort_menu' );
try {
	$probe->render( $args );
	throw new RuntimeException( 'The interrupted menu did not propagate the error.' );
} catch ( UnexpectedValueException $error ) {
	if ( 'Fixture menu interrupted.' !== $error->getMessage() || false !== has_filter( 'pre_wp_setup_nav_menu_item', array( $probe, 'prime' ) ) ) {
		throw $error;
	}
} finally {
	remove_filter( 'pre_wp_nav_menu', 'skye_fixture_abort_menu' );
}
echo "Menu targets verified before the first native page link.\n";

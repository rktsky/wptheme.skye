<?php
/** Seed two languages and compare one isolated WordPress request per timing variant. */

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 403 );
	exit;
}
$site = realpath( getenv( 'SKYE_SITE_ROOT' ) ?: '' );
if ( ! $site || dirname( $site, 2 ) !== dirname( __DIR__, 2 ) . '/.git/runtime' || ! str_starts_with( basename( dirname( $site ) ), 'polylang-' ) ||
	! is_file( dirname( $site ) . '/.polylang-test' ) || file_exists( $site . '/wp-content/object-cache.php' ) ) {
	throw new RuntimeException( 'Run tools/testing/check-polylang.py to create a fresh, isolated fixture.' );
}
$case = $argv[1] ?? '';
$language = $argv[2] ?? 'en';
$mode = $argv[3] ?? 'native';
$_SERVER['HTTP_HOST'] = '127.0.0.1:8973';
$_SERVER['SERVER_NAME'] = '127.0.0.1';
$_SERVER['SERVER_PORT'] = '8973';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/';
if ( 'languages' === $case ) {
	define( 'REST_REQUEST', true );
	$_SERVER['REQUEST_URI'] = '/wp-json/pll/v1/languages';
} elseif ( in_array( $case, array( 'query', 'menu', 'ids' ), true ) ) {
	$_GET['lang'] = $language;
	$_REQUEST['lang'] = $language;
	$_SERVER['QUERY_STRING'] = 'lang=' . $language;
	$_SERVER['REQUEST_URI'] = '/?' . $_SERVER['QUERY_STRING'];
}
require __DIR__ . '/native-site.php';
require __DIR__ . '/menu-terms.php';

if ( $owner['fixture_output'] !== dirname( $site ) . '/site.json' || wp_using_ext_object_cache() || WP_CACHE ) {
	throw new RuntimeException( 'Only the private Polylang comparison without a persistent cache may run this fixture.' );
}

/**
 * Fail on incomplete seeds so an empty result cannot pass both sides of the comparison.
 *
 * @since 2026-12-26
 * @param int|WP_Error $id Result from a WordPress insertion.
 * @return int New ID or an exception on failure.
 */
function skye_polylang_id( $id ) {
	if ( is_wp_error( $id ) || ! $id ) {
		throw new RuntimeException( is_wp_error( $id ) ? $id->get_error_message() : 'Missing fixture ID.' );
	}
	return (int) $id;
}

if ( in_array( $case, array( 'activate', 'languages', 'seed' ), true ) ) {
	wp_set_current_user( 1 );
}
if ( 'activate' === $case ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$result = activate_plugin( 'polylang/polylang.php' );
	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( $result->get_error_message() );
	}
	echo wp_json_encode( POLYLANG_VERSION );
	exit;
}
if ( 'languages' === $case ) {
	$created = array();
	foreach ( array( 'en' => 'en_US', 'fr' => 'fr_FR' ) as $slug => $locale ) {
		$request = new WP_REST_Request( 'POST', '/pll/v1/languages' );
		$request->set_body_params( array( 'slug' => $slug, 'locale' => $locale, 'name' => $slug ) );
		$response = rest_do_request( $request );
		if ( $response->is_error() ) {
			throw new RuntimeException( $response->as_error()->get_error_message() );
		}
		$created[] = $response->get_data()['slug'];
	}
	echo wp_json_encode( $created );
	exit;
}
if ( 'seed' === $case ) {
	$menus = array();
	foreach ( array( 'en', 'fr' ) as $slug ) {
		$menus[$slug] = skye_polylang_id( wp_create_nav_menu( 'Pages ' . $slug ) );
	}
	$ids = array();
	for ( $index = 1; $index <= 6; $index++ ) {
		$pair = array();
		foreach ( $menus as $slug => $menu ) {
			$title = "Page $slug $index";
			$id = skye_polylang_id( wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title ), true ) );
			pll_set_post_language( $id, $slug );
			$pair[$slug] = $id;
			$ids[$slug][] = $id;
			skye_polylang_id( wp_update_nav_menu_item( $menu, 0, array(
				'menu-item-object-id' => $id,
				'menu-item-object' => 'page',
				'menu-item-type' => 'post_type',
				'menu-item-status' => 'publish',
				'menu-item-title' => $title,
			) ) );
		}
		pll_save_post_translations( $pair );
		if ( pll_get_post( $pair['en'], 'fr' ) !== $pair['fr'] ) {
			throw new RuntimeException( 'The two pages must be translations.' );
		}
	}
	echo wp_json_encode( array( 'ids' => $ids, 'menus' => $menus ) );
	exit;
}

wp( 'lang=' . $language );
do_action( 'template_redirect' );
if ( is_user_logged_in() || pll_current_language() !== $language ) {
	throw new RuntimeException( 'The anonymous request must use the selected language.' );
}
$seed = json_decode( $argv[4], true, 16, JSON_THROW_ON_ERROR );
$targets = $seed['ids'][$language];
$sources = 'query' === $case ? $seed['ids']['en'] : $targets;
$lookups = array();
$late_calls = 0;

/**
 * Distinguish individual relationship reads from a batch for the same selected pages.
 *
 * @since 2026-12-26
 * @param array $args Native term query arguments.
 * @param string[] $taxonomies Requested taxonomies.
 * @return array Unchanged arguments so the observation never warms the cache.
 */
function skye_polylang_terms( $args, $taxonomies ) {
	global $case, $sources, $lookups;
	$ids = (array) ( $args['object_ids'] ?? array() );
	if ( ! in_array( 'post_translations', $taxonomies, true ) || ! array_intersect( $sources, $ids ) ) {
		return $args;
	}
	if ( 'menu' === $case || doing_action( 'parse_query' ) ) {
		$lookups[] = $ids;
	}
	return $args;
}

/**
 * Compare late priming against the same source IDs even after the provider has translated them.
 *
 * @since 2026-12-26
 * @param WP_Query $query Native secondary query.
 * @return void
 */
function skye_polylang_late( $query ) {
	global $sources, $selection, $late_calls;
	if ( $selection === $query ) {
		update_object_term_cache( $sources, 'page' );
		$late_calls++;
	}
}

add_filter( 'get_terms_args', 'skye_polylang_terms', 10, 2 );
if ( 'menu' === $case ) {
	$args = skye_navigation_args();
	$args['menu'] = $seed['menus'][$language];
	$args['echo'] = false;
	$probe = new Skye_Fixture_Menu_Terms( $targets );
	$start = get_num_queries();
	$html = 'early' === $mode ? $probe->render( $args ) : wp_nav_menu( $args );
	$sql = get_num_queries() - $start;
	remove_filter( 'get_terms_args', 'skye_polylang_terms', 10 );
	$expected = 'early' === $mode ? array( $targets ) : array_chunk( $targets, 1 );
	$document = new DOMDocument();
	$document->loadHTML( $html );
	$links = array();
	foreach ( $document->getElementsByTagName( 'a' ) as $link ) {
		$links[] = $link->getAttribute( 'href' );
	}
	if ( $links !== array_map( 'get_permalink', $targets ) ) {
		throw new RuntimeException( 'Each menu must link to the six selected pages in order.' );
	}
	$output = hash( 'sha256', $html );
} else {
	$selection = new WP_Query();
	$args = array( 'post_type' => 'page', 'post_status' => 'publish', 'orderby' => 'post__in', 'no_found_rows' => true, 'post__in' => $sources );
	if ( 'ids' === $case ) {
		$args['lang'] = $language;
		$args['fields'] = 'ids';
	}
	if ( 'late' === $mode ) {
		add_action( 'pre_get_posts', 'skye_polylang_late', 1 );
	}
	$start = get_num_queries();
	if ( 'early' === $mode ) {
		update_object_term_cache( $sources, 'page' );
	}
	$selected = $selection->query( $args );
	$sql = get_num_queries() - $start;
	if ( 'late' === $mode && 1 !== $late_calls ) {
		throw new RuntimeException( 'The late comparison must run on the selected query exactly once.' );
	}
	$expected = 'query' === $case && 'early' !== $mode ? array_chunk( $sources, 1 ) : array();
	$output = 'ids' === $case ? $selected : wp_list_pluck( $selected, 'ID' );
	if ( $output !== $targets ) {
		throw new RuntimeException( 'The native query must return all six pages in the expected language and order.' );
	}
}
if ( $lookups !== $expected ) {
	throw new RuntimeException( 'Unexpected relationship lookups for ' . $case . ': ' . wp_json_encode( $lookups ) );
}
echo wp_json_encode( array( 'sql' => $sql, 'lookups' => count( $lookups ), 'output' => $output ) );

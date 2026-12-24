<?php
/** Compare WordPress language, Open Graph and schema on the same disposable front page and its REST representations. */

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/fixtures/yoast-site.php';

/**
 * Supply a request language without installing language packs or changing site settings.
 *
 * @since 2026-12-24
 * @return string WordPress locale for this process.
 */
function skye_fixture_language() {
	return $GLOBALS['fixture_language'];
}

/**
 * Model a project that requires one regional value after Yoast has applied its fallback.
 * Explicit upstream language providers and unrelated territories retain their choices.
 *
 * @since 2026-12-24
 * @param string $value Open Graph value from the presenter.
 * @return string Approved regional value for this fixture or the unchanged provider value.
 */
function skye_fixture_regional_locale( $value ) {
	return 'de_DE' === $value && 'de_CH' === get_locale() && ! has_filter( 'wpseo_locale' ) ? 'de_CH' : $value;
}

/**
 * Reproduce an explicit upstream choice identical to Yoast's fallback so the distinction is observable.
 *
 * @since 2026-12-24
 * @return string Explicit locale for the provider case.
 */
function skye_fixture_explicit_locale() {
	return 'de_DE';
}

/**
 * Require exactly one locale in provider HTML and preserve the document language in the schema graph.
 *
 * @since 2026-12-24
 * @param string $surface Diagnostic name without fixture contents.
 * @param string $html Final head markup.
 * @param string|null $expected Expected locale, or null when Yoast is absent.
 * @param string $language HTML language tag for the page.
 * @return void
 * @throws RuntimeException When a presenter is missing, duplicated or changes the page language.
 */
function skye_check_locale_head( $surface, $html, $expected, $language ) {
	$tags = new WP_HTML_Tag_Processor( $html );
	$values = array();
	$languages = array();
	while ( $tags->next_tag() ) {
		if ( 'META' === $tags->get_tag() && 'og:locale' === $tags->get_attribute( 'property' ) ) {
			$values[] = $tags->get_attribute( 'content' );
		}
		if ( 'SCRIPT' === $tags->get_tag() && 'application/ld+json' === $tags->get_attribute( 'type' ) ) {
			$schema = json_decode( $tags->get_modifiable_text(), true, 64, JSON_THROW_ON_ERROR );
			$languages = array_merge( $languages, array_column( $schema['@graph'] ?? array(), 'inLanguage' ) );
		}
	}
	if ( $values !== ( null === $expected ? array() : array( $expected ) ) ) {
		throw new RuntimeException( $surface . ' has an unexpected number or value of og:locale tags.' );
	}
	if ( null !== $expected && array_unique( $languages ) !== array( $language ) ) {
		throw new RuntimeException( $surface . ' must retain the HTML language in schema.' );
	}
}

$cases = array(
	'native' => array( 'de_CH', 'de_DE' ),
	'regional' => array( 'de_CH', 'de_CH' ),
	'other-territory' => array( 'de_AT', 'de_DE' ),
	'other-language' => array( 'en_GB', 'en_GB' ),
	'early-provider' => array( 'de_CH', 'de_DE' ),
	'presenter-provider' => array( 'de_CH', 'de_DE' ),
);
$provider = defined( 'WPSEO_VERSION' );
if ( $provider && ! isset( $argv[2] ) ) {
	// Each locale needs a fresh presentation. Yoast memoizes the front page for the whole request.
	foreach ( array_keys( $cases ) as $scenario ) {
		$worker = proc_open( array( PHP_BINARY, __FILE__, '--require-yoast', $scenario ), array( STDIN, STDOUT, STDERR ), $pipes );
		if ( ! is_resource( $worker ) || 0 !== proc_close( $worker ) ) {
			throw new RuntimeException( 'Failed Yoast locale case ' . $scenario );
		}
	}
	exit;
}
$case = $argv[2] ?? 'native';
if ( ! isset( $cases[ $case ] ) ) {
	throw new RuntimeException( 'Unknown Yoast locale case.' );
}
list( $fixture_language, $expected_locale ) = $cases[ $case ];
$language = str_replace( '_', '-', $fixture_language );
add_filter( 'locale', 'skye_fixture_language' );
if ( 'early-provider' === $case ) {
	add_filter( 'wpseo_locale', 'skye_fixture_explicit_locale' );
}
if ( 'presenter-provider' === $case ) {
	add_filter( 'wpseo_og_locale', 'skye_fixture_explicit_locale' );
}
if ( 'native' !== $case && ! has_filter( 'wpseo_og_locale' ) ) {
	add_filter( 'wpseo_og_locale', 'skye_fixture_regional_locale', 1 );
}
$_SERVER['SERVER_NAME'] = wp_parse_url( home_url(), PHP_URL_HOST );
wp();
$page_id = get_queried_object_id();
if ( ! is_front_page() || ! $page_id || get_locale() !== $fixture_language || ! str_contains( get_language_attributes(), 'lang="' . $language . '"' ) ) {
	throw new RuntimeException( 'Expected the disposable static home page in the configured language.' );
}
ob_start();
wp_head();
skye_check_locale_head( 'wp_head', ob_get_clean(), $provider ? $expected_locale : null, $language );
$page = rest_do_request( '/wp/v2/pages/' . $page_id );
$fields = $page->get_data();
if ( 200 !== $page->get_status() || ( $fields['id'] ?? null ) !== $page_id ) {
	throw new RuntimeException( 'The public page REST route must return the same page.' );
}
if ( ! $provider ) {
	if ( array_intersect( array( 'yoast_head', 'yoast_head_json' ), array_keys( $fields ) ) ) {
		throw new RuntimeException( 'Skye must not invent Yoast fields.' );
	}
	echo "PASS Core language and absent Yoast metadata. Presenter cases require Yoast SEO.\n";
	exit;
}
$request = new WP_REST_Request( 'GET', '/yoast/v1/get_head' );
$request->set_param( 'url', home_url( '/' ) );
$head = rest_do_request( $request );
if ( 200 !== $head->get_status() ) {
	throw new RuntimeException( 'The Yoast REST endpoint must return the static home page head.' );
}
$data = (array) $head->get_data();
skye_check_locale_head( 'yoast_head', $fields['yoast_head'] ?? '', $expected_locale, $language );
skye_check_locale_head( 'get_head', $data['html'] ?? '', $expected_locale, $language );
foreach ( array( 'yoast_head_json' => $fields['yoast_head_json'] ?? array(), 'get_head' => $data['json'] ?? array() ) as $surface => $json ) {
	$languages = array_column( $json['schema']['@graph'] ?? array(), 'inLanguage' );
	if ( ( $json['og_locale'] ?? null ) !== $expected_locale || array_unique( $languages ) !== array( $language ) ) {
		throw new RuntimeException( $surface . ' JSON must agree with the presented locale and schema language.' );
	}
}
echo 'PASS Yoast locale ' . $case . ' on the front page and both REST routes.' . "\n";

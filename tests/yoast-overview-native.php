<?php
/** Compare saved Yoast input with rendered Skye post cards in an owned WordPress installation. */

use Rocketsky\Skye\Packages\ContentSources;

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 403 );
	exit;
}
$site = realpath( getenv( 'SKYE_SITE_ROOT' ) ?: '' );
$root = dirname( __DIR__ );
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
	throw new RuntimeException( 'Only the isolated Skye SQLite site with blocked transports may create overview records.' );
}

/**
 * Read the stored relationship in editorial order, including the deliberate empty-selection default.
 * A nonempty list without public posts must stay empty, even for an authenticated editor.
 *
 * @since 2026-12-24
 * @param int $page_id Owner of the relationship and its separate fallback.
 * @return WP_Post[] Unique accessible posts in the requested order.
 */
function overview_posts( $page_id ) {
	$ids = get_post_meta( $page_id, '_overview_selection', true );
	if ( array() === $ids ) {
		$ids = array( get_post_meta( $page_id, '_overview_default', true ) );
	}
	if ( ! is_array( $ids ) || ! array_filter( $ids ) ) {
		return array();
	}
	$posts = get_posts( array(
		'include' => $ids,
		'orderby' => 'post__in',
		'post_status' => 'publish',
		'has_password' => false,
	) );
	$visible = array();
	foreach ( $posts as $item ) {
		if ( 'allowed' === skye_content_access_state( $item->ID ) ) {
			$visible[] = $item;
		}
	}
	return $visible;
}

/**
 * Model a project mapper independently of the card template so an omitted image is observable.
 *
 * @since 2026-12-24
 * @param mixed $previous Earlier filter result for unrelated posts.
 * @param WP_Post $post Document supplied by the actual Yoast hook.
 * @return mixed Complete public selection for the fixture only, otherwise the earlier result.
 */
function overview_projection( $previous, $post ) {
	if ( $post->ID !== $GLOBALS['overview_page'] ) {
		return $previous;
	}
	$html = '';
	foreach ( overview_posts( $post->ID ) as $index => $item ) {
		$html .= get_the_post_thumbnail( $item, 'large', $index ? array( 'alt' => '' ) : array() );
		$html .= '<h2><a href="' . esc_url( get_permalink( $item ) ) . '">' . esc_html( get_the_title( $item ) ) . '</a></h2>';
		$html .= '<p>' . esc_html( get_the_excerpt( $item ) ) . '</p>';
	}
	return $html;
}

/**
 * Read ordered semantic tokens without depending on wrappers, image dimensions or attribute order.
 * Missing alt attributes remain null, distinct from deliberately empty decorative alternatives.
 *
 * @since 2026-12-24
 * @param string $html Actual card output or filtered analysis input.
 * @return array Ordered images, headings, links, paragraphs and nonempty text.
 */
function overview_tokens( $html ) {
	$tokens = array();
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_token() ) {
		$tag = $tags->get_tag();
		if ( in_array( $tag, array( 'ARTICLE', 'DIV' ), true ) ) {
			continue;
		}
		if ( $tags->is_tag_closer() ) {
			$tokens[] = '/' . $tag;
		} elseif ( 'IMG' === $tag ) {
			$tokens[] = array( 'image', $tags->get_attribute( 'src' ), $tags->get_attribute( 'alt' ) );
		} elseif ( 'A' === $tag ) {
			$tokens[] = array( 'link', $tags->get_attribute( 'href' ) );
		} elseif ( '#text' === $tags->get_token_type() ) {
			$text = trim( $tags->get_modifiable_text() );
			if ( '' !== $text ) {
				$tokens[] = $text;
			}
		} else {
			$tokens[] = $tag;
		}
	}
	return $tokens;
}

$fixture = json_decode( file_get_contents( __DIR__ . '/fixtures/yoast-overview.json' ), true, 16, JSON_THROW_ON_ERROR );
$ids = array();
$images = array();
$uploads = array();
$overview_page = 0;
$editor = '<p>EDITOR_ONLY</p>';
$form = '<form><input value="FORM_ONLY"></form>';
$original_user = get_current_user_id();
$png = file_get_contents( ABSPATH . WPINC . '/images/media/archive.png' );
wp_set_current_user( 1 );
try {
	$overview_page = wp_insert_post( array(
		'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Disposable overview', 'post_content' => $editor,
	) );
	if ( ! $overview_page ) {
		throw new RuntimeException( 'Could not create the disposable overview.' );
	}
	foreach ( $fixture['posts'] as $name => $record ) {
		$id = wp_insert_post( array(
			'post_title' => $record['title'], 'post_excerpt' => $record['excerpt'],
			'post_status' => $record['status'] ?? 'publish', 'post_password' => $record['password'] ?? '',
			'post_content' => $form,
		) );
		if ( ! $id ) {
			throw new RuntimeException( 'Could not create the linked post ' . $name );
		}
		$ids[ $name ] = $id;
		if ( get_post( $id )->post_content !== $form ) {
			throw new RuntimeException( 'The linked post must contain the form value before testing its exclusion.' );
		}
		$upload = wp_upload_bits( 'overview-' . $name . '.png', null, $png );
		if ( $upload['error'] ) {
			throw new RuntimeException( 'Could not upload the fixture image.' );
		}
		$uploads[ $name ] = $upload;
		$image = wp_insert_attachment( array(
			'post_title' => $name, 'post_mime_type' => 'image/png', 'post_status' => 'inherit',
		), $upload['file'], $id );
		if ( ! $image ) {
			throw new RuntimeException( 'Could not attach the fixture image.' );
		}
		$images[] = $image;
		if ( ! update_post_meta( $image, '_wp_attachment_image_alt', $record['alt'] ) || ! set_post_thumbnail( $id, $image ) ) {
			throw new RuntimeException( 'Could not assign the featured image and its alternative text.' );
		}
	}
	update_post_meta( $overview_page, '_overview_default', $ids['fallback'] );
	update_post_meta( $overview_page, ContentSources::META_KEY, 'builder' );
	add_filter( 'skye_yoast_analysis_content', 'overview_projection', 10, 2 );
	$finder = defined( 'WPSEO_VERSION' ) ? new WPSEO_Content_Images() : null;
	foreach ( $fixture['cases'] as $case => $scenario ) {
		$selection = array();
		foreach ( $scenario['selection'] as $key ) {
			$selection[] = $ids[ $key ];
		}
		update_post_meta( $overview_page, '_overview_selection', $selection );
		clean_post_cache( $overview_page );
		$page = get_post( $overview_page );
		if ( get_post_meta( $page->ID, '_overview_selection', true ) !== $selection || 'builder' !== ContentSources::analysis_source( $page ) ) {
			throw new RuntimeException( $case . ' did not retain the saved selection and source.' );
		}
		$expected = array();
		$sources = array();
		foreach ( $scenario['visible'] as $index => $key ) {
			$record = $fixture['posts'][ $key ];
			$sources[] = $uploads[ $key ]['url'];
			$expected[] = array( 'image', $uploads[ $key ]['url'], $index ? '' : $record['alt'] );
			array_push( $expected, 'H2', array( 'link', get_permalink( $ids[ $key ] ) ), $record['title'], '/A', '/H2' );
			array_push( $expected, 'P', $record['excerpt'], '/P' );
		}
		wp_set_current_user( 0 );
		$cards = '';
		foreach ( overview_posts( $page->ID ) as $index => $item ) {
			$article = skye_post_model( $item->ID );
			$article['date'] = ''; // This overview has no publication byline.
			if ( $index ) {
				$article['image'] = get_the_post_thumbnail( $item, 'large', array( 'alt' => '' ) );
			}
			$cards .= skye_component_html( 'posts', 'element', array( 'article' => $article ) );
		}
		wp_set_current_user( 1 );
		$input = apply_filters( 'wpseo_pre_analysis_post_content', $page->post_content, $page );
		if ( str_contains( $input, 'FORM_ONLY' ) || str_contains( $cards, 'FORM_ONLY' ) ) {
			throw new RuntimeException( $case . ' exposed a form value from a linked post.' );
		}
		$public = overview_tokens( $cards );
		if ( $public !== $expected ) {
			throw new RuntimeException( $case . ' rendered unexpected post cards or image alternatives.' );
		}
		$analysis = overview_tokens( $input );
		if ( $analysis !== $public ) {
			$position = 0;
			while ( isset( $public[ $position ] ) && $public[ $position ] === ( $analysis[ $position ] ?? null ) ) {
				++$position;
			}
			throw new RuntimeException( sprintf(
				'%s Yoast input differs at token %d. Expected %s, received %s.',
				$case, $position + 1, wp_json_encode( $public[ $position ] ?? null ), wp_json_encode( $analysis[ $position ] ?? null )
			) );
		}
		if ( $finder && $finder->get_images( $page->ID, $page ) !== $sources ) {
			throw new RuntimeException( $case . ' Yoast image discovery differs from the displayed images.' );
		}
	}
	update_post_meta( $overview_page, ContentSources::META_KEY, 'editor' );
	if ( apply_filters( 'wpseo_pre_analysis_post_content', $page->post_content, $page ) !== $editor ) {
		throw new RuntimeException( 'The active editor must replace the entire overview.' );
	}
	update_post_meta( $overview_page, ContentSources::META_KEY, 'builder' );
	if ( apply_filters( 'wpseo_pre_analysis_post_content', $page->post_content, $page ) !== $input ) {
		throw new RuntimeException( 'Returning to the builder must restore the last selection.' );
	}
} finally {
	remove_filter( 'skye_yoast_analysis_content', 'overview_projection', 10 );
	foreach ( $images as $image ) {
		wp_delete_attachment( $image, true );
	}
	foreach ( $uploads as $upload ) {
		if ( is_file( $upload['file'] ) ) {
			wp_delete_file( $upload['file'] );
		}
	}
	foreach ( array_filter( array_merge( $ids, array( $overview_page ) ) ) as $id ) {
		wp_delete_post( $id, true );
	}
	wp_set_current_user( $original_user );
}
foreach ( array_merge( $ids, $images, array( $overview_page ) ) as $id ) {
	if ( get_post( $id ) ) {
		throw new RuntimeException( 'A disposable overview record was not removed.' );
	}
}
echo 'PASS ' . count( $fixture['cases'] ) . ' saved overviews and editor switch, ' . ( $finder ? 'including native Yoast image discovery.' : 'Core hooks only.' ) . "\n";

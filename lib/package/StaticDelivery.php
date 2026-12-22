<?php
/** Deliver explicitly reviewed static assets through native WordPress registrations and filters. */

namespace Rocketsky\Skye\Packages;

use Rocketsky\Skye\Packages\Assets\LocalAssets;

require_once __DIR__ . '/assets/LocalAssets.php';
require_once __DIR__ . '/assets/FullCss.php';

/** Provide an opt-in static boundary without parsing or caching public HTML. */
final class StaticDelivery {
	/** @var bool One resolved footer queue may install at most one reviewed bundle. */
	private $prepared = false;

	/**
	 * Observe the final native footer order and individual native stylesheet links.
	 *
	 * No optimization is active without a project-supplied reviewed plan. Native
	 * inline scripts, translations, nonce data and form submissions remain uncached.
	 *
	 * @since 3.1.0
	 * @return void
	 */
	public function __construct() {
		add_filter( 'print_scripts_array', array( $this, 'prepare_scripts' ), PHP_INT_MAX );
		add_filter( 'style_loader_tag', array( $this, 'inline_style' ), 120, 4 );
	}

	/**
	 * Replace reviewed sources only after Core resolves their actual footer order.
	 *
	 * Earlier member handles become native source-less aliases. The last original
	 * carrier receives the immutable complete bundle and keeps its native strategy,
	 * dependencies, identity and inline-before metadata. The ordered, contiguous
	 * footer group and its source hashes must match the reviewed plan. Ambiguous
	 * script scope, timing or output filters keep the complete native output.
	 *
	 * @since 3.1.0
	 * @param array $to_do Native resolved handles, returned without reordering.
	 * @return array Unchanged native queue; unsupported plans retain all sources.
	 */
	public function prepare_scripts( $to_do ) {
		if ( $this->prepared || ! is_array( $to_do ) || ! doing_action( 'wp_print_footer_scripts' ) ||
			! has_filter( 'skye_static_script_bundle' ) || ! self::public_request() ) {
			return $to_do;
		}
		$plan = apply_filters( 'skye_static_script_bundle', false );
		if ( ! is_array( $plan ) || ( $plan['native_deferred_initialization'] ?? false ) !== true ||
			! is_array( $plan['sources'] ?? null ) || count( $plan['sources'] ) < 2 || count( $plan['sources'] ) > 16 ) {
			return $to_do;
		}
		$scripts = wp_scripts();
		if ( $scripts->do_concat || ! $this->known_script_filters() ) {
			return $to_do;
		}
		$ordered = array_keys( $plan['sources'] );
		$offset = array_search( $ordered[0], array_values( $to_do ), true );
		if ( $offset === false || array_slice( $to_do, $offset, count( $ordered ) ) !== $ordered || end( $ordered ) !== ( $plan['carrier'] ?? '' ) ) {
			return $to_do;
		}
		foreach ( array_diff( array_merge( $to_do, $scripts->done ), $ordered ) as $handle ) {
			if ( array_intersect( $scripts->registered[$handle]->deps ?? array(), $ordered ) ) {
				return $to_do;
			}
		}
		$registrations = array();
		$source_hashes = array();
		$bytes = '';
		foreach ( $ordered as $handle ) {
			$descriptor = $plan['sources'][$handle];
			$item = $scripts->registered[$handle] ?? null;
			if ( ! self::matches( $item, $descriptor ) || in_array( $handle, $scripts->done, true ) ||
				(int) $scripts->get_data( $handle, 'group' ) !== 1 || ( $scripts->groups[$handle] ?? null ) !== 1 ||
				$scripts->get_data( $handle, 'strategy' ) !== 'defer' || ! empty( $item->textdomain ) ||
				isset( $scripts->args[$handle] ) || array_diff( array_keys( $item->extra ), array( 'group', 'strategy', 'data', 'before' ) ) ||
				! is_string( $descriptor['sha256'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $descriptor['sha256'] ) ) {
				return $to_do;
			}
			$source = LocalAssets::read( $descriptor['url'], 'js' );
			if ( ! $source || $source['sha256'] !== $descriptor['sha256'] || ! self::allows_shared_prologue( $source['bytes'] ) ) {
				return $to_do;
			}
			$registrations[$handle] = clone $item;
			$source_hashes[$handle] = $source['sha256'];
			// Keep original public source/license bytes; delimiters only protect ASI.
			$bytes .= ";\n" . $source['bytes'] . "\n";
		}
		$carrier = $plan['carrier'];
		$bundle = LocalAssets::publish_script( $bytes, $source_hashes );
		if ( ! $bundle ) {
			return $to_do;
		}
		foreach ( $registrations as $handle => $item ) {
			wp_deregister_script( $handle );
			wp_register_script( $handle, $handle === $carrier ? $bundle['url'] : false, $item->deps, $item->ver, array( 'in_footer' => true ) );
			foreach ( $item->extra as $key => $value ) {
				if ( $key === 'strategy' && $handle !== $carrier ) {
					continue; // Core forbids a loading strategy on a source-less alias.
				}
				wp_script_add_data( $handle, $key, $value );
			}
		}
		$this->prepared = true;
		return $to_do;
	}

	/**
	 * Require known native tag behavior and the final position in queue filtering.
	 *
	 * WordPress's Interactivity API adds attributes only to modules. Skye's own
	 * CDN mapper changes only the source URL. Other callbacks can change the
	 * per-handle output, so give them the original queue, registrations and tags.
	 *
	 * @since 2026-12-23
	 * @return bool Whether native classic script handling remains predictable.
	 */
	private function known_script_filters() {
		global $wp_filter;
		if ( has_filter( 'script_loader_tag' ) || has_filter( 'wp_inline_script_attributes' ) ) {
			return false;
		}
		$queue_callbacks = $wp_filter['print_scripts_array']->callbacks[PHP_INT_MAX] ?? array();
		$last = end( $queue_callbacks );
		if ( ( $last['function'] ?? null ) !== array( $this, 'prepare_scripts' ) ) {
			return false;
		}
		foreach ( array( 'script_loader_src' => array( DeliverySettings::class, 'map', 90 ),
			'wp_script_attributes' => array( 'WP_Interactivity_API', 'add_load_on_client_navigation_attribute_to_script_modules', 10 ) ) as $hook => $known ) {
			foreach ( $wp_filter[$hook]->callbacks ?? array() as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'] ?? null;
					if ( $priority !== $known[2] || ( $callback['accepted_args'] ?? null ) !== 1 ||
						! is_array( $function ) || ! is_object( $function[0] ?? null ) ||
						get_class( $function[0] ) !== $known[0] || ( $function[1] ?? null ) !== $known[1] ) {
						return false;
					}
				}
			}
		}
		return true;
	}

	/**
	 * Refuse a standalone script prologue whose semantics could change in a bundle.
	 *
	 * Skip only leading whitespace, BOM and ordinary comments. An initial string
	 * may start a directive prologue, including directives preceding use strict.
	 * The review bound to the source hash covers other per-file semantics.
	 *
	 * @since 2026-12-23
	 * @param string $bytes Exact reviewed source bytes.
	 * @return bool Whether the leading source bytes admit a shared script scope.
	 */
	private static function allows_shared_prologue( $bytes ) {
		if ( preg_match( '~\A(?:[\p{Zs}\t\n\v\f\r\x{2028}\x{2029}\x{FEFF}]++|//[^\r\n\x{2028}\x{2029}]*+|/\*.*?\*/)*+~su', $bytes, $prefix ) !== 1 ) {
			return false;
		}
		$start = substr( $bytes, strlen( $prefix[0] ), 4 );
		return $start !== '' && ! in_array( $start[0], array( "'", '"' ), true ) &&
			! str_starts_with( $start, '#!' ) && ! str_starts_with( $start, '<!--' ) && ! str_starts_with( $start, '-->' );
	}

	/**
	 * Inline one complete verified stylesheet at its native cascade position.
	 *
	 * Existing native inline rules remain Core-owned and separate. Unknown link
	 * attributes, RTL/conditional variants, imports or unsupported URLs retain the
	 * original link; no selector subset or critical viewport is guessed here.
	 *
	 * @since 3.1.0
	 * @param string $tag Native link serialization after earlier filters.
	 * @param string $handle Native stylesheet handle.
	 * @param string $href Final native delivery URL.
	 * @param string $media Native media condition, retained on the style element.
	 * @return string Complete style serialization or the untouched native link.
	 */
	public function inline_style( $tag, $handle, $href, $media ) {
		if ( ! has_filter( 'skye_inline_stylesheets' ) || ! self::public_request() || ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return $tag;
		}
		$plan = apply_filters( 'skye_inline_stylesheets', array() );
		$item = wp_styles()->registered[$handle] ?? null;
		if ( ! is_array( $plan ) || ! isset( $plan[$handle] ) || ! self::matches( $item, $plan[$handle] ) ||
			array_intersect( array_keys( $item->extra ), array( 'rtl', 'conditional', 'alt', 'title', 'path', 'inlined_src' ) ) ) {
			return $tag;
		}
		$processor = new \WP_HTML_Tag_Processor( $tag );
		if ( ! $processor->next_tag( 'LINK' ) || $processor->get_attribute( 'rel' ) !== 'stylesheet' ||
			$processor->get_attribute( 'href' ) !== $href || $processor->get_attribute( 'id' ) !== $handle . '-css' ||
			array_diff( $processor->get_attribute_names_with_prefix( '' ), array( 'id', 'rel', 'href', 'media', 'type' ) ) ) {
			return $tag;
		}
		if ( $processor->next_tag() ) {
			return $tag;
		}
		$source = LocalAssets::read( $plan[$handle]['url'], 'css' );
		$css = $source ? LocalAssets::inline_css( $source ) : false;
		if ( $css === false ) {
			return $tag;
		}
		$style = new \WP_HTML_Tag_Processor( '<style></style>' );
		$style->next_tag();
		$style->set_attribute( 'id', $handle . '-css' );
		$style->set_attribute( 'media', $media );
		$style->set_modifiable_text( "\n" . $css . "\n" );
		return $style->get_updated_html() . "\n";
	}

	/**
	 * Check explicit version/source/dependency contracts before replacing delivery.
	 *
	 * Relative native source paths are accepted only when their exact URL path
	 * agrees with the caller's canonical source. No prefix matching is used.
	 *
	 * @since 3.1.0
	 * @param object|null $item Actual registered native dependency.
	 * @param mixed $descriptor Explicit url/version/dependencies descriptor.
	 * @return bool Whether the complete documented registration matches.
	 */
	private static function matches( $item, $descriptor ) {
		if ( ! is_object( $item ) || ! is_array( $descriptor ) || ! is_string( $descriptor['url'] ?? null ) ||
			! array_key_exists( 'version', $descriptor ) || ! is_array( $descriptor['dependencies'] ?? null ) ) {
			return false;
		}
		return in_array( apply_filters( 'skye_canonical_asset_url', $item->src ), array( $descriptor['url'], wp_parse_url( $descriptor['url'], PHP_URL_PATH ) ), true ) &&
			$item->ver === $descriptor['version'] && $item->deps === $descriptor['dependencies'];
	}

	/**
	 * Exclude authenticated, writing, API, protected and special frontend contexts.
	 *
	 * @since 3.1.0
	 * @return bool Whether this is an ordinary anonymous public GET request.
	 */
	public static function public_request() {
		return did_action( 'wp' ) && ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) === 'GET' && empty( $_POST ) &&
			Performance::public_form_asset_request() && ( ! function_exists( 'skye_content_access_state' ) || skye_content_access_state() === 'allowed' );
	}
}

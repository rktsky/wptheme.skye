<?php
/** Prepare classic-theme presentation data and scoped native Bootstrap navigation. */

/**
 * Check native passwords and optional Members rules before exposing custom fields.
 *
 * All custom presentation paths share this boundary; native the_content() still
 * supplies the corresponding password form or plugin denial message.
 *
 * @since 3.0.0
 * @param int $post_id Post identity, or zero for the current loop post.
 * @return string One of allowed, password or members.
 */
function skye_content_access_state( $post_id = 0 ) {
	$post_id = $post_id ?: get_the_ID();
	if ( ! $post_id ) {
		return 'allowed';
	}
	if ( function_exists( 'members_can_current_user_view_post' ) && ! members_can_current_user_view_post( $post_id ) ) {
		return 'members';
	}
	if ( post_password_required( $post_id ) ) {
		return 'password';
	}
	return 'allowed';
}

/**
 * Resolve the existing site identity without generating attachment markup.
 *
 * Login and frontend presentation share one native/legacy logo producer, while
 * callers that need only the URL avoid generating a complete responsive image.
 * No content or theme options are changed by this read-only resolver.
 *
 * @since 3.4.0
 * @return array{name:string,url:string,logo:string,attachment_id:int} Raw identity; escape at output.
 */
function skye_brand_identity() {
	$logo = '';
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$logo = get_image( $logo_id, 'full' ) ?: '';
	} else {
		$value = get( 'theme_logo', 'theme_options' );
		if ( is_array( $value ) ) {
			$logo_id = isset( $value['ID'] ) ? (int) $value['ID'] : 0;
			$logo = $logo_id ? ( get_image( $logo_id ) ?: '' ) : ( $value['url'] ?? '' );
		} elseif ( is_numeric( $value ) ) {
			$logo_id = (int) $value;
			$logo = get_image( $logo_id ) ?: '';
		} elseif ( is_string( $value ) ) {
			$logo = $value;
		}
	}
	return array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'logo' => is_string( $logo ) ? $logo : '', 'attachment_id' => $logo_id );
}

/**
 * Prepare the existing frontend identity without making ACF a rendering dependency.
 *
 * Native custom logos keep precedence over legacy values. The shared resolver
 * leaves the original frontend image attributes and component contract intact.
 *
 * @since 3.0.0
 * @return array{name:string,url:string,logo:string,image:string} Escaped by the brand template.
 */
function skye_brand_model() {
	$identity = skye_brand_identity();
	return array( 'name' => $identity['name'], 'url' => $identity['url'], 'logo' => $identity['logo'], 'image' => $identity['attachment_id'] ? wp_get_attachment_image( $identity['attachment_id'], 'full', false, array( 'class' => 'custom-logo', 'alt' => $identity['name'] ) ) : '' );
}

/**
 * Prepare a page heading without reading restricted custom-field content.
 *
 * Legacy title overrides remain plain text, and lead markup has a native KSES
 * boundary at output. Unknown header types keep the complete simple fallback.
 *
 * @since 3.0.0
 * @return array{title:string,lead:string,type:string,breadcrumbs:bool} Header context.
 */
function skye_page_header_model() {
	$header = array( 'title' => Rocketsky\Skye\Titles\title(), 'lead' => '', 'type' => 'simple', 'breadcrumbs' => false );
	if ( ! is_singular() || 'allowed' !== skye_content_access_state( get_queried_object_id() ) ) {
		return $header;
	}
	$value = function_exists( 'get_field' ) ? get_field( 'pageheader', get_queried_object_id() ) : get( 'pageheader', get_queried_object_id() );
	if ( ! is_array( $value ) ) {
		return $header;
	}
	if ( ! empty( $value['override'] ) && 'false' !== $value['override'] && is_string( $value['title'] ?? null ) ) {
		$header['title'] = $value['title'];
	}
	$header['lead'] = is_string( $value['lead'] ?? null ) ? $value['lead'] : '';
	$header['breadcrumbs'] = 'show' === ( $value['breadcrumbs'] ?? '' );
	$type = is_string( $value['type'] ?? null ) ? $value['type'] : '';
	if ( preg_match( '/^[a-zA-Z0-9_-]+$/D', $type ) && locate_template( 'components/pageheader/' . $type . '.php', false, false ) ) {
		$header['type'] = $type;
	}
	return $header;
}

/**
 * Prepare a bounded post-card context with a shared content-access boundary.
 *
 * Excerpts, custom fields, images and author data are omitted when restricted.
 * WordPress supplies image markup so responsive sizes and image filters apply.
 *
 * @since 3.0.0
 * @param int $post_id Native post identity.
 * @return array Post presentation values; templates never query another entity.
 */
function skye_post_model( $post_id ) {
	$model = skye_post_meta_model( $post_id );
	$model['id'] = (int) $post_id;
	$model['url'] = get_permalink( $post_id );
	$model['title'] = get_the_title( $post_id );
	$model['excerpt'] = $model['allowed'] ? ( get_excerpt( $post_id ) ?: '' ) : '';
	$model['image'] = $model['allowed'] ? get_the_post_thumbnail( $post_id, 'large' ) : '';
	return $model;
}

/**
 * Prepare only accessible post metadata, avoiding unused image/excerpt work.
 *
 * Single-post headers and archive cards share this contract without forcing a
 * full card's native responsive image generation into the metadata-only path.
 *
 * @since 3.0.0
 * @param int $post_id Native post identity.
 * @return array{date:string,datetime:string,author:string,allowed:bool} Display data.
 */
function skye_post_meta_model( $post_id ) {
	$allowed = 'allowed' === skye_content_access_state( $post_id );
	return array(
		'date' => $allowed ? get_the_date( '', $post_id ) : '',
		'datetime' => $allowed ? get_post_time( 'c', true, $post_id ) : '',
		'author' => $allowed ? get_the_author_meta( 'display_name', get_post_field( 'post_author', $post_id ) ) : '',
		'allowed' => $allowed,
	);
}

/**
 * Describe native menu arguments instead of caching visitor-specific HTML.
 *
 * Scoped public filters adapt the standard walker to Bootstrap 6 Alpha without editing
 * the bundled third-party walker, whose version resolver lacks a return value.
 *
 * @since 3.0.0
 * @param string $location Registered theme menu location.
 * @return array Native wp_nav_menu() arguments with the theme-specific marker.
 */
function skye_navigation_args( $location = 'primary_navigation' ) {
	return array( 'theme_location' => $location, 'container' => false, 'menu_class' => 'nav navbar-nav', 'depth' => 2, 'fallback_cb' => false, 'skye_bootstrap' => true );
}

/**
 * Adapt native list-item classes to Bootstrap 6 without losing native state.
 *
 * Core uses menu-item on LI elements, while Bootstrap 6 reserves that class for
 * full-width interactive controls. Only marked theme menus replace the exact
 * base class; current/ancestor/provider classes remain native and unchanged.
 *
 * @since 3.0.0
 * @param string[] $classes Native menu-item classes.
 * @param WP_Post $item Native menu item.
 * @param object $args Native menu arguments.
 * @param int $depth Zero-based nesting depth.
 * @return string[] Combined native and Bootstrap classes.
 */
function skye_navigation_item_classes( $classes, $item, $args, $depth ) {
	if ( empty( $args->skye_bootstrap ) ) {
		return $classes;
	}
	foreach ( $classes as $index => $class ) {
		if ( 'menu-item' === $class ) {
			$classes[$index] = 'skye-menu-item';
		}
	}
	$classes[] = 0 === $depth ? 'nav-item' : 'menu-item-container';
	if ( in_array( 'menu-item-has-children', $classes, true ) ) {
		$classes[] = 'skye-menu-parent';
	}
	return array_unique( $classes );
}
add_filter( 'nav_menu_css_class', 'skye_navigation_item_classes', 20, 4 );

/**
 * Apply Bootstrap dropdown attributes without removing native aria-current state.
 *
 * Parent links remain real destinations; a separate accessible toggle is added
 * after their native markup instead of preventing navigation to the parent page.
 *
 * @since 3.0.0
 * @param array $attributes Native link attributes.
 * @param WP_Post $item Native menu item.
 * @param object $args Native menu arguments.
 * @param int $depth Zero-based nesting depth.
 * @return array Native attributes with scoped Bootstrap link classes.
 */
function skye_navigation_link_attributes( $attributes, $item, $args, $depth ) {
	if ( empty( $args->skye_bootstrap ) ) {
		return $attributes;
	}
	$attributes['class'] = trim( ( $attributes['class'] ?? '' ) . ( 0 === $depth ? ' nav-link' : ' menu-item' ) );
	return $attributes;
}
add_filter( 'nav_menu_link_attributes', 'skye_navigation_link_attributes', 20, 4 );

/**
 * Add a sibling dropdown button so keyboard users can open submenus independently.
 *
 * Native item output is retained and the button is rendered by the component
 * loader, keeping regular HTML outside PHP string concatenation.
 *
 * @since 3.0.0
 * @param string $output Native menu item HTML.
 * @param WP_Post $item Native menu item.
 * @param int $depth Zero-based nesting depth.
 * @param object $args Native menu arguments.
 * @return string Original output plus a Bootstrap toggle when children exist.
 */
function skye_navigation_dropdown_toggle( $output, $item, $depth, $args ) {
	if ( empty( $args->skye_bootstrap ) || 0 !== $depth || ! in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		return $output;
	}
	return $output . skye_component_html( 'navigation/toggle', false, array( 'label' => sprintf( __( 'Open submenu for %s', 'skye' ), wp_strip_all_tags( $item->title ) ) ) );
}
add_filter( 'walker_nav_menu_start_el', 'skye_navigation_dropdown_toggle', 20, 4 );

/**
 * Mark native submenus for Bootstrap without affecting other theme/plugin menus.
 *
 * @since 3.0.0
 * @param string[] $classes Native submenu classes.
 * @param object $args Native menu arguments.
 * @return string[] Combined native and Bootstrap submenu classes.
 */
function skye_navigation_submenu_classes( $classes, $args ) {
	if ( ! empty( $args->skye_bootstrap ) ) {
		$classes[] = 'menu';
	}
	return array_unique( $classes );
}
add_filter( 'nav_menu_submenu_css_class', 'skye_navigation_submenu_classes', 20, 2 );

/**
 * Render the selected view behind one password/Members boundary.
 *
 * This also protects custom pagebuilder templates before any ACF row is loaded.
 *
 * @since 3.0.0
 * @return void
 */
function skye_render_main_view() {
	$templates = new Rocketsky\Skye\Packages\Templates();
	$template = is_singular() && 'allowed' !== skye_content_access_state( get_queried_object_id() )
		? locate_template( 'views/restricted.php', false, false ) : $templates->template();
	if ( $template ) {
		include $template;
	}
}

/**
 * Render only the chosen native or ACF source through existing component overrides.
 *
 * Unmanaged missing/unknown ACF profiles retain native fallback. An explicit
 * builder stays bound even when its provider or layouts are missing, so an
 * inactive editor cannot become public. Access precedes custom-field reads.
 * Native fallback has its own component and cannot re-enter source dispatch.
 *
 * @since 3.0.0
 * @since 3.5.0 Honors the independent source choice and strict saved-builder boundary.
 * @return void
 */
function skye_render_pagebuilder() {
	if ( 'allowed' !== skye_content_access_state() ) {
		get_component( 'page/native' );
		return;
	}
	if ( class_exists( Rocketsky\Skye\Packages\ContentSources::class ) && Rocketsky\Skye\Packages\ContentSources::mode() !== 'builder' ) {
		get_component( 'page/native' );
		return;
	}
	$field_name = 'pagebuilder';
	$bound_builder = false;
	$post = get_post( get_the_ID() );
	if ( $post instanceof WP_Post && class_exists( Rocketsky\Skye\Packages\ContentSources::class ) ) {
		$config = Rocketsky\Skye\Packages\ContentSources::configuration( $post );
		$field_name = $config['name'] ?? 'pagebuilder';
		$bound_builder = Rocketsky\Skye\Packages\ContentSources::analysis_source( $post ) === 'builder';
		if ( get_post_meta( $post->ID, Rocketsky\Skye\Packages\ContentSources::META_KEY, true ) === 'builder' ) {
			$field = Rocketsky\Skye\Packages\ContentSources::field( $post );
			if ( ! $field ) {
				return;
			}
			$field_name = $field['key'];
		}
	}
	$rendered = false;
	if ( function_exists( 'have_rows' ) && have_rows( $field_name ) ) {
		$stored_rows = skye_sparse_builder_rows( $field_name, $post );
		$stored_keys = array_keys( $stored_rows );
		$formatted_rows = null;
		$position = 0;
		while ( have_rows( $field_name ) ) {
			$raw_row = the_row();
			$layout = get_row_layout();
			$row = get_row( true );
			$stored_key = $stored_keys[$position++] ?? null;
			if ( $stored_key !== null && $stored_rows[$stored_key] === $raw_row ) {
				// Run native formatting first so a cold loop keeps its original cache order.
				if ( $formatted_rows === null ) {
					$formatted = get_field( $field_name, $post->ID );
					$formatted_rows = is_array( $formatted ) && array_keys( $formatted ) === $stored_keys ? $formatted : array();
				}
				$stored_row = $formatted_rows[$stored_key] ?? null;
				if ( is_array( $stored_row ) && ( $stored_row['acf_fc_layout'] ?? null ) === $layout ) {
					$row = $stored_row;
				}
			}
			$rendered = get_component( 'pagebuilder', $layout, array( 'row' => $row ) ) || $rendered;
		}
	}
	if ( ! $rendered && ! $bound_builder ) {
		get_component( 'page/native' );
	}
}

/**
 * Read active builder rows whose original keys differ from the native loop index.
 *
 * The native loop still controls visibility and the current row. ACF can reuse
 * a previously formatted root field with sparse keys after it has reindexed its
 * loop. Keep the original keys for the explicit component context in that case.
 * This only reads the current accessible post and does not change ACF's loop.
 *
 * @since 2026-12-22
 * @param string        $field_name Native field name or bound field key.
 * @param WP_Post|null $post Current document selected by the dispatcher.
 * @return array Active raw rows with their original keys, or an empty array.
 */
function skye_sparse_builder_rows( $field_name, $post ) {
	if ( ! $post instanceof WP_Post || ! function_exists( 'get_field_object' ) || ! function_exists( 'get_field' ) ) {
		return array();
	}
	$field = get_field_object( $field_name, $post->ID, false );
	$rows = $field['value'] ?? null;
	return ( $field['type'] ?? null ) === 'flexible_content' && is_array( $rows ) && ! array_is_list( $rows ) ? $rows : array();
}

/**
 * Prepare native menu output for the enhanced navbar and a complete no-JS path.
 *
 * Each output is request-scoped, preserving plugin/language/current-page state.
 * The fallback deliberately omits interactive Bootstrap menu classes so all
 * nested links remain reachable when no JavaScript has enhanced the page.
 *
 * @since 3.0.0
 * @return array Native serializer output; optional mobile/options keys enable the parent standard.
 */
function skye_navigation_model() {
	$args = skye_navigation_args();
	$args['echo'] = false;
	$html = wp_nav_menu( $args );
	$args['skye_bootstrap'] = false;
	$args['menu_id'] = 'skye-navigation-fallback';
	$args['menu_class'] = 'skye-menu-fallback';
	$mobile_options = class_exists( 'Rocketsky\\Skye\\Packages\\MobileNavigation' ) && Rocketsky\Skye\Packages\MobileNavigation::enabled()
		? Rocketsky\Skye\Packages\MobileNavigation::model() : null;
	if ( $mobile_options !== null ) {
		$args['depth'] = 0;
		$args = Rocketsky\Skye\Packages\MobileNavigation::menu_args( $args, $mobile_options['id'] . '-fallback' );
	}
	$fallback = wp_nav_menu( $args );
	$result = array( 'html' => is_string( $html ) ? $html : '', 'fallback' => is_string( $fallback ) ? $fallback : '' );
	if ( $mobile_options !== null ) {
		$args['menu_class'] = 'skye-navigation-menu';
		$args = Rocketsky\Skye\Packages\MobileNavigation::menu_args( $args, $mobile_options['id'] . '-mobile' );
		$mobile = wp_nav_menu( $args );
		$result['mobile'] = is_string( $mobile ) ? $mobile : '';
		$result['mobile_options'] = $mobile_options;
	}
	return $result;
}

/**
 * Render native comments through a small loader adapter after access checks.
 *
 * WordPress prepares the real comment query/global contracts; the adapter then
 * loads the HTML component through the same explicit theme loader as other UI.
 *
 * @since 3.0.0
 * @return void
 */
function skye_render_comments() {
	if ( 'allowed' === skye_content_access_state() && ( comments_open() || get_comments_number() ) ) {
		comments_template( '/templates/comments.php' );
	}
}

/**
 * Obtain optional provider breadcrumb markup without making it a dependency.
 *
 * Only the installed provider serializes this HTML; templates do not rebuild
 * its hierarchy or issue duplicate breadcrumb data queries.
 *
 * @since 3.0.0
 * @return string Provider-owned HTML, or an empty string when unavailable.
 */
function skye_breadcrumbs_html() {
	return function_exists( 'yoast_breadcrumb' ) ? (string) yoast_breadcrumb( '', '', false ) : '';
}

/**
 * Capture the registered footer through the native WordPress widget renderer.
 *
 * The view receives only ready HTML; widget selection and callback execution stay
 * in this library. Empty sidebars produce no placeholder, and callback failures
 * restore the caller's buffer depth instead of leaking partial footer markup.
 *
 * @since 3.0.0
 * @return string Native widget serializer output, or an empty string when inactive.
 * @throws Throwable Propagates widget failures after cleaning owned buffers.
 */
function skye_footer_sidebar_html() {
	if ( ! is_active_sidebar( 'sidebar-footer' ) ) {
		return '';
	}
	$level = ob_get_level();
	ob_start();
	try {
		dynamic_sidebar( 'sidebar-footer' );
		return ob_get_clean();
	} finally {
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}
	}
}

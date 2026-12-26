<?php
/** Test the interval between Core loading known menu targets and resolving their permalinks. */

final class Skye_Fixture_Menu_Terms {
	private bool $started = false;

	/**
	 * Keep each render independent, using only the menu seed known to the caller.
	 *
	 * @since 2026-12-26
	 * @param int[] $targets Candidate target IDs from the disposable fixture.
	 * @return void
	 */
	public function __construct( private readonly array $targets ) {
	}

	/**
	 * Warm public pages once, without fetching a missing post or overriding another provider.
	 *
	 * @since 2026-12-26
	 * @param object|null $previous Earlier provider result, if any.
	 * @param object $item Native item before WordPress computes its URL.
	 * @return object|null Unchanged filter input.
	 */
	public function prime( $previous, $item ) {
		if ( null !== $previous || $this->started || 'nav_menu_item' !== ( $item->post_type ?? '' ) ) {
			return $previous;
		}
		$this->started = true;
		$pages = array();
		foreach ( wp_cache_get_multiple( $this->targets, 'posts' ) as $id => $post ) {
			if ( $id === ( $post->ID ?? null ) && 'page' === ( $post->post_type ?? null ) &&
				'publish' === ( $post->post_status ?? null ) && '' === ( $post->post_password ?? null ) ) {
				$pages[] = $id;
			}
		}
		if ( $pages ) {
			update_object_term_cache( $pages, 'page' );
		}
		return $previous;
	}

	/**
	 * Limit the experiment to one native menu so later renders keep their own context.
	 *
	 * @since 2026-12-26
	 * @param array $args Native, non-echoing Skye menu arguments.
	 * @return string|false|null Original output, including an unavailable menu.
	 */
	public function render( $args ) {
		$filter = array( $this, 'prime' );
		add_filter( 'pre_wp_setup_nav_menu_item', $filter, 10, 2 );
		try {
			return wp_nav_menu( $args );
		} finally {
			remove_filter( 'pre_wp_setup_nav_menu_item', $filter, 10 );
		}
	}
}

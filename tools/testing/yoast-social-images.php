<?php
/** Inspect saved Yoast image choices from a bootstrapped WordPress CLI session. */

if ( 'cli' !== PHP_SAPI || ! defined( 'ABSPATH' ) ) {
	http_response_code( 403 );
	exit;
}

/**
 * Check each saved preview separately because a valid ID can hide an obsolete URL in public tags.
 * The report contains no paths or editorial data. It never fetches URLs or updates metadata.
 *
 * @since 2026-12-24
 * @param int $post_id Existing post the current CLI user can edit.
 * @return string[] Status by channel, keyed by opengraph and twitter.
 * @throws RuntimeException When the requested post cannot be inspected.
 */
function skye_check_yoast_social_images( int $post_id ): array {
	if ( $post_id < 1 || ! get_post( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		throw new RuntimeException( 'Select an existing post and a user who can edit it.' );
	}
	$result = array();
	foreach ( array( 'opengraph', 'twitter' ) as $channel ) {
		$key = '_yoast_wpseo_' . $channel . '-image';
		$result[ $channel ] = skye_yoast_image_status( get_post_meta( $post_id, $key, true ), get_post_meta( $post_id, $key . '-id', true ) );
	}
	return $result;
}

/**
 * Restrict format comparisons to a verified local attachment and a sibling with the same stem.
 * Use the configured site root because filters can add a language path to public home links.
 * Only a known image suffix can come from the preview URL. A missing sibling warrants a visual
 * check against the previous image, as filenames alone cannot establish editorial intent.
 *
 * @since 2026-12-24
 * @param mixed $saved Preview URL from the editor.
 * @param mixed $id Saved attachment ID.
 * @return string unset, review, attachment-unavailable, dimension-mismatch, current or missing-format.
 */
function skye_yoast_image_status( $saved, $id ): string {
	if ( '' === $saved && in_array( $id, array( '', '0' ), true ) ) {
		return 'unset';
	}
	if ( ! is_string( $saved ) || ! is_string( $id ) || (string) (int) $id !== $id || (int) $id < 1 ) {
		return 'review';
	}
	$id = (int) $id;
	if ( ! get_post( $id ) || ! current_user_can( 'read_post', $id ) ) {
		return 'review';
	}
	$uploads = wp_get_upload_dir();
	$home = get_option( 'home' );
	$site = is_string( $home ) ? wp_parse_url( $home ) : false;
	if ( empty( $site['host'] ) || ! in_array( $site['scheme'] ?? '', array( 'http', 'https' ), true ) ||
		$uploads['error'] || ! str_starts_with( $uploads['baseurl'] . '/', trailingslashit( $home ) ) ) {
		return 'review';
	}
	$metadata = wp_get_attachment_metadata( $id, true );
	$file = $metadata['file'] ?? '';
	if ( ! is_string( $file ) || '' === $file || preg_match( '~[\\\\:%?#\x00-\x1f]|(?:^|/)\.{0,2}(?:/|$)~', $file ) ) {
		return 'review';
	}
	$url = $uploads['baseurl'] . '/' . $file;
	if ( wp_get_attachment_url( $id ) !== $url || ! preg_match( '/\.(?:jpe?g|png|gif|webp|avif)\z/i', $file ) ) {
		return 'review';
	}
	$stem = substr( $url, 0, strrpos( $url, '.' ) + 1 );
	if ( ! str_starts_with( $saved, $stem ) || ! preg_match( '/^(?:jpe?g|png|gif|webp|avif)\z/i', substr( $saved, strlen( $stem ) ) ) ) {
		return 'review';
	}
	$base = realpath( $uploads['basedir'] );
	$path = $base . DIRECTORY_SEPARATOR . str_replace( '/', DIRECTORY_SEPARATOR, $file );
	if ( ! $base || realpath( $path ) !== $path || ! is_file( $path ) || ! is_readable( $path ) ||
		get_attached_file( $id, true ) !== $uploads['basedir'] . '/' . $file ) {
		return 'attachment-unavailable';
	}
	$size = wp_getimagesize( $path );
	if ( ! $size || $size['mime'] !== get_post_mime_type( $id ) || $size['mime'] !== wp_check_filetype( $file )['type'] ) {
		return 'attachment-unavailable';
	}
	if ( $size[0] !== (int) ( $metadata['width'] ?? 0 ) || $size[1] !== (int) ( $metadata['height'] ?? 0 ) ) {
		return 'dimension-mismatch';
	}
	if ( $saved === $url ) {
		return 'current';
	}
	$previous = substr( $path, 0, strrpos( $path, '.' ) + 1 ) . substr( $saved, strlen( $stem ) );
	return file_exists( $previous ) || is_link( $previous ) ? 'review' : 'missing-format';
}

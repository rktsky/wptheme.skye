<?php
/** Prove that a working ID-based social image can coexist with a stale editor URL. */

require __DIR__ . '/fixtures/yoast-site.php';
require dirname( __DIR__ ) . '/tools/testing/yoast-social-images.php';

$original_user = get_current_user_id();
wp_set_current_user( 1 );
$upload = array();
$previous = array();
$image = 0;
$page = 0;
try {
	$name = 'social-' . bin2hex( random_bytes( 6 ) );
	$canvas = imagecreate( 600, 315 );
	imagecolorallocate( $canvas, 12, 72, 86 );
	ob_start();
	imagegif( $canvas );
	$upload = wp_upload_bits( $name . '.gif', null, ob_get_clean() );
	ob_start();
	imagepng( $canvas );
	$previous = wp_upload_bits( $name . '.png', null, ob_get_clean() );
	if ( $upload['error'] || $previous['error'] || substr( $upload['url'], 0, -3 ) . 'png' !== $previous['url'] ) {
		throw new RuntimeException( 'Cannot prepare two formats with the same filename stem.' );
	}
	$image = wp_insert_attachment( array( 'post_title' => 'Preview', 'post_mime_type' => 'image/gif', 'post_status' => 'inherit' ), $upload['file'] );
	if ( ! $image ) {
		throw new RuntimeException( 'Cannot create the test image.' );
	}
	$size = wp_getimagesize( $upload['file'] );
	$metadata = array(
		'file' => get_post_meta( $image, '_wp_attached_file', true ),
		'width' => $size[0],
		'height' => $size[1],
		'sizes' => array(),
	);
	wp_update_attachment_metadata( $image, $metadata );
	$og = '_yoast_wpseo_opengraph-image';
	$twitter = '_yoast_wpseo_twitter-image';
	if ( skye_check_yoast_social_images( $image ) !== array( 'opengraph' => 'unset', 'twitter' => 'unset' ) ) {
		throw new RuntimeException( 'No saved selection must leave native fallbacks alone.' );
	}
	// Match the Classic Editor's hidden string inputs. Yoast sanitizes numeric PHP values away.
	$page = wp_insert_post( array(
		'post_title' => 'Social preview',
		'post_status' => 'publish',
		'meta_input' => array(
			$og => $previous['url'],
			$og . '-id' => (string) $image,
			$twitter => $previous['url'],
			$twitter . '-id' => (string) $image,
		),
	) );
	$both = array( 'opengraph' => 'review', 'twitter' => 'review' );
	if ( ! $page || get_post_meta( $page, $og . '-id', true ) !== (string) $image ||
		get_post_meta( $page, $twitter . '-id', true ) !== (string) $image || skye_check_yoast_social_images( $page ) !== $both ) {
		throw new RuntimeException( 'An existing alternative format must be preserved.' );
	}
	wp_delete_file( $previous['file'] );
	if ( wp_get_attachment_image_url( $image, 'full' ) !== $upload['url'] ) {
		throw new RuntimeException( 'The current attachment must still resolve through its ID.' );
	}
	if ( defined( 'WPSEO_VERSION' ) ) {
		$meta = YoastSEO()->meta->for_post( $page );
		if ( ! $meta || array_column( $meta->open_graph_images, 'url' ) !== array( $upload['url'] ) || $meta->twitter_image !== $upload['url'] ) {
			throw new RuntimeException( 'The Yoast post surface did not resolve both current images by ID.' );
		}
	}
	$before = get_post_meta( $page );
	if ( get_post_meta( $page, $og, true ) !== $previous['url'] || get_post_meta( $page, $twitter, true ) !== $previous['url'] ) {
		throw new RuntimeException( 'Both editor previews must retain the old format before inspection.' );
	}
	$missing = array( 'opengraph' => 'missing-format', 'twitter' => 'missing-format' );
	if ( skye_check_yoast_social_images( $page ) !== $missing || get_post_meta( $page ) !== $before ) {
		throw new RuntimeException( 'Report both missing previews without changing the saved selections.' );
	}
	update_post_meta( $page, $twitter, $upload['url'] );
	foreach ( array( 'https://other.invalid/' . $name . '.png', substr( $upload['url'], 0, -4 ) . '-320x200.png', $previous['url'] . '?v=2' ) as $choice ) {
		update_post_meta( $page, $og, $choice );
		if ( get_post_meta( $page, $og, true ) !== $choice || skye_check_yoast_social_images( $page ) !== array( 'opengraph' => 'review', 'twitter' => 'current' ) ) {
			throw new RuntimeException( 'Keep external, cropped and parameterized choices separate from the current Twitter image.' );
		}
	}
	++$metadata['height'];
	wp_update_attachment_metadata( $image, $metadata );
	if ( 'dimension-mismatch' !== skye_check_yoast_social_images( $page )['twitter'] ) {
		throw new RuntimeException( 'A valid URL must not hide a change in image dimensions.' );
	}
	wp_delete_file( $upload['file'] );
	if ( 'attachment-unavailable' !== skye_check_yoast_social_images( $page )['twitter'] ) {
		throw new RuntimeException( 'A missing current file must not be reported as a missing previous format.' );
	}
	wp_set_current_user( 0 );
	$denied = false;
	try {
		skye_check_yoast_social_images( $page );
	} catch ( RuntimeException $error ) {
		$denied = true;
	}
	if ( ! $denied ) {
		throw new RuntimeException( 'Anonymous callers must not inspect editorial data.' );
	}
} finally {
	wp_set_current_user( 1 );
	if ( $page ) {
		wp_delete_post( $page, true );
	}
	if ( $image ) {
		wp_delete_attachment( $image, true );
	}
	foreach ( array( $upload, $previous ) as $file ) {
		if ( isset( $file['file'] ) && is_file( $file['file'] ) ) {
			wp_delete_file( $file['file'] );
		}
	}
	wp_set_current_user( $original_user );
}
if ( get_post( $page ) || get_post( $image ) || file_exists( $upload['file'] ) || file_exists( $previous['file'] ) ) {
	throw new RuntimeException( 'Disposable social image records or files remain.' );
}
echo 'PASS saved social previews and ' . ( defined( 'WPSEO_VERSION' ) ? 'native Yoast post surface.' : 'WordPress attachment selection.' ) . "\n";

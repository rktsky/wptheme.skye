<?php
/** Require the original Yoast plugin when the dedicated provider run requests it. */

require __DIR__ . '/native-site.php';
if ( in_array( '--require-yoast', $argv, true ) && ! defined( 'WPSEO_VERSION' ) ) {
	throw new RuntimeException( 'Activate the original Yoast SEO plugin for this check.' );
}

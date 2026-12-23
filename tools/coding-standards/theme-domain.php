<?php
/** Locate WordPress translation arguments for project setup and subsequent merge checks. */

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 403 );
	exit;
}

/**
 * Identify domain arguments without rewriting labels, hooks or storage keys.
 *
 * @since 2026-12-23
 * @param PhpParser\Node\Expr\FuncCall $call Parsed first-party function call.
 * @return PhpParser\Node\Scalar\String_|null Literal domain or null for unrelated calls.
 * @throws RuntimeException When a recognised call cannot be translated unambiguously.
 */
function skye_translation_domain( $call ) {
	static $positions = array(
		'load_theme_textdomain' => 0,
		'wp_set_script_translations' => 1, 'translate' => 1, 'translate_user_role' => 1,
		'translate_with_gettext_context' => 2, 'translate_nooped_plural' => 2,
		'__' => 1, '_e' => 1, 'esc_html__' => 1, 'esc_html_e' => 1, 'esc_attr__' => 1, 'esc_attr_e' => 1,
		'_x' => 2, '_ex' => 2, 'esc_html_x' => 2, 'esc_attr_x' => 2, '_n_noop' => 2,
		'_n' => 3, '_nx_noop' => 3, '_nx' => 4,
	);
	if ( ! $call->name instanceof PhpParser\Node\Name || $call->isFirstClassCallable() ) {
		return null;
	}
	$name = strtolower( $call->name->toString() );
	if ( ! isset( $positions[ $name ] ) ) {
		return null;
	}
	foreach ( $call->args as $index => $argument ) {
		if ( $argument->name ? 'domain' === $argument->name->toString() : $index === $positions[ $name ] ) {
			if ( ! $argument->unpack && $argument->value instanceof PhpParser\Node\Scalar\String_ ) {
				return $argument->value;
			}
			break;
		}
	}
	throw new RuntimeException( $name . ' requires a literal domain' );
}

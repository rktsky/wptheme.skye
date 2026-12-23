<?php
/** Start a standalone theme from a local Skye release without modifying the source checkout. */

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 403 );
	exit;
}

if ( ! is_file( __DIR__ . '/coding-standards/vendor/autoload.php' ) ) {
	fwrite( STDERR, "Install the locked tools first: composer install --working-dir=tools/coding-standards --no-scripts\n" );
	exit( 1 );
}
require __DIR__ . '/coding-standards/vendor/autoload.php';
require __DIR__ . '/coding-standards/theme-domain.php';

/**
 * Use argument vectors and local history only. No push target is configured.
 *
 * @since 2026-12-23
 * @param string $directory Working directory for Git.
 * @param string ...$arguments Git subcommand and arguments.
 * @return string Git output without trailing newlines.
 * @throws RuntimeException On a failed Git operation.
 */
function skye_project_git( $directory, ...$arguments ) {
	$command = array( 'git', '-c', 'core.hooksPath=/dev/null', '-c', 'core.attributesFile=/dev/null', '-c', 'protocol.allow=never', '-c', 'protocol.file.allow=always', ...$arguments );
	$process = proc_open( $command, array( 1 => array( 'pipe', 'w' ) ), $pipes, $directory );
	if ( ! is_resource( $process ) ) {
		throw new RuntimeException( 'Cannot start Git.' );
	}
	$output = stream_get_contents( $pipes[1] );
	fclose( $pipes[1] );
	if ( proc_close( $process ) !== 0 || false === $output ) {
		throw new RuntimeException( 'Git failed during ' . $arguments[0] . '.' );
	}
	return rtrim( $output, "\r\n" );
}

/**
 * Derive a minimal diff from the starter's original PHP tokens.
 *
 * @since 2026-12-23
 * @param string $root Newly checked out source.
 * @param string[] $files Regular tracked files.
 * @param string $domain Customer translation domain.
 * @return array<string,string> Changed sources keyed by relative filename.
 * @throws RuntimeException On an unknown domain or missing registration.
 */
function skye_project_translations( $root, $files, $domain ) {
	$parser = ( new PhpParser\ParserFactory() )->createForHostVersion();
	$finder = new PhpParser\NodeFinder();
	$changes = array();
	$registered = false;
	foreach ( $files as $file ) {
		if ( ! preg_match( '~^(?:(?:lib|components|views|templates)/.+|base|functions|index)\.php$~D', $file ) || str_contains( $file, '/vendor/' ) ) {
			continue;
		}
		$source = file_get_contents( $root . '/' . $file );
		$offsets = array();
		foreach ( $finder->findInstanceOf( $parser->parse( $source ), PhpParser\Node\Expr\FuncCall::class ) as $call ) {
			$literal = skye_translation_domain( $call );
			if ( ! $literal ) {
				continue;
			}
			if ( 'skye' !== $literal->value ) {
				throw new RuntimeException( 'Review the unexpected text domain in ' . $file );
			}
			$registered = $registered || 'load_theme_textdomain' === strtolower( $call->name->toString() );
			$offsets[ $literal->getStartFilePos() ] = $literal->getEndFilePos() - $literal->getStartFilePos() + 1;
		}
		krsort( $offsets );
		foreach ( $offsets as $start => $length ) {
			$source = substr_replace( $source, "'" . $domain . "'", $start, $length );
		}
		if ( $offsets ) {
			$changes[ $file ] = $source;
		}
	}
	if ( ! $registered ) {
		throw new RuntimeException( 'Missing Skye translation registration.' );
	}
	return $changes;
}

/**
 * Prepare public metadata separately from the source-only acceptance record.
 *
 * @since 2026-12-23
 * @param string $root New checkout.
 * @param string $host Public project hostname, without scheme or path.
 * @param string $tag Local release tag.
 * @param string $commit Resolved source commit.
 * @param string $version Initial project version.
 * @return array<string,string> Project-specific files ready for review.
 * @throws RuntimeException On inconsistent source identity or unexpected files.
 */
function skye_project_files( $root, $host, $tag, $commit, $version ) {
	$name = basename( $root );
	$domain = str_replace( '.', '-', $name );
	$title = 'Theme für Website ' . $host;
	$style = file_get_contents( $root . '/style.css' );
	if ( ! preg_match( '/^Theme Name:\h+Skye Starter Theme$/m', $style ) || ! preg_match( '/^Text Domain:\h+skye$/m', $style ) ||
		! preg_match( '/^Version:\h+([0-9.]+)$/m', $style, $matches ) || 'v' . $matches[1] !== $tag ||
		strlen( $style ) > 8192 || preg_match( '~^(?:[ \t]*<\?(?:php)?)?[ \t/*#@]*Template:~im', $style ) || file_exists( $root . '/docs/project.md' ) ) {
		throw new RuntimeException( 'Expected a standalone Skye release matching the tag.' );
	}
	$headers = array( 'Theme Name' => $title, 'Theme URI' => 'https://' . $host . '/', 'Description' => $title, 'Version' => $version, 'Text Domain' => $domain );
	foreach ( $headers as $key => $value ) {
		if ( 1 !== preg_match_all( '~^(?:[ \t]*<\?(?:php)?)?[ \t/*#@]*' . $key . ':~im', $style ) ) {
			throw new RuntimeException( 'Ambiguous Skye header: ' . $key );
		}
		$style = preg_replace( '/^(' . $key . ':\h+).*$/m', '${1}' . $value, $style, -1, $count );
		if ( 1 !== $count ) {
			throw new RuntimeException( 'Unexpected Skye header: ' . $key );
		}
	}
	if ( ! preg_match( '~^[ \t/*#@]*Domain Path:~im', $style ) ) {
		$style = preg_replace( '/^(Text Domain:.*)$/m', '$1' . "\nDomain Path:        /lang", $style );
	}
	if ( strlen( $style ) > 8192 || 1 !== preg_match_all( '~^[ \t/*#@]*Domain Path:~im', $style ) || ! preg_match( '~^Domain Path:\h+/lang$~m', $style ) ) {
		throw new RuntimeException( 'Expected the Skye /lang directory in the project header.' );
	}
	$changes = array( 'style.css' => $style );
	foreach ( array( 'package.json', 'package-lock.json' ) as $file ) {
		$bytes = file_get_contents( $root . '/' . $file );
		$data = json_decode( $bytes, true, 512, JSON_THROW_ON_ERROR );
		if ( 'skye' !== $data['name'] || 'v' . $data['version'] !== $tag || ( 'package-lock.json' === $file && 1 !== $data['lockfileVersion'] ) ) {
			throw new RuntimeException( 'Unexpected Skye package: ' . $file );
		}
		$data['name'] = $name;
		$data['version'] = $version;
		if ( 'package.json' === $file ) {
			$data['description'] = $title;
		}
		// Preserve the npm 6 indentation and all locked dependency bytes.
		$updated = $bytes;
		foreach ( array( 'name', 'version', 'description' ) as $key ) {
			if ( isset( $data[ $key ] ) ) {
				$updated = preg_replace( '/^  "' . $key . '": ".*"(,?)$/m', '  "' . $key . '": ' . json_encode( $data[ $key ], JSON_UNESCAPED_UNICODE ) . '$1', $updated );
			}
		}
		$changes[ $file ] = $updated;
		if ( $data !== json_decode( $changes[ $file ], true, 512, JSON_THROW_ON_ERROR ) ) {
			throw new RuntimeException( 'Unsupported package format: ' . $file );
		}
	}
	$readme = file_get_contents( __DIR__ . '/../README.tpl.md' );
	if ( ! $readme || ! str_contains( $readme, '{{title}}' ) ) {
		throw new RuntimeException( 'Missing README template.' );
	}
	$changes['README.md'] = strtr( $readme, array( '{{title}}' => $title ) );
	$changes['CHANGELOG.md'] = "# Änderungen\n\n## Unveröffentlicht\n\n- Eigenständiges WordPress-Theme für " . $host . ".\n";
	$record = file_get_contents( __DIR__ . '/../docs/project.tpl.md' );
	if ( ! $record || ! str_contains( $record, '{{commit}}' ) ) {
		throw new RuntimeException( 'Missing project template.' );
	}
	$changes['docs/project.md'] = strtr( $record, array( '{{directory}}' => $name, '{{domain}}' => $domain, '{{tag}}' => $tag, '{{commit}}' => $commit, '{{date}}' => date( 'd.m.Y' ) ) );
	return $changes;
}

/**
 * Check the selected release before creating a new sibling repository.
 *
 * @since 2026-12-23
 * @param string $tag Explicit local release tag.
 * @param string $target Absolute new project directory.
 * @param string $host Public hostname.
 * @param string $version Initial project version.
 * @return void Leaves reviewable, uncommitted changes only in the new repository.
 * @throws RuntimeException If preparation fails. Existing directories remain untouched.
 */
function skye_start_project( $tag, $target, $host, $version ) {
	$source = realpath( getcwd() );
	$parent = realpath( dirname( $target ) );
	$semver = '(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)';
	if ( ! $source || ! $parent || ! str_starts_with( $target, '/' ) || str_starts_with( $parent . '/', $source . '/' ) ||
		! preg_match( '/^wptheme\.[a-z0-9]+(?:-[a-z0-9]+)*$/D', basename( $target ) ) || 'wptheme.skye' === basename( $target ) ||
		! preg_match( '/^v' . $semver . '$/D', $tag ) || ! preg_match( '/^' . $semver . '$/D', $version ) ||
		str_ends_with( $host, '.' ) || ! filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) || ! str_contains( $host, '.' ) || filter_var( $host, FILTER_VALIDATE_IP ) ) {
		throw new RuntimeException( 'Invalid tag, directory, hostname or version.' );
	}
	$target = $parent . '/' . basename( $target );
	if ( file_exists( $target ) || is_link( $target ) ) {
		throw new RuntimeException( 'Target already exists.' );
	}
	foreach ( array( 'GIT_DIR', 'GIT_WORK_TREE', 'GIT_INDEX_FILE', 'GIT_COMMON_DIR', 'GIT_OBJECT_DIRECTORY' ) as $key ) {
		if ( false !== getenv( $key ) ) {
			throw new RuntimeException( 'Unset ' . $key . ' before creating a project.' );
		}
	}
	if ( $source !== skye_project_git( $source, 'rev-parse', '--show-toplevel' ) ) {
		throw new RuntimeException( 'Run at the root of the local Skye source repository.' );
	}
	if ( 'false' !== skye_project_git( $source, 'rev-parse', '--is-shallow-repository' ) ) {
		throw new RuntimeException( 'Use a local repository with full history.' );
	}
	$ref = 'refs/tags/' . $tag;
	$commit = skye_project_git( $source, 'rev-parse', '--verify', $ref . '^{commit}' );
	$files = array();
	foreach ( explode( "\0", rtrim( skye_project_git( $source, 'ls-tree', '-rz', $commit ), "\0" ) ) as $entry ) {
		if ( ! preg_match( '/^100(?:644|755) blob [a-f0-9]+\t([^\r\n]+)$/D', $entry, $matches ) ) {
			throw new RuntimeException( 'Expected regular tracked files only.' );
		}
		$files[] = $matches[1];
	}
	foreach ( array( '.gitattributes', 'assets/manifest.json', 'build.mjs', 'docs/coding-standards.md', 'docs/release.md', 'lib/setup.php', 'package.json', 'package-lock.json', 'style.css' ) as $file ) {
		if ( ! in_array( $file, $files, true ) ) {
			throw new RuntimeException( 'Incomplete Skye source: ' . $file );
		}
	}
	$attributes = skye_project_git( $source, 'show', $commit . ':.gitattributes' );
	if ( ! preg_match( '~^/docs[ \t]+export-ignore[ \t]*$~m', $attributes ) ) {
		throw new RuntimeException( 'The selected release does not exclude docs/ from its export.' );
	}
	if ( ! mkdir( $target, 0700 ) ) {
		throw new RuntimeException( 'Cannot create the project directory.' );
	}
	skye_project_git( $target, 'init', '-q', '--template=' );
	skye_project_git( $target, 'fetch', '-q', '--no-tags', '--no-recurse-submodules', $source, $ref );
	if ( $commit !== skye_project_git( $target, 'rev-parse', 'FETCH_HEAD^{commit}' ) ) {
		throw new RuntimeException( 'The selected tag moved during setup.' );
	}
	skye_project_git( $target, 'checkout', '-q', '-b', 'master', $commit );
	if ( 'docs: export-ignore: set' !== skye_project_git( $target, 'check-attr', '--cached', 'export-ignore', '--', 'docs' ) ) {
		throw new RuntimeException( 'The effective export rules must exclude docs/.' );
	}
	$changes = skye_project_files( $target, $host, $tag, $commit, $version );
	$changes += skye_project_translations( $target, $files, str_replace( '.', '-', basename( $target ) ) );
	foreach ( $changes as $file => $bytes ) {
		if ( ! is_string( $bytes ) || '' === $bytes || strlen( $bytes ) !== file_put_contents( $target . '/' . $file, $bytes ) ) {
			throw new RuntimeException( 'Could not write ' . $file . '. Inspect the new checkout before retrying.' );
		}
	}
	echo $target . " based on " . $tag . ' (' . $commit . "). Review changes and add docs/project.md before committing.\n";
}

try {
	if ( count( $argv ) !== 5 ) {
		throw new RuntimeException( 'Usage: php tools/start-project.php vX.Y.Z /absolute/wptheme.project project.example 0.1.0' );
	}
	skye_start_project( ...array_slice( $argv, 1 ) );
} catch ( Throwable $error ) {
	fwrite( STDERR, $error->getMessage() . "\n" );
	exit( 1 );
}

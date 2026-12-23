<?php
/** Create a standalone fork from a local annotated tag and inspect the resulting checkout. */

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 403 );
	exit;
}

/**
 * Run the real CLI against a disposable repository with no access to a remote.
 *
 * @since 2026-12-23
 * @param array $command Argument vector, without a shell.
 * @param string $directory Temporary working directory.
 * @param string $failure Required diagnostic on an expected refusal.
 * @return string Trimmed process output.
 * @throws RuntimeException When the observed result disagrees with the case.
 */
function skye_start_run( $command, $directory, $failure = '' ) {
	$process = proc_open( $command, array( 1 => array( 'pipe', 'w' ), 2 => array( 'redirect', 1 ) ), $pipes, $directory );
	$output = stream_get_contents( $pipes[1] );
	fclose( $pipes[1] );
	$status = proc_close( $process );
	if ( $failure === '' ? $status !== 0 : ( $status === 0 || ! str_contains( $output, $failure ) ) ) {
		throw new RuntimeException( 'Unexpected project command result: ' . $output );
	}
	return trim( $output );
}

/**
 * Keep each failure attributable to a visible checkout property.
 *
 * @since 2026-12-23
 * @param bool $ok Observed result.
 * @param string $message Expected property.
 * @return void
 * @throws RuntimeException If the generated fork differs.
 */
function skye_start_check( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

$base = sys_get_temp_dir() . '/skye start ' . bin2hex( random_bytes( 8 ) );
$source = $base . '/source';
$target = $base . '/wptheme.alpine';
$tools = dirname( __DIR__ ) . '/tools';
mkdir( $source, 0700, true );
try {
	foreach ( array( 'GIT_DIR', 'GIT_WORK_TREE', 'GIT_INDEX_FILE', 'GIT_COMMON_DIR', 'GIT_OBJECT_DIRECTORY', 'GIT_CONFIG_COUNT' ) as $variable ) {
		putenv( $variable );
	}
	foreach ( array( 'GIT_CONFIG_NOSYSTEM=1', 'GIT_CONFIG_GLOBAL=/dev/null', 'GIT_AUTHOR_NAME=Fixture', 'GIT_AUTHOR_EMAIL=test@example.test', 'GIT_COMMITTER_NAME=Fixture', 'GIT_COMMITTER_EMAIL=test@example.test' ) as $setting ) {
		putenv( $setting );
	}
	foreach ( array( 'lib', 'components', 'docs', 'assets', 'tools' ) as $folder ) {
		mkdir( $source . '/' . $folder );
	}
	foreach ( array( '.gitattributes', 'build.mjs', 'assets/manifest.json', 'README.md', 'CHANGELOG.md' ) as $file ) {
		copy( dirname( __DIR__ ) . '/' . $file, $source . '/' . $file );
	}
	$version = '3.5.2';
	file_put_contents( $source . '/style.css', "/*\nTheme Name: Skye Starter Theme\nTheme URI: https://github.com/rktsky/wptheme.skye\nDescription: Starter\nText Domain: skye\nVersion: 3.5.2\n*/\n" );
	$package = "{\n  \"name\": \"skye\",\n  \"version\": \"3.5.2\",\n";
	file_put_contents( $source . '/package.json', $package . "  \"description\": \"Starter\"\n}\n" );
	file_put_contents( $source . '/package-lock.json', $package . "  \"lockfileVersion\": 1\n}\n" );
	$script = <<<'CODE'
<?php
/** Keep unrelated strings, callback arguments and paths intact. */
load_theme_textdomain( 'skye', get_template_directory() . '/lang' );
do_action( 'skye', __( 'skye', 'skye' ) );
$plural = \_n( 'item', 'items', count( $items ), 'skye' );
CODE;
	file_put_contents( $source . '/lib/setup.php', $script );
	file_put_contents( $source . '/components/card.php', '<?php /** Render translated text. */ esc_html_x( domain: "skye", text: "Title", context: "heading" );' );
	file_put_contents( $source . '/docs/coding-standards.md', 'Retain source documentation.' );
	file_put_contents( $source . '/docs/release.md', '## Projektabnahme vor der Veröffentlichung' );
	skye_start_run( array( 'git', 'init', '-q' ), $source );
	skye_start_run( array( 'git', 'add', '.' ), $source );
	skye_start_run( array( 'git', 'commit', '-qm', 'Fixture' ), $source );
	$commit = skye_start_run( array( 'git', 'rev-parse', 'HEAD' ), $source );
	skye_start_run( array( 'git', 'tag', '-a', 'v' . $version, '-m', 'Fixture' ), $source );
	file_put_contents( $source . '/lib/setup.php', 'Unreleased' );
	skye_start_run( array( 'git', 'commit', '-qam', 'Later change with the same version' ), $source );
	file_put_contents( $source . '/.env', 'Local fixture' );
	$command = array( PHP_BINARY, $tools . '/start-project.php', 'v' . $version, $target, 'alpine.example.test', '0.1.0' );
	foreach ( array( 2 => 'master', 3 => $source . '/wptheme.example', 4 => "invalid.test\nTemplate: other", 5 => '01.2' ) as $index => $invalid ) {
		skye_start_run( array_replace( $command, array( $index => $invalid ) ), $source, 'Invalid' );
		skye_start_check( ! file_exists( $target ), 'Invalid inputs left a checkout.' );
	}
	skye_start_run( $command, $source );
	skye_start_check( $commit === skye_start_run( array( 'git', 'rev-parse', 'HEAD' ), $target ), 'Expected the tag commit, even when HEAD reports the same version.' );
	skye_start_check( '' === skye_start_run( array( 'git', 'remote' ), $target ) && '' === skye_start_run( array( 'git', 'tag' ), $target ), 'A customer checkout must not push to Skye or inherit release tags.' );
	skye_start_check( is_file( $target . '/assets/manifest.json' ) && is_file( $target . '/docs/coding-standards.md' ) && ! file_exists( $target . '/.env' ), 'Expected committed sources, without private or untracked data.' );
	$style = file_get_contents( $target . '/style.css' );
	skye_start_check( str_contains( $style, 'Theme für Website alpine.example.test' ) && preg_match( '/^Version:\s+0\.1\.0$/m', $style ) && preg_match( '/^Text Domain:\s+wptheme-alpine$/m', $style ) && preg_match( '~^Domain Path:\s+/lang$~m', $style ) && ! str_contains( $style, 'github.com' ), 'The WordPress header must describe the customer.' );
	foreach ( array( 'package.json', 'package-lock.json' ) as $filename ) {
		$data = json_decode( file_get_contents( $target . '/' . $filename ), true );
		skye_start_check( $data['name'] === 'wptheme.alpine' && $data['version'] === '0.1.0', 'The package and lock must identify this project.' );
	}
	$setup = file_get_contents( $target . '/lib/setup.php' );
	skye_start_check( str_contains( $setup, "do_action( 'skye', __( 'skye', 'wptheme-alpine' ) )" ) && str_contains( $setup, "load_theme_textdomain( 'wptheme-alpine'" ) && str_contains( $setup, "count( \$items ), 'wptheme-alpine'" ), 'Only literal translation domains should change.' );
	skye_start_check( str_contains( file_get_contents( $target . '/components/card.php' ), "domain: 'wptheme-alpine'" ), 'Named domains must follow the project too.' );
	skye_start_check( str_contains( file_get_contents( $target . '/docs/project.md' ), $commit ) && ! str_contains( file_get_contents( $target . '/README.md' ), $commit ), 'Keep provenance in the excluded project record.' );
	file_put_contents( $target . '/lib/setup.php', 'Customer edits' );
	skye_start_run( $command, $source, 'exists' );
	skye_start_check( 'Customer edits' === file_get_contents( $target . '/lib/setup.php' ) && 'Unreleased' === file_get_contents( $source . '/lib/setup.php' ), 'Repeated setup overwrote work.' );
	$next = $base . '/wptheme.second';
	$command[3] = $next;
	skye_start_run( array( 'git', 'clone', '-q', '--no-local', '--depth=1', '--branch=v' . $version, $source, $base . '/shallow' ), $base );
	skye_start_run( $command, $base . '/shallow', 'full history' );
	skye_start_check( ! file_exists( $next ), 'Shallow history left an empty repository.' );

	skye_start_run( array( 'git', 'checkout', '-q', '--detach', $commit ), $source );
	$invalid = array(
		array( '.gitattributes', "/tools export-ignore\n", 'docs/' ),
		array( '.gitattributes', "/docs export-ignore\n/docs -export-ignore\n", 'docs/' ),
		array( 'style.css', file_get_contents( $source . '/style.css' ) . " * Version: 0.1.0\n", 'header' ),
		array( 'lib/setup.php', $script . "\n" . '__( "Title", $unknown );', 'literal domain' ),
	);
	foreach ( $invalid as $index => $case ) {
		skye_start_run( array( 'git', 'checkout', '-q', '--detach', $commit ), $source );
		file_put_contents( $source . '/' . $case[0], $case[1] );
		skye_start_run( array( 'git', 'commit', '-qam', 'Incompatible source' ), $source );
		skye_start_run( array( 'git', 'tag', '-f', 'v' . $version ), $source );
		$command[3] = $next . $index;
		skye_start_run( $command, $source, $case[2] );
		skye_start_check( ! file_exists( $command[3] . '/docs/project.md' ), 'An unsupported source received a project record.' );
	}
	echo "Standalone project and refusal cases passed.\n";
} finally {
	$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $files as $item ) {
		if ( $item->isDir() && ! $item->isLink() ) {
			rmdir( $item->getPathname() );
		} else {
			unlink( $item->getPathname() );
		}
	}
	rmdir( $base );
}

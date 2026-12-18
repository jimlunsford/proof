<?php
/**
 * Offline 2.7.0 guard, for every release from now on: no built-in default
 * holds retired wording, or a phrase Open to Work's defaults held before
 * 2.7.0. A default is any of these, read without loading or writing a
 * WordPress site:
 *
 * - every Customizer setting's default, as proof_customize_register()
 *   registers it;
 * - everything a proof_get_*_defaults() function returns;
 * - every string a runtime PHP file assigns to $default, or gives a
 *   'default' key, read from its source.
 *
 * Retired wording is the multi-word phrases in the Retired Wording table of
 * JimLunsford.com's wording standard; the list below is that table's, and
 * since 2.8.0 "publishing system" too, the singular the standard also
 * treats as retired where it replaces it. The Open to Work phrases are kept only as SHA-256 hashes, so this public
 * repository doesn't hold them: each run of words in a default is hashed and
 * compared. Matching ignores case, markup, entities and punctuation, and
 * takes whole words only: "Publishing&nbsp;Systems" matches "publishing
 * systems", and "WordPress softwares" doesn't match "WordPress software".
 *
 * php tests/default-wording.php [theme root]
 *
 * With a theme root it checks that tree instead, such as an earlier release
 * extracted from git, and lists each hit without quoting a hashed phrase.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }

// Retired wording: the multi-word phrases in the Retired Wording table, then
// the singular of one of them, which the standard replaces too.
$retired = array(
	'WordPress software',
	'publishing systems',
	'rebuilding a life',
	'His work runs on standards, ownership',
	'He shows his work, owns the results',
	'writer and builder from Columbus, Indiana',
	'writes about discipline, recovery',
	'I write about recovery and discipline',
	'practical AI-assisted workflows',
	'Web Apps, Games, Discipline, and Recovery',
	'Builder, Creator, Writer',
	'publishing system',
);
// The phrases Open to Work's defaults held before 2.7.0: each one's word
// count and the SHA-256 of its words, lowercase, joined by single spaces.
$hashed = array(
	'Open to Work phrase 1' => array( 2, 'adfd09b1f4450c7f5c455fabd6327c73fd2a30b2d6725a55ea981deb6ec9b144' ),
	'Open to Work phrase 2' => array( 3, 'e1ac23084dece8d4575cfefe87ac1ec446a1257d7b620f5d7f63c05f7921ff27' ),
	'Open to Work phrase 3' => array( 8, '67478b68aac746bedb37017136e17c77bb12f2141d0f3c95a4ffd39676431a13' ),
);

$root = isset( $argv[1] ) ? rtrim( $argv[1], '/' ) : dirname( __DIR__ );
if ( ! is_file( $root . '/functions.php' ) || ! is_file( $root . '/inc/helpers.php' ) ) {
	fwrite( STDERR, "Not a Proof theme root: $root\n" );
	exit( 2 );
}

// Enough of WordPress to load the theme and register its settings, with
// nothing saved: no pages, posts or categories exist.
define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );
function get_theme_mod( $key, $default = false ) { return $default; }
function home_url( $path = '' ) { return 'https://jimlunsford.com' . $path; }
function absint( $value ) { return abs( (int) $value ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function esc_url( $value ) { return (string) $value; }
function esc_url_raw( $value, $protocols = null ) { return (string) $value; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function __( $value, $domain = '' ) { return $value; }
function get_template_directory() { return $GLOBALS['proof_wording_root']; }
function add_action() {}
function add_filter() {}
function sanitize_title( $title ) { return strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', (string) $title ), '-' ) ); }
class WP_Post {}
class WP_Term {}
function get_page_by_path() { return null; }
function get_permalink() { return false; }
function get_category_by_slug() { return false; }
#[AllowDynamicProperties]
class WP_Customize_Setting {
	public $id;
	public $default = null;
	public function __construct( $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
}
#[AllowDynamicProperties]
class WP_Customize_Control {
	public $id;
	public function __construct( $manager, $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
}
class WP_Customize_Media_Control extends WP_Customize_Control {}
class WP_Customize_Manager {
	public $settings = array();
	public function add_section( $id, $args = array() ) {}
	public function add_panel( $id, $args = array() ) {}
	public function add_setting( $id, $args = array() ) { $this->settings[ $id ] = new WP_Customize_Setting( $id, $args ); }
	public function add_control( $id, $args = array() ) {}
}
$GLOBALS['proof_wording_root'] = $root;
require $root . '/functions.php';

$checks = 0;
$failed = array();
function check( $condition, $message ) {
	global $checks, $failed;
	$checks++;
	if ( ! $condition ) {
		$failed[] = $message;
	}
}

// A text's words: markup and entities removed, lowercase, split at anything
// that is not a letter or a digit.
function proof_wording_words( $text ) {
	$text = html_entity_decode( strip_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	$text = trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $text ) );
	return '' === $text ? array() : explode( ' ', $text );
}
// The retired phrases and hashed phrases a text holds, by name.
function proof_wording_hits( $text, $retired, $hashed ) {
	$words = proof_wording_words( $text );
	$line  = ' ' . implode( ' ', $words ) . ' ';
	$hits  = array();
	foreach ( $retired as $phrase ) {
		if ( false !== strpos( $line, ' ' . implode( ' ', proof_wording_words( $phrase ) ) . ' ' ) ) {
			$hits[] = '"' . $phrase . '"';
		}
	}
	foreach ( $hashed as $name => $phrase ) {
		list( $length, $hash ) = $phrase;
		for ( $at = 0; $at + $length <= count( $words ); $at++ ) {
			if ( hash( 'sha256', implode( ' ', array_slice( $words, $at, $length ) ) ) === $hash ) {
				$hits[] = $name;
				break;
			}
		}
	}
	return $hits;
}
// Every string in a value, keyed by where it is.
function proof_wording_strings( $value, $where, &$found ) {
	if ( is_string( $value ) ) {
		$found[ $where ] = $value;
	} elseif ( is_array( $value ) ) {
		foreach ( $value as $key => $item ) {
			proof_wording_strings( $item, $where . '[' . $key . ']', $found );
		}
	}
}
// A single- or double-quoted PHP string literal's value.
function proof_wording_literal( $token ) {
	$body = substr( $token, 1, -1 );
	return "'" === $token[0] ? strtr( $body, array( '\\\\' => '\\', "\\'" => "'" ) ) : stripcslashes( $body );
}

// 1. The matcher. Markup, entities, case and punctuation don't hide a
// phrase; part of a word doesn't count; and a phrase given only as a hash is
// found as its words.
$fixture = array( 'Fixture phrase' => array( 4, hash( 'sha256', 'a fixture phrase here' ) ) );
check( array( '"publishing systems"' ) === proof_wording_hits( 'Our <em>Publishing</em>&nbsp;Systems, rebuilt.', $retired, array() ), 'Matcher: a phrase split by markup and an entity, in capitals' );
check( array( '"Builder, Creator, Writer"' ) === proof_wording_hits( 'BUILDER · CREATOR · WRITER', $retired, array() ), 'Matcher: other punctuation between the words' );
check( array( '"rebuilding a life"' ) === proof_wording_hits( "Notes on\nrebuilding a\tlife you respect.", $retired, array() ), 'Matcher: line breaks and tabs between the words' );
check( array() === proof_wording_hits( 'WordPress softwares and republishing systems', $retired, array() ), 'Matcher: whole words only' );
check( array( '"publishing system"' ) === proof_wording_hits( 'A portable Publishing System built around Markdown.', $retired, array() ), 'Matcher: the singular "publishing system" is retired too, and doesn\'t count as the plural' );
check( array( 'Fixture phrase' ) === proof_wording_hits( 'Here is A Fixture-Phrase, here!', array(), $fixture ) && array() === proof_wording_hits( 'A fixture phrase there.', array(), $fixture ), 'Matcher: a hashed phrase is found as its words, and only as all of them' );
check( 3 === count( $hashed ) && count( $hashed ) === count( array_filter( $hashed, function( $phrase ) { return is_int( $phrase[0] ) && $phrase[0] > 1 && 1 === preg_match( '/^[0-9a-f]{64}$/', $phrase[1] ); } ) ), 'The Open to Work phrases: three, each a word count and a SHA-256 hash' );

// 2. The defaults: the Customizer's, the proof_get_*_defaults() lists, and
// the $default and 'default' strings in the source.
$defaults   = array();
$customizer = new WP_Customize_Manager();
proof_customize_register( $customizer );
foreach ( $customizer->settings as $id => $setting ) {
	proof_wording_strings( $setting->default, 'Customizer setting ' . $id, $defaults );
}
$settings = count( $defaults );
$lists    = array();
foreach ( get_defined_functions()['user'] as $function ) {
	if ( preg_match( '/^proof_get_[a-z0-9_]+_defaults$/', $function ) && 0 === ( new ReflectionFunction( $function ) )->getNumberOfRequiredParameters() ) {
		$lists[] = $function;
		proof_wording_strings( call_user_func( $function ), $function . '()', $defaults );
	}
}
$literals = 0;
$files    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $files as $file ) {
	$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
	if ( 'php' !== $file->getExtension() || preg_match( '#^(tests|docs|\.github|\.git|node_modules)/#', $relative ) ) {
		continue;
	}
	$tokens = array_values( array_filter( token_get_all( file_get_contents( $file->getPathname() ) ), function( $token ) {
		return ! is_array( $token ) || ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true );
	} ) );
	foreach ( $tokens as $at => $token ) {
		$value = isset( $tokens[ $at + 2 ] ) && is_array( $tokens[ $at + 2 ] ) && T_CONSTANT_ENCAPSED_STRING === $tokens[ $at + 2 ][0] ? $tokens[ $at + 2 ] : null;
		if ( ! $value || ! is_array( $token ) ) {
			continue;
		}
		$assigned = T_VARIABLE === $token[0] && '$default' === $token[1] && '=' === $tokens[ $at + 1 ];
		$keyed    = T_CONSTANT_ENCAPSED_STRING === $token[0] && in_array( $token[1], array( "'default'", '"default"' ), true ) && is_array( $tokens[ $at + 1 ] ) && T_DOUBLE_ARROW === $tokens[ $at + 1 ][0];
		if ( $assigned || $keyed ) {
			$literals++;
			$defaults[ $relative . ' line ' . $token[2] ] = proof_wording_literal( $value[1] );
		}
	}
}
check( $settings > 200 && count( $lists ) >= 8 && $literals > 30, sprintf( 'Defaults found: %d Customizer settings, %d proof_get_*_defaults() lists, %d $default and \'default\' strings in the source', $settings, count( $lists ), $literals ) );

// 3. None holds retired wording or an Open to Work phrase.
$clean = 0;
foreach ( $defaults as $where => $text ) {
	$hits = proof_wording_hits( $text, $retired, $hashed );
	if ( $hits ) {
		check( false, $where . ' holds ' . implode( ', ', $hits ) );
	} else {
		$clean++;
	}
}
check( $clean === count( $defaults ), sprintf( '%d of %d defaults hold no retired wording and no Open to Work phrase', $clean, count( $defaults ) ) );

if ( $failed ) {
	foreach ( $failed as $message ) { echo 'FAIL: ' . $message . "\n"; }
	echo 'FAILED: ' . count( $failed ) . ' of ' . $checks . ' default wording checks, ' . count( $defaults ) . " defaults read.\n";
	exit( 1 );
}
echo 'PASS: ' . $checks . ' default wording checks; ' . count( $defaults ) . " defaults read, none with retired wording or an Open to Work phrase.\n";

<?php
/**
 * Offline 2.9.0 regression tests without loading or writing a WordPress site:
 * the footer copyright setting.
 *
 * - proof_footer_copyright is registered in Proof Theme (proof_theme_options),
 *   next to the footer note, empty by default, with its own sanitizer.
 * - The sanitizer and the helper allow plain text and links (href, target and
 *   rel) only.
 * - With the setting empty, the footer's HTML is byte for byte what 2.8.0
 *   printed: the expected markup below is 2.8.0's, copied from its template.
 * - With it set, the text takes the place of 2.8.0's line in the same
 *   element and class, and every other part of the footer is unchanged,
 *   the related-sites row with its Phoenix 2:33 LLC link included.
 *
 * PROOF_COUNT_FAILURES=1 counts failed checks instead of stopping at the
 * first, for running the suite against an earlier release.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );
$GLOBALS['proof_test_mods'] = array();
function get_theme_mod( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['proof_test_mods'] ) ? $GLOBALS['proof_test_mods'][ $key ] : $default; }
function home_url( $path = '' ) { return 'https://jimlunsford.com' . $path; }
function esc_url( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8', false ); }
function esc_url_raw( $value ) { return (string) $value; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $value ) { return esc_html( $value ); }
function __( $value, $domain = '' ) { return $value; }
function esc_html_e( $value, $domain = '' ) { echo esc_html( $value ); }
function esc_attr_e( $value, $domain = '' ) { echo esc_attr( $value ); }
function get_template_directory() { return dirname( __DIR__ ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function sanitize_title( $title ) { return strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', (string) $title ), '-' ) ); }
function wp_trim_words( $text, $words = 55, $more = null ) { return trim( (string) $text ); }
function is_wp_error( $thing ) { return false; }
function get_page_by_path( $path, $output = 'OBJECT', $type = 'post' ) { return null; }
function get_post( $id ) { return null; }
function get_permalink( $id ) { return false; }
function get_category_by_slug( $slug ) { return false; }
function get_terms( $args ) { return array(); }
function add_action() {}
function add_filter() {}
function has_nav_menu( $location ) { return false; }
function wp_date( $format ) { return '2026'; }
function get_bloginfo( $show ) { return 'Jim Lunsford'; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
// A small stand-in for wp_kses(): keeps only the allowed tags and attributes.
function wp_kses( $value, $allowed_html ) {
	$value = strip_tags( (string) $value, '<' . implode( '><', array_keys( $allowed_html ) ) . '>' );
	return preg_replace_callback( '/<(\/?)([a-z0-9]+)([^>]*)>/i', function ( $m ) use ( $allowed_html ) {
		$tag = strtolower( $m[2] );
		if ( '/' === $m[1] || ! isset( $allowed_html[ $tag ] ) ) { return '/' === $m[1] ? '</' . $tag . '>' : ''; }
		preg_match_all( '/([a-z-]+)="([^"]*)"/i', $m[3], $attrs, PREG_SET_ORDER );
		$out = '';
		foreach ( $attrs as $attr ) {
			if ( isset( $allowed_html[ $tag ][ strtolower( $attr[1] ) ] ) && 1 !== preg_match( '/^\s*javascript:/i', $attr[2] ) ) { $out .= ' ' . strtolower( $attr[1] ) . '="' . $attr[2] . '"'; }
		}
		return '<' . $tag . $out . '>';
	}, $value );
}
class WP_Customize_Setting {
	public $id; public $default = ''; public $sanitize_callback = '';
	public function __construct( $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
}
class WP_Customize_Control {
	public $id; public $section = ''; public $label = ''; public $type = 'text'; public $description = '';
	public function __construct( $manager, $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
}
class WP_Customize_Media_Control extends WP_Customize_Control {}
class WP_Customize_Manager {
	public $sections = array(); public $settings = array(); public $controls = array();
	public function add_section( $id, $args = array() ) { $this->sections[ $id ] = $args; }
	public function add_setting( $id, $args = array() ) { $this->settings[ $id ] = new WP_Customize_Setting( $id, $args ); }
	public function add_control( $id, $args = array() ) { $control = $id instanceof WP_Customize_Control ? $id : new WP_Customize_Control( $this, $id, $args ); $this->controls[ $control->id ] = $control; }
}
require dirname( __DIR__ ) . '/functions.php';

$checks = 0;
$failed = array();
function check( $condition, $message ) {
	global $checks, $failed;
	$checks++;
	if ( ! $condition ) {
		if ( '1' !== getenv( 'PROOF_COUNT_FAILURES' ) ) { throw new RuntimeException( $message ); }
		$failed[] = $message;
	}
}
#[AllowDynamicProperties]
class WP_Post {}
#[AllowDynamicProperties]
class WP_Term {}
function footer_html() {
	ob_start();
	include dirname( __DIR__ ) . '/template-parts/site/footer-meta.php';
	return ob_get_clean();
}

// 1. The setting: its place, its default and its sanitizer.
$customizer = new WP_Customize_Manager();
proof_customize_register( $customizer );
check( isset( $customizer->settings['proof_footer_copyright'] ), 'proof_footer_copyright is registered' );
$setting = $customizer->settings['proof_footer_copyright'];
$control = $customizer->controls['proof_footer_copyright'];
check( '' === $setting->default, 'The setting is empty by default' );
check( 'proof_sanitize_footer_copyright_input' === $setting->sanitize_callback, 'The setting has its own sanitizer' );
check( 'proof_theme_options' === $control->section, 'The control is in the same section as the footer editorial note' );
check( $control->section === $customizer->controls['proof_editorial_note']->section, 'It shares the footer note\'s section' );
check( 'Proof Theme' === $customizer->sections['proof_theme_options']['title'], 'That section is Proof Theme' );
check( 'textarea' === $control->type, 'The control is a textarea' );
check( 'Footer copyright line' === $control->label, 'The control\'s label is "Footer copyright line"' );

// 2. Plain text and links only.
$line = 'Copyright &copy; 2023 Jim Lunsford. All rights reserved. A <a href="https://phoenix233.com" target="_blank" rel="noopener" class="x" onclick="evil()">Phoenix 2:33 LLC</a> Project.';
$want = 'Copyright &copy; 2023 Jim Lunsford. All rights reserved. A <a href="https://phoenix233.com" target="_blank" rel="noopener">Phoenix 2:33 LLC</a> Project.';
check( $want === proof_sanitize_footer_copyright_input( $line ), 'A link keeps href, target and rel and loses every other attribute' );
$stripped = proof_sanitize_footer_copyright_input( ' Hello <strong>bold</strong><em>x</em><script>y</script> ' );
check( false === strpos( $stripped, '<' ) && 0 === strpos( $stripped, 'Hello bold' ), 'Other tags are removed, and the value is trimmed' );
check( '<a>x</a>' === proof_sanitize_footer_copyright_input( '<a href="javascript:evil()">x</a>' ), 'A javascript: address is dropped' );
check( '' === proof_sanitize_footer_copyright_input( '   ' ), 'Whitespace saves as empty' );
check( '' === proof_sanitize_footer_copyright_input( array( 'x' ) ), 'A non-text value saves as empty' );

// 3. Empty: byte for byte the 2.8.0 footer.
$old = <<<'HTML'
<footer id="colophon" class="site-footer proof-footer">
	<div class="proof-container proof-footer-inner">
		
		<div class="proof-footer-meta">
			<p class="proof-footer-copyright">
				&copy; 2026 Jim Lunsford.
			</p>
			<p class="proof-footer-links">
				<a href="https://jimlunsford.com/contact-jim-lunsford/">Contact</a>
				<span aria-hidden="true">|</span>
				<a href="https://jimlunsford.com/jim-lunsford-privacy-policy/">Privacy Policy</a>
				<span aria-hidden="true">|</span>
				<a href="https://jimlunsford.com/jim-lunsford-disclaimer/">Disclaimer</a>
				<span aria-hidden="true">|</span>
				<a href="https://jimlunsford.com/how-this-content-is-written/">How This Content Is Written</a>
			</p>
			<p class="proof-footer-sites">
				<a href="https://jimlunsford.net" rel="noopener noreferrer">JimLunsford.net</a>
				<span aria-hidden="true">|</span>
				<a href="https://onlyempowerment.com/" rel="noopener noreferrer">Only Empowerment</a>
				<span aria-hidden="true">|</span>
				<a href="https://phoenix233.com" rel="noopener noreferrer">Phoenix 2:33 LLC</a>
			</p>
			<p class="proof-footer-note">This site holds my writing on AI and technology, a back catalog on discipline and recovery, and the projects I build. It is personal and educational, not medical or clinical care.</p>
		</div>
	</div>
</footer>

HTML;
$empty = footer_html();
check( $old === $empty, "With the setting empty the footer is 2.8.0's, byte for byte" );
$GLOBALS['proof_test_mods']['proof_footer_copyright'] = '   ';
check( $old === footer_html(), 'A whitespace-only saved value prints the default line too' );
check( '' === proof_get_footer_copyright(), 'The helper returns an empty string for it' );

// 4. Set: the text replaces the line, in the same element and class.
$value = 'Copyright © 2023 Jim Lunsford. All rights reserved. A Phoenix 2:33 LLC Project.';
$GLOBALS['proof_test_mods']['proof_footer_copyright'] = $value;
$set  = footer_html();
$open = '<p class="proof-footer-copyright">' . $value . '</p>' . "\n";
check( 1 === substr_count( $set, 'class="proof-footer-copyright"' ), 'One copyright element prints' );
check( false !== strpos( $set, $open ), 'The setting\'s text prints in .proof-footer-copyright' );
check( $set === str_replace( "<p class=\"proof-footer-copyright\">\n\t\t\t\t&copy; 2026 Jim Lunsford.\n\t\t\t</p>\n", $open, $old ), 'Nothing else in the footer changes' );
check( false !== strpos( $set, '<a href="https://phoenix233.com" rel="noopener noreferrer">Phoenix 2:33 LLC</a>' ), 'The related-sites row keeps its Phoenix 2:33 LLC link' );

// 5. Set, with a link, from a stored value that skipped the sanitizer.
$GLOBALS['proof_test_mods']['proof_footer_copyright'] = 'A <a href="https://phoenix233.com" target="_blank" rel="noopener" onclick="x()">Phoenix 2:33 LLC</a> Project.<script>x()</script>';
check( false !== strpos( footer_html(), '<p class="proof-footer-copyright">A <a href="https://phoenix233.com" target="_blank" rel="noopener">Phoenix 2:33 LLC</a> Project.x()</p>' ), 'A stored value is limited to text and links when the footer prints' );

if ( $failed ) {
	fwrite( STDERR, count( $failed ) . " of $checks checks failed:\n- " . implode( "\n- ", $failed ) . "\n" );
	exit( 1 );
}
echo "Footer copyright: $checks checks passed.\n";

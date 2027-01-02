<?php
/**
 * Offline 2.6.0 regression tests without loading or writing a WordPress site:
 * the résumé's headline, summary and Selected Work, and where it ends; the
 * Follow section's YouTube slot and LinkedIn default, with their Customizer
 * settings and controls; the defaults of the homepage identity line, the
 * short bio and the author block; and no runtime file holding the copy 2.6.0
 * replaces. Since 2.7.0 the identity line's default is empty and the short
 * bio's is the whole hero paragraph. tests/project-cards.php covers Open to
 * Work, which has no default copy since 2.7.0.
 *
 * PROOF_COUNT_FAILURES=1 counts failed checks instead of stopping at the
 * first, for running the suite against an earlier release.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['proof_test_mods'] = array();
function get_theme_mod( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['proof_test_mods'] ) ? $GLOBALS['proof_test_mods'][ $key ] : $default; }
function home_url( $path = '' ) { return 'https://jimlunsford.com' . $path; }
function absint( $value ) { return abs( (int) $value ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function esc_url( $value ) { return preg_match( '#^https?://#i', (string) $value ) ? htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8', false ) : ''; }
function esc_url_raw( $value, $protocols = null ) { return preg_match( '#^https?://#i', (string) $value ) ? (string) $value : ''; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function __( $value, $domain = '' ) { return $value; }
function esc_html_e( $value, $domain = '' ) { echo esc_html( $value ); }
function get_template_directory() { return dirname( __DIR__ ); }
function add_action() {}
function add_filter() {}
// sanitize_title() for ASCII input, returning its fallback for an empty result as WordPress does.
function sanitize_title( $title, $fallback_title = '', $context = 'save' ) {
 $slug = trim( preg_replace( '/[\s-]+/', '-', preg_replace( '/[^a-z0-9_\s-]/', '', strtolower( strip_tags( (string) $title ) ) ) ), '-' );
 return '' === $slug ? $fallback_title : $slug;
}
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_kses( $value, $allowed_html ) { return strip_tags( (string) $value, '<' . implode( '><', array_keys( $allowed_html ) ) . '>' ); }
// The Customizer's URL defaults look for pages and categories, and the
// résumé's Proof of Work for the Projects category: there are none.
define( 'OBJECT', 'OBJECT' );
class WP_Post {}
class WP_Term {}
function get_page_by_path() { return null; }
function get_permalink() { return false; }
function get_category_by_slug() { return false; }
// Enough of the Customizer to register the theme's settings and controls. As
// in WordPress, a setting's sanitize_callback is a filter, called with the
// value and the setting itself.
#[AllowDynamicProperties]
class WP_Customize_Setting {
 public $id; public $default = ''; public $sanitize_callback = '';
 public function __construct( $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
 public function sanitize( $value ) { return call_user_func( $this->sanitize_callback, $value, $this ); }
}
#[AllowDynamicProperties]
class WP_Customize_Control {
 public $id; public $section = ''; public $label = ''; public $type = 'text'; public $choices = array(); public $description = '';
 public function __construct( $manager, $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
}
class WP_Customize_Media_Control extends WP_Customize_Control {}
class WP_Customize_Manager {
 public $sections = array(); public $settings = array(); public $controls = array();
 public function add_section( $id, $args = array() ) { $this->sections[ $id ] = $args; }
 public function add_setting( $id, $args = array() ) { $this->settings[ $id ] = new WP_Customize_Setting( $id, $args ); }
 public function add_control( $id, $args = array() ) { $control = $id instanceof WP_Customize_Control ? $id : new WP_Customize_Control( $this, $id, $args ); $this->controls[ $control->id ] = $control; }
}
// The résumé page's loop: one page, the résumé, with nothing in the editor.
$GLOBALS['proof_test_loop'] = 0;
function have_posts() { return 0 === $GLOBALS['proof_test_loop']++; }
function the_post() {}
function get_the_content() { return ''; }
function the_content() {}
function the_ID() { echo 2387; }
function post_class( $class = '' ) { echo 'class="' . esc_attr( $class ) . '"'; }
function the_title() { echo 'Résumé'; }
function get_header() {}
function get_footer() {}
require dirname( __DIR__ ) . '/functions.php';

$checks = 0;
$failed = array();
function check( $condition, $message ) {
	global $checks, $failed;
	$checks++;
	if ( ! $condition ) {
		if ( '1' !== getenv( 'PROOF_COUNT_FAILURES' ) ) {
			throw new RuntimeException( $message );
		}
		$failed[] = $message;
	}
}
function setting( $customizer, $id ) { return isset( $customizer->settings[ $id ] ) ? $customizer->settings[ $id ] : new WP_Customize_Setting( $id, array( 'default' => null ) ); }
function control( $customizer, $id ) { return isset( $customizer->controls[ $id ] ) ? $customizer->controls[ $id ] : new WP_Customize_Control( $customizer, $id, array( 'label' => null ) ); }
$customizer = new WP_Customize_Manager();
proof_customize_register( $customizer );

// The copy JimLunsford.com saves for the homepage identity line and short bio
// and for the author block beside posts. Since 2.7.0 the site saves no
// identity line, and the short bio holds the whole hero paragraph: 2.6.0's
// identity line, then its short bio.
$identity_line = '';
$short_bio     = 'I build and maintain web applications, browser games, and publishing software, using AI workflows I built for coding and publishing. I write about AI and technology, and I\'ve published books on discipline and recovery. I build on my own time because I love the work. If something I\'ve built or written helps you, it did its job.';
$author_block  = 'Jim Lunsford builds and maintains web applications, browser games, and publishing software, using AI workflows he built for coding and publishing. He writes about AI and technology, and has published books on discipline and recovery.';

// 1. The defaults that return when one of those settings is cleared are that
// copy, in the helpers and in the Customizer, and a saved value still wins.
check( $identity_line === proof_get_identity_line(), 'Identity line: the default is empty, as the site saves it' );
check( $short_bio === proof_get_identity_bio(), 'Short bio: the default is the saved copy' );
check( $author_block === proof_get_author_block_text(), 'Author block: the default is the saved copy' );
foreach ( array( 'proof_identity_line' => $identity_line, 'proof_identity_bio' => $short_bio, 'proof_author_block_text' => $author_block ) as $id => $text ) {
	$setting = setting( $customizer, $id );
	check( $text === $setting->default && 'proof_sanitize_textarea_input' === $setting->sanitize_callback, $id . ': the Customizer default is the same text, with the same sanitizer' );
	check( null !== $setting->default && $text === $setting->sanitize( $text ), $id . ': the default comes through its sanitizer unchanged' );
}
$GLOBALS['proof_test_mods'] = array( 'proof_identity_line' => 'Saved line.', 'proof_identity_bio' => 'Saved bio.', 'proof_author_block_text' => 'Saved text.' );
check( array( 'Saved line.', 'Saved bio.', 'Saved text.' ) === array( proof_get_identity_line(), proof_get_identity_bio(), proof_get_author_block_text() ), 'Saved values still win over the defaults' );
$GLOBALS['proof_test_mods'] = array();

// 2. Follow. A YouTube slot right after LinkedIn, which now defaults to its
// current address. Slot keys are setting identities and keep their order.
$social   = proof_get_identity_social_defaults();
$expected = array(
	'microblog' => array( 'label' => 'Microblog', 'url' => 'https://jimlunsford.net' ),
	'x'         => array( 'label' => 'X', 'url' => 'https://x.com/jimlunsford' ),
	'github'    => array( 'label' => 'GitHub', 'url' => 'https://github.com/jimlunsford' ),
	'linkedin'  => array( 'label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/in/lunsfordjim/' ),
	'youtube'   => array( 'label' => 'YouTube', 'url' => 'https://www.youtube.com/@jimlunsford' ),
	'contact'   => array( 'label' => 'Contact', 'url' => '' ),
	'facebook'  => array( 'label' => 'Facebook', 'url' => '' ),
);
check( array_keys( $expected ) === array_keys( $social ), 'Follow slots: microblog, x, github, linkedin, youtube, contact, facebook' );
foreach ( $expected as $key => $link ) {
	check( isset( $social[ $key ] ) && $link === $social[ $key ], $key . ': default label ' . $link['label'] . ' and URL ' . ( '' === $link['url'] ? '(none)' : $link['url'] ) );
}
$links = function( $mods = array() ) {
	$GLOBALS['proof_test_mods'] = $mods;
	$shown = array_map( function( $link ) { return array( $link['label'], $link['url'] ); }, proof_get_identity_social_links() );
	$GLOBALS['proof_test_mods'] = array();
	return $shown;
};
$five = array( array( 'Microblog', 'https://jimlunsford.net' ), array( 'X', 'https://x.com/jimlunsford' ), array( 'GitHub', 'https://github.com/jimlunsford' ), array( 'LinkedIn', 'https://www.linkedin.com/in/lunsfordjim/' ), array( 'YouTube', 'https://www.youtube.com/@jimlunsford' ) );
check( $five === $links(), 'Nothing saved: Microblog, X, GitHub, LinkedIn, YouTube; Contact and Facebook have no URL and stay hidden' );
check( $five === $links( array( 'proof_identity_social_youtube_url' => 'https://www.youtube.com/@jimlunsford' ) ), 'The YouTube URL saved in the Customizer: the same five links' );
check( array_slice( $five, 0, 4 ) === $links( array( 'proof_identity_social_youtube_url' => '' ) ), 'A blank YouTube URL hides the slot, and the rest close the gap' );
check( array_slice( $five, 0, 4 ) === $links( array( 'proof_identity_social_youtube_label' => '' ) ), 'A blank YouTube label hides the slot' );
check( array_merge( array_slice( $five, 0, 4 ), array( array( 'Videos', 'https://www.youtube.com/@jimlunsford' ) ) ) === $links( array( 'proof_identity_social_youtube_label' => 'Videos' ) ), 'A saved YouTube label replaces the default' );
check( array( 'LinkedIn', 'https://www.linkedin.com/in/fixture/' ) === $links( array( 'proof_identity_social_linkedin_url' => 'https://www.linkedin.com/in/fixture/' ) )[3], 'A saved LinkedIn URL still wins over the new default' );
check( array( array( 'YouTube', 'https://www.youtube.com/@jimlunsford' ), array( 'Contact', 'https://jimlunsford.com/contact-jim-lunsford/' ) ) === array_slice( $links( array( 'proof_identity_social_contact_url' => 'https://jimlunsford.com/contact-jim-lunsford/' ) ), 4 ), 'A saved Contact URL shows Contact after YouTube' );
// Each slot has a label and a URL setting and control, numbered by position:
// YouTube is Link 5, and Contact and Facebook are now Links 6 and 7. Setting
// names are unchanged, so saved values keep their slots.
$controls = array_values( array_filter( array_keys( $customizer->controls ), function( $id ) { return 0 === strpos( $id, 'proof_identity_social_' ) && 'proof_identity_social_heading' !== $id; } ) );
$order    = array();
$number   = 0;
foreach ( $expected as $key => $link ) {
	$number++;
	$order[] = 'proof_identity_social_' . $key . '_label';
	$order[] = 'proof_identity_social_' . $key . '_url';
	$label = setting( $customizer, 'proof_identity_social_' . $key . '_label' );
	$url   = setting( $customizer, 'proof_identity_social_' . $key . '_url' );
	check( $link['label'] === $label->default && 'proof_sanitize_text_input' === $label->sanitize_callback, $key . ': label setting, its default and sanitizer' );
	check( $link['url'] === $url->default && 'proof_sanitize_url_input' === $url->sanitize_callback, $key . ': URL setting, its default and sanitizer' );
	$control = control( $customizer, 'proof_identity_social_' . $key . '_label' );
	check( 'proof_identity_social' === $control->section && sprintf( 'Link %d label', $number ) === $control->label && 'text' === $control->type, $key . ': a text control, Link ' . $number . ' label' );
	$control = control( $customizer, 'proof_identity_social_' . $key . '_url' );
	check( 'proof_identity_social' === $control->section && sprintf( 'Link %d URL', $number ) === $control->label && 'url' === $control->type, $key . ': a URL control, Link ' . $number . ' URL' );
}
check( $order === $controls, 'Follow controls: a label and a URL for each slot, in slot order, YouTube\'s right after LinkedIn\'s' );
$youtube_url = setting( $customizer, 'proof_identity_social_youtube_url' );
check( null !== $youtube_url->default && 'https://www.youtube.com/@jimlunsford' === $youtube_url->sanitize( 'https://www.youtube.com/@jimlunsford' ) && '' === $youtube_url->sanitize( 'javascript:alert(1)' ), 'The YouTube URL setting saves a web address as typed and drops anything else' );

// 3. The résumé. The headline, the summary's first two sentences, the
// Selected Work introduction read "publishing software"; Free Country leads Selected Work.
$summary_rest = 'I define requirements, direct AI-assisted implementation, evaluate the results, and manage testing, documentation, deployment, and ongoing maintenance. My background also includes government IT, computer repair, staff training, and operational roles requiring independent judgment and accurate documentation.';
check( 'Web Applications | Product Development | Publishing Software | Technical Operations' === proof_get_resume_headline(), 'Résumé headline' );
check( 'I build and maintain web applications, browser games, and publishing software. My work includes original products, custom themes, and the modernization of a legacy PHP game. ' . $summary_rest === proof_get_resume_summary(), 'Résumé summary: two new opening sentences, then the rest as before' );
$free_country = array(
	'label'       => 'Browser Game',
	'title'       => 'Free Country',
	'description' => 'A free browser game about war and survival, told in text and pictures. They invaded the country. Take it back, town by town, starting in Columbus, Indiana. In development. I planned it in a design document and build plan, then directed it phase by phase: each phase goes through reviewed pull requests, is deployed to a dev server, and is played through before the next one starts. The code is public on GitHub. Project technologies: PHP, MariaDB.',
	'links'       => array(
		array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/freecountry' ),
		array( 'label' => 'Project Website', 'url' => 'https://freecountrygame.com/' ),
	),
);
// Selected Work as Proof 2.5.2 had it, in its order.
$selected_2_5_2 = array(
	array(
		'label'       => 'Publishing Platform',
		'title'       => 'Bonumark Stream',
		'description' => 'An open-source publishing platform supporting short-form posts, media, customizable themes, content portability, and optional ActivityPub federation. I direct product requirements, development priorities, testing, documentation, and releases. The work includes defining the separation between application behavior and theme presentation, evaluating publishing workflows, and maintaining a production installation for everyday use. Project technologies: PHP, MariaDB/MySQL.',
		'links'       => array(
			array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/bonumarkstream' ),
			array( 'label' => 'Project Website', 'url' => 'https://bonumark.org/' ),
		),
	),
	array(
		'label'       => 'Web Application',
		'title'       => 'Only Empowerment',
		'description' => 'A free educational application built around four frameworks I authored: The PERIOD Code, How to Rebuild Yourself, The Discipline Loop, and Pure Execution Mode. It combines teaching, worked examples, and optional interactive practice. I directed the product structure, content, interactions, accessibility requirements, testing, and production launch. The application includes complete reading editions that work without JavaScript and requires no accounts or submission of practice responses. Project technologies: TypeScript, Preact, Vite.',
		'links'       => array(
			array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/only-empowerment' ),
			array( 'label' => 'Live Application', 'url' => 'https://onlyempowerment.com/' ),
		),
	),
	array(
		'label'       => 'Legacy Modernization',
		'title'       => 'Legend of the Green Dragon: Resurrection',
		'description' => 'A preservation and modernization project for the classic browser role-playing game Legend of the Green Dragon. I directed the work to support current PHP and database environments, address security issues and defects, and introduce a responsive interface while preserving the original gameplay. My responsibilities included defining scope, reviewing changes, testing installation and gameplay, and accepting release candidates. Project technologies: PHP, MariaDB/MySQL.',
		'links'       => array(
			array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/legend-of-the-green-dragon-resurrection' ),
			array( 'label' => 'Live Application', 'url' => 'https://legendofthegreendragon.com/' ),
		),
	),
	array(
		'label'       => 'WordPress Theme',
		'title'       => 'Proof',
		'description' => 'A WordPress theme developed for JimLunsford.com to support articles, books, projects, archives, and long-form reading. I direct theme requirements, development, and evaluation. I also manage the site’s publishing workflow, content structure, metadata, internal linking, responsive presentation, and ongoing maintenance. Project technologies: PHP, CSS, JavaScript.',
		'links'       => array(
			array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/proof' ),
			array( 'label' => 'Live Website', 'url' => 'https://jimlunsford.com/' ),
		),
	),
);
$selected = proof_get_resume_selected_work();
check( array( 'Free Country', 'Bonumark Stream', 'Legend of the Green Dragon: Resurrection', 'Only Empowerment', 'Proof' ) === array_column( $selected, 'title' ), 'Selected Work: Free Country, Bonumark Stream, Legend of the Green Dragon: Resurrection, Only Empowerment, Proof' );
check( isset( $selected[0] ) && $free_country === $selected[0], 'Free Country: its label, title, description and links' );
check( array( $selected_2_5_2[0], $selected_2_5_2[2], $selected_2_5_2[1], $selected_2_5_2[3] ) === array_slice( $selected, 1 ), 'The other four entries are 2.5.2\'s, word for word; only Legend of the Green Dragon moves ahead of Only Empowerment' );
foreach ( $selected as $entry ) {
	check( array( 'label', 'title', 'description', 'links' ) === array_keys( $entry ) && 2 === count( $entry['links'] ) && 'Source Code' === $entry['links'][0]['label'] && 0 === strpos( $entry['links'][0]['url'], 'https://github.com/jimlunsford/' ), $entry['title'] . ': the same fields as every entry, and two links, its source code on GitHub first' );
}
// The page as a visitor sees it, rendered in its own scope.
function render_resume() {
	$GLOBALS['proof_test_loop'] = 0;
	ob_start();
	include dirname( __DIR__ ) . '/page-resume.php';
	return ob_get_clean();
}
$resume = render_resume();
check( 1 === substr_count( $resume, '<p class="proof-resume-headline">Web Applications | Product Development | Publishing Software | Technical Operations</p>' ), 'Résumé page: the headline' );
check( 1 === substr_count( $resume, '<p class="proof-resume-summary">' . esc_html( 'I build and maintain web applications, browser games, and publishing software. My work includes original products, custom themes, and the modernization of a legacy PHP game. ' . $summary_rest ) . '</p>' ), 'Résumé page: the summary' );
check( 1 === substr_count( $resume, '<p>I manage projects from initial requirements through production use. These examples show the applications, games, and publishing software I direct, test, release, and maintain.</p>' ), 'Résumé page: the Selected Work introduction' );
// 2.9.2: the header is the title, headline, summary and links, and the page
// ends after Education & Training: no line between the summary and the links,
// and no closing section.
preg_match( '#<header class="proof-resume-header[^"]*">(.*?)</header>#s', $resume, $header );
preg_match_all( '#<(h1|p) class="([^"]*)"#', isset( $header[1] ) ? $header[1] : '', $lines );
check( array( 'proof-page-title', 'proof-resume-headline', 'proof-resume-summary', 'proof-link-row proof-resume-actions' ) === $lines[2] && 3 === substr_count( $header[1], '<p' ), 'Résumé page: the header is the title, headline, summary and links, nothing else' );
preg_match_all( '#<a href="([^"]*)">([^<]*)</a>#', $header[1], $links );
check( array( 'Contact', 'GitHub', 'Projects', 'Writing' ) === $links[2] && array( 'https://jimlunsford.com/contact-jim-lunsford/', 'https://github.com/jimlunsford', 'https://jimlunsford.com/projects/', 'https://jimlunsford.com/the-work/' ) === $links[1], 'Résumé page: the header links Contact, GitHub, Projects and Writing' );
preg_match_all( '#<h2 id="([^"]*)">#', $resume, $headings );
check( array( 'proof-resume-capabilities-heading', 'proof-resume-selected-work-heading', 'proof-resume-experience-heading', 'proof-resume-technical-heading', 'proof-resume-training-heading' ) === $headings[1], 'Résumé page: its sections, in order, Education & Training last (no Proof of Work without posts)' );
check( 1 === preg_match( '#<ul class="proof-resume-training-list">(?:\s*<li>[^<]*</li>)+\s*</ul>\s*</section>\s*</article>\s*</div>\s*$#', $resume ), 'Résumé page: nothing follows Education & Training' );
check( 0 === substr_count( $resume, 'proof-button' ), 'Résumé page: no buttons' );
preg_match_all( '#\t*<article class="proof-resume-work-item">.*?</article>\n#s', $resume, $items );
$seen = array();
foreach ( $items[0] as $item ) {
	preg_match( '#<p class="proof-resume-label">([^<]*)</p>#', $item, $label );
	preg_match( '#<h3>([^<]*)</h3>#', $item, $title );
	preg_match_all( '#<a href="([^"]*)">([^<]*)</a>#', $item, $anchors, PREG_SET_ORDER );
	$seen[] = array( $label[1], $title[1], array_map( function( $anchor ) { return array( $anchor[2], $anchor[1] ); }, $anchors ), substr_count( $item, '<span aria-hidden="true"> · </span>' ) );
}
check( array(
	array( 'Browser Game', 'Free Country', array( array( 'Source Code', 'https://github.com/jimlunsford/freecountry' ), array( 'Project Website', 'https://freecountrygame.com/' ) ), 1 ),
	array( 'Publishing Platform', 'Bonumark Stream', array( array( 'Source Code', 'https://github.com/jimlunsford/bonumarkstream' ), array( 'Project Website', 'https://bonumark.org/' ) ), 1 ),
	array( 'Legacy Modernization', 'Legend of the Green Dragon: Resurrection', array( array( 'Source Code', 'https://github.com/jimlunsford/legend-of-the-green-dragon-resurrection' ), array( 'Live Application', 'https://legendofthegreendragon.com/' ) ), 1 ),
	array( 'Web Application', 'Only Empowerment', array( array( 'Source Code', 'https://github.com/jimlunsford/only-empowerment' ), array( 'Live Application', 'https://onlyempowerment.com/' ) ), 1 ),
	array( 'WordPress Theme', 'Proof', array( array( 'Source Code', 'https://github.com/jimlunsford/proof' ), array( 'Live Website', 'https://jimlunsford.com/' ) ), 1 ),
) === $seen, 'Résumé page: Selected Work labels, titles and links, in order, each pair of links split by a middle dot' );
// Free Country's entry is Bonumark Stream's markup with Free Country's text.
if ( 5 === count( $items[0] ) ) {
	$bonumark = $items[0][1];
	foreach ( array( 'label', 'title', 'description' ) as $field ) { $bonumark = str_replace( '>' . esc_html( $selected[1][ $field ] ) . '<', '>' . esc_html( $free_country[ $field ] ) . '<', $bonumark ); }
	$bonumark = str_replace( array( 'https://github.com/jimlunsford/bonumarkstream', 'https://bonumark.org/' ), array( 'https://github.com/jimlunsford/freecountry', 'https://freecountrygame.com/' ), $bonumark );
	check( $bonumark === $items[0][0], 'Free Country: the same markup as every entry, byte for byte' );
} else {
	check( false, 'Résumé page: five Selected Work entries, found ' . count( $items[0] ) );
}

// 4. No runtime file holds the copy 2.6.0 replaces, and each default with
// text is in the helpers and the Customizer once. Section 1 checks the empty
// identity line default in both.
$root    = dirname( __DIR__ );
$runtime = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
	$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
	if ( in_array( $file->getExtension(), array( 'php', 'css', 'js' ), true ) && ! preg_match( '#^(tests|docs|\.github|\.git|node_modules)/#', $relative ) ) { $runtime[ $relative ] = file_get_contents( $file->getPathname() ); }
}
ksort( $runtime );
check( count( $runtime ) > 40 && isset( $runtime['functions.php'], $runtime['inc/helpers.php'], $runtime['page-resume.php'] ), 'Runtime files found' );
$replaced = array(
	'publishing systems',
	'WordPress software',
	'linkedin.com/in/jim-lunsford-63421a6',
	'I build tools, write when something is worth saying, and share work from a life I had to rebuild.',
	'My work comes from recovery, discipline, ownership, fatherhood, fitness, night shifts, software projects, and the daily choice to keep becoming the man I said I was going to be.',
	'Jim Lunsford builds tools, writes when something matters, keeps his standards, and shares lessons from recovery, law enforcement, corrections, fitness, and real life.',
);
foreach ( $replaced as $old ) {
	$left = array();
	foreach ( $runtime as $path => $code ) {
		if ( false !== stripos( $code, $old ) ) { $left[] = $path; }
	}
	check( array() === $left, '"' . $old . '" is gone from the runtime files' . ( $left ? ', but is in ' . implode( ', ', $left ) : '' ) );
}
// 2.9.2: nothing is left of the two résumé parts it removes.
foreach ( array( 'proof-resume-availability', 'proof-resume-closing', 'proof_get_resume_interest_line' ) as $old ) {
	$left = array_keys( array_filter( $runtime, function( $code ) use ( $old ) { return false !== strpos( $code, $old ); } ) );
	check( array() === $left, $old . ' is gone from the runtime files' . ( $left ? ', but is in ' . implode( ', ', $left ) : '' ) );
}
foreach ( array( $short_bio, $author_block ) as $text ) {
	$literal = var_export( $text, true );
	check( 1 === substr_count( $runtime['inc/helpers.php'], '$default = ' . $literal . ';' ) && 1 === substr_count( $runtime['functions.php'], "'default'           => " . $literal . ',' ), 'Once in each file: ' . substr( $text, 0, 40 ) . '...' );
}

if ( $failed ) {
	foreach ( $failed as $message ) { echo 'FAIL: ' . $message . "\n"; }
	echo 'FAILED: ' . count( $failed ) . ' of ' . $checks . " résumé, Follow and default copy checks.\n";
	exit( 1 );
}
echo 'PASS: ' . $checks . " résumé, Follow and default copy checks.\n";

<?php
/**
 * Offline 2.7.0 and 2.8.0 regression tests without loading or writing a
 * WordPress site: the defaults 2.7.0 brings in line with JimLunsford.com (The
 * Work's header, the Five Pillars introduction, the Projects page header and
 * the footer note, each in its helper and its Customizer setting; The Work's
 * four Start Here cards), the ones 2.8.0 does (the homepage Start Here
 * destinations and the Bonumark Stream card), and AI & Tech first in Browse
 * All Writing. tests/identity-copy.php covers the hero's defaults,
 * tests/project-cards.php Open to Work, and tests/default-wording.php retired
 * wording in every default.
 *
 * PROOF_COUNT_FAILURES=1 counts failed checks instead of stopping at the
 * first, for running the suite against an earlier release.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );
$GLOBALS['proof_test_mods']  = array();
$GLOBALS['proof_test_posts'] = array();
$GLOBALS['proof_test_terms'] = array();
function get_theme_mod( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['proof_test_mods'] ) ? $GLOBALS['proof_test_mods'][ $key ] : $default; }
function home_url( $path = '' ) { return 'https://jimlunsford.com' . $path; }
function absint( $value ) { return abs( (int) $value ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function esc_url( $value ) { return preg_match( '#^https?://#i', (string) $value ) ? htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8', false ) : ''; }
function esc_url_raw( $value, $protocols = null ) { return preg_match( '#^https?://#i', (string) $value ) ? (string) $value : ''; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $value ) { return esc_html( $value ); }
function __( $value, $domain = '' ) { return $value; }
function esc_html_e( $value, $domain = '' ) { echo esc_html( $value ); }
function _n( $single, $plural, $number, $domain = '' ) { return 1 === (int) $number ? $single : $plural; }
function number_format_i18n( $number ) { return number_format( (float) $number ); }
function get_template_directory() { return dirname( __DIR__ ); }
function add_action() {}
function add_filter() {}
function sanitize_title( $title ) { return strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', (string) $title ), '-' ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_kses( $value, $allowed_html ) { return strip_tags( (string) $value, '<' . implode( '><', array_keys( $allowed_html ) ) . '>' ); }
function wp_kses_post( $value ) { return (string) $value; }
function is_wp_error( $thing ) { return false; }
// Posts by path. A published post has a permalink; nothing else does.
#[AllowDynamicProperties]
class WP_Post {}
#[AllowDynamicProperties]
class WP_Term {}
function get_page_by_path( $path, $output = OBJECT, $type = 'post' ) {
	if ( 'post' !== $type || ! isset( $GLOBALS['proof_test_posts'][ $path ] ) ) { return null; }
	$post = new WP_Post();
	$post->ID = $GLOBALS['proof_test_posts'][ $path ];
	return $post;
}
function get_post( $id ) {
	$path = array_search( (int) $id, $GLOBALS['proof_test_posts'], true );
	if ( false === $path ) { return null; }
	$post = new WP_Post();
	$post->ID = (int) $id; $post->post_type = 'post'; $post->post_status = 'publish'; $post->post_name = $path;
	return $post;
}
function get_permalink( $id ) { $post = get_post( $id ); return $post ? 'https://jimlunsford.com/' . $post->post_name . '/' : false; }
// Categories with published posts, as get_terms() returns them: the Projects
// category and those beneath it are left out by the query, so they are left
// out of the list here.
function get_category_by_slug( $slug ) { return false; }
function get_terms( $args ) { return $GLOBALS['proof_test_terms']; }
function get_category_link( $term ) { return 'https://jimlunsford.com/category/' . $term->slug . '/'; }
function wp_trim_words( $text, $words = 55, $more = null ) { return trim( (string) $text ); }
// Enough of the Customizer to register the theme's settings and controls.
#[AllowDynamicProperties]
class WP_Customize_Setting {
	public $id; public $default = ''; public $sanitize_callback = '';
	public function __construct( $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
}
#[AllowDynamicProperties]
class WP_Customize_Control {
	public $id; public $section = ''; public $label = ''; public $type = 'text';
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
		if ( '1' !== getenv( 'PROOF_COUNT_FAILURES' ) ) {
			throw new RuntimeException( $message );
		}
		$failed[] = $message;
	}
}
function setting( $customizer, $id ) { return isset( $customizer->settings[ $id ] ) ? $customizer->settings[ $id ] : new WP_Customize_Setting( $id, array( 'default' => null ) ); }
function control( $customizer, $id ) { return isset( $customizer->controls[ $id ] ) ? $customizer->controls[ $id ] : new WP_Customize_Control( $customizer, $id, array( 'label' => null ) ); }
function render_part( $path ) {
	ob_start();
	include dirname( __DIR__ ) . '/' . $path;
	return ob_get_clean();
}
$customizer = new WP_Customize_Manager();
proof_customize_register( $customizer );
$helpers   = file_get_contents( dirname( __DIR__ ) . '/inc/helpers.php' );
$functions = file_get_contents( dirname( __DIR__ ) . '/functions.php' );

// 1. The Work's header, the Five Pillars introduction, the Projects page
// header and the footer note: each default is the copy the site saves, in
// the helper and in the Customizer, written once in each file. A saved value
// still wins.
$the_work = 'A guide to my writing: AI and technology now, plus the back catalog on discipline and recovery and the frameworks that came out of it.';
$pillars  = 'The core ideas in my discipline and recovery writing: Higher Standards, Discipline, Self-Trust, Identity Rebuild, and Recovery Without Dependency. Together, they show people how to rebuild themselves with structure, proof, and long-term strength.';
$projects = 'The web apps, browser games, and publishing software I build and maintain, plus the build notes behind them.';
$note     = 'This site holds my writing on AI and technology, a back catalog on discipline and recovery, and the projects I build. It is personal and educational, not medical or clinical care.';
foreach ( array(
	'proof_the_work_description' => array( 'proof_get_the_work_description', $the_work, 'proof_sanitize_textarea_input' ),
	'proof_pillars_intro'        => array( 'proof_get_pillars_intro', $pillars, 'proof_sanitize_textarea_input' ),
	'proof_projects_description' => array( 'proof_get_projects_description', $projects, 'proof_sanitize_textarea_input' ),
	'proof_editorial_note'       => array( 'proof_get_editorial_note', $note, 'proof_sanitize_textarea_input' ),
) as $id => list( $getter, $text, $sanitizer ) ) {
	check( $text === $getter(), $getter . '(): with nothing saved, the copy the site saves' );
	$setting = setting( $customizer, $id );
	check( $text === $setting->default && $sanitizer === $setting->sanitize_callback, $id . ': the Customizer default is the same text, with the same sanitizer' );
	check( 1 === substr_count( $helpers, '$default = ' . var_export( $text, true ) . ';' ) && 1 === substr_count( $functions, "'default'           => " . var_export( $text, true ) . ',' ), $id . ': written once in inc/helpers.php and once in functions.php' );
	$GLOBALS['proof_test_mods'] = array( $id => ' Saved text. ' );
	check( 'Saved text.' === $getter(), $id . ': a saved value still wins' );
	$GLOBALS['proof_test_mods'] = array();
}
check( 108 === strlen( $projects ) && 179 === strlen( $note ), 'The Projects page header is 108 characters and the footer note 179, as decided' );
// Since 2.8.0 the Projects page's Start Here button links Why I Build This
// Way, as the site's does since December 18, 2026: the post's address while
// it is published, and the home page without it. The Customizer's default is
// the same, written once in each file, and a saved address still wins.
$start_here = setting( $customizer, 'proof_projects_start_here_url' );
check( 'https://jimlunsford.com/' === proof_get_projects_start_here_url() && 'https://jimlunsford.com/' === $start_here->default && 'proof_sanitize_url_input' === $start_here->sanitize_callback, 'Projects Start Here: without Why I Build This Way, the home page, in the helper and the Customizer' );
$GLOBALS['proof_test_posts'] = array( 'why-i-build-this-way' => 2062 );
check( 'https://jimlunsford.com/why-i-build-this-way/' === proof_get_projects_start_here_url(), 'Projects Start Here: with Why I Build This Way published, its address, as the site saves it' );
$GLOBALS['proof_test_mods'] = array( 'proof_projects_start_here_url' => 'https://jimlunsford.com/saved-start/' );
check( 'https://jimlunsford.com/saved-start/' === proof_get_projects_start_here_url(), 'Projects Start Here: a saved address still wins' );
$GLOBALS['proof_test_mods']  = array();
$GLOBALS['proof_test_posts'] = array();
check( 1 === substr_count( $helpers, "function proof_get_projects_start_here_url() {\n\t\$default = proof_get_post_url_by_path( 'why-i-build-this-way' );" ) && 1 === substr_count( $functions, "'proof_projects_start_here_url' => array(\n\t\t\t'label'             => __( 'Projects page Start Here URL', 'proof' ),\n\t\t\t'default'           => proof_get_post_url_by_path( 'why-i-build-this-way' )," ), 'Projects Start Here: its default is Why I Build This Way\'s address in inc/helpers.php and in functions.php' );

// 2. The Work's Start Here cards: the four the site shows, in its order.
// Card keys are setting identities and keep their order, so `about` holds
// Core Frameworks and `optional_2` About Jim Lunsford. A card whose post is
// published links its permalink; without it, the home page.
$cards = array(
	'primary'    => array( 'How I Actually Build Software With AI', 'The system behind my AI-assisted development: one chat decides what should happen, another carries out the work, and I decide what happens next.', 'https://jimlunsford.com/how-i-actually-build-software-with-ai/' ),
	'about'      => array( 'Core Frameworks', 'The main systems behind my work: The PERIOD Code, How to Rebuild Yourself, Pure Execution Mode and The Discipline Loop. Start here to understand how the doctrine fits together.', 'https://jimlunsford.com/core-frameworks/' ),
	'optional_1' => array( 'Start Here: Raise Your Standards', 'A direct introduction to the core idea behind this work: higher standards, discipline, proof, and rebuilding without dependency.', 'https://jimlunsford.com/start-here-raise-your-standards/' ),
	'optional_2' => array( 'About Jim Lunsford', 'The story behind the work: addiction, trauma, loss, law enforcement, recovery work, family, hard resets, and the standards that shape what I build, write, and share.', 'https://jimlunsford.com/about-jim-lunsford-discipline/' ),
);
$GLOBALS['proof_test_posts'] = array( 'how-i-actually-build-software-with-ai' => 2509, 'start-here-raise-your-standards' => 1868 );
$defaults = proof_get_start_here_card_defaults();
check( array_keys( $cards ) === array_keys( $defaults ), 'Start Here card keys: primary, about, optional_1, optional_2' );
foreach ( $cards as $key => list( $title, $description, $url ) ) {
	check( isset( $defaults[ $key ] ) && array( 'title' => $title, 'description' => $description, 'url' => $url ) === $defaults[ $key ], $key . ': ' . $title . ', its description and ' . $url );
}
check( array_map( function( $card ) { return array( $card[0], $card[1], $card[2] ); }, array_values( $cards ) ) === array_map( function( $card ) { return array( $card['title'], $card['description'], $card['url'] ); }, array_values( proof_get_start_here_cards() ) ), 'With nothing saved, The Work shows the four cards, in that order' );
$start = render_part( 'template-parts/work/start-here.php' );
preg_match_all( '#<article class="proof-start-card proof-item proof-item--card proof-item--destination">\s*<h3 class="proof-item-title"><a class="proof-item-link" href="([^"]*)">([^<]*)</a></h3>\s*<p class="proof-item-description">([^<]*)</p>\s*</article>#', $start, $printed, PREG_SET_ORDER );
check( array_map( function( $card ) { return array( esc_html( $card[0] ), esc_html( $card[1] ), $card[2] ); }, array_values( $cards ) ) === array_map( function( $match ) { return array( $match[2], $match[3], $match[1] ); }, $printed ) && 4 === substr_count( $start, '<article' ), 'The Work prints four single-destination cards, each title linking its address' );
$GLOBALS['proof_test_posts'] = array();
$unpublished = proof_get_start_here_card_defaults();
check( 'https://jimlunsford.com/' === $unpublished['primary']['url'] && 'https://jimlunsford.com/' === $unpublished['optional_1']['url'] && $cards['about'][2] === $unpublished['about']['url'] && $cards['optional_2'][2] === $unpublished['optional_2']['url'], 'Without their posts, the first and third cards link the home page; the pages keep their addresses' );
foreach ( $cards as $key => list( $title, $description, $url ) ) {
	foreach ( array( 'title' => $title, 'description' => $description, 'url' => $unpublished[ $key ]['url'] ) as $field => $value ) {
		$setting = setting( $customizer, 'proof_start_here_' . $key . '_' . $field );
		check( $value === $setting->default, 'proof_start_here_' . $key . '_' . $field . ': the Customizer default is the card\'s ' . $field );
		$control = control( $customizer, 'proof_start_here_' . $key . '_' . $field );
		check( 'proof_front_page_start_here' === $control->section && $title . ' ' . ( 'url' === $field ? 'URL' : $field ) === $control->label, 'proof_start_here_' . $key . '_' . $field . ': its control is labeled ' . $title . ' ' . ( 'url' === $field ? 'URL' : $field ) );
	}
}
$GLOBALS['proof_test_mods'] = array( 'proof_start_here_primary_title' => 'Saved Title', 'proof_start_here_optional_2_title' => '', 'proof_start_here_optional_2_description' => '' );
$saved = proof_get_start_here_cards();
check( 'Saved Title' === $saved['primary']['title'] && '' === $saved['optional_2']['title'] && false === strpos( render_part( 'template-parts/work/start-here.php' ), 'About Jim Lunsford' ), 'Saved values still win: a saved title replaces the default, and a card saved empty prints nothing' );
$GLOBALS['proof_test_mods'] = array();

// 3. The homepage Start Here destinations. Since 2.8.0 the defaults are what
// the site shows since December 18, 2026: Why I Build This Way, Core
// Frameworks and About Jim Lunsford, in that order, with the site's text.
// The_work's slot held How I Actually Build Software With AI from December
// 11 to 18, so that post's title is checked gone from it. Every other slot
// keeps its title and description but has no default URL, so it stays hidden
// until a URL is saved: a reset can't bring back a card the site retired.
// Articles' description is still the Articles category's, and Projects' the
// Projects page header. The Customizer's defaults are the helper's.
$destinations = proof_get_identity_destination_defaults();
$articles     = 'Longform writing on discipline, resilience, recovery, and growth for those committed to building strength, clarity, and lasting change.';
$live_start   = array(
	'the_work'        => array( 'Why I Build This Way', 'Why I build web apps, browser games, and publishing software, and the reason behind each project.', 'https://jimlunsford.com/why-i-build-this-way/' ),
	'core_frameworks' => array( 'Core Frameworks', 'The PERIOD Code, How to Rebuild Yourself, The Discipline Loop, and Pure Execution Mode, four systems for values, rebuilding, reinforcement, and execution.', 'https://jimlunsford.com/core-frameworks/' ),
	'about'           => array( 'About Jim Lunsford', 'The longer version of who I am, what shaped me, and why this work exists.', 'https://jimlunsford.com/about-jim-lunsford-discipline/' ),
);
check( array( 'microblog', 'the_work', 'articles', 'projects', 'law_enforcement', 'core_frameworks', 'book', 'about', 'contact', 'recovery_beyond_aa' ) === array_keys( $destinations ), 'Destination keys: the ten slots, in their order' );
check( $articles === $destinations['articles']['description'] && 'Articles' === $destinations['articles']['title'] && '' === $destinations['articles']['url'], 'Articles destination: the Articles category description, and no default URL' );
check( $projects === $destinations['projects']['description'] && 'Projects' === $destinations['projects']['title'] && '' === $destinations['projects']['url'], 'Projects destination: the Projects page header, and no default URL' );
foreach ( $destinations as $key => $destination ) {
	$expected = isset( $live_start[ $key ] ) ? ( 'the_work' === $key ? 'https://jimlunsford.com/' : $live_start[ $key ][2] ) : '';
	check( $expected === $destination['url'], $key . ': ' . ( '' === $expected ? 'no default URL, so hidden' : 'its default URL is ' . $expected ) );
	check( '' !== $destination['title'] && '' !== $destination['description'], $key . ': it keeps a title and a description' );
	foreach ( array( 'title', 'description', 'url' ) as $field ) {
		check( $destination[ $field ] === setting( $customizer, 'proof_identity_destination_' . $key . '_' . $field )->default, 'proof_identity_destination_' . $key . '_' . $field . ': the Customizer default is the helper\'s' );
	}
}
foreach ( $live_start as $key => list( $title, $description, $url ) ) {
	check( $title === $destinations[ $key ]['title'] && $description === $destinations[ $key ]['description'], $key . ': ' . $title . ' and the site\'s text' );
}
$shown = function() { return array_map( function( $link ) { return array( $link['title'], $link['description'], $link['url'] ); }, proof_get_identity_destination_links() ); };
$GLOBALS['proof_test_posts'] = array( 'why-i-build-this-way' => 2062 );
check( array_values( $live_start ) === $shown(), 'With nothing saved and the post published, the homepage shows the site\'s three destinations, in its order, with its text' );
check( 97 === strlen( $live_start['the_work'][1] ), 'The_work: the site\'s description, 97 characters' );
$GLOBALS['proof_test_posts'] = array( 'how-i-actually-build-software-with-ai' => 2509 );
check( 'https://jimlunsford.com/' === proof_get_identity_destination_defaults()['the_work']['url'] && ! in_array( 'How I Actually Build Software With AI', array_column( $shown(), 0 ), true ), 'The_work: How I Actually Build Software With AI, the slot\'s card from December 11 to 18, is no longer its default, even with that post published' );
$GLOBALS['proof_test_posts'] = array();
check( array( 'https://jimlunsford.com/', $live_start['core_frameworks'][2], $live_start['about'][2] ) === array_column( $shown(), 2 ), 'Without the post, its card links the home page, as The Work\'s Start Here cards do' );
$GLOBALS['proof_test_mods'] = array( 'proof_identity_destination_projects_url' => 'https://jimlunsford.com/projects/', 'proof_identity_destination_book_url' => 'https://jimlunsford.com/books/' );
check( array( 'Why I Build This Way', 'Projects', 'Core Frameworks', 'Books', 'About Jim Lunsford' ) === array_column( $shown(), 0 ) && $projects === $shown()[1][1], 'A saved URL still brings a hidden slot back, in its place, with its description' );
$GLOBALS['proof_test_mods'] = array( 'proof_identity_destination_the_work_url' => '' );
check( array( 'Core Frameworks', 'About Jim Lunsford' ) === array_column( $shown(), 0 ), 'A URL saved empty still hides a slot' );
$GLOBALS['proof_test_mods'] = array();

// 4. Browse All Writing: AI & Tech (slug ai-tech) first, then the rest by
// published posts, most first, then by name. The live site's categories and
// counts, as December 11, 2026's snapshot of The Work lists them.
$term = function( $id, $name, $slug, $count ) {
	$term = new WP_Term();
	$term->term_id = $id; $term->name = $name; $term->slug = $slug; $term->count = $count; $term->description = '';
	return $term;
};
$live = array(
	$term( 2, 'Articles', 'articles', 38 ),
	$term( 3, 'Notes', 'notes', 22 ),
	$term( 7, 'Recovery Standards', 'recovery-standards', 71 ),
	$term( 53, 'AI &amp; Tech', 'ai-tech', 12 ),
	$term( 9, 'Law Enforcement &amp; Corrections', 'law-enforcement-corrections', 1 ),
	$term( 5, 'Discipline Dispatch', 'discipline-dispatch', 60 ),
	$term( 11, 'Recovery Beyond AA', 'recovery-beyond-aa', 15 ),
);
$names = function( $terms ) {
	$GLOBALS['proof_test_terms'] = $terms;
	$names = array_column( proof_get_writing_categories(), 'name' );
	$GLOBALS['proof_test_terms'] = array();
	return $names;
};
check( function_exists( 'proof_get_writing_lead_category_slug' ) && 'ai-tech' === proof_get_writing_lead_category_slug(), 'The lead category is ai-tech' );
check( array( 'AI &amp; Tech', 'Recovery Standards', 'Discipline Dispatch', 'Articles', 'Notes', 'Recovery Beyond AA', 'Law Enforcement &amp; Corrections' ) === $names( $live ), 'The live categories: AI & Tech first with 12 posts, then most posts first' );
check( array( 'AI &amp; Tech', 'Recovery Standards', 'Discipline Dispatch', 'Articles', 'Notes', 'Recovery Beyond AA', 'Law Enforcement &amp; Corrections' ) === $names( array_reverse( $live ) ), 'The order does not depend on the order the query returns' );
$without = array_values( array_filter( $live, function( $term ) { return 'ai-tech' !== $term->slug; } ) );
check( array( 'Recovery Standards', 'Discipline Dispatch', 'Articles', 'Notes', 'Recovery Beyond AA', 'Law Enforcement &amp; Corrections' ) === $names( $without ), 'Without AI & Tech, as when it has no published post, the rest keep the order they had' );
check( array( 'AI &amp; Tech', 'Aardvark', 'Zeta' ) === $names( array( $term( 1, 'Zeta', 'zeta', 1 ), $term( 2, 'Aardvark', 'aardvark', 1 ), $term( 3, 'AI &amp; Tech', 'ai-tech', 1 ) ) ), 'The lead comes first even when its name sorts later, and ties after it are broken by name' );
check( array( 'Recovery Standards', 'Discipline Dispatch', 'Articles', 'Notes', 'Recovery Beyond AA', 'AI &amp; Tech', 'Law Enforcement &amp; Corrections' ) === $names( array_merge( $without, array( $term( 53, 'AI &amp; Tech', 'ai-tech-renamed', 12 ) ) ) ), 'The slug decides: under another slug AI & Tech is ordered by its count' );
check( array() === $names( array() ), 'No categories, no entries' );
$GLOBALS['proof_test_terms'] = $live;
$browse = render_part( 'template-parts/work/browse-all.php' );
$GLOBALS['proof_test_terms'] = array();
preg_match_all( '#<h3 class="proof-item-title"><a class="proof-item-link" href="([^"]*)">([^<]*)</a></h3>\s*<p class="proof-work-browse-count proof-item-meta">([^<]*)</p>#', $browse, $printed, PREG_SET_ORDER );
check( array( 'https://jimlunsford.com/category/ai-tech/', 'AI &amp; Tech', '12 posts' ) === array_slice( $printed[0], 1 ) && 7 === count( $printed ) && '1 post' === $printed[6][3], 'Browse All Writing prints AI & Tech first, linked to its archive, with its 12 posts' );

// 5. The Bonumark Stream card. Since 2.8.0 its built-in description is the
// live card's, the one JimLunsford.com's wording standard decided on December
// 12, 2026, in the helper and so in the Customizer: "publishing platform", not
// the singular of a retired phrase. The hidden Bonumark card has the same
// text in place of its old "portable publishing system". A saved value still
// wins.
$bonumark_stream = 'A microblog and short-form publishing platform for people who want their posts, photos, and notes on a site they control, not trapped inside social networks.';
$card_defaults   = proof_get_project_card_defaults();
check( 'Bonumark Stream' === $card_defaults['bonumark_stream']['title'] && $bonumark_stream === $card_defaults['bonumark_stream']['description'], 'The Bonumark Stream card: the live card\'s description' );
check( $bonumark_stream === setting( $customizer, 'proof_project_bonumark_stream_description' )->default, 'proof_project_bonumark_stream_description: the Customizer default is the same text' );
check( 1 === substr_count( $helpers, var_export( $bonumark_stream, true ) ) && false === strpos( $functions, $bonumark_stream ), 'The Bonumark Stream description is written once, in inc/helpers.php' );
check( 157 === strlen( $bonumark_stream ) && false === stripos( $bonumark_stream, 'publishing system' ), 'It is 157 characters, as the standard counts it, and says "publishing platform"' );
check( false === $card_defaults['bonumark']['enabled'] && 'Bonumark' === $card_defaults['bonumark']['title'] && $bonumark_stream === $card_defaults['bonumark']['description'] && $bonumark_stream === setting( $customizer, 'proof_project_bonumark_description' )->default, 'The hidden Bonumark card: still hidden and titled Bonumark, its description the same text, in the helper and the Customizer' );
$no_system = array_filter( $card_defaults, function( $card ) { return false !== stripos( $card['description'], 'publishing system' ) || false !== stripos( $card['description'], 'portable publishing' ); } );
check( array() === $no_system && false === stripos( $helpers, 'publishing system' ) && false === stripos( $functions, 'publishing system' ), 'No card default, in inc/helpers.php or functions.php, says "publishing system"' );
$cards_shown = array_column( proof_get_visible_project_cards(), 'description', 'title' );
check( isset( $cards_shown['Bonumark Stream'] ) && $bonumark_stream === $cards_shown['Bonumark Stream'], 'With nothing saved, Projects shows that description' );
$GLOBALS['proof_test_mods'] = array( 'proof_project_bonumark_stream_description' => ' Saved description. ' );
$cards_shown = array_column( proof_get_visible_project_cards(), 'description', 'title' );
check( 'Saved description.' === $cards_shown['Bonumark Stream'], 'A saved description still wins' );
$GLOBALS['proof_test_mods'] = array();

if ( $failed ) {
	foreach ( $failed as $message ) { echo 'FAIL: ' . $message . "\n"; }
	echo 'FAILED: ' . count( $failed ) . ' of ' . $checks . " default copy, Start Here and Browse All Writing checks.\n";
	exit( 1 );
}
echo 'PASS: ' . $checks . " default copy, Start Here and Browse All Writing checks.\n";

<?php
/**
 * Offline 2.2.0 and 2.4.0 regression tests without loading or writing a
 * WordPress site: project card links and selection, the Open to Work part,
 * and the homepage and Projects page section order (2.2.0); each card's
 * Build Notes link and status line, Open to Work's settings, the résumé's
 * Writing link and the Build Notes archive title (2.4.0). Since 2.7.0 Open to
 * Work has no default copy and prints only with a saved heading. Since 2.9.2
 * that section is called Website Repair and Upkeep and its button is See
 * Services; its file, settings, functions and classes keep their names. Since
 * 2.9.3 only the homepage prints it.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['proof_test_mods'] = array();
function get_theme_mod( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['proof_test_mods'] ) ? $GLOBALS['proof_test_mods'][ $key ] : $default; }
function home_url( $path = '' ) { return 'https://jimlunsford.com' . $path; }
function absint( $value ) { return abs( (int) $value ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function esc_url( $value ) { return preg_match( '#^https?://#i', (string) $value ) ? htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8', false ) : ''; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function __( $value, $domain = '' ) { return $value; }
function esc_html_e( $value, $domain = '' ) { echo esc_html( $value ); }
// 2.4.0: functions.php is loaded for proof_archive_title() and the slug
// sanitizer; at load time it only includes the inc files and adds hooks.
function get_template_directory() { return dirname( __DIR__ ); }
function add_action() {}
function add_filter() {}
// sanitize_title() for ASCII input, returning its fallback for an empty result as WordPress does.
function sanitize_title( $title, $fallback_title = '', $context = 'save' ) {
 $slug = trim( preg_replace( '/[\s-]+/', '-', preg_replace( '/[^a-z0-9_\s-]/', '', strtolower( strip_tags( (string) $title ) ) ) ), '-' );
 return '' === $slug ? $fallback_title : $slug;
}
// Post tags and their published posts, keyed by slug; every lookup is recorded.
class WP_Term {
 public $term_id; public $slug; public $name; public $taxonomy;
 public function __construct( $term_id, $slug, $name, $taxonomy = 'post_tag' ) { $this->term_id = $term_id; $this->slug = $slug; $this->name = $name; $this->taxonomy = $taxonomy; }
}
class WP_Error {}
$GLOBALS['proof_test_tags'] = array(
 'fixture-notes' => array( 101, 'Fixture notes', array( 501, 502 ) ),
 'fixture-drafts' => array( 102, 'Fixture drafts', array() ),
 'fixture-unlinkable' => array( 103, 'Fixture unlinkable', array( 503 ) ),
 'fixture-plain' => array( 104, 'Fixture plain', array( 504 ) ),
);
$GLOBALS['proof_test_calls'] = array();
function get_term_by( $field, $value, $taxonomy ) {
 $GLOBALS['proof_test_calls'][] = array( 'get_term_by', $field, $value, $taxonomy );
 if ( 'slug' !== $field || 'post_tag' !== $taxonomy || ! isset( $GLOBALS['proof_test_tags'][ $value ] ) ) { return false; }
 return new WP_Term( $GLOBALS['proof_test_tags'][ $value ][0], $value, $GLOBALS['proof_test_tags'][ $value ][1] );
}
// Answers only the published-post question the theme asks.
function get_posts( $args ) {
 $GLOBALS['proof_test_calls'][] = array( 'get_posts', $args );
 foreach ( $GLOBALS['proof_test_tags'] as $tag ) {
  if ( isset( $args['tag_id'] ) && $tag[0] === $args['tag_id'] && 'post' === $args['post_type'] && 'publish' === $args['post_status'] ) { return array_slice( $tag[2], 0, $args['posts_per_page'] ); }
 }
 return array();
}
function get_term_link( $term ) { return 'fixture-unlinkable' === $term->slug ? new WP_Error() : 'https://jimlunsford.com/tag/' . $term->slug . '/'; }
// The queried archive, for proof_archive_title() and archive.php.
$GLOBALS['proof_test_queried'] = null;
function get_queried_object() { return $GLOBALS['proof_test_queried']; }
function is_tag() { return $GLOBALS['proof_test_queried'] instanceof WP_Term && 'post_tag' === $GLOBALS['proof_test_queried']->taxonomy; }
function is_category() { return $GLOBALS['proof_test_queried'] instanceof WP_Term && 'category' === $GLOBALS['proof_test_queried']->taxonomy; }
function single_tag_title( $prefix = '', $display = true ) { return $prefix . $GLOBALS['proof_test_queried']->name; }
function single_cat_title( $prefix = '', $display = true ) { return $prefix . $GLOBALS['proof_test_queried']->name; }
require dirname( __DIR__ ) . '/functions.php';
$checks = 0;
function check( $condition, $message ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $message ); } $checks++; }
function render_part( $path, $args = array() ) { ob_start(); include dirname( __DIR__ ) . '/' . $path; return ob_get_clean(); }
function card_links( $card ) { return array_map( function( $link ) { return array( $link['label'], $link['url'], $link['name'] ); }, proof_get_project_card_links( $card ) ); }
function save_cards( $cards ) {
 $GLOBALS['proof_test_mods'] = array();
 foreach ( $cards as $key => $fields ) { foreach ( $fields as $field => $value ) { $GLOBALS['proof_test_mods'][ 'proof_project_' . $key . '_' . $field ] = $value; } }
}

// Card keys are persistent setting identities; each gains an empty source URL
// (2.2.0), notes tag and status (2.4.0). Since 2.5.0 a fifth card follows the
// four (tests/project-card-order.php covers it).
$defaults = proof_get_project_card_defaults();
check( array( 'bonumark_stream', 'carceris', 'bonumark', 'capsarium', 'fifth' ) === array_keys( $defaults ), 'Card keys and their order are unchanged, with fifth after them' );
foreach ( $defaults as $key => $card ) {
 check( array( 'enabled', 'title', 'description', 'link_label', 'url', 'source_url', 'notes_tag', 'status' ) === array_keys( $card ) && '' === $card['source_url'], $key . ': default source URL is empty' );
 check( '' === $card['notes_tag'] && '' === $card['status'], $key . ': default notes tag and status are empty' );
}
$GLOBALS['proof_test_calls'] = array();
foreach ( proof_get_project_cards() as $key => $card ) {
 check( '' === $card['notes_tag'] && '' === $card['status'], $key . ': unsaved card has no notes tag and no status' );
 proof_get_project_card_links( $card );
}
check( array() === $GLOBALS['proof_test_calls'], 'Unsaved cards look up no tag and query no posts' );
check( array( 'bonumark_stream', 'carceris' ) === array_keys( proof_get_visible_project_cards() ), 'Unsaved cards: the two shown by default' );
check( array() === proof_get_project_card_links( reset( $defaults ) ), 'Unsaved cards have no links' );
check( 3 === proof_get_identity_build_write_count(), 'The homepage shows three projects and three posts' );

// Link labels. The card URL uses its saved label, or "Visit Site", or "Source"
// when it is on github.com and there is no source URL; the source URL reads "Source".
$title = 'Fixture Project';
$site = 'https://webapp.example/';
$repo = 'https://github.com/proof-fixture/web-application';
$cases = array(
 'card URL only' => array( array( 'url' => $site ), array( array( 'Visit Site', $site, 'Visit Site: Fixture Project' ) ) ),
 'card URL and source URL' => array( array( 'url' => $site, 'source_url' => $repo ), array( array( 'Visit Site', $site, 'Visit Site: Fixture Project' ), array( 'Source', $repo, 'Source: Fixture Project' ) ) ),
 'GitHub card URL only' => array( array( 'url' => $repo ), array( array( 'Source', $repo, 'Source: Fixture Project' ) ) ),
 'GitHub card URL, www and capitals' => array( array( 'url' => 'https://WWW.GitHub.com/proof-fixture/game' ), array( array( 'Source', 'https://WWW.GitHub.com/proof-fixture/game', 'Source: Fixture Project' ) ) ),
 'GitHub card URL with a source URL' => array( array( 'url' => $repo, 'source_url' => 'https://github.com/proof-fixture/other' ), array( array( 'Visit Site', $repo, 'Visit Site: Fixture Project' ), array( 'Source', 'https://github.com/proof-fixture/other', 'Source: Fixture Project' ) ) ),
 'GitHub card URL with a saved label' => array( array( 'url' => $repo, 'link_label' => 'Repository' ), array( array( 'Repository', $repo, 'Repository: Fixture Project' ) ) ),
 'saved label and source URL' => array( array( 'url' => $site, 'link_label' => 'Plugin page', 'source_url' => $repo ), array( array( 'Plugin page', $site, 'Plugin page: Fixture Project' ), array( 'Source', $repo, 'Source: Fixture Project' ) ) ),
 'blank saved label' => array( array( 'url' => $site, 'link_label' => '   ' ), array( array( 'Visit Site', $site, 'Visit Site: Fixture Project' ) ) ),
 'source URL only' => array( array( 'source_url' => $repo ), array( array( 'Source', $repo, 'Source: Fixture Project' ) ) ),
 'no URLs' => array( array( 'link_label' => 'Ignored' ), array() ),
);
foreach ( array( 'https://github.com.example/proof', 'https://notgithub.com/proof', 'https://gist.github.com/proof-fixture/1', 'https://proof-fixture.github.io/' ) as $other ) {
 $cases[ 'not github.com: ' . $other ] = array( array( 'url' => $other ), array( array( 'Visit Site', $other, 'Visit Site: Fixture Project' ) ) );
}
foreach ( $cases as $name => list( $fields, $expected ) ) {
 check( $expected === card_links( array_merge( array( 'title' => $title ), $fields ) ), 'Links: ' . $name );
}
check( array( array( 'Source', $repo, 'Source' ) ) === card_links( array( 'url' => $repo ) ), 'Without a title the accessible name is the label' );

// 2.4.0: Build Notes follows the card URL and the source URL. It leads to the
// archive of the card's notes tag, only when that tag exists, has a published
// post and has an archive URL.
$notes = 'https://jimlunsford.com/tag/fixture-notes/';
$visit = array( 'Visit Site', $site, 'Visit Site: Fixture Project' );
$source = array( 'Source', $repo, 'Source: Fixture Project' );
$build_notes = array( 'Build Notes', $notes, 'Build Notes: Fixture Project' );
$GLOBALS['proof_test_calls'] = array();
check( array( $visit, $source, $build_notes ) === card_links( array( 'title' => $title, 'url' => $site, 'source_url' => $repo, 'notes_tag' => 'fixture-notes' ) ), 'Build Notes: Visit Site, Source, Build Notes, in that order' );
check(
 array(
  array( 'get_term_by', 'slug', 'fixture-notes', 'post_tag' ),
  array( 'get_posts', array( 'post_type' => 'post', 'post_status' => 'publish', 'tag_id' => 101, 'posts_per_page' => 1, 'fields' => 'ids', 'ignore_sticky_posts' => true, 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) ),
 ) === $GLOBALS['proof_test_calls'],
 'Build Notes: the post tag is found by slug, then asked for one published post'
);
$notes_cases = array(
 'GitHub card URL and a notes tag' => array( array( 'url' => $repo, 'notes_tag' => 'fixture-notes' ), array( $source, $build_notes ) ),
 'saved label, source URL and a notes tag' => array( array( 'url' => $site, 'link_label' => 'Plugin page', 'source_url' => $repo, 'notes_tag' => 'fixture-notes' ), array( array( 'Plugin page', $site, 'Plugin page: Fixture Project' ), $source, $build_notes ) ),
 'a notes tag only' => array( array( 'notes_tag' => 'fixture-notes' ), array( $build_notes ) ),
 'empty notes tag' => array( array( 'url' => $site, 'notes_tag' => '' ), array( $visit ) ),
 'blank notes tag' => array( array( 'url' => $site, 'notes_tag' => " \t" ), array( $visit ) ),
 'tag that does not exist' => array( array( 'url' => $site, 'notes_tag' => 'fixture-missing' ), array( $visit ) ),
 'tag without published posts' => array( array( 'url' => $site, 'source_url' => $repo, 'notes_tag' => 'fixture-drafts' ), array( $visit, $source ) ),
 'tag without an archive URL' => array( array( 'url' => $site, 'notes_tag' => 'fixture-unlinkable' ), array( $visit ) ),
 'tag without published posts, and no other URL' => array( array( 'notes_tag' => 'fixture-drafts' ), array() ),
);
foreach ( $notes_cases as $name => list( $fields, $expected ) ) {
 check( $expected === card_links( array_merge( array( 'title' => $title ), $fields ) ), 'Build Notes: ' . $name );
}
$GLOBALS['proof_test_calls'] = array();
card_links( array( 'title' => $title, 'url' => $site, 'notes_tag' => '  ' ) );
card_links( array( 'title' => $title, 'url' => $site ) );
check( array() === $GLOBALS['proof_test_calls'], 'Build Notes: no lookup without a notes tag' );
card_links( array( 'title' => $title, 'notes_tag' => 'fixture-missing' ) );
check( array( array( 'get_term_by', 'slug', 'fixture-missing', 'post_tag' ) ) === $GLOBALS['proof_test_calls'], 'Build Notes: no post query for a tag that does not exist' );
check( array( array( 'Build Notes', $notes, 'Build Notes' ) ) === card_links( array( 'notes_tag' => 'fixture-notes' ) ), 'Build Notes: without a title the accessible name is the label' );

// Saved values: each card reads its own source URL, through esc_url.
$fixture = array(
 'bonumark_stream' => array( 'enabled' => true, 'title' => 'Fixture Web Application', 'description' => 'Web application.', 'url' => $site, 'source_url' => $repo ),
 'carceris' => array( 'enabled' => true, 'title' => 'Fixture Browser Game', 'description' => 'Browser game.', 'url' => 'https://github.com/proof-fixture/browser-game' ),
 'bonumark' => array( 'enabled' => true, 'title' => 'Fixture Recovery Notes', 'description' => 'No URLs.' ),
 'capsarium' => array( 'enabled' => true, 'title' => 'Fixture WordPress Plugin', 'description' => 'Plugin.', 'link_label' => 'Plugin page', 'url' => 'https://plugin.example/', 'source_url' => 'https://github.com/proof-fixture/wordpress-plugin' ),
);
save_cards( $fixture );
$cards = proof_get_project_cards();
check( $repo === $cards['bonumark_stream']['source_url'] && '' === $cards['carceris']['source_url'], 'Each card reads proof_project_{key}_source_url' );
$GLOBALS['proof_test_mods']['proof_project_capsarium_notes_tag'] = ' Fixture Notes ';
$GLOBALS['proof_test_mods']['proof_project_capsarium_status'] = "  v0.8.2 · November 2026 \n";
$cards = proof_get_project_cards();
check( 'fixture-notes' === $cards['capsarium']['notes_tag'] && 'v0.8.2 · November 2026' === $cards['capsarium']['status'], 'Each card reads proof_project_{key}_notes_tag as a slug and proof_project_{key}_status trimmed' );
check( '' === $cards['bonumark_stream']['notes_tag'] && '' === $cards['bonumark_stream']['status'], 'Other cards keep an empty notes tag and status' );
check( array( 'Plugin page', 'Source', 'Build Notes' ) === array_column( card_links( $cards['capsarium'] ), 0 ), 'A saved notes tag adds Build Notes to that card only' );
unset( $GLOBALS['proof_test_mods']['proof_project_capsarium_notes_tag'], $GLOBALS['proof_test_mods']['proof_project_capsarium_status'] );
check( array( 'bonumark_stream', 'carceris', 'bonumark', 'capsarium' ) === array_keys( proof_get_visible_project_cards() ), 'Projects page: every shown card, in order' );
check( array( 'bonumark_stream', 'carceris', 'bonumark' ) === array_keys( proof_get_visible_project_cards( 3 ) ), 'Homepage: the first three, in the same order' );
check( array( array( 'Visit Site', 'Source' ), array( 'Source' ), array(), array( 'Plugin page', 'Source' ) ) === array_values( array_map( function( $card ) { return array_column( card_links( $card ), 0 ); }, proof_get_visible_project_cards() ) ), 'Fixture cards: link labels' );
$GLOBALS['proof_test_mods']['proof_project_bonumark_stream_enabled'] = false;
check( array( 'carceris', 'bonumark', 'capsarium' ) === array_keys( proof_get_visible_project_cards( 3 ) ), 'A hidden card leaves the homepage and the next one moves up' );
$GLOBALS['proof_test_mods']['proof_project_carceris_title'] = '';
$GLOBALS['proof_test_mods']['proof_project_carceris_description'] = '   ';
check( array( 'bonumark', 'capsarium' ) === array_keys( proof_get_visible_project_cards( 3 ) ), 'A card without a title or description is not shown' );
$GLOBALS['proof_test_mods']['proof_project_bonumark_title'] = '';
check( array( 'bonumark', 'capsarium' ) === array_keys( proof_get_visible_project_cards( 3 ) ), 'A card with only a description is shown' );
foreach ( array_keys( $fixture ) as $key ) { $GLOBALS['proof_test_mods'][ 'proof_project_' . $key . '_enabled' ] = false; }
check( array() === proof_get_visible_project_cards( 3 ), 'No cards when every card is hidden' );
save_cards( array( 'bonumark_stream' => array( 'url' => 'javascript:alert(1)', 'source_url' => 'data:text/html,unsafe' ) ) );
check( array() === card_links( proof_get_project_cards()['bonumark_stream'] ), 'Unsafe saved URLs are dropped' );
$GLOBALS['proof_test_mods'] = array();

// The link row template: escaped, accessible names that start with the visible label, nothing without URLs.
check( '' === trim( render_part( 'template-parts/projects/card-links.php', array( 'card' => $defaults['bonumark_stream'] ) ) ), 'No link row without URLs' );
check( '' === trim( render_part( 'template-parts/projects/card-links.php' ) ), 'No link row without a card' );
$html = render_part( 'template-parts/projects/card-links.php', array( 'card' => array( 'title' => 'Fixture Web Application', 'url' => $site, 'source_url' => $repo ) ) );
preg_match_all( '#<a\b[^>]*>[^<]*</a>#', $html, $anchors );
check( 0 === strpos( $html, '<p class="proof-project-card-links">' ) && '</p>' === trim( substr( $html, -6 ) ) && array( '<a href="https://webapp.example/" aria-label="Visit Site: Fixture Web Application">Visit Site</a>', '<a href="https://github.com/proof-fixture/web-application" aria-label="Source: Fixture Web Application">Source</a>' ) === $anchors[0], 'Link row markup' );
$html = render_part( 'template-parts/projects/card-links.php', array( 'card' => array( 'url' => $repo ) ) );
check( false !== strpos( $html, '<a href="https://github.com/proof-fixture/web-application">Source</a>' ), 'Without a title, no aria-label repeats the label' );
$html = render_part( 'template-parts/projects/card-links.php', array( 'card' => array( 'title' => '<script>alert(1)</script> "quoted"', 'link_label' => '<b>Site</b> & more', 'url' => 'https://example.com/?a=1&b=" onmouseover="alert(1)' ) ) );
check( false === strpos( $html, '<script>' ) && false === strpos( $html, '<b>' ) && false === strpos( $html, '" onmouseover="' ), 'Hostile card values cannot add markup or attributes' );
check( false !== strpos( $html, '>&lt;b&gt;Site&lt;/b&gt; &amp; more</a>' ) && false !== strpos( $html, 'aria-label="&lt;b&gt;Site&lt;/b&gt; &amp; more: &lt;script&gt;alert(1)&lt;/script&gt; &quot;quoted&quot;"' ), 'Label and accessible name are escaped' );
$html = render_part( 'template-parts/projects/card-links.php', array( 'card' => array( 'title' => 'Fixture Web Application', 'url' => $site, 'source_url' => $repo, 'notes_tag' => 'fixture-notes' ) ) );
preg_match_all( '#<a\b[^>]*>[^<]*</a>#', $html, $anchors );
check( 0 === strpos( $html, '<p class="proof-project-card-links">' ) && array( '<a href="https://webapp.example/" aria-label="Visit Site: Fixture Web Application">Visit Site</a>', '<a href="https://github.com/proof-fixture/web-application" aria-label="Source: Fixture Web Application">Source</a>', '<a href="https://jimlunsford.com/tag/fixture-notes/" aria-label="Build Notes: Fixture Web Application">Build Notes</a>' ) === $anchors[0], 'Link row markup with Build Notes' );
check( '' === trim( render_part( 'template-parts/projects/card-links.php', array( 'card' => array( 'title' => 'Fixture', 'notes_tag' => 'fixture-drafts' ) ) ) ), 'No link row when the only link would be an empty Build Notes archive' );

// 2.4.0: the status line. Plain text in its own paragraph, or nothing.
$status = function( $card = null ) { return render_part( 'template-parts/projects/card-status.php', null === $card ? array() : array( 'card' => $card ) ); };
check( "<p class=\"proof-project-card-status\">v0.8.2 · November 2026</p>\n" === $status( array( 'title' => 'Fixture', 'status' => 'v0.8.2 · November 2026' ) ), 'Status line markup' );
check( "<p class=\"proof-project-card-status\">v1.0</p>\n" === $status( array( 'status' => "  v1.0 \n" ) ), 'Status line is trimmed' );
foreach ( array( 'empty' => array( 'status' => '' ), 'blank' => array( 'status' => " \t\n" ), 'missing' => array( 'title' => 'Fixture' ) ) as $name => $card ) {
 check( '' === $status( $card ), 'No status line: ' . $name . ' status' );
}
check( '' === $status(), 'No status line without a card' );
check( "<p class=\"proof-project-card-status\">&lt;b&gt;v1&lt;/b&gt; &amp; &quot;beta&quot; &lt;script&gt;alert(1)&lt;/script&gt;</p>\n" === $status( array( 'status' => '<b>v1</b> & "beta" <script>alert(1)</script>' ) ), 'Status line is escaped' );

// Website Repair and Upkeep (template-parts/site/open-to-work.php), which only
// the homepage prints since 2.9.3, with 2.1.0's markup: the heading, the paragraphs, then the See Services
// (since 2.9.2), Work With Jim and Contact links. Since
// 2.4.0 the heading and paragraphs are settings. Since 2.7.0 the theme ships
// no copy for them: the defaults are empty, and the section prints only when
// a heading is saved. The copy here is a neutral fixture.
$homepage_saved = <<<'HTML'
<section class="proof-identity-section proof-identity-opportunities" aria-labelledby="proof-identity-opportunities-title">
	<div class="proof-identity-section-heading">
		<h2 id="proof-identity-opportunities-title">Fixture Section</h2>
		<p>First fixture paragraph, with an apostrophe’s curl.</p>
		<p>Second fixture paragraph.</p>
	</div>
	<div class="proof-identity-actions">
		<a class="proof-button proof-button-primary" href="https://phoenix233.com/services.html" rel="noopener noreferrer">See Services</a>
		<a href="https://jimlunsford.com/work-with-jim/">Work With Jim</a>
		<a href="https://jimlunsford.com/contact-jim-lunsford/">Contact</a>
	</div>
</section>

HTML;
$fixture_first  = 'First fixture paragraph, with an apostrophe’s curl.';
$fixture_second = 'Second fixture paragraph.';
$fixture_copy   = array( 'proof_open_to_work_heading' => 'Fixture Section', 'proof_open_to_work_first_paragraph' => $fixture_first, 'proof_open_to_work_second_paragraph' => $fixture_second );
check( array( 'heading' => '', 'first_paragraph' => '', 'second_paragraph' => '' ) === proof_get_open_to_work_defaults(), 'Open to Work defaults: an empty heading and two empty paragraphs' );
check( ! file_exists( dirname( __DIR__ ) . '/template-parts/home/opportunities.php' ), 'The homepage-only Open to Work part is gone' );
$open_to_work = function( $mods, $args = array() ) { $GLOBALS['proof_test_mods'] = $mods; $html = render_part( 'template-parts/site/open-to-work.php', $args ); $GLOBALS['proof_test_mods'] = array(); return $html; };
check( '' === $open_to_work( array() ), 'Homepage: with nothing saved, Open to Work prints nothing, not even an empty heading' );
$GLOBALS['proof_test_mods'] = array();
check( array( 'heading' => '', 'paragraphs' => array() ) === proof_get_open_to_work_copy(), 'proof_get_open_to_work_copy(): no heading and no paragraphs with nothing saved' );
check( $homepage_saved === $open_to_work( $fixture_copy ), 'Homepage: saved copy prints in 2.1.0\'s markup, with the See Services button, byte for byte' );
// 2.9.3: the part has one form, the homepage's. The context Projects passed
// before changes nothing, and no runtime file holds Projects' class and ID.
check( $homepage_saved === $open_to_work( $fixture_copy, array( 'context' => 'projects' ) ), 'The part has no Projects context: with it, the homepage\'s markup, byte for byte' );
$runtime = array_merge( glob( dirname( __DIR__ ) . '/*.php' ), glob( dirname( __DIR__ ) . '/inc/*.php' ), glob( dirname( __DIR__ ) . '/template-parts/*/*.php' ), glob( dirname( __DIR__ ) . '/templates/*.php' ), glob( dirname( __DIR__ ) . '/assets/css/*.css' ), glob( dirname( __DIR__ ) . '/assets/js/*.js' ) );
check( count( $runtime ) > 40 && array() === array_filter( $runtime, function( $file ) { return false !== strpos( file_get_contents( $file ), 'proof-project-open-to-work' ); } ), 'No runtime file holds the class or heading ID the section had on Projects' );
$callers = array_filter( $runtime, function( $file ) { return 1 === preg_match( "#get_template_part\\(\\s*'template-parts/site/open-to-work'#", file_get_contents( $file ) ); } );
check( array( 'identity-hub.php' ) === array_map( 'basename', array_values( $callers ) ), 'Only the homepage\'s template prints the section' );

// 2.4.0: each saved paragraph prints, in order; an empty paragraph prints
// nothing; the links never change. 2.7.0: an empty heading prints nothing at
// all, where it showed the default heading before.
$actions = substr( $homepage_saved, strpos( $homepage_saved, "\t<div class=\"proof-identity-actions\">" ) );
$saved = array( 'proof_open_to_work_heading' => 'Another Fixture Heading', 'proof_open_to_work_first_paragraph' => 'First saved paragraph.', 'proof_open_to_work_second_paragraph' => 'Second saved paragraph.' );
$html = $open_to_work( $saved );
check( 1 === preg_match( '#<h2 id="[^"]+">Another Fixture Heading</h2>\n\t\t<p>First saved paragraph\.</p>\n\t\t<p>Second saved paragraph\.</p>\n\t</div>\n#', $html ), 'Homepage: saved heading and paragraphs, in order' );
check( $actions === substr( $html, strpos( $html, "\t<div class=\"proof-identity-actions\">" ) ), 'Homepage: the See Services, Work With Jim and Contact links, whatever is saved' );
// 2.9.2: the button leads to the services page in the same tab, with the rel
// of the footer's link to the same site.
preg_match_all( '#<a class="proof-button[^>]*>[^<]*</a>#', $html, $buttons );
check( array( '<a class="proof-button proof-button-primary" href="https://phoenix233.com/services.html" rel="noopener noreferrer">See Services</a>' ) === $buttons[0], 'Homepage: one button, See Services, to https://phoenix233.com/services.html, in the same tab' );
check( false === strpos( $html, '/resume/' ), 'Homepage: the section does not link the résumé' );
foreach ( array( 'empty' => '', 'blank' => " \t\n" ) as $name => $heading ) {
 check( '' === $open_to_work( array_merge( $saved, array( 'proof_open_to_work_heading' => $heading ) ) ), 'Homepage: an ' . $name . ' heading prints no section, though both paragraphs are saved' );
}
check( str_replace( "\t\t<p>" . $fixture_second . "</p>\n", '', $homepage_saved ) === $open_to_work( array_merge( $fixture_copy, array( 'proof_open_to_work_second_paragraph' => '' ) ) ), 'An empty second paragraph prints nothing' );
check( str_replace( "\t\t<p>" . $fixture_first . "</p>\n", '', $homepage_saved ) === $open_to_work( array_merge( $fixture_copy, array( 'proof_open_to_work_first_paragraph' => '' ) ) ), 'An empty first paragraph prints nothing; the second follows the heading' );
check( str_replace( array( "\t\t<p>" . $fixture_first . "</p>\n", "\t\t<p>" . $fixture_second . "</p>\n" ), '', $homepage_saved ) === $open_to_work( array( 'proof_open_to_work_heading' => 'Fixture Section' ) ), 'A saved heading alone prints the heading and links' );
$html = $open_to_work( array( 'proof_open_to_work_heading' => 'Fixture Section', 'proof_open_to_work_first_paragraph' => " \n\t", 'proof_open_to_work_second_paragraph' => '  ' ) );
check( false === strpos( $html, '<p>' ) && false !== strpos( $html, "Fixture Section</h2>\n\t</div>\n" . $actions ), 'Blank paragraphs print nothing; the heading and links remain' );
$html = $open_to_work( array( 'proof_open_to_work_heading' => '<script>alert(1)</script> Fixture & "Quoted"', 'proof_open_to_work_first_paragraph' => '<a href="https://example.com/">Link</a> & more', 'proof_open_to_work_second_paragraph' => "It's <b>bold</b>" ) );
check( false === strpos( $html, '<script>' ) && false === strpos( $html, '<b>' ) && false === strpos( $html, 'href="https://example.com/"' ), 'Saved Open to Work copy cannot add markup' );
check( false !== strpos( $html, '>&lt;script&gt;alert(1)&lt;/script&gt; Fixture &amp; &quot;Quoted&quot;</h2>' ) && false !== strpos( $html, '<p>&lt;a href=&quot;https://example.com/&quot;&gt;Link&lt;/a&gt; &amp; more</p>' ) && false !== strpos( $html, '<p>It&#039;s &lt;b&gt;bold&lt;/b&gt;</p>' ), 'Saved Open to Work copy is escaped' );
$GLOBALS['proof_test_mods'] = array( 'proof_open_to_work_heading' => '  Fixture Heading  ', 'proof_open_to_work_first_paragraph' => '', 'proof_open_to_work_second_paragraph' => ' Only paragraph. ' );
check( array( 'heading' => 'Fixture Heading', 'paragraphs' => array( 'Only paragraph.' ) ) === proof_get_open_to_work_copy(), 'proof_get_open_to_work_copy(): trimmed heading and the paragraphs that are not empty' );
$GLOBALS['proof_test_mods'] = array();

// Section order: hero, Build / Write, Start Here, Published Books, Open to Work.
$hub = file_get_contents( dirname( __DIR__ ) . '/template-parts/home/identity-hub.php' );
$at = function( $needle ) use ( $hub ) { $position = strpos( $hub, $needle ); check( false !== $position, 'Homepage template contains ' . $needle ); return $position; };
$hero_end = strpos( $hub, '</section>', $at( 'class="proof-identity-card"' ) );
check( $hero_end < $at( "'template-parts/home/build-write'" ) && $at( "'template-parts/home/build-write'" ) < $at( 'proof-identity-destinations' ), 'Build / Write follows the hero and precedes Start Here' );
check( $at( 'proof-identity-destinations' ) < $at( "'template-parts/home/published-books'" ) && $at( "'template-parts/home/published-books'" ) < $at( "'template-parts/site/open-to-work'" ), 'Published Books, then Open to Work' );
check( false === strpos( $hub, "'template-parts/home/latest-writing'" ) && false === strpos( $hub, "'template-parts/home/latest-work'" ) && false === strpos( $hub, "'template-parts/home/opportunities'" ), 'No separate Latest Writing or old Open to Work section' );
check( 2 === substr_count( $hub, 'class="proof-button proof-button-primary"' ) && false === strpos( $hub, 'proof-button-secondary' ), 'Both hero buttons use the filled primary style' );
foreach ( array( 'label', 'url' ) as $field ) {
 check( false !== strpos( $hub, 'proof_get_identity_primary_button_' . $field . '()' ) && false !== strpos( $hub, 'proof_get_identity_secondary_button_' . $field . '()' ), 'Hero buttons keep their ' . $field . ' settings' );
}
$build_write = file_get_contents( dirname( __DIR__ ) . '/template-parts/home/build-write.php' );
check( strpos( $build_write, 'proof-identity-building' ) < strpos( $build_write, "'template-parts/home/latest-writing'" ), 'Building is the first column' );
$page = file_get_contents( dirname( __DIR__ ) . '/page-projects.php' );
// 2.9.3: Projects no longer prints the section. From the end of the cards'
// section to Project Notes the template holds Build Activity, the end of the
// page-one branch, and nothing else.
check( false === strpos( $page, 'open-to-work' ) && false === strpos( $page, 'proof_get_open_to_work' ), 'Projects: the template does not print the section' );
$cards_end = strpos( $page, "\t\t\t\t</section>\n", strpos( $page, '<section class="proof-project-cards proof-block"' ) ) + strlen( "\t\t\t\t</section>\n" );
$writing = strpos( $page, '<section class="proof-project-writing proof-block"' );
check( "<?php get_template_part( 'template-parts/projects/build-activity' ); ?> <?php endif; ?>" === trim( preg_replace( '/\s+/', ' ', substr( $page, $cards_end, $writing - $cards_end ) ) ), 'Projects: the cards, then Build Activity on page one only, then Project Notes, with nothing else between them' );
check( ! preg_match( '#<h3\b[^>]*>\s*<(a|\?php if)#', $page ) && false !== strpos( $page, '<h3 class="proof-item-title"><?php echo esc_html( $card[\'title\'] ); ?></h3>' ), 'Projects: card titles are plain text' );
check( false !== strpos( $page, '<article class="proof-project-card proof-item proof-item--card proof-item--links">' ) && false !== strpos( $build_write, '<li class="proof-identity-project-item proof-item proof-item--list proof-item--links">' ), 'Project cards on both pages are shared multi-link items' );
// 2.4.0: both card lists print the status line right under the card title,
// before the description and the links.
foreach ( array( 'page-projects.php' => $page, 'template-parts/home/build-write.php' => $build_write ) as $file => $source ) {
 check( 1 === substr_count( $source, "'template-parts/projects/card-status'" ) && 1 === preg_match( "#</h3>\\s*<\\?php endif; \\?>\\s*<\\?php get_template_part\\( 'template-parts/projects/card-status', null, array\\( 'card' => \\\$card \\) \\); \\?>#", $source ), $file . ': the status line follows the card title' );
 check( strpos( $source, "'template-parts/projects/card-status'" ) < strpos( $source, 'proof-item-description' ) && strpos( $source, 'proof-item-description' ) < strpos( $source, "'template-parts/projects/card-links'" ), $file . ': title, status, description, links' );
}

check( 1 === preg_match( '#<a href="https://phoenix233\.com" (rel="[^"]*")>Phoenix 2:33 LLC</a>#', file_get_contents( dirname( __DIR__ ) . '/template-parts/site/footer-meta.php' ), $footer_link ) && false !== strpos( $homepage_saved, 'services.html" ' . $footer_link[1] . '>See Services' ), 'See Services has the rel of the footer\'s Phoenix 2:33 LLC link' );

// 2.4.0: the résumé header's fourth link reads "Writing" and still leads to The Work.
$resume = file_get_contents( dirname( __DIR__ ) . '/page-resume.php' );
check( 1 === preg_match( '#<p class="proof-link-row proof-resume-actions">(.*?)</p>#s', $resume, $resume_header ), 'Résumé header link row' );
preg_match_all( "#<a href=\"([^\"]+)\"><\\?php esc_html_e\\( '([^']+)', 'proof' \\); \\?></a>#", $resume_header[1], $resume_links );
check( array( 'Contact', 'GitHub', 'Projects', 'Writing' ) === $resume_links[2], 'Résumé header labels: Contact, GitHub, Projects, Writing' );
check( '<?php echo esc_url( proof_get_the_work_url() ); ?>' === $resume_links[1][3] && 'https://jimlunsford.com/the-work/' === proof_get_the_work_url(), 'Résumé header: Writing leads to The Work URL' );
check( false === strpos( $resume, "'The Work'" ), 'Résumé: no link reads The Work' );

// 2.4.0: a tag that is a card's notes tag is titled "Build Notes:" and the
// card title, and its archive links to Projects. Other archives keep their title.
$archive_title = function( $term ) { $GLOBALS['proof_test_queried'] = $term; $title = proof_archive_title( 'Fixture default title' ); $GLOBALS['proof_test_queried'] = null; return $title; };
$notes_term = new WP_Term( 101, 'fixture-notes', 'Fixture notes' );
$plain_term = new WP_Term( 104, 'fixture-plain', 'Fixture plain' );
$drafts_term = new WP_Term( 102, 'fixture-drafts', 'Fixture drafts' );
$GLOBALS['proof_test_mods'] = array();
check( 'Fixture notes' === $archive_title( $notes_term ) && 'Fixture plain' === $archive_title( $plain_term ) && null === proof_get_build_notes_card( $notes_term ), 'Nothing saved: every tag archive keeps its tag name' );
save_cards( array(
 'bonumark_stream' => array( 'title' => 'Fixture Web Application', 'notes_tag' => 'fixture-notes' ),
 'capsarium' => array( 'enabled' => false, 'title' => 'Fixture Hidden Plugin', 'notes_tag' => 'fixture-drafts' ),
) );
check( 'Build Notes: Fixture Web Application' === $archive_title( $notes_term ), 'A notes tag: "Build Notes:" and the card title' );
check( 'Build Notes: Fixture Web Application' === proof_get_build_notes_title( proof_get_build_notes_card( $notes_term ) ) && proof_get_build_notes_title( proof_get_build_notes_card( $notes_term ) ) === card_links( proof_get_project_cards()['bonumark_stream'] )[0][2], 'The archive title is the Build Notes link\'s accessible name' );
check( 'Fixture plain' === $archive_title( $plain_term ) && null === proof_get_build_notes_card( $plain_term ), 'An ordinary tag keeps its name' );
check( 'Build Notes: Fixture Hidden Plugin' === $archive_title( $drafts_term ), 'A hidden card\'s notes tag is still its Build Notes' );
check( 'Fixture notes' === $archive_title( new WP_Term( 7, 'fixture-notes', 'Fixture notes', 'category' ) ) && null === proof_get_build_notes_card( new WP_Term( 7, 'fixture-notes', 'Fixture notes', 'category' ) ), 'A category with a notes tag\'s slug keeps its name' );
check( 'Fixture default title' === $archive_title( null ) && null === proof_get_build_notes_card(), 'Other archives keep their title' );
save_cards( array(
 'bonumark_stream' => array( 'enabled' => false, 'title' => 'Fixture Hidden First', 'notes_tag' => 'fixture-notes' ),
 'carceris' => array( 'title' => 'Fixture Shown Second', 'notes_tag' => 'fixture-notes' ),
 'bonumark' => array( 'enabled' => true, 'title' => 'Fixture Shown Third', 'notes_tag' => 'fixture-notes' ),
) );
check( 'Build Notes: Fixture Shown Second' === $archive_title( $notes_term ), 'A notes tag on several cards names the first card Projects shows' );
save_cards( array( 'bonumark_stream' => array( 'title' => '', 'description' => 'Only a description.', 'notes_tag' => 'fixture-notes' ) ) );
check( 'Build Notes' === $archive_title( $notes_term ), 'A card without a title: "Build Notes" alone' );
save_cards( array( 'bonumark_stream' => array( 'title' => '<em>Fixture</em> & "App"', 'notes_tag' => 'Fixture Notes' ) ) );
check( 'Build Notes: &lt;em&gt;Fixture&lt;/em&gt; &amp; &quot;App&quot;' === $archive_title( $notes_term ), 'The archive title is escaped, and a saved notes tag matches by slug' );
$GLOBALS['proof_test_mods'] = array();
$archive = file_get_contents( dirname( __DIR__ ) . '/archive.php' );
check( false !== strpos( $archive, "<?php if ( proof_get_build_notes_card() ) : ?>\n\t\t\t<p class=\"proof-link-row proof-build-notes-links\"><a href=\"<?php echo esc_url( proof_get_projects_url() ); ?>\"><?php esc_html_e( 'All Projects', 'proof' ); ?></a></p>\n\t\t<?php endif; ?>" ) && strpos( $archive, 'proof_get_build_notes_card()' ) < strpos( $archive, '</header>' ), 'archive.php: a Build Notes archive links to Projects in its header' );

// The notes tag setting saves a slug, or an empty string. The Customizer
// passes the setting as a second argument, which must not come back.
check( 'fixture-notes' === proof_sanitize_slug_input( ' Fixture Notes ', new stdClass() ) && '' === proof_sanitize_slug_input( '!!!', new stdClass() ) && '' === proof_sanitize_slug_input( '', new stdClass() ) && '' === proof_sanitize_slug_input( array( 'fixture-notes' ) ), 'proof_sanitize_slug_input(): a slug or an empty string' );
echo 'PASS: ' . $checks . " project card, Open to Work, résumé, Build Notes and section order checks.\n";

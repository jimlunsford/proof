<?php
/**
 * Offline 2.5.0 regression tests without loading or writing a WordPress site:
 * the fifth project card slot, each card's Position setting and the order it
 * gives the Projects page and the homepage's What I'm Building column, the
 * cards and order with nothing new saved, and the sanitize_callback of the
 * Projects page's writing category slug. tests/project-cards.php covers what
 * every card does since 2.2.0 and 2.4.0.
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
// The templates: card parts get their arguments; descriptions here are plain text.
function get_template_part( $slug, $name = null, $args = array() ) { include dirname( __DIR__ ) . '/' . $slug . '.php'; }
function wp_kses_post( $value ) { return (string) $value; }
function wpautop( $text ) { return '<p>' . $text . "</p>\n"; }
function strip_shortcodes( $content ) { return $content; }
function wp_strip_all_tags( $text, $remove_breaks = false ) { return trim( strip_tags( (string) $text ) ); }
function get_bloginfo( $show = '' ) { return 'UTF-8'; }
function wp_trim_words( $text, $num_words = 55, $more = null ) { $words = preg_split( '/\s+/', trim( $text ) ); return count( $words ) > $num_words ? implode( ' ', array_slice( $words, 0, $num_words ) ) . $more : implode( ' ', $words ); }
// The Customizer's URL defaults look for pages and categories: there are none.
define( 'OBJECT', 'OBJECT' );
class WP_Post {}
function get_page_by_path() { return null; }
function get_permalink() { return false; }
function get_category_by_slug() { return false; }
// The homepage's Latest Writing column, with no posts: What I'm Building alone.
class WP_Query { public function __construct( $args = array() ) {} public function have_posts() { return false; } }
// Post tags and their published posts, keyed by slug; every lookup is recorded.
class WP_Term {
 public $term_id; public $slug; public $name; public $taxonomy;
 public function __construct( $term_id, $slug, $name, $taxonomy = 'post_tag' ) { $this->term_id = $term_id; $this->slug = $slug; $this->name = $name; $this->taxonomy = $taxonomy; }
}
class WP_Error {}
$GLOBALS['proof_test_tags'] = array(
 'fixture-notes' => array( 101, 'Fixture notes', array( 501, 502 ) ),
 'fixture-drafts' => array( 102, 'Fixture drafts', array() ),
 'fixture-fifth-notes' => array( 105, 'Fixture fifth notes', array( 505, 506 ) ),
);
$GLOBALS['proof_test_calls'] = array();
function get_term_by( $field, $value, $taxonomy ) {
 $GLOBALS['proof_test_calls'][] = array( 'get_term_by', $field, $value, $taxonomy );
 if ( 'slug' !== $field || 'post_tag' !== $taxonomy || ! isset( $GLOBALS['proof_test_tags'][ $value ] ) ) { return false; }
 return new WP_Term( $GLOBALS['proof_test_tags'][ $value ][0], $value, $GLOBALS['proof_test_tags'][ $value ][1] );
}
function get_posts( $args ) {
 $GLOBALS['proof_test_calls'][] = array( 'get_posts', $args );
 foreach ( $GLOBALS['proof_test_tags'] as $tag ) {
  if ( isset( $args['tag_id'] ) && $tag[0] === $args['tag_id'] && 'post' === $args['post_type'] && 'publish' === $args['post_status'] ) { return array_slice( $tag[2], 0, $args['posts_per_page'] ); }
 }
 return array();
}
function get_term_link( $term ) { return 'https://jimlunsford.com/tag/' . $term->slug . '/'; }
$GLOBALS['proof_test_queried'] = null;
function get_queried_object() { return $GLOBALS['proof_test_queried']; }
function is_tag() { return $GLOBALS['proof_test_queried'] instanceof WP_Term && 'post_tag' === $GLOBALS['proof_test_queried']->taxonomy; }
function is_category() { return false; }
function single_tag_title( $prefix = '', $display = true ) { return $prefix . $GLOBALS['proof_test_queried']->name; }
function single_cat_title( $prefix = '', $display = true ) { return $prefix . $GLOBALS['proof_test_queried']->name; }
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
require dirname( __DIR__ ) . '/functions.php';
$checks = 0;
function check( $condition, $message ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $message ); } $checks++; }
function render_part( $path, $args = array() ) { ob_start(); include dirname( __DIR__ ) . '/' . $path; return ob_get_clean(); }
function card_links( $card ) { return array_map( function( $link ) { return array( $link['label'], $link['url'], $link['name'] ); }, proof_get_project_card_links( $card ) ); }
function save_cards( $cards ) {
 $GLOBALS['proof_test_mods'] = array();
 foreach ( $cards as $key => $fields ) { foreach ( $fields as $field => $value ) { $GLOBALS['proof_test_mods'][ 'proof_project_' . $key . '_' . $field ] = $value; } }
}
// The Projects page's card grid, as page-projects.php prints it on page one.
function render_projects_grid() {
 $page  = file_get_contents( dirname( __DIR__ ) . '/page-projects.php' );
 $start = strpos( $page, '<div class="proof-project-grid">' );
 $end   = strpos( $page, '</div>', strpos( $page, '<?php endforeach; ?>', $start ) ) + strlen( '</div>' );
 check( false !== $start && $end > $start, 'page-projects.php has its card grid' );
 ob_start();
 eval( '?>' . substr( $page, $start, $end - $start ) );
 return ob_get_clean();
}
function titles( $html, $class ) { preg_match_all( '#<h3 class="' . preg_quote( $class, '#' ) . '">([^<]*)</h3>#', $html, $found ); return $found[1]; }
function statuses( $html, $item ) {
 preg_match_all( '#<' . $item . '\b[^>]*>(.*?)</' . $item . '>#s', $html, $items );
 return array_map( function( $card ) { return preg_match( '#<p class="proof-project-card-status">([^<]*)</p>#', $card, $status ) ? $status[1] : null; }, $items[1] );
}
$keys = array( 'bonumark_stream', 'carceris', 'bonumark', 'capsarium', 'fifth' );

// Four synthetic cards in use, as on the live site, whose projects differ
// from their keys, and a filled fifth card.
$live = array(
 'bonumark_stream' => array( 'enabled' => true, 'title' => 'Fixture Web Application', 'description' => 'A synthetic web application.', 'url' => 'https://webapp.example/', 'source_url' => 'https://github.com/proof-fixture/web-application', 'status' => 'v0.8.2 · November 2026', 'notes_tag' => 'fixture-notes' ),
 'carceris' => array( 'enabled' => true, 'title' => 'Fixture Browser Game', 'description' => 'A synthetic browser game.', 'url' => 'https://github.com/proof-fixture/browser-game' ),
 'bonumark' => array( 'enabled' => true, 'title' => 'Fixture Recovery Notes', 'description' => 'A synthetic project without URLs.' ),
 'capsarium' => array( 'enabled' => true, 'title' => 'Fixture WordPress Plugin', 'description' => 'A synthetic plugin.', 'link_label' => 'Plugin page', 'url' => 'https://plugin.example/', 'source_url' => 'https://github.com/proof-fixture/wordpress-plugin', 'status' => 'Plugin directory · 1.2.0' ),
);
$fifth = array( 'enabled' => true, 'title' => 'Fixture Fifth Project', 'description' => 'A synthetic fifth project, new in 2.5.0.', 'link_label' => '', 'url' => 'https://fifth.example/', 'source_url' => 'https://github.com/proof-fixture/fifth-project', 'notes_tag' => 'fixture-fifth-notes', 'status' => 'v0.1.0 · December 2026' );
$fifth_links = array(
 array( 'Visit Site', 'https://fifth.example/', 'Visit Site: Fixture Fifth Project' ),
 array( 'Source', 'https://github.com/proof-fixture/fifth-project', 'Source: Fixture Fifth Project' ),
 array( 'Build Notes', 'https://jimlunsford.com/tag/fixture-fifth-notes/', 'Build Notes: Fixture Fifth Project' ),
);
$archive_title = function( $term ) { $GLOBALS['proof_test_queried'] = $term; $title = proof_archive_title( 'Fixture default title' ); $GLOBALS['proof_test_queried'] = null; return $title; };
$fifth_term = new WP_Term( 105, 'fixture-fifth-notes', 'Fixture fifth notes' );

// 1. The fifth slot: after capsarium, the same fields as every card, hidden
// and empty. Unsaved, it shows nothing anywhere and looks nothing up.
$defaults = proof_get_project_card_defaults();
check( $keys === array_keys( $defaults ), 'Five card keys: the four, unchanged, then fifth' );
check( array( 'enabled' => false, 'title' => '', 'description' => '', 'link_label' => '', 'url' => '', 'source_url' => '', 'notes_tag' => '', 'status' => '' ) === $defaults['fifth'], 'The fifth card has the fields every card has, hidden, every text field empty' );
foreach ( $defaults as $key => $card ) {
 check( array_keys( $defaults['fifth'] ) === array_keys( $card ), $key . ': the same fields as the fifth card' );
}
$GLOBALS['proof_test_mods'] = array();
$GLOBALS['proof_test_calls'] = array();
$cards = proof_get_project_cards();
check( $keys === array_keys( $cards ) && $defaults['fifth'] === $cards['fifth'], 'Nothing saved: the fifth card reads as its defaults, last' );
check( array() === card_links( $cards['fifth'] ) && '' === trim( render_part( 'template-parts/projects/card-links.php', array( 'card' => $cards['fifth'] ) ) ) && '' === render_part( 'template-parts/projects/card-status.php', array( 'card' => $cards['fifth'] ) ), 'Nothing saved: the fifth card has no links and no status line' );
check( array() === $GLOBALS['proof_test_calls'], 'Nothing saved: the fifth card looks up no tag and queries no posts' );
check( array( 'bonumark_stream', 'carceris' ) === array_keys( proof_get_visible_project_cards() ) && array( 'Bonumark Stream', 'Carceris' ) === titles( render_projects_grid(), 'proof-item-title' ) && array( 'Bonumark Stream', 'Carceris' ) === titles( render_part( 'template-parts/home/build-write.php' ), 'proof-identity-project-title proof-item-title' ), 'Nothing saved: Projects and the homepage show the two cards shown by default, and no fifth' );
save_cards( $live );
check( ! isset( proof_get_visible_project_cards()['fifth'] ) && false === strpos( render_projects_grid(), 'proof-project-card-status">v0.1' ), 'Four cards in use: the empty fifth slot adds nothing' );
$GLOBALS['proof_test_mods']['proof_project_fifth_enabled'] = true;
check( array_keys( $live ) === array_keys( proof_get_visible_project_cards() ), 'Show Card 5 checked without a title or description: still nothing' );
save_cards( $live + array( 'fifth' => array( 'enabled' => false ) + $fifth ) );
check( array_keys( $live ) === array_keys( proof_get_visible_project_cards() ) && array( 'Fixture Web Application', 'Fixture Browser Game', 'Fixture Recovery Notes', 'Fixture WordPress Plugin' ) === titles( render_projects_grid(), 'proof-item-title' ), 'Filled in but hidden: the fifth card is not shown' );
check( 'Build Notes: Fixture Fifth Project' === $archive_title( $fifth_term ), 'Hidden, like any card, its notes tag still titles its Build Notes archive' );

// 2. Filled in and shown: everything a card does, with no special case.
save_cards( $live + array( 'fifth' => $fifth ) );
$cards = proof_get_project_cards();
check( $fifth === $cards['fifth'], 'The fifth card reads each proof_project_fifth_{field} setting' );
check( $keys === array_keys( proof_get_visible_project_cards() ), 'With no position, the fifth card is last on Projects' );
check( array( 'bonumark_stream', 'carceris', 'bonumark' ) === array_keys( proof_get_visible_project_cards( proof_get_identity_build_write_count() ) ), 'With no position, the homepage keeps its first three cards' );
check( $fifth_links === card_links( $cards['fifth'] ), 'The fifth card links Visit Site, Source and Build Notes, named for its project' );
check( "<p class=\"proof-project-card-status\">v0.1.0 · December 2026</p>\n" === render_part( 'template-parts/projects/card-status.php', array( 'card' => $cards['fifth'] ) ), 'The fifth card prints its status line' );
$html = render_part( 'template-parts/projects/card-links.php', array( 'card' => $cards['fifth'] ) );
preg_match_all( '#<a\b[^>]*>[^<]*</a>#', $html, $anchors );
check( 0 === strpos( $html, '<p class="proof-project-card-links">' ) && array( '<a href="https://fifth.example/" aria-label="Visit Site: Fixture Fifth Project">Visit Site</a>', '<a href="https://github.com/proof-fixture/fifth-project" aria-label="Source: Fixture Fifth Project">Source</a>', '<a href="https://jimlunsford.com/tag/fixture-fifth-notes/" aria-label="Build Notes: Fixture Fifth Project">Build Notes</a>' ) === $anchors[0], 'The fifth card\'s link row markup' );
$grid = render_projects_grid();
check( array( 'Fixture Web Application', 'Fixture Browser Game', 'Fixture Recovery Notes', 'Fixture WordPress Plugin', 'Fixture Fifth Project' ) === titles( $grid, 'proof-item-title' ), 'Projects: five cards, the fifth last' );
check( 1 === preg_match( '#<article class="proof-project-card proof-item proof-item--card proof-item--links">\s*<h3 class="proof-item-title">Fixture Fifth Project</h3>\s*<p class="proof-project-card-status">v0\.1\.0 · December 2026</p>\s*<div class="proof-project-card-description proof-item-description">\s*<p>A synthetic fifth project, new in 2\.5\.0\.</p>\s*</div>\s*<p class="proof-project-card-links">\s*' . preg_quote( implode( '', $anchors[0] ), '#' ) . '#', preg_replace( '#</a>\s*<a#', '</a><a', $grid ) ), 'Projects: the fifth card is the same shared card, with its status, description and links' );
check( 'Build Notes: Fixture Fifth Project' === $archive_title( $fifth_term ) && $cards['fifth'] === proof_get_build_notes_card( $fifth_term ), 'The fifth card\'s notes tag archive is titled Build Notes: Fixture Fifth Project' );
check( $fifth_links[2][2] === proof_get_build_notes_title( proof_get_build_notes_card( $fifth_term ) ), 'The archive title is the fifth card\'s Build Notes accessible name' );
$GLOBALS['proof_test_mods']['proof_project_fifth_notes_tag'] = 'fixture-drafts';
check( array_slice( $fifth_links, 0, 2 ) === card_links( proof_get_project_cards()['fifth'] ), 'A notes tag without a published post: no Build Notes link on the fifth card' );
$GLOBALS['proof_test_mods']['proof_project_fifth_notes_tag'] = 'fixture-fifth-notes';

// 3. Position. A card with a saved position takes that place, counting every
// card; cards without one keep key order around it; cards that share a
// position keep key order.
$order = function( $positions ) use ( $defaults ) { return array_keys( proof_sort_project_cards( $defaults, $positions ) ); };
$cases = array(
 'nothing saved' => array( array(), $keys ),
 'every position empty' => array( array_fill_keys( $keys, 0 ), $keys ),
 'fifth at 1' => array( array( 'fifth' => 1 ), array( 'fifth', 'bonumark_stream', 'carceris', 'bonumark', 'capsarium' ) ),
 'fifth at 3' => array( array( 'fifth' => 3 ), array( 'bonumark_stream', 'carceris', 'fifth', 'bonumark', 'capsarium' ) ),
 'fifth at 5, its own place' => array( array( 'fifth' => 5 ), $keys ),
 'card one at 1, its own place' => array( array( 'bonumark_stream' => 1 ), $keys ),
 'card one at 2' => array( array( 'bonumark_stream' => 2 ), array( 'carceris', 'bonumark_stream', 'bonumark', 'capsarium', 'fifth' ) ),
 'card one at 5' => array( array( 'bonumark_stream' => 5 ), array( 'carceris', 'bonumark', 'capsarium', 'fifth', 'bonumark_stream' ) ),
 'card four at 2' => array( array( 'capsarium' => 2 ), array( 'bonumark_stream', 'capsarium', 'carceris', 'bonumark', 'fifth' ) ),
 'every card at its own place' => array( array_combine( $keys, array( 1, 2, 3, 4, 5 ) ), $keys ),
 'every card, reversed' => array( array_combine( $keys, array( 5, 4, 3, 2, 1 ) ), array_reverse( $keys ) ),
 'every card, a new order' => array( array_combine( $keys, array( 3, 4, 5, 2, 1 ) ), array( 'fifth', 'capsarium', 'bonumark_stream', 'carceris', 'bonumark' ) ),
 'two cards at 1' => array( array( 'fifth' => 1, 'carceris' => 1 ), array( 'carceris', 'fifth', 'bonumark_stream', 'bonumark', 'capsarium' ) ),
 'two cards at 5' => array( array( 'bonumark_stream' => 5, 'carceris' => 5 ), array( 'bonumark', 'capsarium', 'fifth', 'bonumark_stream', 'carceris' ) ),
 'every card at 1' => array( array_fill_keys( $keys, 1 ), $keys ),
 'every card at 3' => array( array_fill_keys( $keys, 3 ), $keys ),
 'two moved, three not' => array( array( 'fifth' => 2, 'bonumark' => 4 ), array( 'bonumark_stream', 'fifth', 'carceris', 'bonumark', 'capsarium' ) ),
 'fifth first, card one last' => array( array( 'fifth' => 1, 'bonumark_stream' => 5 ), array( 'fifth', 'carceris', 'bonumark', 'capsarium', 'bonumark_stream' ) ),
);
foreach ( $cases as $name => list( $positions, $expected ) ) {
 check( $expected === $order( $positions ), 'Order: ' . $name );
}
check( array_map( function( $key ) use ( $defaults ) { return $defaults[ $key ]; }, $order( array( 'fifth' => 1 ) ) ) === array_values( proof_sort_project_cards( $defaults, array( 'fifth' => 1 ) ) ), 'Sorting moves whole cards and keeps their keys' );
// Every combination of no position or 1 to 5 for each of the five cards.
$combinations = 0;
for ( $code = 0; $code < pow( 6, 5 ); $code++ ) {
 $positions = array();
 foreach ( $keys as $index => $key ) { $positions[ $key ] = intdiv( $code, pow( 6, $index ) ) % 6; }
 $sorted = $order( $positions );
 $saved = array_values( array_filter( $keys, function( $key ) use ( $positions ) { return $positions[ $key ] > 0; } ) );
 $by_position = $saved;
 usort( $by_position, function( $a, $b ) use ( $positions, $keys ) { return array( $positions[ $a ], array_search( $a, $keys, true ) ) <=> array( $positions[ $b ], array_search( $b, $keys, true ) ); } );
 $distinct = count( array_unique( array_intersect_key( $positions, array_flip( $saved ) ) ) ) === count( $saved );
 $holds = count( $sorted ) === 5 && array() === array_diff( $keys, $sorted )
  && array_values( array_diff( $keys, $saved ) ) === array_values( array_diff( $sorted, $saved ) )
  && $by_position === array_values( array_intersect( $sorted, $saved ) )
  && ( ! $distinct || array() === array_filter( $saved, function( $key ) use ( $positions, $sorted ) { return array_search( $key, $sorted, true ) + 1 !== $positions[ $key ]; } ) );
 if ( ! $holds ) { check( false, 'Order: positions ' . json_encode( $positions ) . ' gave ' . implode( ', ', $sorted ) ); }
 $combinations++;
}
check( 7776 === $combinations, 'Every combination of positions: all five cards once; cards without a position in key order; cards with one by position, then key order; and when no two share a position, each card exactly at its position' );

// Saved as the Customizer saves them, each card's proof_project_{key}_position
// moves it; anything saved that is not a position is no position.
save_cards( $live + array( 'fifth' => $fifth + array( 'position' => 1 ) ) );
check( array( 'fifth', 'bonumark_stream', 'carceris', 'bonumark', 'capsarium' ) === array_keys( proof_get_project_cards() ), 'proof_get_project_cards(): the fifth card saved at position 1 comes first' );
check( $fifth === proof_get_project_cards()['fifth'], 'A card read with a position keeps exactly its fields' );
$GLOBALS['proof_test_mods']['proof_project_fifth_position'] = '3';
check( array( 'bonumark_stream', 'carceris', 'fifth', 'bonumark', 'capsarium' ) === array_keys( proof_get_project_cards() ), 'A position saved as text works the same' );
foreach ( array( '', ' ', '0', 0, '6', 6, -1, '-1', '1.5', 1.0, 'first', true, null, array( 1 ) ) as $value ) {
 $GLOBALS['proof_test_mods']['proof_project_fifth_position'] = $value;
 check( $keys === array_keys( proof_get_project_cards() ) && 0 === proof_get_project_card_position( 'fifth' ), 'Not a position, so no position: ' . json_encode( $value ) );
}
unset( $GLOBALS['proof_test_mods']['proof_project_fifth_position'] );

// 4. Projects and the homepage follow that order, and the homepage still takes
// the first three cards Projects shows.
$GLOBALS['proof_test_mods']['proof_project_fifth_position'] = 1;
check( array( 'fifth', 'bonumark_stream', 'carceris', 'bonumark', 'capsarium' ) === array_keys( proof_get_visible_project_cards() ), 'Projects: the fifth card first, then the four in key order' );
check( 3 === proof_get_identity_build_write_count() && array( 'fifth', 'bonumark_stream', 'carceris' ) === array_keys( proof_get_visible_project_cards( proof_get_identity_build_write_count() ) ), 'Homepage: the first three in that order, the fifth card first' );
$grid = render_projects_grid();
check( array( 'Fixture Fifth Project', 'Fixture Web Application', 'Fixture Browser Game', 'Fixture Recovery Notes', 'Fixture WordPress Plugin' ) === titles( $grid, 'proof-item-title' ) && array( 'v0.1.0 · December 2026', 'v0.8.2 · November 2026', null, null, 'Plugin directory · 1.2.0' ) === statuses( $grid, 'article' ), 'Projects markup: the fifth card first, each card with its own status line' );
$home = render_part( 'template-parts/home/build-write.php' );
check( array( 'Fixture Fifth Project', 'Fixture Web Application', 'Fixture Browser Game' ) === titles( $home, 'proof-identity-project-title proof-item-title' ) && array( 'v0.1.0 · December 2026', 'v0.8.2 · November 2026', null ) === statuses( $home, 'li' ), 'Homepage markup: What I\'m Building shows the fifth card, then cards one and two' );
check( 1 === substr_count( $home, 'aria-label="Build Notes: Fixture Fifth Project"' ) && 1 === substr_count( $home, 'aria-label="Build Notes: Fixture Web Application"' ) && false === strpos( $home, 'Fixture Recovery Notes' ), 'Homepage markup: each card\'s Build Notes link; card three has moved off' );
$GLOBALS['proof_test_mods']['proof_project_fifth_enabled'] = false;
check( array( 'bonumark_stream', 'carceris', 'bonumark' ) === array_keys( proof_get_visible_project_cards( 3 ) ), 'Hidden, a card at position 1 leaves the homepage and the next three show' );
$GLOBALS['proof_test_mods']['proof_project_fifth_enabled'] = true;
$GLOBALS['proof_test_mods']['proof_project_fifth_position'] = 3;
$GLOBALS['proof_test_mods']['proof_project_carceris_enabled'] = false;
check( array( 'bonumark_stream', 'fifth', 'bonumark', 'capsarium' ) === array_keys( proof_get_visible_project_cards() ), 'Positions count hidden cards: with card two hidden, the fifth card at 3 shows second' );
$GLOBALS['proof_test_mods']['proof_project_carceris_enabled'] = true;
$GLOBALS['proof_test_mods']['proof_project_capsarium_position'] = 1;
check( array( 'capsarium', 'bonumark_stream', 'fifth' ) === array_keys( proof_get_visible_project_cards( 3 ) ), 'Card four at 1 and the fifth card at 3: the homepage shows card four, card one, the fifth card' );
// A notes tag on several shown cards names the first in display order.
save_cards( array(
 'carceris' => array( 'title' => 'Fixture Shown Second', 'notes_tag' => 'fixture-notes' ),
 'fifth' => array( 'enabled' => true, 'title' => 'Fixture Shown Fifth', 'notes_tag' => 'fixture-notes' ),
) );
$notes_term = new WP_Term( 101, 'fixture-notes', 'Fixture notes' );
check( 'Build Notes: Fixture Shown Second' === $archive_title( $notes_term ), 'A notes tag on two shown cards names the first one Projects shows' );
$GLOBALS['proof_test_mods']['proof_project_fifth_position'] = 1;
check( 'Build Notes: Fixture Shown Fifth' === $archive_title( $notes_term ), 'Moved first, the fifth card names that tag\'s archive' );

// 5. Nothing new saved: the cards and their order are exactly 2.4.0's. Proof
// 2.4.0's defaults and proof_get_project_cards(), verbatim but for the name,
// are the reference; the fifth card follows, hidden. Since 2.8.0 the Bonumark
// Stream card's built-in description is the live card's text, and the hidden
// Bonumark card's is the same text, so a reset can't bring back retired
// wording; those two defaults are 2.8.0's here, and everything else stays
// 2.4.0's.
function proof_test_2_4_0_project_cards() {
 $cards = array(
  'bonumark_stream' => array( 'enabled' => true, 'title' => 'Bonumark Stream', 'description' => 'A microblog and short-form publishing platform for people who want their posts, photos, and notes on a site they control, not trapped inside social networks.', 'link_label' => '', 'url' => '', 'source_url' => '', 'notes_tag' => '', 'status' => '' ),
  'carceris' => array( 'enabled' => true, 'title' => 'Carceris', 'description' => 'A corrections-focused tool shaped by real jail experience and practical facility needs. It is being built for clear records, usable workflows, accountability, and pressure-tested use.', 'link_label' => '', 'url' => '', 'source_url' => '', 'notes_tag' => '', 'status' => '' ),
  'bonumark' => array( 'enabled' => false, 'title' => 'Bonumark', 'description' => 'A microblog and short-form publishing platform for people who want their posts, photos, and notes on a site they control, not trapped inside social networks.', 'link_label' => '', 'url' => '', 'source_url' => '', 'notes_tag' => '', 'status' => '' ),
  'capsarium' => array( 'enabled' => false, 'title' => 'Capsarium', 'description' => 'A configurable, people-centered record and note system for clients, inmates, coaching contacts, referrals, and other human-centered work.', 'link_label' => '', 'url' => '', 'source_url' => '', 'notes_tag' => '', 'status' => '' ),
 );
 foreach ( $cards as $card_key => &$card ) {
  $card['enabled']     = (bool) get_theme_mod( 'proof_project_' . $card_key . '_enabled', $card['enabled'] );
  $card['title']       = trim( get_theme_mod( 'proof_project_' . $card_key . '_title', $card['title'] ) );
  $card['description'] = trim( get_theme_mod( 'proof_project_' . $card_key . '_description', $card['description'] ) );
  $card['link_label']  = trim( get_theme_mod( 'proof_project_' . $card_key . '_link_label', $card['link_label'] ) );
  $card['url']         = esc_url( get_theme_mod( 'proof_project_' . $card_key . '_url', $card['url'] ) );
  $card['source_url']  = esc_url( get_theme_mod( 'proof_project_' . $card_key . '_source_url', $card['source_url'] ) );
  $card['notes_tag']   = sanitize_title( (string) get_theme_mod( 'proof_project_' . $card_key . '_notes_tag', $card['notes_tag'] ) );
  $card['status']      = trim( (string) get_theme_mod( 'proof_project_' . $card_key . '_status', $card['status'] ) );
 }
 unset( $card );
 return $cards;
}
$shown = function( $cards ) { return array_filter( $cards, function( $card ) { return ! empty( $card['enabled'] ) && ( ! empty( $card['title'] ) || ! empty( $card['description'] ) ); } ); };
$states = array(
 'nothing saved' => array(),
 'the four cards in use' => $live,
 'the four in use, card two hidden' => array( 'carceris' => array( 'enabled' => false ) + $live['carceris'] ) + $live,
 'cards one and three hidden' => array( 'bonumark_stream' => array( 'enabled' => false ) + $live['bonumark_stream'], 'bonumark' => array( 'enabled' => false ) + $live['bonumark'] ) + $live,
 'only the defaults shown' => array( 'bonumark' => array( 'enabled' => true ), 'capsarium' => array( 'enabled' => true ) ),
 'a card without a title or description' => array( 'bonumark' => array( 'enabled' => true, 'title' => '', 'description' => ' ' ) ) + $live,
 'hostile saved values' => array( 'bonumark_stream' => array( 'title' => ' <script>x</script> ', 'url' => 'javascript:alert(1)', 'source_url' => 'data:text/html,x', 'notes_tag' => ' Fixture Notes ', 'status' => " <b>v1</b>\n" ) ) + $live,
);
foreach ( $states as $name => $saved ) {
 save_cards( $saved );
 $reference = proof_test_2_4_0_project_cards();
 $cards = proof_get_project_cards();
 check( $keys === array_keys( $cards ) && $reference === array_slice( $cards, 0, 4, true ) && $defaults['fifth'] === $cards['fifth'], 'Nothing new saved, ' . $name . ': the four cards and their order exactly as 2.4.0 reads them, then the hidden fifth' );
 check( $shown( $reference ) === proof_get_visible_project_cards() && array_slice( $shown( $reference ), 0, 3, true ) === proof_get_visible_project_cards( 3 ), 'Nothing new saved, ' . $name . ': the same cards on Projects and the homepage as 2.4.0' );
}
save_cards( $live );
check( array( 'Fixture Web Application', 'Fixture Browser Game', 'Fixture Recovery Notes', 'Fixture WordPress Plugin' ) === titles( render_projects_grid(), 'proof-item-title' ) && array( 'Fixture Web Application', 'Fixture Browser Game', 'Fixture Recovery Notes' ) === titles( render_part( 'template-parts/home/build-write.php' ), 'proof-identity-project-title proof-item-title' ), 'Nothing new saved: Projects shows the four cards in key order and the homepage the first three' );
$page = file_get_contents( dirname( __DIR__ ) . '/page-projects.php' );
check( 1 === substr_count( $page, 'proof_get_visible_project_cards()' ) && 1 === substr_count( file_get_contents( dirname( __DIR__ ) . '/template-parts/home/build-write.php' ), 'proof_get_visible_project_cards( $count )' ), 'Both card lists still come from proof_get_visible_project_cards(), so neither sorts on its own' );

// 6. The Customizer: the fifth card's settings and controls are every card's,
// numbered 5; each card has a Position select right after Show Card N; and
// every sanitize_callback is a theme wrapper or a one-parameter function.
$customizer = new WP_Customize_Manager();
proof_customize_register( $customizer );
$controls = array_keys( $customizer->controls );
$fields = array(
 'enabled' => array( 'Show Card %d', 'checkbox', 'proof_sanitize_checkbox_input' ),
 'position' => array( 'Card %d position', 'select', 'proof_sanitize_card_position_input' ),
 'title' => array( 'Card %d title', 'text', 'proof_sanitize_text_input' ),
 'status' => array( 'Card %d status', 'text', 'proof_sanitize_text_input' ),
 'description' => array( 'Card %d description', 'textarea', 'proof_sanitize_rich_text_input' ),
 'link_label' => array( 'Card %d link label', 'text', 'proof_sanitize_text_input' ),
 'url' => array( 'Card %d URL', 'url', 'proof_sanitize_url_input' ),
 'source_url' => array( 'Card %d source URL', 'url', 'proof_sanitize_url_input' ),
 'notes_tag' => array( 'Card %d Build Notes tag', 'text', 'proof_sanitize_slug_input' ),
);
$choices = array( '' => '—', 1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5' );
$number = 0;
foreach ( $defaults as $key => $default ) {
 $number++;
 $first = array_search( 'proof_project_' . $key . '_enabled', $controls, true );
 check( false !== $first && array_map( function( $field ) use ( $key ) { return 'proof_project_' . $key . '_' . $field; }, array_keys( $fields ) ) === array_slice( $controls, $first, count( $fields ) ), 'Card ' . $number . ': its controls in order, Position right after Show Card ' . $number );
 foreach ( $fields as $field => list( $label, $type, $sanitizer ) ) {
  $id = 'proof_project_' . $key . '_' . $field;
  $setting = isset( $customizer->settings[ $id ] ) ? $customizer->settings[ $id ] : null;
  $control = isset( $customizer->controls[ $id ] ) ? $customizer->controls[ $id ] : null;
  $expected_default = 'position' === $field ? '' : ( 'enabled' === $field ? ! empty( $default['enabled'] ) : $default[ $field ] );
  check( $setting && $expected_default === $setting->default && $sanitizer === $setting->sanitize_callback, $id . ': registered with its default and ' . $sanitizer );
  check( $control && 'proof_projects_cards' === $control->section && $type === $control->type && sprintf( $label, $number ) === $control->label, $id . ': a ' . $type . ' control labeled ' . sprintf( $label, $number ) );
 }
 check( $choices === $customizer->controls[ 'proof_project_' . $key . '_position' ]->choices, 'Card ' . $number . ' position: a dash for none, then 1 to 5' );
}
check( false === $customizer->settings['proof_project_fifth_enabled']->default && '' === $customizer->settings['proof_project_fifth_title']->default, 'The fifth card\'s settings default to hidden and empty' );
check( false !== strpos( $customizer->sections['proof_projects_cards']['description'], 'in card order unless a card has a position' ), 'The Projects Page: Cards section names the order' );
check( '' === $customizer->settings['proof_project_fifth_position']->sanitize( '' ) && 1 === $customizer->settings['proof_project_fifth_position']->sanitize( '1' ) && 5 === $customizer->settings['proof_project_fifth_position']->sanitize( '5' ) && '' === $customizer->settings['proof_project_fifth_position']->sanitize( '6' ), 'Position saves 1 to 5, or an empty string, given the setting as a second argument' );
foreach ( array( '1' => 1, ' 2 ' => 2, '5' => 5, 3 => 3 ) as $value => $expected ) {
 check( $expected === proof_sanitize_card_position_input( $value ) && $expected === proof_sanitize_card_position_input( $value, new stdClass() ), 'proof_sanitize_card_position_input(): ' . json_encode( $value ) );
}
foreach ( array( '', '0', 0, '6', 6, -1, '1.5', 2.0, 'two', true, null, array( '1' ), new stdClass() ) as $value ) {
 check( '' === proof_sanitize_card_position_input( $value ) && '' === proof_sanitize_card_position_input( $value, new stdClass() ), 'proof_sanitize_card_position_input(): not a position, ' . json_encode( $value ) );
}
$direct = array();
foreach ( $customizer->settings as $id => $setting ) {
 check( is_string( $setting->sanitize_callback ) && function_exists( $setting->sanitize_callback ), $id . ': sanitized by a named function' );
 if ( 0 !== strpos( $setting->sanitize_callback, 'proof_' ) ) {
  $direct[ $setting->sanitize_callback ] = true;
 }
}
check( array( 'absint' ) === array_keys( $direct ), 'Only one core function is named directly, absint(), which takes one parameter; sanitize_title() and esc_url_raw() go through theme wrappers' );

// The Project Notes category slug: proof_sanitize_slug_input(), which never
// returns the setting object the Customizer passes as a second argument.
$slug = $customizer->settings['proof_projects_writing_category_slug'];
check( 'proof_sanitize_slug_input' === $slug->sanitize_callback && 'projects' === $slug->default, 'proof_projects_writing_category_slug is sanitized by proof_sanitize_slug_input()' );
check( '' === $slug->sanitize( '' ) && '' === $slug->sanitize( '!!!' ) && '' === $slug->sanitize( "  \t" ), 'Saved empty, or with no slug in it, the category slug saves an empty string, not the setting' );
check( 'project-notes' === $slug->sanitize( ' Project Notes ' ) && 'projects' === $slug->sanitize( 'projects' ), 'A category slug saves as a slug' );
$old = new WP_Customize_Setting( 'proof_projects_writing_category_slug', array( 'default' => 'projects', 'sanitize_callback' => 'sanitize_title' ) );
check( $old === $old->sanitize( '' ) && 'project-notes' === $old->sanitize( 'Project Notes' ), 'Control: 2.4.0\'s callback, sanitize_title, returns the setting object for an empty value' );
foreach ( array( 'nothing saved' => null, 'an empty string' => '', 'a setting object, as 2.4.0 could save' => $old, 'an array' => array( 'notes' ) ) as $name => $value ) {
 $GLOBALS['proof_test_mods'] = null === $value ? array() : array( 'proof_projects_writing_category_slug' => $value );
 check( 'projects' === proof_get_projects_writing_category_slug(), 'Category slug read from ' . $name . ': projects' );
}
$GLOBALS['proof_test_mods'] = array( 'proof_projects_writing_category_slug' => 'Project Notes' );
check( 'project-notes' === proof_get_projects_writing_category_slug(), 'Category slug read from a saved name: its slug' );
$GLOBALS['proof_test_mods'] = array();
echo 'PASS: ' . $checks . " fifth card, card position, unchanged default and sanitize_callback checks.\n";

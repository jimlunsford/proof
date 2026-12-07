<?php
/**
 * Offline 2.5.2 regression: the category label above each post in an archive
 * feed. No WordPress database or site writes.
 * Run with: php tests/archive-feed-labels.php
 *
 * template-parts/archive/post-feed.php prints a post's primary category above
 * its title (<p class="proof-kicker proof-kicker-linked proof-item-label">)
 * unless the proof_show_feed_category query var is false. Since 2.5.2
 * archive.php sets it to false on tag archives, Build Notes archives among
 * them, and clears it after the loop, as category.php does. This suite
 * renders the real archive.php, post-feed.php, category.php and search.php
 * with stubbed WordPress functions and checks:
 *
 * - a Build Notes tag archive and an ordinary tag archive print no label,
 *   with the query var false for every post and cleared afterwards, also
 *   when the tag has no posts;
 * - date and author archives, whose posts mix categories, still print each
 *   post's label, and never set the query var;
 * - a tag archive's cards are a category archive's cards, byte for byte, and
 *   a labeled card differs from them only by its label line, the one the
 *   HTTP suite removes from Proof 2.5.1's tag archives;
 * - category archives and search results are unchanged;
 * - a feed rendered after a tag archive prints its label again;
 * - archive.php's new lines print nothing, so date and author archives are
 *   Proof 2.5.1's pages byte for byte.
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'OBJECT', 'OBJECT' );

class WP_Term {
	public $term_id;
	public $slug;
	public $name;
	public $taxonomy;
	public $count = 1;
	public function __construct( $term_id, $slug, $name, $taxonomy ) {
		$this->term_id  = $term_id;
		$this->slug     = $slug;
		$this->name     = $name;
		$this->taxonomy = $taxonomy;
	}
}
class WP_Post {
	public $ID;
	public $post_type = 'post';
	public $post_status = 'publish';
	public $post_name;
	public $post_title;
	public $post_content;
	public $post_date;
	public $categories;
	public function __construct( $id, $name, $title, $date, $categories ) {
		$this->ID           = $id;
		$this->post_name    = $name;
		$this->post_title   = $title;
		$this->post_date    = $date;
		$this->categories   = $categories;
		$this->post_content = '<p>' . str_repeat( 'Synthetic offline regression text about building the theme. ', 8 ) . '</p>';
	}
}
class WP_Error {}
class Proof_Feed_Test_Query {
	public $posts;
	public $max_num_pages;
	private $offset = 0;
	public function __construct( $posts, $pages = 1 ) {
		$this->posts         = $posts;
		$this->max_num_pages = $pages;
	}
	public function have_posts() {
		return $this->offset < count( $this->posts );
	}
	public function the_post() {
		$GLOBALS['post'] = $this->posts[ $this->offset++ ];
	}
}

// Categories, tags and posts. The Build Notes posts are in Projects, as on
// the live site, where every Build Notes card read "Projects".
$GLOBALS['proof_test_categories'] = array(
	'projects' => new WP_Term( 11, 'projects', 'Projects', 'category' ),
	'notes'    => new WP_Term( 12, 'notes', 'Notes', 'category' ),
	'law'      => new WP_Term( 13, 'law-enforcement-corrections', 'Law Enforcement & Corrections', 'category' ),
	'writing'  => new WP_Term( 14, 'fixture-writing', 'Fixture <Writing>', 'category' ),
);
$GLOBALS['proof_test_tags'] = array(
	'free-country'     => new WP_Term( 21, 'free-country', 'Free Country', 'post_tag' ),
	'bonumark-stream'  => new WP_Term( 22, 'bonumark-stream', 'Bonumark Stream', 'post_tag' ),
	'fixture-ordinary' => new WP_Term( 23, 'fixture-ordinary', 'Fixture ordinary tag', 'post_tag' ),
	'fixture-empty'    => new WP_Term( 24, 'fixture-empty', 'Fixture empty tag', 'post_tag' ),
);
$cat = $GLOBALS['proof_test_categories'];
$GLOBALS['proof_test_posts'] = array(
	301 => new WP_Post( 301, 'free-country-notes-3', 'Free Country notes 3', 'December 3, 2026', array( $cat['projects'] ) ),
	302 => new WP_Post( 302, 'free-country-notes-2', 'Free Country notes 2', 'December 2, 2026', array( $cat['projects'] ) ),
	303 => new WP_Post( 303, 'free-country-notes-1', 'Free Country notes 1', 'December 1, 2026', array( $cat['projects'] ) ),
	311 => new WP_Post( 311, 'stream-notes', 'Bonumark Stream notes', 'November 30, 2026', array( $cat['projects'], $cat['notes'] ) ),
	321 => new WP_Post( 321, 'a-note', 'A note', 'November 29, 2026', array( $cat['notes'] ) ),
	322 => new WP_Post( 322, 'a-story', 'A story', 'November 28, 2026', array( $cat['law'] ) ),
	323 => new WP_Post( 323, 'an-essay', 'An essay', 'November 27, 2026', array( $cat['writing'] ) ),
	324 => new WP_Post( 324, 'uncategorized', 'No category', 'November 26, 2026', array() ),
);
$posts = $GLOBALS['proof_test_posts'];

// Cards: the first two name a notes tag, as Free Country's and Bonumark
// Stream's do on the live site. The third names nothing.
$GLOBALS['proof_test_mods'] = array(
	'proof_project_bonumark_stream_enabled'   => true,
	'proof_project_bonumark_stream_title'     => 'Free Country',
	'proof_project_bonumark_stream_notes_tag' => 'free-country',
	'proof_project_carceris_enabled'          => true,
	'proof_project_carceris_title'            => 'Bonumark Stream',
	'proof_project_carceris_notes_tag'        => 'bonumark-stream',
);
$GLOBALS['proof_query_vars'] = array();
$GLOBALS['proof_test_queried'] = null;
$GLOBALS['proof_test_context'] = '';
$GLOBALS['proof_test_feed_vars'] = array();
$GLOBALS['proof_test_search'] = '';

function home_url( $path = '' ) { return 'https://jimlunsford.com' . $path; }
function absint( $value ) { return abs( (int) $value ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function get_theme_mod( $name, $default = false ) { return array_key_exists( $name, $GLOBALS['proof_test_mods'] ) ? $GLOBALS['proof_test_mods'][ $name ] : $default; }
function get_template_directory() { return dirname( __DIR__ ); }
function add_action() {}
function add_filter() {}
function sanitize_title( $title, $fallback_title = '', $context = 'save' ) {
	$slug = trim( preg_replace( '/[\s-]+/', '-', preg_replace( '/[^a-z0-9_\s-]/', '', strtolower( strip_tags( (string) $title ) ) ) ), '-' );
	return '' === $slug ? $fallback_title : $slug;
}
function __( $value, $domain = '' ) { return $value; }
function _n( $single, $plural, $number, $domain = '' ) { return 1 === (int) $number ? $single : $plural; }
function number_format_i18n( $number ) { return (string) $number; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_html__( $value, $domain = '' ) { return esc_html( $value ); }
function esc_html_e( $value, $domain = '' ) { echo esc_html( $value ); }
function esc_attr_e( $value, $domain = '' ) { echo esc_html( $value ); }
function esc_url( $value ) { return preg_match( '#^https?://#i', (string) $value ) ? htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8', false ) : ''; }
function esc_url_raw( $value ) { return preg_match( '#^https?://#i', (string) $value ) ? $value : ''; }
function wp_kses_post( $value ) { return (string) $value; }
function wp_strip_all_tags( $text, $remove_breaks = false ) { return trim( strip_tags( (string) $text ) ); }
function strip_shortcodes( $content ) { return $content; }
function get_bloginfo( $show = '' ) { return 'charset' === $show ? 'UTF-8' : ''; }
function wp_trim_words( $text, $num_words = 55, $more = null ) {
	$words = preg_split( '/\s+/', trim( $text ) );
	return count( $words ) > $num_words ? implode( ' ', array_slice( $words, 0, $num_words ) ) . $more : implode( ' ', $words );
}
function get_page_by_path( $path, $output = OBJECT, $type = 'post' ) { return null; }
function url_to_postid( $url ) { return 0; }
function get_post( $id ) { return $GLOBALS['proof_test_posts'][ $id ] ?? null; }
function get_permalink( $id = 0 ) {
	$post = $id ? get_post( $id ) : $GLOBALS['post'];
	return $post ? home_url( '/' . $post->post_name . '/' ) : false;
}
function get_post_field( $field, $post_id ) { $post = get_post( $post_id ); return $post ? (string) ( $post->$field ?? '' ) : ''; }
function post_password_required( $post_id = null ) { return false; }
function has_excerpt( $post_id = 0 ) { return false; }
function get_the_ID() { return $GLOBALS['post']->ID; }
function the_ID() { echo get_the_ID(); }
function the_title() { echo esc_html( $GLOBALS['post']->post_title ); }
function the_permalink() { echo esc_url( get_permalink() ); }
function get_the_date() { return $GLOBALS['post']->post_date; }
function post_class( $class = '' ) { echo 'class="' . esc_attr( 'post-' . get_the_ID() . ' post type-post status-publish ' . $class ) . '"'; }
function get_the_category( $post_id = 0 ) { $post = get_post( $post_id ? $post_id : get_the_ID() ); return $post ? $post->categories : array(); }
function get_category_link( $term ) { return home_url( '/category/' . $term->slug . '/' ); }
function term_description( $term_id = 0 ) { return ''; }
function get_term_by( $field, $value, $taxonomy ) {
	return 'slug' === $field && 'post_tag' === $taxonomy && isset( $GLOBALS['proof_test_tags'][ $value ] ) ? $GLOBALS['proof_test_tags'][ $value ] : false;
}
function get_term_link( $term ) { return home_url( '/tag/' . $term->slug . '/' ); }
// Answers only the published-post question the theme asks of a notes tag.
function get_posts( $args ) { return isset( $args['tag_id'] ) ? array( 1 ) : array(); }
function get_queried_object() { return $GLOBALS['proof_test_queried']; }
function is_tag() { return 'tag' === $GLOBALS['proof_test_context']; }
function is_category() { return 'category' === $GLOBALS['proof_test_context']; }
function is_date() { return 'date' === $GLOBALS['proof_test_context']; }
function is_author() { return 'author' === $GLOBALS['proof_test_context']; }
function is_search() { return 'search' === $GLOBALS['proof_test_context']; }
function single_tag_title( $prefix = '', $display = true ) { $name = $prefix . $GLOBALS['proof_test_queried']->name; if ( $display ) { echo $name; } return $name; }
function single_cat_title( $prefix = '', $display = true ) { $name = $prefix . $GLOBALS['proof_test_queried']->name; if ( $display ) { echo $name; } return $name; }
// The archive title, as WordPress's get_the_archive_title filter hands it to proof_archive_title().
function the_archive_title() {
	$titles = array( 'tag' => 'Tag: ', 'date' => 'Month: ', 'author' => 'Author: ' );
	$queried = $GLOBALS['proof_test_queried'];
	echo proof_archive_title( $titles[ $GLOBALS['proof_test_context'] ] . ( is_object( $queried ) ? $queried->name : (string) $queried ) );
}
function the_archive_description( $before = '', $after = '' ) {}
// As WP_Query::get(): a var that is not set, or set to null, reads as the
// default. set_query_var() stores a null as WordPress does.
function get_query_var( $key, $default = '' ) { return isset( $GLOBALS['proof_query_vars'][ $key ] ) ? $GLOBALS['proof_query_vars'][ $key ] : $default; }
function set_query_var( $key, $value ) { $GLOBALS['proof_query_vars'][ $key ] = $value; }
function proof_test_var_is_clear( $key ) { return ! isset( $GLOBALS['proof_query_vars'][ $key ] ); }
function have_posts() { return $GLOBALS['wp_query']->have_posts(); }
function the_post() { $GLOBALS['wp_query']->the_post(); }
function setup_postdata( $post ) { $GLOBALS['post'] = $post; }
function wp_reset_postdata() {}
function get_header() { echo "<!-- header -->\n"; }
function get_footer() { echo "<!-- footer -->\n"; }
function the_posts_pagination( $args = array() ) {}
function paginate_links( $args ) { return ''; }
function get_search_query() { return $GLOBALS['proof_test_search']; }
function get_search_form() { echo '<form role="search"></form>'; }
// Every template part is the theme's own file. Each feed item also records
// the query var it was rendered with.
function get_template_part( $slug, $name = null, $args = array() ) {
	if ( 'template-parts/archive/post-feed' === $slug ) {
		$GLOBALS['proof_test_feed_vars'][] = get_query_var( 'proof_show_feed_category', 'unset' );
	}
	include dirname( __DIR__ ) . '/' . $slug . '.php';
}
require dirname( __DIR__ ) . '/functions.php';

$checks = 0;
function check( $condition, $message ) {
	global $checks;
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
	$checks++;
}
// Render a theme file in an archive context, from a clean query var state.
function render_archive( $file, $context, $queried, $posts ) {
	$GLOBALS['proof_query_vars']     = array();
	$GLOBALS['proof_test_context']   = $context;
	$GLOBALS['proof_test_queried']   = $queried;
	$GLOBALS['proof_test_feed_vars'] = array();
	$GLOBALS['wp_query']             = new Proof_Feed_Test_Query( array_values( $posts ) );
	ob_start();
	include dirname( __DIR__ ) . '/' . $file;
	return ob_get_clean();
}
function feed_items( $html ) {
	preg_match_all( '#<article id="post-\d+" [^>]*>.*?</article>#s', $html, $matches );
	return $matches[0];
}
function feed_labels( $html ) {
	preg_match_all( '#<p class="proof-kicker proof-kicker-linked proof-item-label">([^<]*)</p>#', $html, $matches );
	return $matches[1];
}
// The label as post-feed.php prints it, with the line break and the tab its
// conditional adds before the blank line above the title: what the HTTP suite
// removes from Proof 2.5.1's tag archives before it compares them.
$label_line = '#\t\t<p class="proof-kicker proof-kicker-linked proof-item-label">[^<]*</p>\n\t(?=\n\t<h3 )#';
$source = function( $path ) { return file_get_contents( dirname( __DIR__ ) . '/' . $path ); };

// archive.php's source: false on tag archives only, before the loop, and
// cleared after it whether or not there were posts, in PHP blocks that print
// nothing.
$archive = $source( 'archive.php' );
$set     = "get_header();\n\nif ( is_tag() ) {\n\tset_query_var( 'proof_show_feed_category', false );\n}\n?>\n";
$clear   = "<?php\nset_query_var( 'proof_show_feed_category', null );\nget_footer();\n";
check( 1 === substr_count( $archive, $set ), 'archive.php sets proof_show_feed_category to false when is_tag(), in the PHP block after get_header()' );
check( 1 === substr_count( $archive, $clear ) && strlen( $archive ) - strlen( $clear ) === strrpos( $archive, $clear ), 'archive.php clears proof_show_feed_category at its end, before get_footer()' );
$archive_code = substr( $archive, strpos( $archive, '*/' ) );
check( 2 === substr_count( $archive_code, 'proof_show_feed_category' ) && 1 === substr_count( $archive_code, 'is_tag()' ), 'archive.php\'s code names the query var twice and tests is_tag() once' );
$loop = strpos( $archive, 'have_posts()' );
check( strpos( $archive, $set ) < $loop && strpos( $archive, $clear ) > strrpos( $archive, '<?php endif; ?>' ) && strpos( $archive, $clear ) > strpos( $archive, 'endwhile;' ), 'archive.php sets it before the loop and clears it after the loop and after the empty branch' );
// Removing the two additions leaves Proof 2.5.1's code but for the doc comment.
$without = str_replace( array( "\n\nif ( is_tag() ) {\n\tset_query_var( 'proof_show_feed_category', false );\n}", "set_query_var( 'proof_show_feed_category', null );\n" ), '', $archive );
check( substr( $without, strpos( $without, 'get_header();' ) ) === "get_header();\n?>\n\n<div class=\"proof-container proof-archive-layout\">\n\t<header class=\"proof-section-heading proof-block\">\n\t\t<h1 class=\"proof-page-title\"><?php the_archive_title(); ?></h1>\n\t\t<?php the_archive_description( '<div class=\"proof-archive-description\">', '</div>' ); ?>\n\t\t<?php if ( proof_get_build_notes_card() ) : ?>\n\t\t\t<p class=\"proof-link-row proof-build-notes-links\"><a href=\"<?php echo esc_url( proof_get_projects_url() ); ?>\"><?php esc_html_e( 'All Projects', 'proof' ); ?></a></p>\n\t\t<?php endif; ?>\n\t</header>\n\n\t<?php if ( have_posts() ) : ?>\n\t\t<section class=\"proof-block\">\n\t\t\t<h2 class=\"screen-reader-text\"><?php esc_html_e( 'Archived Posts', 'proof' ); ?></h2>\n\t\t\t<div class=\"proof-post-feed\">\n\t\t\t<?php\n\t\t\twhile ( have_posts() ) :\n\t\t\t\tthe_post();\n\t\t\t\tget_template_part( 'template-parts/archive/post-feed' );\n\t\t\tendwhile;\n\t\t\t?>\n\t\t\t</div>\n\t\t</section>\n\n\t\t<?php the_posts_pagination( array( 'screen_reader_text' => __( 'Posts Pagination', 'proof' ), 'aria_label' => __( 'Posts Pagination', 'proof' ) ) ); ?>\n\t<?php else : ?>\n\t\t<p><?php esc_html_e( 'Nothing found.', 'proof' ); ?></p>\n\t<?php endif; ?>\n</div>\n\n<?php\nget_footer();\n", 'archive.php: without the two additions, the template is Proof 2.5.1\'s' );
// The feed item, category.php and the other users of the query var are unchanged.
check( 1 === substr_count( $source( 'template-parts/archive/post-feed.php' ), "\$show_feed_category = get_query_var( 'proof_show_feed_category', true );" ) && 1 === substr_count( $source( 'template-parts/archive/post-feed.php' ), "<?php if ( \$category && \$show_feed_category ) : ?>\n\t\t<p class=\"proof-kicker proof-kicker-linked proof-item-label\"><?php echo esc_html( \$category->name ); ?></p>\n\t<?php endif; ?>" ), 'post-feed.php: the label is shown unless the query var is false, as in 2.5.1' );
foreach ( array( 'category.php' => "\tset_query_var( 'proof_show_feed_category', false );\n", 'page-projects.php' => "\t\t\t\tset_query_var( 'proof_show_feed_category', false );\n", 'template-parts/work/recent-published.php' => "\t\tset_query_var( 'proof_show_feed_category', false );\n" ) as $path => $line ) {
	check( 1 === substr_count( $source( $path ), $line ) && 1 === substr_count( $source( $path ), str_replace( 'false', 'null', $line ) ), $path . ': still sets the query var to false and clears it' );
}
$users = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__ ), FilesystemIterator::SKIP_DOTS ) ) as $file ) {
	$relative = substr( $file->getPathname(), strlen( dirname( __DIR__ ) ) + 1 );
	if ( '.php' === substr( $relative, -4 ) && 0 !== strpos( $relative, 'tests/' ) && 0 !== strpos( $relative, '.git/' ) && false !== strpos( file_get_contents( $file->getPathname() ), 'proof_show_feed_category' ) ) {
		$users[] = $relative;
	}
}
sort( $users );
check( array( 'archive.php', 'category.php', 'page-projects.php', 'template-parts/archive/post-feed.php', 'template-parts/work/recent-published.php' ) === $users, 'Only archive.php is new among the files that use proof_show_feed_category' );

// A Build Notes tag archive, as /tag/free-country/: titled for its card, with
// All Projects, and three Projects posts without a label.
$tags = $GLOBALS['proof_test_tags'];
$build_notes = array( $posts[301], $posts[302], $posts[303] );
$html = render_archive( 'archive.php', 'tag', $tags['free-country'], $build_notes );
check( false !== strpos( $html, '<h1 class="proof-page-title">Build Notes: Free Country</h1>' ) && false !== strpos( $html, '<a href="https://jimlunsford.com/projects/">All Projects</a>' ), 'Build Notes archive: titled Build Notes: Free Country, with All Projects' );
check( 3 === count( feed_items( $html ) ) && array() === feed_labels( $html ) && false === strpos( $html, 'proof-item-label' ) && false === strpos( $html, 'proof-kicker' ), 'Build Notes archive: three cards and no category label' );
check( array( false, false, false ) === $GLOBALS['proof_test_feed_vars'], 'Build Notes archive: every card is rendered with proof_show_feed_category false' );
check( proof_test_var_is_clear( 'proof_show_feed_category' ) && true === get_query_var( 'proof_show_feed_category', true ), 'Build Notes archive: the query var is cleared after the loop' );
$build_notes_html = $html;
// The second Build Notes archive, /tag/bonumark-stream/, whose post is in two categories.
$html = render_archive( 'archive.php', 'tag', $tags['bonumark-stream'], array( $posts[311] ) );
check( false !== strpos( $html, '<h1 class="proof-page-title">Build Notes: Bonumark Stream</h1>' ) && 1 === count( feed_items( $html ) ) && false === strpos( $html, 'proof-item-label' ), 'Second Build Notes archive: one card and no category label' );
check( array( false ) === $GLOBALS['proof_test_feed_vars'] && proof_test_var_is_clear( 'proof_show_feed_category' ), 'Second Build Notes archive: the query var is false for its card and cleared afterwards' );
// An ordinary tag archive, with posts from four categories and one without.
$ordinary_posts = array( $posts[311], $posts[321], $posts[322], $posts[323], $posts[324] );
$html = render_archive( 'archive.php', 'tag', $tags['fixture-ordinary'], $ordinary_posts );
check( false !== strpos( $html, '<h1 class="proof-page-title">Fixture ordinary tag</h1>' ) && false === strpos( $html, 'All Projects' ), 'Ordinary tag archive: its own title and no Projects link' );
check( 5 === count( feed_items( $html ) ) && array() === feed_labels( $html ) && false === strpos( $html, 'proof-item-label' ), 'Ordinary tag archive: five cards and no category label' );
check( array( false, false, false, false, false ) === $GLOBALS['proof_test_feed_vars'] && proof_test_var_is_clear( 'proof_show_feed_category' ), 'Ordinary tag archive: the query var is false for every card and cleared afterwards' );
$ordinary_html = $html;
// A tag without posts: nothing found, and the query var is still cleared.
$html = render_archive( 'archive.php', 'tag', $tags['fixture-empty'], array() );
check( false !== strpos( $html, '<p>Nothing found.</p>' ) && array() === feed_items( $html ) && array() === $GLOBALS['proof_test_feed_vars'], 'Empty tag archive: nothing found and no cards' );
check( proof_test_var_is_clear( 'proof_show_feed_category' ) && array_key_exists( 'proof_show_feed_category', $GLOBALS['proof_query_vars'] ), 'Empty tag archive: the query var is set and cleared even with no posts' );

// A feed rendered after a tag archive, on the same request, shows its label
// again: the var does not leak.
render_archive( 'archive.php', 'tag', $tags['free-country'], $build_notes );
$GLOBALS['post'] = $posts[322];
ob_start();
get_template_part( 'template-parts/archive/post-feed' );
$after = ob_get_clean();
check( array( 'Law Enforcement &amp; Corrections' ) === feed_labels( $after ) && 'unset' === end( $GLOBALS['proof_test_feed_vars'] ), 'A feed item rendered after a tag archive prints its label again' );

// Date and author archives mix categories, so each post keeps its label, in
// its primary category, escaped; the query var is never set.
$mixed = array( $posts[301], $posts[311], $posts[321], $posts[322], $posts[323], $posts[324] );
$expected_labels = array( 'Projects', 'Projects', 'Notes', 'Law Enforcement &amp; Corrections', 'Fixture &lt;Writing&gt;' );
foreach ( array( 'date' => 'December 2026', 'author' => 'Jim Lunsford' ) as $context => $queried ) {
	$html = render_archive( 'archive.php', $context, $queried, $mixed );
	check( 6 === count( feed_items( $html ) ) && $expected_labels === feed_labels( $html ), $context . ' archive: every post with a category keeps its label, escaped' );
	check( 1 === preg_match( '#<article id="post-324" [^>]*>\n\t\n\t<h3 #', $html ), $context . ' archive: a post without a category has no label, as before' );
	check( 5 === preg_match_all( '#<article id="post-\d+" [^>]*>\n\t\t\t<p class="proof-kicker proof-kicker-linked proof-item-label">[^<]*</p>\n\t\n\t<h3 #', $html ), $context . ' archive: each label sits first in its card, before the title' );
	check( array( 'unset', 'unset', 'unset', 'unset', 'unset', 'unset' ) === $GLOBALS['proof_test_feed_vars'], $context . ' archive: the query var is not set for the loop' );
	check( proof_test_var_is_clear( 'proof_show_feed_category' ), $context . ' archive: and is clear afterwards' );
	$GLOBALS[ 'proof_' . $context . '_html' ] = $html;
}
// A date archive and a tag archive of the same posts differ only by the label
// lines: removing them from the date archive gives the tag archive's cards.
$date_items = feed_items( $GLOBALS['proof_date_html'] );
$html = render_archive( 'archive.php', 'tag', $tags['fixture-ordinary'], $mixed );
$tag_items = feed_items( $html );
check( count( $tag_items ) === count( $date_items ) && array_map( function( $item ) use ( $label_line ) { return preg_replace( $label_line, '', $item ); }, $date_items ) === $tag_items, 'Tag archive cards are the date archive\'s cards without their label lines, byte for byte' );
check( 5 === array_sum( array_map( function( $item ) use ( $label_line ) { return preg_match( $label_line, $item ); }, $date_items ) ) && 0 === array_sum( array_map( function( $item ) use ( $label_line ) { return preg_match( $label_line, $item ); }, $tag_items ) ), 'The label line pattern matches each label the date archive prints, and none on the tag archive' );
// Outside its feed, a tag archive's page is the date archive's but for the title.
$strip_feed = function( $page ) { return preg_replace( '#<div class="proof-post-feed">.*?\t\t\t</div>#s', '<div class="proof-post-feed"></div>', $page ); };
check( str_replace( '>Fixture ordinary tag</h1>', '>Month: December 2026</h1>', $strip_feed( $html ) ) === $strip_feed( $GLOBALS['proof_date_html'] ), 'A tag archive and a date archive print the same page around their cards' );

// A category archive of the same posts prints the same cards, byte for byte,
// with no label (unchanged since 2.3.0), and clears the query var.
$html = render_archive( 'category.php', 'category', $cat['writing'], $mixed );
check( false !== strpos( $html, '<h2>Recent Posts</h2>' ) && $tag_items === feed_items( $html ) && array() === feed_labels( $html ), 'Category archive: the tag archive\'s cards, byte for byte, without a label' );
check( array( false, false, false, false, false, false ) === $GLOBALS['proof_test_feed_vars'] && proof_test_var_is_clear( 'proof_show_feed_category' ), 'Category archive: the query var is false for every card and cleared afterwards' );
$html = render_archive( 'category.php', 'category', $cat['writing'], $build_notes );
check( feed_items( $html ) === feed_items( $build_notes_html ), 'Category archive: the Build Notes posts\' cards are the Build Notes archive\'s, byte for byte' );

// Search results keep their labels.
$GLOBALS['proof_test_search'] = 'fixture';
$html = render_archive( 'search.php', 'search', null, $mixed );
check( $expected_labels === feed_labels( $html ) && $date_items === feed_items( $html ), 'Search results: every label, as before, and the date archive\'s cards' );
check( array( 'unset', 'unset', 'unset', 'unset', 'unset', 'unset' ) === $GLOBALS['proof_test_feed_vars'] && ! array_key_exists( 'proof_show_feed_category', $GLOBALS['proof_query_vars'] ), 'Search results: the query var is never set' );

echo 'PASS: ' . $checks . " archive feed label checks.\n";

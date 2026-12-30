<?php
/**
 * Offline 2.8.0 regression tests for Build Activity, without loading or
 * writing a WordPress site and without calling GitHub. GitHub's answers are
 * the fixtures in tests/build-activity/:
 *
 * - answer.json answers the request this suite makes for the cards below. It
 *   holds a repository GitHub reports as private, with a pull request and a
 *   release, which must be dropped before anything is saved.
 * - answer-not-found.json is the same answer when GitHub doesn't return that
 *   repository, as with a token for public repositories only, with the error
 *   that names it.
 * - answer-errors.json holds only GraphQL errors, as when the rate limit is
 *   spent.
 *
 * Covered: the Customizer settings and their sanitizers; the token constant;
 * the request, which asks only for the contribution calendar and the
 * repositories the cards link as their Source; what is saved, which is only
 * what the block shows, with nothing private and never the token; a failed
 * fetch, which keeps the last good data and its date and logs the failure
 * without the token; the block on and off (no username, no token, no data,
 * data for another username); the cards' order; the graph, the counts, the
 * table and their labels; the sentence under the heading in both its forms;
 * Active Days across a month's boundary; and the cron schedule.
 *
 * PROOF_GITHUB_TOKEN is defined below as an obvious fixture value, never a
 * real token. php tests/build-activity.php --token=<base64> is the child
 * process the suite runs to try other values of the constant.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }
// The suite points PHP's error log at a temporary file to read what a failed
// fetch logs; its own errors still go to the terminal.
ini_set( 'display_errors', 'stderr' );
define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'PROOF_TEST_TOKEN', 'proof_fixture_token_not_a_secret' );
// Every warning and notice fails the suite: nothing may error.
set_error_handler( function( $level, $message, $file, $line ) { throw new ErrorException( $message, 0, $level, $file, $line ); } );
$GLOBALS['proof_test_mods']      = array();
$GLOBALS['proof_test_options']   = array();
$GLOBALS['proof_test_autoload']  = array();
$GLOBALS['proof_test_hooks']     = array();
$GLOBALS['proof_test_requests']  = array();
$GLOBALS['proof_test_answer']    = null;
$GLOBALS['proof_test_cron']      = array( 'next' => false, 'calls' => array() );
$GLOBALS['proof_test_scripts']   = array();
$GLOBALS['proof_test_version']   = preg_match( '/^Version:\s*(\S+)/m', file_get_contents( dirname( __DIR__ ) . '/style.css' ), $version ) ? $version[1] : '';
function get_theme_mod( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['proof_test_mods'] ) ? $GLOBALS['proof_test_mods'][ $key ] : $default; }
function get_option( $name, $default = false ) { return array_key_exists( $name, $GLOBALS['proof_test_options'] ) ? $GLOBALS['proof_test_options'][ $name ] : $default; }
function update_option( $name, $value, $autoload = null ) { $GLOBALS['proof_test_options'][ $name ] = $value; $GLOBALS['proof_test_autoload'][ $name ] = $autoload; return true; }
function home_url( $path = '' ) { return 'https://jimlunsford.com' . $path; }
function absint( $value ) { return abs( (int) $value ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function esc_url( $value ) { return preg_match( '#^https?://#i', (string) $value ) ? htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8', false ) : ''; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function __( $value, $domain = '' ) { return $value; }
function esc_html_e( $value, $domain = '' ) { echo esc_html( $value ); }
function esc_attr_e( $value, $domain = '' ) { echo esc_attr( $value ); }
function _n( $single, $plural, $number, $domain = '' ) { return 1 === (int) $number ? $single : $plural; }
function number_format_i18n( $number ) { return number_format( (float) $number ); }
function wp_date( $format, $timestamp = null, $timezone = null ) { return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone ? $timezone : new DateTimeZone( 'UTC' ) )->format( $format ); }
function get_template_directory() { return dirname( __DIR__ ); }
function get_template_directory_uri() { return 'https://jimlunsford.com/wp-content/themes/proof'; }
class Proof_Test_Theme { public function get( $key ) { return 'Version' === $key ? $GLOBALS['proof_test_version'] : ''; } }
function wp_get_theme() { return new Proof_Test_Theme(); }
function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['proof_test_hooks'][] = array( $hook, $callback, $priority, $accepted_args ); }
function add_filter() {}
function sanitize_title( $title, $fallback_title = '', $context = 'save' ) {
	$slug = trim( preg_replace( '/[\s-]+/', '-', preg_replace( '/[^a-z0-9_\s-]/', '', strtolower( strip_tags( (string) $title ) ) ) ), '-' );
	return '' === $slug ? $fallback_title : $slug;
}
// GitHub, as wp_remote_post() reaches it: every request is recorded, and the
// answer is the one the test sets.
class WP_Error {
	private $code; private $message;
	public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
}
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function wp_remote_post( $url, $args = array() ) { $GLOBALS['proof_test_requests'][] = array( $url, $args ); return $GLOBALS['proof_test_answer']; }
function wp_remote_retrieve_response_code( $response ) { return is_array( $response ) && isset( $response['response']['code'] ) ? $response['response']['code'] : ''; }
function wp_remote_retrieve_body( $response ) { return is_array( $response ) && isset( $response['body'] ) ? $response['body'] : ''; }
function wp_json_encode( $data ) { return json_encode( $data ); }
// WordPress cron, recorded.
function wp_next_scheduled( $hook ) { return $GLOBALS['proof_test_cron']['next']; }
function wp_schedule_event( $timestamp, $recurrence, $hook ) { $GLOBALS['proof_test_cron']['calls'][] = array( 'event', $timestamp - time(), $recurrence, $hook ); $GLOBALS['proof_test_cron']['next'] = $timestamp; return true; }
function wp_schedule_single_event( $timestamp, $hook ) { $GLOBALS['proof_test_cron']['calls'][] = array( 'single', $timestamp - time(), $hook ); return true; }
function wp_clear_scheduled_hook( $hook ) { $GLOBALS['proof_test_cron']['calls'][] = array( 'clear', $hook ); $GLOBALS['proof_test_cron']['next'] = false; return 1; }
function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $in_footer = false ) { $GLOBALS['proof_test_scripts'][] = array( $handle, $src, $deps, $ver, $in_footer ); }
// No posts or categories: the Customizer's Start Here defaults link the home page.
class WP_Post {}
function get_page_by_path() { return null; }
function get_permalink() { return false; }
function get_category_by_slug() { return false; }
// Post tags and their published posts, for the cards' Build Notes links.
class WP_Term {
	public $term_id; public $slug; public $name;
	public function __construct( $term_id, $slug, $name ) { $this->term_id = $term_id; $this->slug = $slug; $this->name = $name; }
}
function get_term_by( $field, $value, $taxonomy ) { return 'slug' === $field && 'post_tag' === $taxonomy && 'fixture-notes' === $value ? new WP_Term( 101, 'fixture-notes', 'Fixture notes' ) : false; }
function get_posts( $args ) { return isset( $args['tag_id'] ) && 101 === $args['tag_id'] ? array( 501 ) : array(); }
function get_term_link( $term ) { return 'https://jimlunsford.com/tag/' . $term->slug . '/'; }
// Enough of the Customizer to register the theme's sections, settings and controls.
#[AllowDynamicProperties]
class WP_Customize_Setting {
	public $id; public $default = ''; public $sanitize_callback = '';
	public function __construct( $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
}
#[AllowDynamicProperties]
class WP_Customize_Control {
	public $id; public $section = ''; public $label = ''; public $type = 'text'; public $description = '';
	public function __construct( $manager, $id, $args = array() ) { $this->id = $id; foreach ( $args as $key => $value ) { $this->$key = $value; } }
}
class WP_Customize_Media_Control extends WP_Customize_Control {}
class WP_Customize_Manager {
	public $sections = array(); public $settings = array(); public $controls = array();
	public function add_section( $id, $args = array() ) { $this->sections[ $id ] = $args; }
	public function add_panel( $id, $args = array() ) {}
	public function add_setting( $id, $args = array() ) { $this->settings[ $id ] = new WP_Customize_Setting( $id, $args ); }
	public function add_control( $id, $args = array() ) { $control = $id instanceof WP_Customize_Control ? $id : new WP_Customize_Control( $this, $id, $args ); $this->controls[ $control->id ] = $control; }
}
require dirname( __DIR__ ) . '/functions.php';

// The child process: PROOF_GITHUB_TOKEN defined as given, with a username
// saved. It prints the token the theme reads and whether the block is on.
if ( isset( $argv[1] ) && 1 === preg_match( '#^--token=([A-Za-z0-9+/=]*)$#', $argv[1], $child ) ) {
	define( 'PROOF_GITHUB_TOKEN', base64_decode( $child[1] ) );
	$GLOBALS['proof_test_mods'] = array( 'proof_build_activity_username' => 'proof-fixture' );
	echo json_encode( array( proof_get_build_activity_token(), proof_build_activity_is_enabled() ) );
	exit;
}

$checks = 0;
function check( $condition, $message ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $message ); } $checks++; }
function render_block() {
	ob_start();
	include dirname( __DIR__ ) . '/template-parts/projects/build-activity.php';
	return ob_get_clean();
}
function fixture_answer( $file, $code = 200 ) { return array( 'headers' => array(), 'response' => array( 'code' => $code, 'message' => 200 === $code ? 'OK' : 'Error' ), 'body' => file_get_contents( __DIR__ . '/build-activity/' . $file ) ); }
function fixture_json( $file ) { return json_decode( file_get_contents( __DIR__ . '/build-activity/' . $file ), true ); }
function answer_with( $body, $code = 200 ) { return array( 'headers' => array(), 'response' => array( 'code' => $code, 'message' => 'OK' ), 'body' => is_string( $body ) ? $body : json_encode( $body ) ); }
// The cards, as a site saves them: four with a GitHub Source link, one of
// them to a repository GitHub reports as private, and one without any link.
$cards = array(
	'bonumark_stream' => array( 'title' => 'Fixture Web Application', 'description' => 'A synthetic web application.', 'url' => 'https://webapp.example/', 'source_url' => 'https://github.com/proof-fixture/web-application', 'notes_tag' => 'fixture-notes' ),
	'carceris'        => array( 'title' => 'Fixture Browser Game', 'description' => 'A synthetic browser game whose only URL is its GitHub repository.', 'url' => 'https://github.com/proof-fixture/browser-game' ),
	'bonumark'        => array( 'enabled' => true, 'title' => 'Fixture Recovery Notes', 'description' => 'A synthetic project without any URLs.' ),
	'capsarium'       => array( 'enabled' => true, 'title' => 'Fixture WordPress Plugin', 'description' => 'A synthetic plugin.', 'url' => 'https://plugin.example/', 'link_label' => 'Plugin page', 'source_url' => 'https://github.com/proof-fixture/wordpress-plugin' ),
	'fifth'           => array( 'enabled' => true, 'title' => 'Fixture Private Project', 'description' => 'A synthetic project whose repository GitHub reports as private.', 'source_url' => 'https://github.com/proof-fixture/private-repo' ),
);
function save_state( $cards, $mods = array() ) {
	$GLOBALS['proof_test_mods'] = $mods;
	foreach ( $cards as $key => $fields ) {
		foreach ( $fields as $field => $value ) { $GLOBALS['proof_test_mods'][ 'proof_project_' . $key . '_' . $field ] = $value; }
	}
}
$on    = array( 'proof_build_activity_username' => 'proof-fixture', 'proof_build_activity_start_date' => '2026-08-02' );
$zone  = new DateTimeZone( 'America/Indiana/Indianapolis' );
$now   = new DateTimeImmutable( '2026-12-18 09:30:00', $zone );
$log   = tempnam( sys_get_temp_dir(), 'proof-build-activity-' );
ini_set( 'error_log', $log );
$private = array( 'private-repo', 'Private-Repo', 'Private fixture', 'v9.9.9' );
// Everything a fetch can leave behind: every option, and the error log.
$left = function() use ( $log ) { return serialize( $GLOBALS['proof_test_options'] ) . file_get_contents( $log ); };

// 1. The Customizer: Projects Page: Build Activity, right after the cards'
// section, with a username and a start date, both empty by default.
$customizer = new WP_Customize_Manager();
proof_customize_register( $customizer );
$sections = $customizer->sections;
uasort( $sections, function( $a, $b ) { return ( isset( $a['priority'] ) ? $a['priority'] : 160 ) <=> ( isset( $b['priority'] ) ? $b['priority'] : 160 ); } );
$order = array_keys( $sections );
$at    = array_search( 'proof_projects_build_activity', $order, true );
check( false !== $at && 'Projects Page: Build Activity' === $sections['proof_projects_build_activity']['title'] && 'proof_projects_cards' === $order[ $at - 1 ] && 'proof_projects_writing' === $order[ $at + 1 ], 'Customizer: Projects Page: Build Activity, between Projects Page: Cards and Projects Page: Writing' );
check( false !== strpos( $sections['proof_projects_build_activity']['description'], 'PROOF_GITHUB_TOKEN' ) && false !== strpos( $sections['proof_projects_build_activity']['description'], 'read-only access to public repositories' ), 'Customizer: the section names the constant and the token\'s access' );
foreach ( array(
	'proof_build_activity_username'   => array( 'GitHub Username', 'text', 'proof_sanitize_github_username_input' ),
	'proof_build_activity_start_date' => array( 'Start Date', 'date', 'proof_sanitize_date_input' ),
) as $id => list( $label, $type, $sanitizer ) ) {
	check( isset( $customizer->settings[ $id ] ) && '' === $customizer->settings[ $id ]->default && $sanitizer === $customizer->settings[ $id ]->sanitize_callback, $id . ': empty by default, sanitized by ' . $sanitizer );
	check( isset( $customizer->controls[ $id ] ) && 'proof_projects_build_activity' === $customizer->controls[ $id ]->section && $label === $customizer->controls[ $id ]->label && $type === $customizer->controls[ $id ]->type, $id . ': a ' . $type . ' control labeled ' . $label );
}
foreach ( array( 'jimlunsford' => 'jimlunsford', ' proof-fixture ' => 'proof-fixture', 'a' => 'a', str_repeat( 'x', 39 ) => str_repeat( 'x', 39 ), 'A1-b2-C3' => 'A1-b2-C3', str_repeat( 'x', 40 ) => '', '-proof' => '', 'proof-' => '', 'proof--fixture' => '', 'proof fixture' => '', 'proof_fixture' => '', '<b>proof</b>' => '', '' => '' ) as $input => $expected ) {
	check( $expected === proof_sanitize_github_username_input( (string) $input ), 'Username "' . $input . '" is saved as "' . $expected . '"' );
}
check( '' === proof_sanitize_github_username_input( array( 'proof' ) ) && '' === proof_sanitize_github_username_input( null ), 'A username that is not text is saved empty' );
foreach ( array( '2026-08-02' => '2026-08-02', ' 2026-08-02 ' => '2026-08-02', '2024-02-29' => '2024-02-29', '2026-02-29' => '', '2026-13-01' => '', '2026-8-2' => '', '08/02/2026' => '', 'yesterday' => '', '' => '' ) as $input => $expected ) {
	check( $expected === proof_sanitize_date_input( (string) $input ), 'Start date "' . $input . '" is saved as "' . $expected . '"' );
}

// 2. Off. With nothing saved, or a username but no token, or a token but no
// username, the block prints nothing, enqueues nothing, and a fetch asks
// GitHub nothing, even with saved data. Nothing errors.
// Data as a fetch would save it, read from answer.json without the token.
$parsed = proof_build_activity_parse( fixture_answer( 'answer.json' ), 'proof-fixture', new DateTimeImmutable( '2026-08-02', $zone ), $now, array( 'proof-fixture/web-application', 'proof-fixture/browser-game', 'proof-fixture/wordpress-plugin', 'proof-fixture/private-repo' ), 'start' );
check( is_array( $parsed ) && proof_build_activity_is_valid( $parsed ), 'answer.json reads as data the block can show' );
foreach ( array( 'nothing saved' => array( array(), array() ), 'a username but no token' => array( $on, array() ), 'a username and saved data but no token' => array( $on, array( 'proof_build_activity' => $parsed ) ) ) as $state => list( $mods, $options ) ) {
	save_state( $cards, $mods );
	$GLOBALS['proof_test_options'] = $options;
	$GLOBALS['proof_test_scripts'] = array();
	check( '' === proof_get_build_activity_token() && ! proof_build_activity_is_enabled() && null === proof_get_build_activity() && null === proof_get_build_activity_view(), 'Off, ' . $state . ': no token, so no data and no view' );
	check( '' === render_block() && array() === $GLOBALS['proof_test_scripts'], 'Off, ' . $state . ': the block prints nothing and enqueues no script' );
	check( false === proof_build_activity_fetch( $now ) && array() === $GLOBALS['proof_test_requests'] && $options === $GLOBALS['proof_test_options'], 'Off, ' . $state . ': a fetch asks GitHub nothing and saves nothing' );
}
$GLOBALS['proof_test_options'] = array();
$saved_data = null;
// The constant: only a token's characters, trimmed, count. Each value is
// tried in a child process, since a constant can't be redefined.
foreach ( array( '' => array( '', false ), '   ' => array( '', false ), "  " . PROOF_TEST_TOKEN . " \n" => array( PROOF_TEST_TOKEN, true ), 'two words' => array( '', false ), 'tok-en' => array( '', false ), PROOF_TEST_TOKEN => array( PROOF_TEST_TOKEN, true ) ) as $value => $expected ) {
	exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . escapeshellarg( '--token=' . base64_encode( (string) $value ) ), $output, $code );
	check( 0 === $code && $expected === json_decode( implode( '', $output ), true ), 'PROOF_GITHUB_TOKEN ' . json_encode( (string) $value ) . ( $expected[1] ? ' turns the block on' : ' is no token' ) );
	$output = array();
}

// 3. The request. Defined, the token turns the block on with a username. A
// fetch makes one POST to GitHub's GraphQL API, with the token only in its
// Authorization header, and asks only for the user's contribution calendar
// and the repositories the shown cards link as their Source, in the cards'
// order: nothing else.
define( 'PROOF_GITHUB_TOKEN', PROOF_TEST_TOKEN );
save_state( $cards );
check( PROOF_TEST_TOKEN === proof_get_build_activity_token() && ! proof_build_activity_is_enabled() && null === proof_get_build_activity_view() && '' === render_block(), 'A token but no username: off' );
check( false === proof_build_activity_fetch( $now ) && array() === $GLOBALS['proof_test_requests'], 'A token but no username: a fetch asks GitHub nothing' );
save_state( $cards, $on );
check( proof_build_activity_is_enabled() && null === proof_get_build_activity() && null === proof_get_build_activity_view() && '' === render_block(), 'On, with no saved data yet: the block prints nothing' );
check( array( 'bonumark_stream', 'carceris', 'capsarium', 'fifth' ) === array_keys( proof_get_build_activity_projects() ), 'The cards with a GitHub Source link, in the cards\' order; the card without one is left out' );
$GLOBALS['proof_test_answer'] = fixture_answer( 'answer.json' );
check( true === proof_build_activity_fetch( $now ), 'Fetched: answer.json is saved' );
check( 1 === count( $GLOBALS['proof_test_requests'] ), 'One request' );
list( $url, $args ) = $GLOBALS['proof_test_requests'][0];
check( 'https://api.github.com/graphql' === $url, 'It goes to https://api.github.com/graphql' );
check( 20 === $args['timeout'] && 0 === $args['redirection'] && 1048576 === $args['limit_response_size'], 'It waits at most 20 seconds, follows no redirect and reads at most 1 MB' );
check( array( 'Authorization' => 'bearer ' . PROOF_TEST_TOKEN, 'Content-Type' => 'application/json', 'Accept' => 'application/json', 'User-Agent' => 'Proof WordPress Theme' ) === $args['headers'], 'The token goes only in the Authorization header' );
$body = json_decode( $args['body'], true );
check( array( 'query', 'variables' ) === array_keys( $body ) && false === strpos( $args['body'], PROOF_TEST_TOKEN ) && false === strpos( $url, PROOF_TEST_TOKEN ), 'The body is the query and its variables, without the token' );
$month = '2026-12-01T00:00:00-05:00';
$merged = function( $repo ) use ( $month ) { return 'repo:' . $repo . ' is:pr is:merged merged:>=' . $month; };
check( array(
	'login' => 'proof-fixture', 'from0' => '2026-08-02T00:00:00-04:00', 'to0' => '2026-12-18T09:30:00-05:00', 'since' => $month,
	'owner0' => 'proof-fixture', 'name0' => 'web-application', 'merged0' => $merged( 'proof-fixture/web-application' ),
	'owner1' => 'proof-fixture', 'name1' => 'browser-game', 'merged1' => $merged( 'proof-fixture/browser-game' ),
	'owner2' => 'proof-fixture', 'name2' => 'wordpress-plugin', 'merged2' => $merged( 'proof-fixture/wordpress-plugin' ),
	'owner3' => 'proof-fixture', 'name3' => 'private-repo', 'merged3' => $merged( 'proof-fixture/private-repo' ),
) === $body['variables'], 'Variables: the username, the days from the start date to now, the start of the month in Indianapolis, and each card repository in the cards\' order' );
// Every name in the query is one of these: the calendar's, the repositories'
// and the search count's. No viewer, no list of the user's repositories, no
// private contribution counts.
$allowed = array( 'query', 'ProofBuildActivity', 'login', 'String', 'from', 'to', 'DateTime', 'since', 'GitTimestamp', 'owner', 'name', 'merged', 'user', 'c', 'contributionsCollection', 'contributionCalendar', 'weeks', 'contributionDays', 'date', 'contributionCount', 'contributionLevel', 'r', 'repository', 'nameWithOwner', 'isPrivate', 'defaultBranchRef', 'target', 'on', 'Commit', 'history', 'totalCount', 'pullRequests', 'states', 'MERGED', 'first', 'orderBy', 'field', 'UPDATED_AT', 'direction', 'DESC', 'nodes', 'title', 'mergedAt', 'releases', 'CREATED_AT', 'tagName', 'isDraft', 'publishedAt', 'm', 'search', 'type', 'ISSUE', 'issueCount' );
preg_match_all( '/[A-Za-z_]+/', preg_replace( '/\d+/', '', $body['query'] ), $names );
check( array() === array_values( array_diff( array_unique( $names[0] ), $allowed ) ), 'The query names only the calendar, the card repositories and the merged pull request count' );
check( 1 === substr_count( $body['query'], 'user(login: $login)' ) && 1 === substr_count( $body['query'], 'contributionsCollection(' ) && 4 === substr_count( $body['query'], 'repository(owner: $owner' ) && 4 === substr_count( $body['query'], 'search(type: ISSUE, query: $merged' ) && 1 === substr_count( $body['query'], 'contributionCalendar' ), 'One user, one calendar span, four repositories and four search counts' );

// 4. What is saved: only what the block shows. GitHub's levels, each day's
// count, whether the days start at the saved start date, the month's two
// counts from the public repositories, and each public repository's newest
// merged pull request or published release. The private repository is
// dropped with everything in it, and counts for nothing. Neither option is
// autoloaded, and neither holds the token.
$fixture = fixture_json( 'answer.json' );
$levels  = array( 'NONE' => 0, 'FIRST_QUARTILE' => 1, 'SECOND_QUARTILE' => 2, 'THIRD_QUARTILE' => 3, 'FOURTH_QUARTILE' => 4 );
$days    = array();
foreach ( $fixture['data']['user']['c0']['contributionCalendar']['weeks'] as $week ) {
	foreach ( $week['contributionDays'] as $day ) { $days[ $day['date'] ] = array( $day['contributionCount'], $levels[ $day['contributionLevel'] ] ); }
}
check( 139 === count( $days ) && '2026-08-02' === array_key_first( $days ) && '2026-12-18' === array_key_last( $days ), 'The fixture: 139 days, August 2 to December 18, 2026' );
$expected = array(
	'version' => 1,
	'login'   => 'proof-fixture',
	'fetched' => '2026-12-18',
	'start'   => '2026-08-02',
	'range'   => 'start',
	'days'    => array_values( $days ),
	'month'   => array( 'key' => '2026-12', 'commits' => 34, 'merged' => 7 ),
	'repos'   => array(
		'proof-fixture/web-application'  => array( 'shipped' => array( 'title' => 'Fixture Work 69: The Backlog & <Cleanup>', 'date' => '2026-12-17', 'type' => 'pull_request' ) ),
		'proof-fixture/browser-game'     => array( 'shipped' => array( 'title' => 'Fixture phase 5, prompt 1: the radio net', 'date' => '2026-12-07', 'type' => 'pull_request' ) ),
		'proof-fixture/wordpress-plugin' => array( 'shipped' => array( 'title' => 'v1.2.0', 'date' => '2026-12-05', 'type' => 'release' ) ),
	),
);
$saved_data = $GLOBALS['proof_test_options']['proof_build_activity'];
check( $expected === $saved_data, 'Saved: exactly the days, from the saved start date, the month\'s counts without the private repository (23 + 0 + 11 commits, 4 + 0 + 3 merged), and each public repository\'s newest shipped work' );
check( false === $GLOBALS['proof_test_autoload']['proof_build_activity'] && false === $GLOBALS['proof_test_autoload']['proof_build_activity_status'], 'Neither option is autoloaded' );
check( array( 'checked' => '2026-12-18', 'result' => 'saved' ) === $GLOBALS['proof_test_options']['proof_build_activity_status'], 'The status: checked December 18, saved' );
check( array( 'proof_build_activity', 'proof_build_activity_status' ) === array_keys( $GLOBALS['proof_test_options'] ), 'Nothing else is saved' );
foreach ( array_merge( $private, array( PROOF_TEST_TOKEN ) ) as $secret ) {
	check( false === strpos( $left(), $secret ), 'Nothing saved or logged holds "' . $secret . '"' );
}
check( range( 0, 138 ) === array_keys( $saved_data['days'] ) && array() === array_filter( $saved_data['days'], function( $day ) { return 2 !== count( $day ); } ), 'The calendar is saved as a list, a count and a level for each day, without its dates' );
// The newest shipped work: the newest merge among the pull requests GitHub
// sent (they come by last update, not by merge), a release when it is newer,
// named by its tag when it has no name, never a draft, on its day in
// Indianapolis (December 8 at 03:30 UTC is December 7 there).
$repository = function( $pulls, $releases ) { return array( 'pullRequests' => array( 'nodes' => $pulls ), 'releases' => array( 'nodes' => $releases ) ); };
check( array( 'title' => 'Late Merge', 'date' => '2026-12-07', 'type' => 'pull_request' ) === proof_build_activity_latest_shipped( $repository( array( array( 'title' => 'Late Merge', 'mergedAt' => '2026-12-08T03:30:00Z' ) ), array() ) ), 'A merge at 03:30 UTC on December 8 shipped on December 7 in Indianapolis' );
check( array( 'title' => 'v2.0.0', 'date' => '2026-12-11', 'type' => 'release' ) === proof_build_activity_latest_shipped( $repository( array( array( 'title' => 'Older Merge', 'mergedAt' => '2026-12-10T12:00:00Z' ) ), array( array( 'name' => "  \n", 'tagName' => 'v2.0.0', 'isDraft' => false, 'publishedAt' => '2026-12-11T12:00:00Z' ) ) ) ), 'A newer release wins, named by its tag when its name is blank' );
check( null === proof_build_activity_latest_shipped( $repository( array( array( 'title' => '', 'mergedAt' => '2026-12-10T12:00:00Z' ), array( 'title' => 'No Date', 'mergedAt' => null ) ), array( array( 'name' => 'Draft', 'tagName' => 'v3', 'isDraft' => true, 'publishedAt' => '2026-12-12T12:00:00Z' ), array( 'name' => 'Unpublished', 'tagName' => 'v4', 'isDraft' => false, 'publishedAt' => null ) ) ) ), 'Nothing shipped: no title, no date, a draft and an unpublished release don\'t count' );
check( array( 'title' => 'Line One Line Two', 'date' => '2026-12-10', 'type' => 'pull_request' ) === proof_build_activity_latest_shipped( $repository( array( array( 'title' => "Line One\nLine Two", 'mergedAt' => '2026-12-10T12:00:00Z' ) ), array() ) ), 'A title keeps its words, on one line' );
// When GitHub doesn't return the private repository, as with a token for
// public repositories only, the same is saved, and the error naming it is
// neither saved nor logged.
$GLOBALS['proof_test_options'] = array();
$GLOBALS['proof_test_answer'] = fixture_answer( 'answer-not-found.json' );
check( true === proof_build_activity_fetch( $now ) && $expected === $GLOBALS['proof_test_options']['proof_build_activity'], 'answer-not-found.json: the same data is saved' );
foreach ( array_merge( $private, array( 'Could not resolve', PROOF_TEST_TOKEN ) ) as $secret ) {
	check( false === strpos( $left(), $secret ), 'answer-not-found.json: nothing saved or logged holds "' . $secret . '"' );
}

// 5. The block. It prints only the saved copy: rendering asks GitHub nothing.
$requests = count( $GLOBALS['proof_test_requests'] );
$GLOBALS['proof_test_scripts'] = array();
$html = render_block();
check( $requests === count( $GLOBALS['proof_test_requests'] ), 'Rendering asks GitHub nothing' );
check( array( array( 'proof-build-activity', 'https://jimlunsford.com/wp-content/themes/proof/assets/js/build-activity.js', array(), $GLOBALS['proof_test_version'], true ) ) === $GLOBALS['proof_test_scripts'], 'Its script is enqueued once, in the footer, with the theme version' );
check( 0 === strpos( $html, '<section class="proof-build-activity proof-block" aria-labelledby="proof-build-activity-heading">' ) && 1 === preg_match( '#<div class="proof-section-heading">\s*<h2 id="proof-build-activity-heading">Build Activity</h2>\s*<p>Each square is one day since August 2, 2026\. Darker means more GitHub contributions that day\.</p>\s*</div>#', $html ), 'A section headed Build Activity, then the sentence saying what the squares count, from the saved start date' );
check( false === strpos( $html, '—' ) && false === strpos( $html, '&mdash;' ), 'No em dash' );
// The graph: one square a day, in order, with GitHub's level; the first
// day's weekday as the grid's offset; Mon, Wed and Fri; a month's name over
// the week its first day is in.
preg_match_all( '#<li class="proof-build-activity-day" data-level="(\d)" data-date="([\d-]+)" title="([^"]*)"><span class="screen-reader-text">([^<]*)</span></li>#', $html, $squares, PREG_SET_ORDER );
check( 139 === count( $squares ) && 139 === substr_count( $html, '<li class="proof-build-activity-day"' ), '139 squares' );
check( array_keys( $days ) === array_column( $squares, 2 ) && array_column( array_values( $days ), 1 ) === array_map( 'intval', array_column( $squares, 1 ) ), 'Each square is its day, in order, with GitHub\'s level' );
$count_text = function( $count ) { return 0 === $count ? 'No contributions' : ( 1 === $count ? '1 contribution' : $count . ' contributions' ); };
$texts = array();
foreach ( $days as $date => $day ) { $texts[] = ( new DateTimeImmutable( $date, $zone ) )->format( 'l, F j, Y' ) . ': ' . $count_text( $day[0] ); }
check( $texts === array_column( $squares, 3 ) && $texts === array_column( $squares, 4 ), 'Each square gives its date and count as text, for screen readers and as a tooltip: days only, never times' );
check( 'Sunday, August 2, 2026: ' . $count_text( $days['2026-08-02'][0] ) === $squares[0][4] && 'Friday, December 18, 2026: ' . $count_text( $days['2026-12-18'][0] ) === $squares[138][4], 'The first square is Sunday, August 2, 2026, and the last Friday, December 18, 2026' );
check( 1 === preg_match( '#<ol class="proof-build-activity-days" data-offset="0">#', $html ), 'August 2, 2026 is a Sunday: no offset' );
check( 1 === preg_match( '#<div class="proof-build-activity-weekdays" aria-hidden="true">\s*<span></span><span>Mon</span><span></span><span>Wed</span><span></span><span>Fri</span><span></span>\s*</div>#', $html ), 'Mon, Wed and Fri label rows two, four and six' );
check( 1 === preg_match( '#<div class="proof-build-activity-months" aria-hidden="true">(.*?)</div>#s', $html, $months_html ) && preg_match_all( '#<span>([^<]*)</span>#', $months_html[1], $months ) && 20 === count( $months[1] ), 'One month cell for each of the 20 weeks' );
check( array( 0 => 'Aug', 4 => 'Sep', 8 => 'Oct', 13 => 'Nov', 17 => 'Dec' ) === array_filter( $months[1] ), 'Aug, Sep, Oct, Nov and Dec, each over the week its first day is in' );
$total   = array_sum( array_column( $days, 0 ) );
$active  = count( array_filter( array_column( $days, 0 ) ) );
$by_day  = array_combine( array_keys( $days ), array_column( $days, 0 ) );
$busiest_date = array_search( max( $by_day ), $by_day, true );
$summary = number_format( $total ) . ' contributions from August 2, 2026 to December 18, 2026. ' . $active . ' of 139 days had at least one. The busiest day was ' . ( new DateTimeImmutable( $busiest_date, $zone ) )->format( 'F j, Y' ) . ', with ' . $count_text( $days[ $busiest_date ][0] ) . '.';
check( false !== strpos( $html, '<div class="proof-build-activity-graph" role="region" aria-label="Contribution Graph" tabindex="0">' ) && false !== strpos( $html, '<p class="screen-reader-text">' . $summary . '</p>' ), 'The graph is a region named Contribution Graph that the keyboard can scroll, with its summary as text: ' . $summary );
check( 1 === preg_match( '#<p class="proof-build-activity-readout" aria-hidden="true" hidden>Point at a day to see its date and count\.</p>#', $html ), 'The readout under the graph is hidden until the script shows it' );
check( 1 === preg_match( '#<p class="proof-build-activity-legend" aria-hidden="true">\s*<span>Less</span>\s*<span class="proof-build-activity-swatch" data-level="0"></span>\s*<span class="proof-build-activity-swatch" data-level="1"></span>\s*<span class="proof-build-activity-swatch" data-level="2"></span>\s*<span class="proof-build-activity-swatch" data-level="3"></span>\s*<span class="proof-build-activity-swatch" data-level="4"></span>\s*<span>More</span>\s*</p>#', $html ), 'Less, the five levels, More' );
// The counts: the number, then its label, each exactly true. Active Days
// counts the days of December the graph shows with at least one
// contribution: not December's days without one, and no day of November.
preg_match_all( '#<li><span class="proof-build-activity-number">([^<]*)</span> <span class="proof-build-activity-label">([^<]*)</span></li>#', $html, $counts, PREG_SET_ORDER );
$december = array_filter( $by_day, function( $date ) { return 0 === strpos( $date, '2026-12-' ); }, ARRAY_FILTER_USE_KEY );
$november = array_filter( $by_day, function( $date ) { return 0 === strpos( $date, '2026-11-' ); }, ARRAY_FILTER_USE_KEY );
check( 18 === count( $december ) && 15 === count( array_filter( $december ) ) && 3 === count( $december ) - count( array_filter( $december ) ) && count( array_filter( $november ) ) > 0, 'The fixture: December 1 to 18, 15 days with a contribution and 3 without; November has days with one too' );
check( array( array( '34', 'Project Commits in December' ), array( '7', 'Project Pull Requests Merged in December' ), array( '15', 'Active Days in December' ) ) === array_map( function( $count ) { return array( $count[1], $count[2] ); }, $counts ), 'Counts: 34 Project Commits in December, 7 Project Pull Requests Merged in December, 15 Active Days in December, only December\'s days with a contribution' );
check( false === stripos( $html, 'Projects With Commits' ), 'No Projects With Commits count' );
// Recently Shipped: a real table, one row for each shown card with a public
// GitHub Source, in the cards' order.
$rows = function( $html ) {
	preg_match( '#<tbody role="rowgroup">(.*?)</tbody>#s', $html, $body );
	preg_match_all( '#<tr role="row">\s*<th role="rowheader" scope="row">([^<]*)</th>\s*<td role="cell">([^<]*)</td>\s*<td role="cell">(?:<time datetime="([\d-]+)">([^<]*)</time>)?</td>\s*<td role="cell">(?:<a href="([^"]*)" aria-label="([^"]*)">Build Notes</a>)?</td>\s*</tr>#', isset( $body[1] ) ? $body[1] : '', $matches, PREG_SET_ORDER );
	return array_map( function( $row ) { return array_slice( array_pad( $row, 7, '' ), 1 ); }, $matches );
};
check( 1 === preg_match( '#<h3 id="proof-build-activity-shipped-heading" class="proof-build-activity-subheading">Recently Shipped</h3>\s*<div class="proof-build-activity-table">\s*<table role="table" aria-labelledby="proof-build-activity-shipped-heading">\s*<thead role="rowgroup">\s*<tr role="row">\s*<th role="columnheader" scope="col">Project</th>\s*<th role="columnheader" scope="col">Latest Shipped</th>\s*<th role="columnheader" scope="col">Date</th>\s*<th role="columnheader" scope="col">Notes</th>\s*</tr>\s*</thead>\s*<tbody role="rowgroup">#', $html ), 'Recently Shipped: a table named by its heading, with Project, Latest Shipped, Date and Notes column headers, each part with its role, so it stays a table for screen readers when its rows stack' );
check( 1 === substr_count( $html, 'tabindex=' ) && 1 === substr_count( $html, 'role="region"' ), 'The table\'s box is not a region or a tab stop, since nothing in it scrolls: the graph is the block\'s one' );
$web  = array( 'Fixture Web Application', 'Fixture Work 69: The Backlog &amp; &lt;Cleanup&gt;', '2026-12-17', 'Dec 17', 'https://jimlunsford.com/tag/fixture-notes/', 'Build Notes: Fixture Web Application' );
$game = array( 'Fixture Browser Game', 'Fixture phase 5, prompt 1: the radio net', '2026-12-07', 'Dec 7', '', '' );
$wp   = array( 'Fixture WordPress Plugin', 'v1.2.0', '2026-12-05', 'Dec 5', '', '' );
check( array( $web, $game, $wp ) === $rows( $html ), 'Rows: each card with a public GitHub Source, in the cards\' order, its title as GitHub has it, escaped, its day, and its Build Notes link where it has one' );
// Titles keep GitHub's own case: the game's is in sentence case, as many are.
check( false !== strpos( $html, '<td role="cell">Fixture phase 5, prompt 1: the radio net</td>' ) && false === stripos( str_replace( 'Fixture phase 5, prompt 1: the radio net', '', $html ), 'radio net' ), 'A title in sentence case shows as GitHub has it, not in title case' );
check( false === strpos( $html, 'Fixture Private Project' ) && false === strpos( $html, 'Fixture Recovery Notes' ), 'No row for the private repository\'s card or the card without a Source' );
check( 1 === preg_match( '#<p class="proof-build-activity-updated">Updated December 18, 2026\. <a href="https://github\.com/proof-fixture">Full History on GitHub</a></p>\s*</section>#', $html ), 'Updated December 18, 2026, then Full History on GitHub, linked to the profile' );
foreach ( array_merge( $private, array( PROOF_TEST_TOKEN ) ) as $secret ) {
	check( false === strpos( $html, $secret ), 'The page doesn\'t hold "' . $secret . '"' );
}
// Every heading and label is title case.
preg_match_all( '#<h[23][^>]*>([^<]*)</h[23]>|<th role="columnheader" scope="col">([^<]*)</th>|aria-label="([^"]*)"|<span>(Less|More|Mon|Wed|Fri)</span>|<span class="proof-build-activity-label">([^<]*)</span>|>(Full History on GitHub)<#', $html, $label_matches, PREG_SET_ORDER );
$labels = array_unique( array_map( function( $match ) { return implode( '', array_slice( $match, 1 ) ); }, $label_matches ) );
$small  = array( 'a', 'an', 'the', 'and', 'but', 'or', 'nor', 'at', 'by', 'for', 'in', 'of', 'on', 'to', 'as' );
foreach ( $labels as $label ) {
	$words = preg_split( '/\s+/', trim( preg_replace( '/[^\p{L}\p{N}\s-]/u', ' ', $label ) ) );
	$ok    = true;
	foreach ( $words as $index => $word ) {
		if ( ( 0 === $index || count( $words ) - 1 === $index || ! in_array( $word, $small, true ) ) && ! preg_match( '/^[\p{Lu}\p{N}]/u', $word ) ) { $ok = false; }
	}
	check( $ok, 'Title case: "' . $label . '"' );
}
check( 17 === count( $labels ), 'Every heading, column header, accessible name and label checked: ' . count( $labels ) );
// A shipped date from another year carries its year, and a repository with
// nothing shipped says so in plain words.
$GLOBALS['proof_test_options']['proof_build_activity']['repos']['proof-fixture/browser-game']['shipped'] = array( 'title' => 'Fixture Old Release', 'date' => '2025-11-30', 'type' => 'release' );
$GLOBALS['proof_test_options']['proof_build_activity']['repos']['proof-fixture/wordpress-plugin']['shipped'] = null;
check( array( $web, array( 'Fixture Browser Game', 'Fixture Old Release', '2025-11-30', 'Nov 30, 2025', '', '' ), array( 'Fixture WordPress Plugin', 'No merged pull request or release yet.', '', '', '', '' ) ) === $rows( render_block() ), 'Another year\'s date carries its year; nothing shipped reads "No merged pull request or release yet." with no date' );
$GLOBALS['proof_test_options']['proof_build_activity'] = $saved_data;

// 6. The cards' order. Rows follow the cards as Projects shows them, without
// a new fetch: moved, hidden or relinked. The request follows the same order,
// asks for a repository two cards share once, and a card without a public
// GitHub Source has no row.
save_state( $cards, $on + array( 'proof_project_capsarium_position' => 1, 'proof_project_fifth_position' => 2 ) );
check( array( 'Fixture WordPress Plugin', 'Fixture Web Application', 'Fixture Browser Game' ) === array_column( $rows( render_block() ), 0 ), 'Card four moved first: its row is first' );
save_state( array( 'carceris' => array( 'enabled' => false ) + $cards['carceris'] ) + $cards, $on );
check( array( 'Fixture Web Application', 'Fixture WordPress Plugin' ) === array_column( $rows( render_block() ), 0 ), 'A hidden card has no row, though its data is saved' );
save_state( array( 'capsarium' => array( 'source_url' => 'https://github.com/proof-fixture/other' ) + $cards['capsarium'] ) + $cards, $on );
check( array( 'Fixture Web Application', 'Fixture Browser Game' ) === array_column( $rows( render_block() ), 0 ), 'A card linked to a repository with no saved data has no row until the next fetch' );
save_state( array( 'carceris' => array( 'title' => '' ) + $cards['carceris'] ) + $cards, $on );
check( array( 'Fixture Web Application', 'proof-fixture/browser-game', 'Fixture WordPress Plugin' ) === array_column( $rows( render_block() ), 0 ), 'A card without a title is named by its repository' );
$GLOBALS['proof_test_answer'] = new WP_Error( 'http_request_failed', 'Fixture failure.' );
$GLOBALS['proof_test_requests'] = array();
save_state( array( 'fifth' => array( 'source_url' => 'https://github.com/Proof-Fixture/Web-Application.git' ) + $cards['fifth'] ) + $cards, $on + array( 'proof_project_capsarium_position' => 1 ) );
proof_build_activity_fetch( $now );
$variables = json_decode( $GLOBALS['proof_test_requests'][0][1]['body'], true )['variables'];
check( array( 'proof-fixture/wordpress-plugin', 'proof-fixture/web-application', 'proof-fixture/browser-game' ) === array( $variables['owner0'] . '/' . $variables['name0'], $variables['owner1'] . '/' . $variables['name1'], $variables['owner2'] . '/' . $variables['name2'] ) && ! isset( $variables['owner3'] ), 'The request follows the cards\' order and asks for a repository two cards link once, whatever its case' );
check( $saved_data === $GLOBALS['proof_test_options']['proof_build_activity'], 'That failed fetch saved nothing new' );
// Which link is a card's GitHub Source: its source URL, or its URL when it
// has no source URL and no saved label, on github.com, naming a repository.
foreach ( array(
	array( array( 'source_url' => 'https://github.com/proof-fixture/repo' ), 'proof-fixture/repo' ),
	array( array( 'url' => 'https://github.com/proof-fixture/repo' ), 'proof-fixture/repo' ),
	array( array( 'url' => 'https://github.com/proof-fixture/repo', 'link_label' => 'Repository' ), '' ),
	array( array( 'url' => 'https://github.com/proof-fixture/repo', 'source_url' => 'https://github.com/proof-fixture/source' ), 'proof-fixture/source' ),
	array( array( 'url' => 'https://webapp.example/', 'source_url' => 'https://github.com/Proof-Fixture/Repo.git' ), 'Proof-Fixture/Repo' ),
	array( array( 'source_url' => 'https://www.github.com/proof-fixture/repo/tree/main/src' ), 'proof-fixture/repo' ),
	array( array( 'source_url' => 'https://github.com/proof-fixture' ), '' ),
	array( array( 'source_url' => 'https://github.com/-bad/repo' ), '' ),
	array( array( 'source_url' => 'https://github.com/proof-fixture/..' ), '' ),
	array( array( 'source_url' => 'https://gist.github.com/proof-fixture/repo' ), '' ),
	array( array( 'source_url' => 'https://github.com.example/proof-fixture/repo' ), '' ),
	array( array( 'url' => 'https://webapp.example/' ), '' ),
	array( array(), '' ),
) as list( $card, $repo ) ) {
	check( $repo === proof_get_project_card_github_repo( $card ), 'GitHub Source of ' . json_encode( $card ) . ': "' . $repo . '"' );
}

// 7. A failed fetch keeps the last good data and its real date, and logs why
// without the token, the private repository or GitHub's error messages. The
// block still shows the old data, Updated December 18.
save_state( $cards, $on );
$later = new DateTimeImmutable( '2026-12-18 21:00:00', $zone );
$calendar_with = function( $change ) use ( $fixture ) { $answer = $fixture; $change( $answer ); return answer_with( $answer ); };
$failures = array(
	'the request fails, quoting the token' => array( new WP_Error( 'http_request_failed', 'cURL error 28: timed out sending ' . PROOF_TEST_TOKEN ), 'proof_build_activity_request', 'The request failed: http_request_failed, cURL error 28: timed out sending [token]' ),
	'bad credentials, HTTP 401' => array( answer_with( '{"message":"Bad credentials","documentation_url":"https://docs.github.com/graphql"}', 401 ), 'proof_build_activity_http', 'GitHub answered HTTP 401.' ),
	'GitHub is down, HTTP 502' => array( answer_with( '<html>Bad Gateway</html>', 502 ), 'proof_build_activity_http', 'GitHub answered HTTP 502.' ),
	'only GraphQL errors' => array( fixture_answer( 'answer-errors.json' ), 'proof_build_activity_user', 'GitHub sent no contribution calendar for the user. GraphQL errors: RATE_LIMITED.' ),
	'not JSON' => array( answer_with( 'not json' ), 'proof_build_activity_user', 'GitHub sent no contribution calendar for the user.' ),
	'another user' => array( $calendar_with( function( &$answer ) { $answer['data']['user']['login'] = 'someone-else'; } ), 'proof_build_activity_user', 'GitHub sent no contribution calendar for the user.' ),
	'no calendar' => array( $calendar_with( function( &$answer ) { unset( $answer['data']['user']['c0'] ); } ), 'proof_build_activity_calendar', 'GitHub sent an incomplete contribution calendar.' ),
	'a day missing' => array( $calendar_with( function( &$answer ) { array_splice( $answer['data']['user']['c0']['contributionCalendar']['weeks'][10]['contributionDays'], 3, 1 ); } ), 'proof_build_activity_calendar', 'GitHub\'s contribution calendar is missing days.' ),
	'an unknown level' => array( $calendar_with( function( &$answer ) { $answer['data']['user']['c0']['contributionCalendar']['weeks'][2]['contributionDays'][0]['contributionLevel'] = 'FIFTH_QUARTILE'; } ), 'proof_build_activity_calendar', 'GitHub sent a day the block cannot read.' ),
	'a negative count' => array( $calendar_with( function( &$answer ) { $answer['data']['user']['c0']['contributionCalendar']['weeks'][2]['contributionDays'][0]['contributionCount'] = -1; } ), 'proof_build_activity_calendar', 'GitHub sent a day the block cannot read.' ),
	'no search count' => array( $calendar_with( function( &$answer ) { $answer['data']['m0'] = null; } ), 'proof_build_activity_counts', 'GitHub sent no count for a project.' ),
	'no commit count' => array( $calendar_with( function( &$answer ) { unset( $answer['data']['r1']['defaultBranchRef']['target']['history'] ); } ), 'proof_build_activity_counts', 'GitHub sent no count for a project.' ),
);
foreach ( $failures as $name => list( $answer, $code, $reason ) ) {
	$GLOBALS['proof_test_options']['proof_build_activity'] = $saved_data;
	$GLOBALS['proof_test_answer'] = $answer;
	file_put_contents( $log, '' );
	check( false === proof_build_activity_fetch( $later ), 'Failed, ' . $name . ': the fetch reports it' );
	check( $saved_data === $GLOBALS['proof_test_options']['proof_build_activity'], 'Failed, ' . $name . ': the last good data stays, with its date' );
	check( array( 'checked' => '2026-12-18', 'result' => $code ) === $GLOBALS['proof_test_options']['proof_build_activity_status'] && false === $GLOBALS['proof_test_autoload']['proof_build_activity_status'], 'Failed, ' . $name . ': the status records ' . $code );
	$logged = file_get_contents( $log );
	check( 1 === substr_count( $logged, 'Proof Build Activity: the GitHub fetch failed, so the last good data stays. ' . $reason ), 'Failed, ' . $name . ': logged once, "' . $reason . '"' );
	foreach ( array_merge( $private, array( PROOF_TEST_TOKEN, 'rate limit', 'Bad credentials', 'Bad Gateway' ) ) as $secret ) {
		check( false === strpos( $left(), $secret ), 'Failed, ' . $name . ': nothing saved or logged holds "' . $secret . '"' );
	}
	check( 1 === preg_match( '#<p class="proof-build-activity-updated">Updated December 18, 2026\. #', render_block() ), 'Failed, ' . $name . ': the block shows the old data, Updated December 18, 2026' );
}
// Just after midnight GitHub may not have started the new day: the graph
// then ends the day before. Two days missing at the end is a failure.
$GLOBALS['proof_test_answer'] = fixture_answer( 'answer.json' );
check( true === proof_build_activity_fetch( new DateTimeImmutable( '2026-12-19 00:30:00', $zone ) ) && 139 === count( $GLOBALS['proof_test_options']['proof_build_activity']['days'] ) && '2026-12-19' === $GLOBALS['proof_test_options']['proof_build_activity']['fetched'], 'Fetched at 00:30 on December 19 without that day: the graph ends December 18, Updated December 19' );
check( 1 === preg_match( '#Updated December 19, 2026\.#', render_block() ) && 1 === preg_match( '#Friday, December 18, 2026: [^<]*</span></li>\s*</ol>#', render_block() ), 'The block then reads Updated December 19, 2026, and its last square is December 18' );
$GLOBALS['proof_test_options']['proof_build_activity'] = $saved_data;
check( false === proof_build_activity_fetch( new DateTimeImmutable( '2026-12-20 08:00:00', $zone ) ) && $saved_data === $GLOBALS['proof_test_options']['proof_build_activity'], 'Fetched on December 20 with the calendar ending December 18: a failure, and the old data stays' );
// Days GitHub sends before the first day are not shown.
$GLOBALS['proof_test_answer'] = $calendar_with( function( &$answer ) { array_unshift( $answer['data']['user']['c0']['contributionCalendar']['weeks'], array( 'contributionDays' => array( array( 'date' => '2026-08-01', 'contributionCount' => 9, 'contributionLevel' => 'FOURTH_QUARTILE' ) ) ) ); } );
check( true === proof_build_activity_fetch( $now ) && $saved_data === $GLOBALS['proof_test_options']['proof_build_activity'], 'A day before the start date is left out' );

// 8. Saved data the block can't read, or saved for another username, is no
// data: the block prints nothing, and nothing errors.
$broken = array(
	'no data'                  => null,
	'text'                     => 'not data',
	'another version'          => array( 'version' => 2 ) + $saved_data,
	'no days'                  => array( 'days' => array() ) + $saved_data,
	'a day with level 5'       => array( 'days' => array( array( 1, 5 ) ) ) + $saved_data,
	'a day with a text count'  => array( 'days' => array( array( '1', 1 ) ) ) + $saved_data,
	'a day with three values'  => array( 'days' => array( array( 1, 1, 1 ) ) ) + $saved_data,
	'a month 13'               => array( 'month' => array( 'key' => '2026-13' ) + $saved_data['month'] ) + $saved_data,
	'a negative count'         => array( 'month' => array( 'merged' => -1 ) + $saved_data['month'] ) + $saved_data,
	'a bad start date'         => array( 'start' => '2026-02-30' ) + $saved_data,
	'no range'                 => array_diff_key( $saved_data, array( 'range' => true ) ),
	'an unknown range'         => array( 'range' => 'month' ) + $saved_data,
	'a bad login'              => array( 'login' => '<b>x</b>' ) + $saved_data,
	'shipped without a date'   => array( 'repos' => array( 'proof-fixture/web-application' => array( 'shipped' => array( 'title' => 'x' ) ) ) ) + $saved_data,
	'a repository without its shipped work' => array( 'repos' => array( 'proof-fixture/web-application' => array() ) ) + $saved_data,
);
foreach ( $broken as $name => $data ) {
	$GLOBALS['proof_test_options'] = null === $data ? array() : array( 'proof_build_activity' => $data );
	check( null === proof_get_build_activity() && '' === render_block(), 'Saved data with ' . $name . ': the block prints nothing' );
}
$GLOBALS['proof_test_options'] = array( 'proof_build_activity' => $saved_data );
save_state( $cards, array( 'proof_build_activity_username' => 'someone-else' ) + $on );
check( null === proof_get_build_activity() && '' === render_block(), 'Data saved for another username: the block prints nothing' );
save_state( $cards, array( 'proof_build_activity_username' => 'Proof-Fixture' ) + $on );
check( $saved_data === proof_get_build_activity() && '' !== render_block(), 'The same username in other capitals: the block shows' );
save_state( $cards, array( 'proof_build_activity_username' => '' ) + $on );
check( null === proof_get_build_activity() && '' === render_block(), 'The username cleared: the block prints nothing, though data is saved' );
save_state( $cards, $on );
$data = array( 'repos' => array() ) + $saved_data;
$GLOBALS['proof_test_options']['proof_build_activity'] = $data;
check( false === strpos( render_block(), 'Recently Shipped' ) && false !== strpos( render_block(), 'Full History on GitHub' ), 'No repository saved: no Recently Shipped table, and the rest of the block shows' );
$GLOBALS['proof_test_options']['proof_build_activity'] = $saved_data;

// 9. The days. Empty, the start date means the last 12 months, through
// today. More than five years back starts five years back; after today,
// today. GitHub answers for at most a year at a time, so longer spans are
// asked for in parts of 365 days.
save_state( $cards, array( 'proof_build_activity_username' => 'proof-fixture' ) );
list( $first, $today ) = proof_get_build_activity_range( $now );
check( '2025-12-19' === $first->format( 'Y-m-d' ) && '2026-12-18' === $today->format( 'Y-m-d' ) && '00:00:00' === $first->format( 'H:i:s' ), 'No start date: December 19, 2025 to December 18, 2026, 365 days' );
check( array( array( '2025-12-19T00:00:00-05:00', '2026-12-18T09:30:00-05:00' ) ) === array_map( function( $window ) { return array( $window[0]->format( 'c' ), $window[1]->format( 'c' ) ); }, proof_get_build_activity_windows( $first, $now ) ), 'One span, from that day to now' );
save_state( $cards, array( 'proof_build_activity_username' => 'proof-fixture', 'proof_build_activity_start_date' => '2019-03-04' ) );
list( $first ) = proof_get_build_activity_range( $now );
$windows = proof_get_build_activity_windows( $first, $now );
check( '2021-12-19' === $first->format( 'Y-m-d' ) && 6 === count( $windows ), 'A start date more than five years back: five years, 1,826 days with a leap day, in six spans' );
$contiguous = true;
foreach ( $windows as $index => $window ) {
	$days_in = (int) $window[0]->diff( $window[1] )->days + 1;
	if ( $days_in > 365 || '00:00:00' !== $window[0]->format( 'H:i:s' ) || ( $index && $windows[ $index - 1 ][1]->modify( '+1 second' ) != $window[0] ) ) { $contiguous = false; }
}
check( $contiguous && $now == end( $windows )[1] && '2026-12-18' === end( $windows )[0]->format( 'Y-m-d' ), 'The spans are at most 365 days, back to back, the last ending now' );
save_state( $cards, array( 'proof_build_activity_username' => 'proof-fixture', 'proof_build_activity_start_date' => '2027-01-01' ) );
check( '2026-12-18' === proof_get_build_activity_range( $now )[0]->format( 'Y-m-d' ), 'A start date after today starts today' );
// Two spans, read as one calendar, from GitHub's answer for each.
save_state( array(), array( 'proof_build_activity_username' => 'proof-fixture', 'proof_build_activity_start_date' => '2025-06-01' ) );
list( $first ) = proof_get_build_activity_range( $now );
$windows = proof_get_build_activity_windows( $first, $now );
check( 2 === count( $windows ) && '2026-05-31T23:59:59-04:00' === $windows[0][1]->format( 'c' ) && '2026-06-01T00:00:00-04:00' === $windows[1][0]->format( 'c' ), 'June 1, 2025 to now: two spans, split at June 1, 2026' );
$long = array( 'data' => array( 'user' => array( 'login' => 'proof-fixture' ) ) );
foreach ( $windows as $index => $window ) {
	$weeks = array();
	for ( $day = $window[0]; $day <= $window[1]; $day = $day->modify( '+1 day' ) ) { $weeks[] = array( 'contributionDays' => array( array( 'date' => $day->format( 'Y-m-d' ), 'contributionCount' => (int) $day->format( 'j' ) % 3, 'contributionLevel' => array( 'NONE', 'FIRST_QUARTILE', 'SECOND_QUARTILE' )[ (int) $day->format( 'j' ) % 3 ] ) ) ); }
	$long['data']['user'][ 'c' . $index ] = array( 'contributionCalendar' => array( 'weeks' => $weeks ) );
}
$GLOBALS['proof_test_answer'] = answer_with( $long );
$GLOBALS['proof_test_requests'] = array();
check( true === proof_build_activity_fetch( $now ), 'Two spans: fetched' );
$variables = json_decode( $GLOBALS['proof_test_requests'][0][1]['body'], true )['variables'];
check( array( 'login', 'from0', 'to0', 'from1', 'to1' ) === array_keys( $variables ) && 2 === substr_count( json_decode( $GLOBALS['proof_test_requests'][0][1]['body'], true )['query'], 'contributionsCollection(' ), 'Two spans: two calendars asked for, and with no card linking GitHub, no repository' );
$long_data = $GLOBALS['proof_test_options']['proof_build_activity'];
check( 566 === count( $long_data['days'] ) && '2025-06-01' === $long_data['start'] && 'start' === $long_data['range'] && array() === $long_data['repos'] && array( 'key' => '2026-12', 'commits' => 0, 'merged' => 0 ) === $long_data['month'], 'Two spans: 566 days from June 1, 2025, the saved start date, and no repository' );
$view = proof_get_build_activity_view();
check( 0 === $view['offset'] && 81 === $view['weeks'] && 'Jun' === $view['months'][0] && 'Jul' === $view['months'][4] && 'Jan' === $view['months'][30], 'Two spans: 81 weeks, June 1, 2025 a Sunday, Jun over the first week, Jul and Jan over theirs' );
check( 'Each square is one day since June 1, 2025. Darker means more GitHub contributions that day.' === $view['description'] && array() === $view['rows'], 'Two spans: the sentence names the start date, and there is no table' );
// A start in the middle of the week moves the first square down, and a
// month starting a week after another is still named.
$GLOBALS['proof_test_options']['proof_build_activity'] = array( 'start' => '2026-08-05', 'days' => array_slice( $saved_data['days'], 3 ) ) + $saved_data;
save_state( $cards, $on );
$view = proof_get_build_activity_view();
check( 3 === $view['offset'] && 20 === $view['weeks'] && 'Aug' === $view['months'][0] && 'Sep' === $view['months'][4], 'Starting Wednesday, August 5: offset 3, 20 weeks, Aug and Sep in place' );
check( 1 === preg_match( '#<ol class="proof-build-activity-days" data-offset="3">#', render_block() ), 'The offset is printed for the stylesheet' );
$GLOBALS['proof_test_options']['proof_build_activity'] = array( 'start' => '2026-07-26', 'days' => array_merge( array_fill( 0, 7, array( 0, 0 ) ), $saved_data['days'] ) ) + $saved_data;
$view = proof_get_build_activity_view();
check( array( 0 => 'Jul', 2 => 'Aug', 5 => 'Sep', 9 => 'Oct', 14 => 'Nov', 18 => 'Dec' ) === $view['months'], 'Starting Sunday, July 26: August 1 is in the first week, under Jul, so Aug moves to its next week with room' );
$GLOBALS['proof_test_options']['proof_build_activity'] = array( 'start' => '2026-07-29', 'days' => array_merge( array_fill( 0, 4, array( 0, 0 ) ), $saved_data['days'] ) ) + $saved_data;
check( array( 0 => 'Jul', 2 => 'Aug', 5 => 'Sep', 9 => 'Oct', 14 => 'Nov', 18 => 'Dec' ) === proof_get_build_activity_view()['months'], 'Starting Wednesday, July 29: the same' );
$GLOBALS['proof_test_options']['proof_build_activity'] = array( 'start' => '2026-11-28', 'days' => array_slice( $saved_data['days'], 118 ) ) + $saved_data;
check( array( 0 => 'Nov', 2 => 'Dec' ) === proof_get_build_activity_view()['months'], 'Starting Saturday, November 28: Nov over the first week, Dec two weeks on' );
$GLOBALS['proof_test_options']['proof_build_activity'] = $saved_data;

// 10. The sentence under the heading in its other form, and Active Days at
// a month's boundary. With no start date saved the graph is the last 12
// months, and the sentence says so. Active Days counts the days of the
// month of the fetch, in Indianapolis, that the graph shows with at least
// one contribution.
// GitHub's answer for the spans a fetch at $at asks for, a day at a time,
// each day's count from $count, through $through when GitHub has not
// started the day after it yet.
$calendar_for = function( DateTimeImmutable $at, $count, $through = null ) {
	list( $first ) = proof_get_build_activity_range( $at );
	$answer        = array( 'data' => array( 'user' => array( 'login' => 'proof-fixture' ) ) );
	foreach ( proof_get_build_activity_windows( $first, $at ) as $index => $window ) {
		$weeks = array();
		for ( $day = $window[0]; $day <= $window[1] && ( null === $through || $day->format( 'Y-m-d' ) <= $through ); $day = $day->modify( '+1 day' ) ) {
			$contributions = $count( $day->format( 'Y-m-d' ) );
			$weeks[]       = array( 'contributionDays' => array( array( 'date' => $day->format( 'Y-m-d' ), 'contributionCount' => $contributions, 'contributionLevel' => $contributions ? 'FIRST_QUARTILE' : 'NONE' ) ) );
		}
		$answer['data']['user'][ 'c' . $index ] = array( 'contributionCalendar' => array( 'weeks' => $weeks ) );
	}
	return answer_with( $answer );
};
// The counts the block prints, each as its number and label.
$printed_counts = function() {
	preg_match_all( '#<li><span class="proof-build-activity-number">([^<]*)</span> <span class="proof-build-activity-label">([^<]*)</span></li>#', render_block(), $found, PREG_SET_ORDER );
	return array_map( function( $count ) { return array( $count[1], $count[2] ); }, $found );
};
// In these calendars a day has no contribution when its date is a multiple
// of three. $active_in counts a month's days with one, from the dates alone.
$thirds    = function( $date ) { return (int) substr( $date, 8 ) % 3; };
$active_in = function( $month, $through, $count ) {
	$active = 0;
	for ( $day = new DateTimeImmutable( $month . '-01' ); $day->format( 'Y-m' ) === $month && $day->format( 'Y-m-d' ) <= $through; $day = $day->modify( '+1 day' ) ) {
		$active += $count( $day->format( 'Y-m-d' ) ) > 0 ? 1 : 0;
	}
	return $active;
};
$sentence_year = 'Each square is one day of the last 12 months. Darker means more GitHub contributions that day.';
save_state( array(), array( 'proof_build_activity_username' => 'proof-fixture' ) );
$GLOBALS['proof_test_answer'] = $calendar_for( $now, $thirds );
check( true === proof_build_activity_fetch( $now ), 'No start date saved: fetched' );
$year = $GLOBALS['proof_test_options']['proof_build_activity'];
check( 'year' === $year['range'] && '2025-12-19' === $year['start'] && 365 === count( $year['days'] ), 'No start date saved: the last 12 months, December 19, 2025 to December 18, 2026, saved as the last 12 months' );
check( $sentence_year === proof_get_build_activity_view()['description'] && 1 === preg_match( '#<h2 id="proof-build-activity-heading">Build Activity</h2>\s*<p>Each square is one day of the last 12 months\. Darker means more GitHub contributions that day\.</p>#', render_block() ), 'No start date saved: "' . $sentence_year . '"' );
check( 12 === $active_in( '2026-12', '2026-12-18', $thirds ) && array( array( '0', 'Project Commits in December' ), array( '0', 'Project Pull Requests Merged in December' ), array( '12', 'Active Days in December' ) ) === $printed_counts(), 'No start date saved: 12 Active Days in December, the days from December 1 to 18 with a contribution' );
save_state( array(), $on );
check( $sentence_year === proof_get_build_activity_view()['description'], 'A start date saved since: the sentence still says the last 12 months, like the graph it sits over, until the next fetch' );
// The month is Indianapolis's: at 23:59 on November 30 there, already
// December 1 in UTC, the counts are November's.
$late = new DateTimeImmutable( '2026-11-30 23:59:00', $zone );
$GLOBALS['proof_test_answer'] = $calendar_for( $late, $thirds );
check( '2026-12-01' === $late->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d' ) && true === proof_build_activity_fetch( $late ), 'Fetched at 23:59 on November 30 in Indianapolis, December 1 in UTC' );
$boundary = $GLOBALS['proof_test_options']['proof_build_activity'];
check( '2026-11' === $boundary['month']['key'] && '2026-11-30' === $boundary['fetched'] && 'start' === $boundary['range'], 'Saved as November\'s, fetched November 30, from the saved start date' );
check( 20 === $active_in( '2026-11', '2026-11-30', $thirds ) && array( array( '0', 'Project Commits in November' ), array( '0', 'Project Pull Requests Merged in November' ), array( '20', 'Active Days in November' ) ) === $printed_counts(), '20 Active Days in November: its days with a contribution, and none of October\'s' );
check( 'Each square is one day since August 2, 2026. Darker means more GitHub contributions that day.' === proof_get_build_activity_view()['description'], 'With a start date saved: "Each square is one day since August 2, 2026. Darker means more GitHub contributions that day."' );
// Just after midnight on December 1, GitHub may not have started the day:
// the graph ends November 30, and December has no active day yet.
$early = new DateTimeImmutable( '2026-12-01 00:01:00', $zone );
$GLOBALS['proof_test_answer'] = $calendar_for( $early, $thirds, '2026-11-30' );
check( true === proof_build_activity_fetch( $early ), 'Fetched at 00:01 on December 1 in Indianapolis, before GitHub started that day' );
$after = $GLOBALS['proof_test_options']['proof_build_activity'];
check( '2026-12' === $after['month']['key'] && 121 === count( $after['days'] ) && 1 === preg_match( '#Monday, November 30, 2026: [^<]*</span></li>\s*</ol>#', render_block() ), 'Saved as December\'s, the graph ending November 30' );
check( array( array( '0', 'Project Commits in December' ), array( '0', 'Project Pull Requests Merged in December' ), array( '0', 'Active Days in December' ) ) === $printed_counts(), '0 Active Days in December: November\'s days don\'t count' );
$GLOBALS['proof_test_answer'] = $calendar_for( $early, function( $date ) { return '2026-12-01' === $date ? 2 : 1; } );
check( true === proof_build_activity_fetch( $early ) && array( '1', 'Active Days in December' ) === $printed_counts()[2], 'With December 1 in the graph and a contribution on every day: Active Days in December is 1' );
$GLOBALS['proof_test_options']['proof_build_activity'] = $saved_data;
save_state( $cards, $on );

// 11. The schedule. The fetch runs on WordPress cron twice a day while the
// block is on, and comes off it when the block is off or the site changes
// theme. A Customizer save fetches again a minute later. Cron calls the
// fetch with no arguments.
$hooks = array_map( function( $hook ) { return array( $hook[0], $hook[1], $hook[3] ); }, array_filter( $GLOBALS['proof_test_hooks'], function( $hook ) { return is_string( $hook[1] ) && 0 === strpos( $hook[1], 'proof_build_activity' ); } ) );
check( array( array( 'proof_build_activity_fetch', 'proof_build_activity_fetch', 0 ), array( 'init', 'proof_build_activity_schedule', 1 ), array( 'customize_save_after', 'proof_build_activity_fetch_soon', 1 ), array( 'switch_theme', 'proof_build_activity_unschedule', 1 ) ) === array_values( $hooks ), 'Hooks: the fetch on its cron event with no arguments, the schedule on init, a fetch soon after a Customizer save, and unscheduling on a theme switch' );
$cron = function( $next, $mods, $callback ) {
	$GLOBALS['proof_test_cron'] = array( 'next' => $next, 'calls' => array() );
	$GLOBALS['proof_test_mods'] = $mods;
	call_user_func( $callback );
	return array_map( function( $call ) { if ( is_int( $call[1] ) && $call[1] >= 59 && $call[1] <= 61 ) { $call[1] = 60; } return $call; }, $GLOBALS['proof_test_cron']['calls'] );
};
check( array( array( 'event', 60, 'twicedaily', 'proof_build_activity_fetch' ) ) === $cron( false, $on, 'proof_build_activity_schedule' ), 'On and not scheduled: scheduled twice a day, starting in a minute' );
check( array() === $cron( time() + 3600, $on, 'proof_build_activity_schedule' ), 'On and scheduled: left as it is' );
check( array( array( 'clear', 'proof_build_activity_fetch' ) ) === $cron( time() + 3600, array(), 'proof_build_activity_schedule' ), 'Off and scheduled: taken off the schedule' );
check( array() === $cron( false, array(), 'proof_build_activity_schedule' ), 'Off and not scheduled: nothing to do' );
check( array( array( 'single', 60, 'proof_build_activity_fetch' ) ) === $cron( time() + 3600, $on, 'proof_build_activity_fetch_soon' ), 'A Customizer save with the block on: one more fetch in a minute' );
check( array() === $cron( false, array(), 'proof_build_activity_fetch_soon' ), 'A Customizer save with the block off: no fetch' );
check( array( array( 'clear', 'proof_build_activity_fetch' ) ) === $cron( time() + 3600, $on, 'proof_build_activity_unschedule' ), 'A theme switch: taken off the schedule' );

// 12. Projects page one: Build Activity after What I Am Building and, since
// 2.9.3, right before Project Notes, in the first page's branch only, like the
// cards.
$page = file_get_contents( dirname( __DIR__ ) . '/page-projects.php' );
$part = strpos( $page, "get_template_part( 'template-parts/projects/build-activity' );" );
check( false !== $part && 1 === substr_count( $page, 'template-parts/projects/build-activity' ), 'Projects calls the Build Activity part once' );
$writing = strpos( $page, '<section class="proof-project-writing proof-block"' );
check( strpos( $page, 'proof-project-cards' ) < $part && $part < $writing && strpos( $page, '<?php else : ?>' ) < $part && strrpos( substr( $page, 0, $writing ), '<?php endif; ?>' ) > $part, 'After the cards and before Project Notes, on page one only' );
check( "get_template_part( 'template-parts/projects/build-activity' ); ?> <?php endif; ?>" === trim( preg_replace( '/\s+/', ' ', substr( $page, $part, $writing - $part ) ) ), 'Project Notes follows Build Activity, with nothing between them' );

unlink( $log );
echo 'PASS: ' . $checks . " Build Activity checks.\n";

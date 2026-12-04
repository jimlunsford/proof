<?php
/**
 * Offline 2.2.0 regression tests without loading or writing a WordPress site:
 * project card links and selection, the shared Open to Work part, and the
 * homepage and Projects page section order.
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
require dirname( __DIR__ ) . '/inc/helpers.php';
$checks = 0;
function check( $condition, $message ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $message ); } $checks++; }
function render_part( $path, $args = array() ) { ob_start(); include dirname( __DIR__ ) . '/' . $path; return ob_get_clean(); }
function card_links( $card ) { return array_map( function( $link ) { return array( $link['label'], $link['url'], $link['name'] ); }, proof_get_project_card_links( $card ) ); }
function save_cards( $cards ) {
 $GLOBALS['proof_test_mods'] = array();
 foreach ( $cards as $key => $fields ) { foreach ( $fields as $field => $value ) { $GLOBALS['proof_test_mods'][ 'proof_project_' . $key . '_' . $field ] = $value; } }
}

// Card keys are persistent setting identities; each gains an empty source URL.
$defaults = proof_get_project_card_defaults();
check( array( 'bonumark_stream', 'carceris', 'bonumark', 'capsarium' ) === array_keys( $defaults ), 'Card keys and their order are unchanged' );
foreach ( $defaults as $key => $card ) {
 check( array( 'enabled', 'title', 'description', 'link_label', 'url', 'source_url' ) === array_keys( $card ) && '' === $card['source_url'], $key . ': default source URL is empty' );
}
check( array( 'bonumark_stream', 'carceris' ) === array_keys( proof_get_visible_project_cards() ), 'Unsaved cards: the two shown by default' );
check( array() === proof_get_project_card_links( reset( $defaults ) ), 'Unsaved cards have no links' );
check( 3 === proof_get_identity_build_write_count(), 'The homepage shows three projects and three posts' );

// Link labels. The card URL uses its saved label, or "Visit site", or "Source"
// when it is on github.com and there is no source URL; the source URL reads "Source".
$title = 'Fixture Project';
$site = 'https://webapp.example/';
$repo = 'https://github.com/proof-fixture/web-application';
$cases = array(
 'card URL only' => array( array( 'url' => $site ), array( array( 'Visit site', $site, 'Visit site: Fixture Project' ) ) ),
 'card URL and source URL' => array( array( 'url' => $site, 'source_url' => $repo ), array( array( 'Visit site', $site, 'Visit site: Fixture Project' ), array( 'Source', $repo, 'Source: Fixture Project' ) ) ),
 'GitHub card URL only' => array( array( 'url' => $repo ), array( array( 'Source', $repo, 'Source: Fixture Project' ) ) ),
 'GitHub card URL, www and capitals' => array( array( 'url' => 'https://WWW.GitHub.com/proof-fixture/game' ), array( array( 'Source', 'https://WWW.GitHub.com/proof-fixture/game', 'Source: Fixture Project' ) ) ),
 'GitHub card URL with a source URL' => array( array( 'url' => $repo, 'source_url' => 'https://github.com/proof-fixture/other' ), array( array( 'Visit site', $repo, 'Visit site: Fixture Project' ), array( 'Source', 'https://github.com/proof-fixture/other', 'Source: Fixture Project' ) ) ),
 'GitHub card URL with a saved label' => array( array( 'url' => $repo, 'link_label' => 'Repository' ), array( array( 'Repository', $repo, 'Repository: Fixture Project' ) ) ),
 'saved label and source URL' => array( array( 'url' => $site, 'link_label' => 'Plugin page', 'source_url' => $repo ), array( array( 'Plugin page', $site, 'Plugin page: Fixture Project' ), array( 'Source', $repo, 'Source: Fixture Project' ) ) ),
 'blank saved label' => array( array( 'url' => $site, 'link_label' => '   ' ), array( array( 'Visit site', $site, 'Visit site: Fixture Project' ) ) ),
 'source URL only' => array( array( 'source_url' => $repo ), array( array( 'Source', $repo, 'Source: Fixture Project' ) ) ),
 'no URLs' => array( array( 'link_label' => 'Ignored' ), array() ),
);
foreach ( array( 'https://github.com.example/proof', 'https://notgithub.com/proof', 'https://gist.github.com/proof-fixture/1', 'https://proof-fixture.github.io/' ) as $other ) {
 $cases[ 'not github.com: ' . $other ] = array( array( 'url' => $other ), array( array( 'Visit site', $other, 'Visit site: Fixture Project' ) ) );
}
foreach ( $cases as $name => list( $fields, $expected ) ) {
 check( $expected === card_links( array_merge( array( 'title' => $title ), $fields ) ), 'Links: ' . $name );
}
check( array( array( 'Source', $repo, 'Source' ) ) === card_links( array( 'url' => $repo ) ), 'Without a title the accessible name is the label' );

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
check( array( 'bonumark_stream', 'carceris', 'bonumark', 'capsarium' ) === array_keys( proof_get_visible_project_cards() ), 'Projects page: every shown card, in order' );
check( array( 'bonumark_stream', 'carceris', 'bonumark' ) === array_keys( proof_get_visible_project_cards( 3 ) ), 'Homepage: the first three, in the same order' );
check( array( array( 'Visit site', 'Source' ), array( 'Source' ), array(), array( 'Plugin page', 'Source' ) ) === array_values( array_map( function( $card ) { return array_column( card_links( $card ), 0 ); }, proof_get_visible_project_cards() ) ), 'Fixture cards: link labels' );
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
check( 0 === strpos( $html, '<p class="proof-project-card-links">' ) && '</p>' === trim( substr( $html, -6 ) ) && array( '<a href="https://webapp.example/" aria-label="Visit site: Fixture Web Application">Visit site</a>', '<a href="https://github.com/proof-fixture/web-application" aria-label="Source: Fixture Web Application">Source</a>' ) === $anchors[0], 'Link row markup' );
$html = render_part( 'template-parts/projects/card-links.php', array( 'card' => array( 'url' => $repo ) ) );
check( false !== strpos( $html, '<a href="https://github.com/proof-fixture/web-application">Source</a>' ), 'Without a title, no aria-label repeats the label' );
$html = render_part( 'template-parts/projects/card-links.php', array( 'card' => array( 'title' => '<script>alert(1)</script> "quoted"', 'link_label' => '<b>Site</b> & more', 'url' => 'https://example.com/?a=1&b=" onmouseover="alert(1)' ) ) );
check( false === strpos( $html, '<script>' ) && false === strpos( $html, '<b>' ) && false === strpos( $html, '" onmouseover="' ), 'Hostile card values cannot add markup or attributes' );
check( false !== strpos( $html, '>&lt;b&gt;Site&lt;/b&gt; &amp; more</a>' ) && false !== strpos( $html, 'aria-label="&lt;b&gt;Site&lt;/b&gt; &amp; more: &lt;script&gt;alert(1)&lt;/script&gt; &quot;quoted&quot;"' ), 'Label and accessible name are escaped' );

// Open to Work: one shared part. The homepage output is byte-for-byte the 2.1.0 output.
$homepage_2_1_0 = <<<'HTML'
<section class="proof-identity-section proof-identity-opportunities" aria-labelledby="proof-identity-opportunities-title">
	<div class="proof-identity-section-heading">
		<h2 id="proof-identity-opportunities-title">Open to Work</h2>
		<p>I’m interested in remote employment and the right role in the Columbus, Indiana area, particularly in web applications, WordPress, publishing systems, testing, and technical operations.</p>
		<p>I’m also open to selected project work, speaking, training, and recovery or rebuilding conversations.</p>
	</div>
	<div class="proof-identity-actions">
		<a class="proof-button proof-button-primary" href="https://jimlunsford.com/resume/">View Résumé</a>
		<a href="https://jimlunsford.com/work-with-jim/">Work With Jim</a>
		<a href="https://jimlunsford.com/contact-jim-lunsford/">Contact</a>
	</div>
</section>

HTML;
check( ! file_exists( dirname( __DIR__ ) . '/template-parts/home/opportunities.php' ), 'The homepage-only Open to Work part is gone' );
check( $homepage_2_1_0 === render_part( 'template-parts/site/open-to-work.php' ), 'Homepage Open to Work renders exactly as in 2.1.0' );
$projects = render_part( 'template-parts/site/open-to-work.php', array( 'context' => 'projects' ) );
check( 0 === strpos( $projects, '<section class="proof-project-open-to-work proof-block" aria-labelledby="proof-project-open-to-work-heading">' ) && false !== strpos( $projects, '<div class="proof-section-heading">' ) && false !== strpos( $projects, '<h2 id="proof-project-open-to-work-heading">Open to Work</h2>' ), 'Projects Open to Work has its own section, heading class and ID' );
$inner = function( $html ) { return preg_replace( '#^.*?<h2 id="[^"]+">#s', '', $html ); };
check( $inner( $homepage_2_1_0 ) === $inner( $projects ), 'Projects Open to Work has the same copy and links' );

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
check( strpos( $page, 'proof-project-cards' ) < strpos( $page, "'template-parts/site/open-to-work', null, array( 'context' => 'projects' )" ) && strpos( $page, "'template-parts/site/open-to-work'" ) < strpos( $page, 'proof-project-writing' ), 'Projects: Open to Work after the cards and before Project Notes' );
$writing = strpos( $page, '<section class="proof-project-writing' );
check( strpos( $page, '<?php else : ?>' ) < strpos( $page, "'template-parts/site/open-to-work'" ) && strrpos( substr( $page, 0, $writing ), '<?php endif; ?>' ) > strpos( $page, "'template-parts/site/open-to-work'" ), 'Projects: Open to Work in the page-one branch only' );
check( ! preg_match( '#<h3\b[^>]*>\s*<(a|\?php if)#', $page ) && false !== strpos( $page, '<h3 class="proof-item-title"><?php echo esc_html( $card[\'title\'] ); ?></h3>' ), 'Projects: card titles are plain text' );
check( false !== strpos( $page, '<article class="proof-project-card proof-item proof-item--card proof-item--links">' ) && false !== strpos( $build_write, '<li class="proof-identity-project-item proof-item proof-item--list proof-item--links">' ), 'Project cards on both pages are shared multi-link items' );
echo 'PASS: ' . $checks . " project card, Open to Work and section order checks.\n";

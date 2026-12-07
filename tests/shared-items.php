<?php
/**
 * Offline 2.3.0 regression tests without loading or writing a WordPress site
 * (and, since 2.4.0, the project card status line's styles):
 *
 * - The homepage's critical CSS (proof_get_identity_hub_critical_css() in
 *   functions.php) repeats theme.css's shared item rules exactly, so the
 *   homepage does not change once theme.css loads.
 * - The rules the shared item replaced are gone from both.
 * - Every card and list template uses the shared item. A single-destination
 *   item has one link, its title; a multi-link item has a plain title and its
 *   links in the project card link row. No template prints "Read more".
 * - Every template part a theme file asks for exists, and the pre-2.3.0 names
 *   of the renamed parts are gone.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ . '/' );
$root   = dirname( __DIR__ );
$checks = 0;
function check( $condition, $message ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $message ); } $checks++; }
function source( $path ) { return file_get_contents( dirname( __DIR__ ) . '/' . $path ); }

// A small CSS reader for the theme's own stylesheet: comments dropped, at-rules
// kept as each rule's context, whitespace, combinators, commas and leading
// zeros normalized, so "0.6rem" in theme.css equals ".6rem" in the minified copy.
function css_space( $text ) { return trim( preg_replace( '/\s+/', ' ', $text ) ); }
function css_value( $value ) {
 $value = preg_replace( '/\s*,\s*/', ',', css_space( $value ) );
 return preg_replace( '/(^|[^\d.])0\.(\d)/', '$1.$2', $value );
}
function css_rules( $css ) {
 $css    = preg_replace( '#/\*.*?\*/#s', '', $css );
 $rules  = array();
 $stack  = array();
 $buffer = '';
 for ( $i = 0, $length = strlen( $css ); $i < $length; $i++ ) {
  $char = $css[ $i ];
  if ( '{' === $char ) {
   $prelude = css_space( $buffer );
   $buffer  = '';
   if ( '@' === substr( $prelude, 0, 1 ) ) {
    $stack[] = preg_replace( '/\s*:\s*/', ':', $prelude );
    continue;
   }
   $end          = strpos( $css, '}', $i );
   $declarations = array();
   foreach ( explode( ';', substr( $css, $i + 1, $end - $i - 1 ) ) as $declaration ) {
    if ( '' === trim( $declaration ) ) { continue; }
    list( $property, $value ) = explode( ':', $declaration, 2 );
    $declarations[] = array( strtolower( trim( $property ) ), css_value( $value ) );
   }
   $selectors = array();
   foreach ( explode( ',', $prelude ) as $selector ) { $selectors[] = preg_replace( '/\s*([>+~])\s*/', '$1', css_space( $selector ) ); }
   $rules[] = array( 'context' => implode( ' ', $stack ), 'selector' => implode( ',', $selectors ), 'declarations' => $declarations );
   $i       = $end;
  } elseif ( '}' === $char ) {
   array_pop( $stack );
   $buffer = '';
  } else {
   $buffer .= $char;
  }
 }
 return $rules;
}
function css_find( $rules, $selector, $property ) {
 foreach ( $rules as $rule ) {
  if ( '' === $rule['context'] && $selector === $rule['selector'] ) {
   foreach ( $rule['declarations'] as $declaration ) { if ( $property === $declaration[0] ) { return $declaration[1]; } }
  }
 }
 return null;
}

$theme_css = css_rules( source( 'assets/css/theme.css' ) );
check( count( $theme_css ) > 300, 'theme.css parses into its rules' );
$root_values = array();
foreach ( $theme_css as $rule ) {
 if ( ':root' === $rule['selector'] ) { foreach ( $rule['declarations'] as $declaration ) { $root_values[ $declaration[0] ] = strtolower( $declaration[1] ); } }
}
check( '#d7d7cf' === $root_values['--proof-soft-border'] && '#171717' === $root_values['--proof-text'], 'theme.css custom properties read' );

// The critical CSS is one single-quoted PHP string; only \\ and \' are escapes in it.
check( 1 === preg_match( "#function proof_get_identity_hub_critical_css\(\) \{\s*return '((?:[^'\\\\]|\\\\.)*)';\s*\}#s", source( 'functions.php' ), $match ), 'Critical CSS string found in functions.php' );
$critical_css = css_rules( strtr( $match[1], array( '\\\\' => '\\', "\\'" => "'" ) ) );
check( count( $critical_css ) > 40, 'Critical CSS parses into its rules' );

// Its var() fallbacks keep it readable before theme.css loads; each must match
// the custom property's value in theme.css.
$fallbacks = 0;
foreach ( $critical_css as $index => $rule ) {
 foreach ( $rule['declarations'] as $number => $declaration ) {
  $critical_css[ $index ]['declarations'][ $number ][1] = preg_replace_callback( '/var\((--[\w-]+),([^()]+)\)/', function( $var ) use ( $root_values, &$fallbacks ) {
   $color = function( $value ) { return preg_replace( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', '#$1$1$2$2$3$3', strtolower( trim( $value ) ) ); };
   check( isset( $root_values[ $var[1] ] ) && $color( $root_values[ $var[1] ] ) === $color( $var[2] ), 'Critical CSS fallback for ' . $var[1] . ' matches theme.css' );
   $fallbacks++;
   return 'var(' . $var[1] . ')';
  }, $declaration[1] );
 }
}
check( $fallbacks > 20, 'Critical CSS fallbacks checked' );

// The shared item block, rule for rule, in the same order in both. Since
// 2.4.0 it includes the project card status line.
$shared = function( $rules ) {
 return array_values( array_filter( $rules, function( $rule ) { return 1 === preg_match( '/\.(proof-item|proof-project-card-links|proof-project-card-status|proof-identity-latest-copy)(?![\w])/', $rule['selector'] ); } ) );
};
$theme_shared    = $shared( $theme_css );
$critical_shared = $shared( $critical_css );
check( count( $theme_shared ) >= 20, 'theme.css has the shared item block' );
check( array_column( $theme_shared, 'selector' ) === array_column( $critical_shared, 'selector' ), 'Critical CSS has the same shared item rules as theme.css, in the same order' );
foreach ( $theme_shared as $index => $rule ) {
 check( $rule === $critical_shared[ $index ], 'Critical CSS matches theme.css for ' . $rule['selector'] );
}

// What the shared item looks like: a thin top rule in the soft border color,
// no boxes or shadows, titles in the text color at 700 (never blue), one
// title size per variant, small muted meta, secondary-color descriptions.
$borders = array();
foreach ( $theme_shared as $rule ) {
 foreach ( $rule['declarations'] as $declaration ) {
  if ( preg_match( '/^(border|box-shadow|outline)/', $declaration[0] ) ) { $borders[] = $rule['selector'] . ' ' . $declaration[0] . ':' . $declaration[1]; }
 }
}
check( array( '.proof-item border-top:1px solid var(--proof-soft-border)', '.proof-item-link:focus-visible outline:none', '.proof-item-link:focus-visible::after outline:2px solid var(--proof-link)', '.proof-item-link:focus-visible::after outline-offset:6px' ) === $borders, 'Separation is one thin top rule; the only other line is the focus ring: ' . implode( ' | ', $borders ) );
check( 'transparent' === css_find( $theme_shared, '.proof-item', 'background' ) && 'relative' === css_find( $theme_shared, '.proof-item', 'position' ), 'Items have no background and anchor their stretched link' );
check( 'var(--proof-text)' === css_find( $theme_shared, '.proof-item-title', 'color' ) && '700' === css_find( $theme_shared, '.proof-item-title', 'font-weight' ), 'Titles: text color, weight 700' );
check( 'var(--proof-text)' === css_find( $theme_shared, '.proof-item-link,.proof-item-link:hover,.proof-item-link:focus', 'color' ), 'Title links stay in the text color, never blue' );
check( 'clamp(1.2rem,2vw,1.65rem)' === css_find( $theme_shared, '.proof-item--card .proof-item-title', 'font-size' ) && '1.03rem' === css_find( $theme_shared, '.proof-item--list .proof-item-title', 'font-size' ), 'One title size per variant' );
check( 'absolute' === css_find( $theme_shared, '.proof-item-link::after', 'position' ) && '0' === css_find( $theme_shared, '.proof-item-link::after', 'inset' ), 'The title link stretches over the whole item' );
check( '"\2192"' === css_find( $theme_shared, '.proof-item--destination .proof-item-title::after', 'content' ), 'An arrow marks single-destination items' );
check( 'underline' === css_find( $theme_shared, '.proof-item-link:hover,.proof-item-link:focus-visible', 'text-decoration' ), 'Hover and focus underline the title' );
check( 'var(--proof-muted)' === css_find( $theme_shared, '.proof-item-meta,.proof-item-label', 'color' ) && '.8125rem' === css_find( $theme_shared, '.proof-item-meta,.proof-item-label', 'font-size' ) && 'uppercase' === css_find( $theme_shared, '.proof-item-label', 'text-transform' ), 'Meta: one small muted style; labels uppercase' );
check( 'var(--proof-secondary)' === css_find( $theme_shared, '.proof-item-description', 'color' ) && '1rem' === css_find( $theme_shared, '.proof-item-description', 'font-size' ), 'Descriptions: the secondary color at one size' );
check( 'var(--proof-muted)' === css_find( $theme_shared, '.proof-project-card-status', 'color' ) && '.8125rem' === css_find( $theme_shared, '.proof-project-card-status', 'font-size' ) && '0' === css_find( $theme_shared, '.proof-project-card-status', 'margin' ), 'Status lines (2.4.0): the small muted meta style' );

// The rules the shared item replaced are gone from both stylesheets. The
// classes stay on the elements; nothing styles them any more.
$replaced = array(
 'proof-route-card', 'proof-start-card', 'proof-pillar-card', 'proof-project-card', 'proof-project-card-description', 'proof-work-browse-count',
 'proof-feed-item', 'proof-feed-title', 'proof-feed-meta', 'proof-feed-excerpt', 'proof-read-more', 'proof-kicker-linked',
 'proof-identity-link-list', 'proof-identity-destination-item', 'proof-identity-destination-link', 'proof-identity-destination-title', 'proof-identity-destination-description',
 'proof-identity-latest-list', 'proof-identity-latest-item', 'proof-identity-latest-link', 'proof-identity-latest-label', 'proof-identity-latest-title', 'proof-identity-latest-description',
 'proof-identity-project-list', 'proof-identity-project-item', 'proof-identity-project-title', 'proof-identity-project-description',
 'proof-current-work-card-link', 'proof-follow-along-card-link',
);
foreach ( array( 'theme.css' => $theme_css, 'critical CSS' => $critical_css ) as $name => $rules ) {
 $left = array();
 foreach ( $rules as $rule ) {
  foreach ( $replaced as $class ) { if ( preg_match( '/\.' . $class . '(?![\w-])/', $rule['selector'] ) ) { $left[] = $rule['selector']; } }
 }
 check( array() === $left, $name . ' has no rule for a replaced pattern: ' . implode( ' | ', $left ) );
}

// Templates. Each pattern keeps its own classes and adds the shared ones.
function blocks( $html, $opening, $tag ) {
 $blocks = array();
 $offset = 0;
 while ( false !== ( $start = strpos( $html, $opening, $offset ) ) ) {
  $end      = strpos( $html, '</' . $tag . '>', $start );
  $blocks[] = substr( $html, $start, $end - $start );
  $offset   = $end;
 }
 return $blocks;
}
$single = array(
 array( 'template-parts/work/browse-all.php', '<article class="proof-route-card proof-work-browse-card proof-item proof-item--card proof-item--destination">', 'article', 1 ),
 array( 'template-parts/home/problem-routing.php', '<article class="proof-route-card proof-item proof-item--card proof-item--destination">', 'article', 1 ),
 array( 'template-parts/site/recovery-routes.php', '<article class="proof-route-card proof-item proof-item--card proof-item--destination">', 'article', 6 ),
 array( 'template-parts/work/start-here.php', '<article class="proof-start-card proof-item proof-item--card<?php echo $proof_start_destination ? \' proof-item--destination\' : \'\'; ?>">', 'article', 1 ),
 array( 'template-parts/archive/post-feed.php', '<article id="post-<?php the_ID(); ?>" <?php post_class( \'proof-feed-item proof-item proof-item--card proof-item--destination\' ); ?>>', 'article', 1 ),
 array( 'template-parts/home/identity-hub.php', '<li class="proof-identity-destination-item proof-item proof-item--list proof-item--destination">', 'li', 1 ),
 array( 'template-parts/home/latest-writing.php', '<li class="proof-identity-latest-item proof-item proof-item--list proof-item--destination">', 'li', 1 ),
 array( 'template-parts/post/series-nav.php', '<li class="proof-series-<?php echo esc_attr( $proof_series_row[\'key\'] ); ?> proof-item proof-item--list proof-item--destination">', 'li', 1 ),
 array( 'template-parts/post/series-nav.php', '<li class="proof-series-all proof-item proof-item--list proof-item--destination">', 'li', 1 ),
);
foreach ( $single as list( $path, $opening, $tag, $count ) ) {
 $items = blocks( source( $path ), $opening, $tag );
 check( $count === count( $items ), $path . ': ' . $count . ' single-destination item(s)' );
 foreach ( $items as $item ) {
  check( 1 === preg_match_all( '/<a\b/', $item ), $path . ': one link per single-destination item' );
  check( 1 === preg_match( '#<(h3|p) class="([\w-]+ )?proof-item-title"><a class="([\w-]+ )?proof-item-link" href="[^"]+"[^>]*>#', $item ), $path . ': the link is the item title' );
 }
}
$multi = array(
 array( 'page-projects.php', '<article class="proof-project-card proof-item proof-item--card proof-item--links">', 'article' ),
 array( 'template-parts/home/build-write.php', '<li class="proof-identity-project-item proof-item proof-item--list proof-item--links">', 'li' ),
 array( 'template-parts/work/pillars.php', '<section class="proof-pillar-card proof-item proof-item--card proof-item--links">', 'section' ),
);
foreach ( $multi as list( $path, $opening, $tag ) ) {
 $items = blocks( source( $path ), $opening, $tag );
 check( 1 === count( $items ), $path . ': one multi-link item template' );
 check( 1 === preg_match( '#<h3 class="([\w-]+ )?proof-item-title"><\?php echo esc_html\( \$(card|pillar)\[\'title\'\] \); \?></h3>#', $items[0] ), $path . ': plain-text title' );
 check( false !== strpos( $items[0], "get_template_part( 'template-parts/projects/card-links'" ) || false !== strpos( $items[0], '<p class="proof-project-card-links">' ), $path . ': links in the project card link row' );
 check( false === strpos( $items[0], '<ul' ), $path . ': no bulleted list' );
}
check( false !== strpos( source( 'template-parts/projects/card-links.php' ), '<p class="proof-project-card-links">' ), 'Project card links keep their row' );
foreach ( array(
 'template-parts/home/identity-hub.php' => '<ul class="proof-identity-link-list proof-item-list">',
 'template-parts/home/latest-writing.php' => '<ul class="proof-identity-latest-list proof-item-list">',
 'template-parts/home/build-write.php' => '<ul class="proof-identity-project-list proof-item-list">',
 'template-parts/post/series-nav.php' => '<ul class="proof-series-list proof-item-list">',
) as $path => $list ) {
 check( false !== strpos( source( $path ), $list ), $path . ': list keeps its class and adds the shared list class' );
}
check( false !== strpos( source( 'template-parts/archive/post-feed.php' ), '<p class="proof-kicker proof-kicker-linked proof-item-label"><?php echo esc_html( $category->name ); ?></p>' ), 'Feed items: the category label is plain text with its old classes' );
check( false !== strpos( source( 'template-parts/archive/post-feed.php' ), '<div class="proof-feed-meta proof-item-meta">' ) && false !== strpos( source( 'template-parts/work/browse-all.php' ), '<p class="proof-work-browse-count proof-item-meta">' ), 'Dates, reading times and post counts use the shared meta style' );

// Runtime files: everything the theme ships, outside tests/, docs/ and .github/.
$runtime = array();
$files   = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $files as $file ) {
 $relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
 if ( 'php' === $file->getExtension() && ! preg_match( '#^(tests|docs|\.github|\.git|node_modules)/#', $relative ) ) { $runtime[ $relative ] = file_get_contents( $file->getPathname() ); }
}
ksort( $runtime );
check( count( $runtime ) > 30 && isset( $runtime['functions.php'], $runtime['template-parts/post/series-nav.php'] ), 'Runtime PHP files found' );
$read_more = array();
foreach ( $runtime as $path => $code ) { if ( preg_match( '/read[ -]more/i', $code ) ) { $read_more[] = $path; } }
check( array() === $read_more, 'No template prints Read more: ' . implode( ', ', $read_more ) );

// Every template part a runtime file asks for exists. The pre-2.3.0 names are
// gone, and each renamed part has the one caller it is meant for.
$parts = array();
foreach ( $runtime as $path => $code ) {
 preg_match_all( "#get_template_part\(\s*'([^']+)'#", $code, $calls );
 foreach ( $calls[1] as $slug ) {
  check( isset( $runtime[ $slug . '.php' ] ), $path . ' asks for ' . $slug . ', which exists' );
  $parts[ $slug ][] = $path;
 }
}
check( count( $parts ) >= 20, 'Template part calls found' );
check( array( 'template-parts/home/build-write.php' ) === $parts['template-parts/home/latest-writing'], 'Latest Writing: template-parts/home/latest-writing.php, from Build / Write' );
check( array( 'page-the-work.php' ) === $parts['template-parts/work/recent-published'], 'Recent Published Work: template-parts/work/recent-published.php, from The Work' );
check( array( 'single.php' ) === $parts['template-parts/post/series-nav'], 'Series navigation: template-parts/post/series-nav.php, from single posts' );
check( ! isset( $runtime['template-parts/home/latest-work.php'] ) && ! isset( $parts['template-parts/home/latest-work'] ), 'template-parts/home/latest-work.php is gone' );
$old_names = array();
foreach ( $runtime as $path => $code ) { if ( false !== strpos( $code, 'template-parts/home/latest-work' ) ) { $old_names[] = $path; } }
check( array( 'template-parts/home/latest-writing.php' ) === $old_names, 'Only the renamed file\'s own docblock mentions its old name' );
check( false !== strpos( $runtime['template-parts/home/latest-writing.php'], '<h2 id="proof-identity-latest-work-title"><?php esc_html_e( \'Latest Writing\', \'proof\' ); ?></h2>' ), 'latest-writing.php holds the homepage Latest Writing column, keeping its heading ID' );
check( false !== strpos( $runtime['template-parts/work/recent-published.php'], "'Recent Published Work'" ) && false === strpos( $runtime['template-parts/work/recent-published.php'], 'proof-identity' ), 'recent-published.php holds The Work\'s Recent Published Work' );

// The series block sits after the post content and before About This Writing.
$single_php = $runtime['single.php'];
$content    = strpos( $single_php, '<div class="proof-entry-content">' );
$series     = strpos( $single_php, "get_template_part( 'template-parts/post/series-nav' )" );
$about      = strpos( $single_php, "get_template_part( 'template-parts/post/about-writing' )" );
check( false !== $content && $content < $series && $series < $about && false !== strpos( substr( $single_php, $content, $series - $content ), '</div>' ), 'single.php: series navigation after the content area, before About This Writing' );
check( 1 === preg_match( '#<nav class="proof-series-nav" aria-label="<\?php echo esc_attr\( sprintf\( (/\*[^*]*\*/ )?__\( \'%s Series\', \'proof\' \), \$proof_series_name \) \); \?>">#', $runtime['template-parts/post/series-nav.php'] ), 'Series navigation is a nav element with an accessible name' );

echo 'PASS: ' . $checks . " shared item, critical CSS and template part checks.\n";

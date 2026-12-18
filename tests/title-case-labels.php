<?php
/**
 * Offline 2.5.1 regression tests without loading or writing a WordPress site:
 *
 * - Every label 2.5.1 title-cased reads in title case in the runtime files,
 *   and its earlier sentence-case form is gone from them.
 * - Every label, heading, kicker and navigation name that a template, a
 *   template part or inc/ prints through a translation function, every
 *   visitor-facing string in functions.php (the fallback menu and the menu
 *   button's labels) and every default title, label and heading in
 *   inc/helpers.php follows the title-case rule. Sentences and messages,
 *   descriptions, the search placeholder, alt text and counts are not labels
 *   and are left as written.
 * - Every list paginated by the_posts_pagination() names its navigation
 *   "Posts Pagination", as category archives do, not WordPress's default.
 * - archive.php prints no kicker: like a category archive, its header starts
 *   with the archive title, then the description and, on a Build Notes
 *   archive, All Projects; the post list's screen-reader heading reads
 *   Archived Posts.
 *
 * The rule matches Jim's own headings, such as "What It Had To Be" and "Work
 * With Jim": every word is capitalized, except a, an, the, and, but, or, nor
 * and the short prepositions at, by, for, in, of, on, to and as, which stay
 * lowercase unless they are the first or last word, or "to" comes before a
 * verb. Proper names and product names keep their own casing. A program
 * cannot tell whether "to" comes before a verb, so "To" is accepted anywhere
 * and "to" wherever a small word may be lowercase.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root   = dirname( __DIR__ );
$checks = 0;
function check( $condition, $message ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $message ); } $checks++; }

/**
 * The words of a label that break the rule. A placeholder such as %s or %1$s
 * stands for a name: it is not checked, but it still counts as a word, so in
 * "Previous in %s" the last word is the name, not "in". Each part of a
 * hyphenated word is checked, as in "Self-Trust"; parts that do not start
 * with a letter, such as "&" or "404", are skipped.
 */
function title_case_problems( $label ) {
	$small    = array( 'a', 'an', 'the', 'and', 'but', 'or', 'nor', 'at', 'by', 'for', 'in', 'of', 'on', 'to', 'as' );
	$words    = preg_split( '/\s+/u', trim( $label ) );
	$last     = count( $words ) - 1;
	$problems = array();
	foreach ( $words as $index => $word ) {
		if ( preg_match( '/%(\d+\$)?[sd]/', $word ) ) { continue; }
		foreach ( explode( '-', $word ) as $part ) {
			$part = preg_replace( '/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', $part );
			if ( '' === $part || ! preg_match( '/^\p{L}/u', $part ) ) { continue; }
			$upper = preg_match( '/^\p{Lu}/u', $part );
			if ( 0 === $index || $last === $index || ! in_array( strtolower( $part ), $small, true ) ) {
				if ( ! $upper ) { $problems[] = $part; }
			} elseif ( $upper && 'To' !== $part ) {
				$problems[] = $part;
			}
		}
	}
	return $problems;
}

// The rule itself, on labels whose answer is known.
foreach ( array( 'Build Notes', 'Visit Site', 'All %1$s Posts (%2$s)', 'Previous in %s', 'Skip to Content', 'Search For:', 'Broken Self-Trust', 'What It Had To Be', 'Every Deploy Has To Be Able To Go Back', 'Work With Jim', 'Read What I Write', 'Proof of Work', 'Education & Training', 'What I’m Building', 'Start Here: What Is Recovery Beyond AA?', 'Explore Book: %s', 'New Here? Start Here.' ) as $label ) {
	check( array() === title_case_problems( $label ), 'The rule accepts "' . $label . '"' );
}
foreach ( array( 'Build notes' => array( 'notes' ), 'All %1$s posts (%2$s)' => array( 'posts' ), 'Search for:' => array( 'for' ), 'Broken self-trust' => array( 'self', 'trust' ), 'Start with the Problem' => array( 'with' ), 'Proof Of Work' => array( 'Of' ), 'the Latest Published Work' => array( 'the' ), 'New here? Start here.' => array( 'here', 'here' ) ) as $label => $words ) {
	check( $words === title_case_problems( $label ), 'The rule flags ' . implode( ', ', $words ) . ' in "' . $label . '"' );
}

// Runtime PHP: everything but the tests, the docs and their dependencies.
$runtime = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
	$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
	if ( 'php' === $file->getExtension() && ! preg_match( '#^(tests|docs|\.github|\.git|node_modules)/#', $relative ) ) { $runtime[ $relative ] = file_get_contents( $file->getPathname() ); }
}
ksort( $runtime );
check( count( $runtime ) > 30 && isset( $runtime['archive.php'], $runtime['functions.php'], $runtime['inc/helpers.php'] ), 'Runtime PHP files found' );

// Every label 2.5.1 changed, as it appears in the source: file, before, after.
// The admin text at the end quotes a visitor label; the rest is shown to
// visitors, many of them only to screen readers.
$changes = array(
	array( 'archive.php', "'All projects'", "'All Projects'" ),
	array( 'archive.php', "'Archived posts'", "'Archived Posts'" ),
	array( 'home.php', "'Latest writing'", "'Latest Writing'" ),
	array( 'home.php', "'The latest published work'", "'The Latest Published Work'" ),
	array( 'home.php', "'Published posts'", "'Published Posts'" ),
	array( 'index.php', "'Recent posts'", "'Recent Posts'" ),
	array( 'search.php', "'Search results'", "'Search Results'" ),
	array( 'page.php', "'Page sections'", "'Page Sections'" ),
	array( 'header.php', "'Skip to content'", "'Skip to Content'" ),
	array( 'searchform.php', "'Search for:'", "'Search For:'" ),
	array( 'page-projects.php', "'Start here'", "'Start Here'" ),
	array( 'page-projects.php', "'Project articles pagination'", "'Project Articles Pagination'" ),
	array( 'page-the-work.php', "'Start here'", "'Start Here'" ),
	array( 'page-the-work.php', "'Page sections'", "'Page Sections'" ),
	array( 'templates/template-topic-hub.php', "'Topic hub'", "'Topic Hub'" ),
	array( 'templates/template-topic-hub.php', "'Page sections'", "'Page Sections'" ),
	array( 'templates/template-topic-hub.php', "'Start here path'", "'Start Here Path'" ),
	array( 'templates/template-topic-hub.php', "'Core reading'", "'Core Reading'" ),
	array( 'category.php', "'Posts pagination'", "'Posts Pagination'" ),
	array( 'single.php', "'Post pages'", "'Post Pages'" ),
	array( 'single.php', "'Post context'", "'Post Context'" ),
	array( 'template-parts/archive/archive-intro.php', "'Start here'", "'Start Here'" ),
	array( 'template-parts/home/build-write.php', "'All projects'", "'All Projects'" ),
	array( 'template-parts/home/latest-writing.php', "'All writing'", "'All Writing'" ),
	array( 'template-parts/home/identity-hub.php', "'Primary links'", "'Primary Links'" ),
	array( 'template-parts/home/identity-hub.php', "'Homepage destination links'", "'Homepage Destination Links'" ),
	array( 'template-parts/home/identity-hub.php', "'Life and work images'", "'Life and Work Images'" ),
	array( 'template-parts/home/identity-hub.php', "'Follow links'", "'Follow Links'" ),
	array( 'template-parts/post/meta-rail.php', "'Post metadata'", "'Post Metadata'" ),
	array( 'template-parts/post/meta-rail.php', "'Reading time'", "'Reading Time'" ),
	array( 'template-parts/post/meta-rail.php', "'Reading time:'", "'Reading Time:'" ),
	array( 'template-parts/post/series-nav.php', "'All %1\$s posts (%2\$s)'", "'All %1\$s Posts (%2\$s)'" ),
	array( 'template-parts/post/series-nav.php', "'%s series'", "'%s Series'" ),
	array( 'template-parts/site/footer-meta.php', "'Footer menu'", "'Footer Menu'" ),
	array( 'template-parts/site/nav-primary.php', "'Primary menu'", "'Primary Menu'" ),
	array( 'template-parts/work/browse-all.php', "'Browse all writing'", "'Browse All Writing'" ),
	array( 'inc/helpers.php', "'Visit site'", "'Visit Site'" ),
	array( 'inc/helpers.php', "'Build notes'", "'Build Notes'" ),
	array( 'inc/helpers.php', "'Visit the microblog'", "'Visit the Microblog'" ),
	array( 'inc/helpers.php', "'Start with the Problem You Are Facing'", "'Start With the Problem You Are Facing'" ),
	array( 'inc/helpers.php', "'Relapse and instability'", "'Relapse and Instability'" ),
	array( 'inc/helpers.php', "'Empty early recovery'", "'Empty Early Recovery'" ),
	array( 'inc/helpers.php', "'Broken self-trust'", "'Broken Self-Trust'" ),
	array( 'inc/helpers.php', "'Identity collapse'", "'Identity Collapse'" ),
	array( 'inc/helpers.php', "'Recovery without dependency'", "'Recovery Without Dependency'" ),
	array( 'inc/helpers.php', "'Need more structure and discipline'", "'Need More Structure and Discipline'" ),
	array( 'inc/helpers.php', "'Read the full about page'", "'Read the Full About Page'" ),
	array( 'inc/helpers.php', "'New here? Start here.'", "'New Here? Start Here.'" ),
	array( 'inc/helpers.php', "'Publishing platform'", "'Publishing Platform'" ),
	array( 'inc/helpers.php', "'Web application'", "'Web Application'" ),
	array( 'inc/helpers.php', "'Legacy modernization'", "'Legacy Modernization'" ),
	array( 'inc/helpers.php', "'WordPress theme'", "'WordPress Theme'" ),
	array( 'inc/helpers.php', "'Source code'", "'Source Code'" ),
	array( 'inc/helpers.php', "'Project website'", "'Project Website'" ),
	array( 'inc/helpers.php', "'Live application'", "'Live Application'" ),
	array( 'inc/helpers.php', "'Live website'", "'Live Website'" ),
	array( 'functions.php', "'Visit the microblog'", "'Visit the Microblog'" ),
	array( 'functions.php', "'Start with the Problem You Are Facing'", "'Start With the Problem You Are Facing'" ),
	array( 'functions.php', "'Read the full about page'", "'Read the Full About Page'" ),
	array( 'functions.php', "'New here? Start here.'", "'New Here? Start Here.'" ),
	array( 'functions.php', "'The Work page Start here URL'", "'The Work page Start Here URL'" ),
	array( 'functions.php', "'Projects page Start here URL'", "'Projects page Start Here URL'" ),
	array( 'functions.php', "'Card %d build notes tag'", "'Card %d Build Notes tag'" ),
	array( 'functions.php', '“Visit site”', '“Visit Site”' ),
	array( 'functions.php', '“Build notes”', '“Build Notes”' ),
);
foreach ( $changes as list( $path, $before, $after ) ) {
	check( isset( $runtime[ $path ] ) && false !== strpos( $runtime[ $path ], $after ), $path . ' has ' . $after );
	$left = array();
	foreach ( $runtime as $file => $code ) {
		if ( false !== strpos( $code, $before ) ) { $left[] = $file; }
	}
	check( array() === $left, $before . ' is gone from the runtime files' . ( $left ? ', but is in ' . implode( ', ', $left ) : '' ) );
	if ( 'functions.php' !== $path || 0 === strpos( $after, "'Visit" ) || 0 === strpos( $after, "'Start" ) || 0 === strpos( $after, "'Read" ) || 0 === strpos( $after, "'New" ) ) {
		check( array() === title_case_problems( trim( $after, "'“”" ) ), $after . ' follows the rule' );
	}
}

// Every string a template, template part or inc/ file passes to a translation
// function. Labels follow the rule; sentences and messages (ending in a full
// stop, question mark or exclamation mark), the search placeholder, the book
// cover alt text and the singular forms of the counts are not labels. Since
// 2.8.0 neither is a Build Activity day's count, "No contributions" or "%s
// contribution".
$not_labels = array( 'Search articles, notes, standards, and essays', '%s book cover by Jim Lunsford', '%s minute', '%s post', 'No contributions', '%s contribution' );
$labels     = array();
foreach ( $runtime as $path => $code ) {
	if ( 'functions.php' === $path ) { continue; }
	preg_match_all( "/(?<![A-Za-z0-9_])(?:esc_html_e|esc_attr_e|esc_html__|esc_attr__|esc_html_x|esc_attr_x|__|_e|_x|_n|_nx)\(\s*'((?:[^'\\\\]|\\\\.)*)'/", $code, $matches );
	foreach ( $matches[1] as $string ) {
		$string = stripslashes( $string );
		if ( preg_match( '/[.?!]$/u', $string ) || in_array( $string, $not_labels, true ) ) { continue; }
		$labels[ $path . ': ' . $string ] = $string;
	}
}
// functions.php: the fallback menu's links and the menu button's labels.
check( 1 === preg_match( '/function proof_primary_menu_fallback\(\) \{(.*?)\n\}/s', $runtime['functions.php'], $fallback ) && 1 === preg_match( "/'proofLabels',\s*array\((.*?)\)\s*\);/s", $runtime['functions.php'], $script_labels ), 'functions.php: the fallback menu and the menu button labels are found' );
preg_match_all( "/(?:esc_html__|__)\(\s*'([^']*)'/", $fallback[1] . $script_labels[1], $matches );
check( 10 === count( $matches[1] ), 'functions.php: seven fallback menu links and three menu button labels' );
foreach ( $matches[1] as $string ) { $labels[ 'functions.php: ' . $string ] = $string; }
// inc/helpers.php: the default titles, labels and headings it returns as data,
// and every single-line default that is not a sentence.
preg_match_all( "/'(?:title|label|heading)'\s*=>\s*'((?:[^'\\\\]|\\\\.)+)'/", $runtime['inc/helpers.php'], $matches );
foreach ( $matches[1] as $string ) { $labels[ 'inc/helpers.php: ' . stripslashes( $string ) ] = stripslashes( $string ); }
preg_match_all( "/\\\$default\s*=\s*'((?:[^'\\\\]|\\\\.)+)';/", $runtime['inc/helpers.php'], $matches );
foreach ( $matches[1] as $string ) {
	$string = stripslashes( $string );
	if ( ! preg_match( '/[.?!]$/u', $string ) ) { $labels[ 'inc/helpers.php: ' . $string ] = $string; }
}
// functions.php: the Customizer's defaults for visitor text that is neither a
// sentence nor a slug.
preg_match_all( "/'default'\s*=>\s*'((?:[^'\\\\]|\\\\.)+)'/", $runtime['functions.php'], $matches );
foreach ( $matches[1] as $string ) {
	$string = stripslashes( $string );
	if ( ! preg_match( '/[.?!]$/u', $string ) && ! preg_match( '/^[a-z0-9-]+$/', $string ) ) { $labels[ 'functions.php default: ' . $string ] = $string; }
}
check( count( $labels ) > 150, 'Labels found: ' . count( $labels ) );
foreach ( $labels as $where => $label ) {
	$problems = title_case_problems( $label );
	check( array() === $problems, $where . ' breaks the title-case rule at: ' . implode( ', ', $problems ) );
}

// archive.php: no kicker. The header holds the title, the description and,
// on a Build Notes archive, All Projects, in that order, as before 2.5.1.
$archive = $runtime['archive.php'];
$header  = substr( $archive, strpos( $archive, '<header' ), strpos( $archive, '</header>' ) - strpos( $archive, '<header' ) );
check( false === strpos( $archive, 'proof-kicker' ) && false === strpos( $archive, "'Archive'" ), 'archive.php prints no kicker and no "Archive" label' );
check( 0 === strpos( $header, "<header class=\"proof-section-heading proof-block\">\n\t\t<h1 class=\"proof-page-title\"><?php the_archive_title(); ?></h1>\n" ), 'archive.php: the header starts with the archive title, with its classes unchanged' );
$title       = strpos( $header, 'the_archive_title()' );
$description = strpos( $header, "the_archive_description( '<div class=\"proof-archive-description\">', '</div>' )" );
$all         = strpos( $header, "<p class=\"proof-link-row proof-build-notes-links\"><a href=\"<?php echo esc_url( proof_get_projects_url() ); ?>\"><?php esc_html_e( 'All Projects', 'proof' ); ?></a></p>" );
check( false !== $description && false !== $all && $title < $description && $description < $all && false !== strpos( substr( $header, 0, $all ), '<?php if ( proof_get_build_notes_card() ) : ?>' ), 'archive.php: title, description, then All Projects on a Build Notes archive' );
check( 1 === substr_count( $archive, "<h2 class=\"screen-reader-text\"><?php esc_html_e( 'Archived Posts', 'proof' ); ?></h2>" ) && strpos( $archive, 'Archived Posts' ) > strpos( $archive, '</header>' ), 'archive.php: the post list keeps its screen-reader heading, Archived Posts' );
// Since 2.5.1 every list that WordPress's the_posts_pagination() paginates
// names its navigation "Posts Pagination", as category archives already do,
// instead of WordPress's own sentence-case default, "Posts pagination".
$paginated = array();
foreach ( $runtime as $path => $code ) {
	if ( preg_match_all( '/the_posts_pagination\((.*?)\);/', $code, $matches ) ) {
		foreach ( $matches[1] as $args ) { $paginated[ $path ][] = trim( $args ); }
	}
}
check( array( 'archive.php', 'home.php', 'index.php', 'search.php' ) === array_keys( $paginated ), 'the_posts_pagination() is called by archive.php, home.php, index.php and search.php' );
foreach ( $paginated as $path => $calls ) {
	check( array( "array( 'screen_reader_text' => __( 'Posts Pagination', 'proof' ), 'aria_label' => __( 'Posts Pagination', 'proof' ) )" ) === $calls, $path . ': the_posts_pagination() names its navigation and its screen-reader heading Posts Pagination' );
}
// Category archives have no kicker either.
check( false === strpos( $runtime['category.php'], 'proof-kicker' ) && false === strpos( $runtime['template-parts/archive/archive-intro.php'], 'proof-kicker' ), 'Category archives print no kicker' );
// Kickers that remain are title case, and no template prints a bare "Archive" label.
preg_match_all( "/<p class=\"proof-kicker\"><\?php esc_html_e\( '([^']*)', 'proof' \); \?><\/p>/", implode( "\n", $runtime ), $matches );
check( array( 'Latest Writing', 'Topic Hub', 'Start Here Path' ) === $matches[1], 'The kickers left are Latest Writing, Topic Hub and Start Here Path' );
$archive_labels = array();
foreach ( $runtime as $path => $code ) {
	if ( preg_match( "/(?:esc_html_e|esc_html__|__)\(\s*'Archive'/", $code ) ) { $archive_labels[] = $path; }
}
check( array() === $archive_labels, 'No runtime file prints an "Archive" label' );

// 2.8.0: Build Activity's heading, column headers, labels and accessible
// names are among the labels checked above, from the files that print them.
// Its day counts and messages are counts and sentences. The Customizer's
// section title and control labels for it follow the rule too.
foreach ( array(
	'template-parts/projects/build-activity.php' => array( 'Build Activity', 'Contribution Graph', 'Mon', 'Wed', 'Fri', 'Less', 'More', 'Recently Shipped', 'Project', 'Latest Shipped', 'Date', 'Notes', 'Build Notes', 'Full History on GitHub' ),
	'inc/build-activity.php'                     => array( 'Project Commits in %s', 'Project Pull Requests Merged in %s', 'Projects With Commits in %s', 'Build Notes' ),
) as $path => $expected ) {
	foreach ( $expected as $label ) {
		check( isset( $labels[ $path . ': ' . $label ] ), $path . ': "' . $label . '" is among the labels checked' );
	}
}
foreach ( array( 'Projects Page: Build Activity', 'GitHub Username', 'Start Date' ) as $label ) {
	check( 1 === substr_count( $runtime['functions.php'], "__( '" . $label . "', 'proof' )" ) && array() === title_case_problems( $label ), 'functions.php: the Customizer\'s "' . $label . '" follows the title-case rule' );
}

echo 'PASS: ' . $checks . " title-case label and archive header checks.\n";

<?php
/** Synthetic fixtures, invoked only through the isolated Playground runner. */
if ( ! defined( 'PROOF_SEO_FIXTURE_RUNNER' ) || true !== PROOF_SEO_FIXTURE_RUNNER || ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}
if ( ! defined( 'PROOF_DISPOSABLE_TEST_SITE' ) || true !== PROOF_DISPOSABLE_TEST_SITE || 'local' !== wp_get_environment_type() ) {
	throw new RuntimeException( 'An explicitly disposable local WordPress site is required.' );
}
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	throw new RuntimeException( 'Fixtures refuse non-loopback sites.' );
}

function proof_seo_fixture_post( $title, $slug, $term, $day ) {
	$id = wp_insert_post( array(
		'post_title' => $title, 'post_name' => $slug, 'post_status' => 'publish',
		'post_content' => '<p>Synthetic regression article. No production content.</p>',
		'post_category' => array( $term ),
		'post_date' => gmdate( 'Y-m-d H:i:s', time() - $day * DAY_IN_SECONDS ),
	), true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	return $id;
}

function proof_seo_fixture_seed() {
	if ( get_option( 'proof_seo_fixture' ) || get_posts( array( 'post_type' => 'any', 'post_status' => array_keys( get_post_stati() ), 'numberposts' => 1 ) ) ) {
		throw new RuntimeException( 'Fixture seed requires an empty disposable database.' );
	}
	$stack = defined( 'PROOF_TEST_STACK' ) ? PROOF_TEST_STACK : 'current';
	$expected = array(
		'current' => array( '7.1.4', '5.2.1' ),
		'legacy'  => array( '7.1.3', '5.2.0' ),
	);
	if ( ! isset( $expected[ $stack ] ) || 'proof' !== get_stylesheet()
		|| $expected[ $stack ][0] !== $GLOBALS['wp_version']
		|| $expected[ $stack ][1] !== THE_SEO_FRAMEWORK_VERSION
		|| '5.10.1' !== REDIRECTION_VERSION ) {
		throw new RuntimeException( 'The active theme or pinned WordPress/plugin versions do not match.' );
	}
	update_option( 'blog_public', 1 );
	$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );
	update_option( 'show_on_front', 'posts' );
	update_option( 'posts_per_page', 10 );
	$fixture = array( 'projects' => array(), 'law_recent' => array(), 'notes' => array() );
	foreach ( array( 'projects', 'law-enforcement-corrections', 'notes' ) as $slug ) {
		$term = wp_insert_term( ucwords( str_replace( '-', ' ', $slug ) ), 'category', array( 'slug' => $slug ) );
		if ( is_wp_error( $term ) ) {
			throw new RuntimeException( $term->get_error_message() );
		}
		$fixture['terms'][ $slug ] = $term['term_id'];
	}
	$fixture['page'] = wp_insert_post( array( 'post_title' => 'Projects', 'post_name' => 'projects', 'post_type' => 'page', 'post_status' => 'publish' ), true );
	if ( is_wp_error( $fixture['page'] ) ) {
		throw new RuntimeException( $fixture['page']->get_error_message() );
	}
	update_post_meta( $fixture['page'], '_genesis_title', 'Projects: Tools, Software, and Systems' );
	set_theme_mod( 'proof_project_bonumark_enabled', true );
	set_theme_mod( 'proof_project_capsarium_enabled', true );
	set_theme_mod( 'proof_projects_writing_heading', 'Project Notes' );
	for ( $i = 0; $i < 25; $i++ ) {
		$fixture['projects'][] = proof_seo_fixture_post( 'Project fixture ' . $i, 'project-fixture-' . $i, $fixture['terms']['projects'], $i + 1 );
	}
	$fixture['feature'] = proof_seo_fixture_post( 'Why I Loved the Work', 'why-i-loved-the-work', $fixture['terms']['law-enforcement-corrections'], 40 );
	$fixture['notes'][] = proof_seo_fixture_post( 'Unrelated note', 'unrelated-note', $fixture['terms']['notes'], 1 );
	// This exact page-one alias belongs to Redirection, not to Proof.
	$installed = \Redirection\Database\Database::get_latest_database()->install();
	if ( is_wp_error( $installed ) ) {
		throw new RuntimeException( $installed->get_error_message() );
	}
	$group = Red_Group::create( 'Disposable fixture aliases', 1 );
	if ( is_wp_error( $group ) || ! $group ) {
		throw new RuntimeException( 'Could not create the disposable Redirection group.' );
	}
	$redirect = Red_Item::create( array(
		'url' => '/category/projects/', 'regex' => false, 'group_id' => $group->get_id(),
		'match_type' => 'url', 'action_type' => 'url', 'action_code' => 301,
		'action_data' => array( 'url' => '/projects/' ),
	) );
	if ( is_wp_error( $redirect ) ) {
		throw new RuntimeException( $redirect->get_error_message() );
	}
	flush_rewrite_rules( false );
	if ( $fixture['feature'] !== url_to_postid( get_permalink( $fixture['feature'] ) ) ) {
		throw new RuntimeException( 'Fixture permalink routing is not ready.' );
	}
	update_option( 'proof_seo_fixture', $fixture );
	return $fixture;
}

function proof_seo_fixture_add_law_stories() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || $fixture['law_recent'] ) {
		throw new RuntimeException( 'Expected the sole-feature fixture state.' );
	}
	for ( $i = 0; $i < 14; $i++ ) {
		$fixture['law_recent'][] = proof_seo_fixture_post( 'Law fixture ' . $i, 'law-fixture-' . $i, $fixture['terms']['law-enforcement-corrections'], $i + 1 );
	}
	update_option( 'proof_seo_fixture', $fixture );
	return $fixture;
}

function proof_seo_fixture_unpublish_feature() {
	$fixture = get_option( 'proof_seo_fixture' );
	$result = wp_update_post( array( 'ID' => $fixture['feature'], 'post_status' => 'draft' ), true );
	if ( is_wp_error( $result ) || 'draft' !== get_post_status( $fixture['feature'] ) ) {
		throw new RuntimeException( 'Could not unpublish the disposable feature.' );
	}
	return $fixture;
}

/**
 * The Work and Contact at their public addresses, plus a second page that uses
 * The Work template by assignment rather than by slug.
 */
function proof_seo_fixture_add_pages() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || ! empty( $fixture['pages'] ) ) {
		throw new RuntimeException( 'Expected the seeded fixture without extra pages.' );
	}
	$pages = array(
		'the-work'              => array( 'The Work', '' ),
		'work-template-fixture' => array( 'Work template fixture', 'page-the-work.php' ),
		'contact-jim-lunsford'  => array( 'Contact', '' ),
	);
	foreach ( $pages as $slug => list( $title, $template ) ) {
		$id = wp_insert_post( array(
			'post_title' => $title, 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish',
			'post_content' => '<p>Synthetic regression page. No production content.</p>',
		), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		if ( $template ) {
			update_post_meta( $id, '_wp_page_template', $template );
		}
		$fixture['pages'][ $slug ] = $id;
	}
	update_option( 'proof_seo_fixture', $fixture );
	return $fixture;
}

/**
 * 2.1.0: save proof_identity_hide_front_nav as 'hidden' (true) or 'shown'
 * (false), or remove it ('default'). Returns the registered Customizer default
 * and the saved value so the runner can confirm both.
 */
function proof_seo_fixture_front_header( $state ) {
	if ( ! in_array( $state, array( 'hidden', 'shown', 'default' ), true ) ) {
		throw new RuntimeException( 'Unknown front header state.' );
	}
	if ( 'default' === $state ) {
		remove_theme_mod( 'proof_identity_hide_front_nav' );
	} else {
		set_theme_mod( 'proof_identity_hide_front_nav', 'hidden' === $state );
	}
	require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
	$customizer = new WP_Customize_Manager();
	proof_customize_register( $customizer );
	$setting = $customizer->get_setting( 'proof_identity_hide_front_nav' );
	$mods    = get_theme_mods();
	return array(
		'registered' => (bool) $setting,
		'default'    => $setting ? $setting->default : null,
		'saved'      => array_key_exists( 'proof_identity_hide_front_nav', $mods ) ? $mods['proof_identity_hide_front_nav'] : null,
	);
}

/**
 * 2.1.0: categories for The Work's "Browse all writing" index. The runner adds
 * them after its other checks, so no earlier archive or listing changes. Two
 * categories tie on count; others are empty, draft-only, or beneath Projects.
 */
function proof_seo_fixture_add_writing_categories() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || ! empty( $fixture['writing'] ) ) {
		throw new RuntimeException( 'Expected the fixture without writing categories.' );
	}
	$categories = array(
		'articles'               => array( 'Articles', 'Long-form <em>writing</em> that teaches one idea &amp; its practice.', 3, 'publish', 0 ),
		'discipline-dispatch'    => array( 'Discipline Dispatch', '', 2, 'publish', 0 ),
		'recovery-standards'     => array( 'Recovery Standards', '', 2, 'publish', 0 ),
		'empty-writing-fixture'  => array( 'Empty writing fixture', 'Never listed.', 0, 'publish', 0 ),
		'draft-writing-fixture'  => array( 'Draft writing fixture', 'Never listed.', 1, 'draft', 0 ),
		'future-writing-fixture' => array( 'Future writing fixture', 'Never listed.', 1, 'future', 0 ),
		'project-child-fixture'  => array( 'Project child fixture', 'Never listed.', 2, 'publish', $fixture['terms']['projects'] ),
	);
	$fixture['writing'] = array( 'terms' => array(), 'posts' => array() );
	foreach ( $categories as $slug => list( $name, $description, $posts, $status, $parent ) ) {
		$term = wp_insert_term( $name, 'category', array( 'slug' => $slug, 'description' => $description, 'parent' => $parent ) );
		if ( is_wp_error( $term ) ) {
			throw new RuntimeException( $term->get_error_message() );
		}
		$fixture['writing']['terms'][ $slug ] = $term['term_id'];
		for ( $i = 0; $i < $posts; $i++ ) {
			$id = wp_insert_post( array(
				'post_title' => $name . ' fixture ' . $i, 'post_name' => $slug . '-' . $i, 'post_status' => $status,
				'post_content' => '<p>Synthetic regression article. No production content.</p>',
				'post_category' => array( $term['term_id'] ),
				'post_date' => gmdate( 'Y-m-d H:i:s', time() + ( 'future' === $status ? DAY_IN_SECONDS : - ( 60 + $i ) * DAY_IN_SECONDS ) ),
			), true );
			if ( is_wp_error( $id ) || get_post_status( $id ) !== $status ) {
				throw new RuntimeException( 'Could not create a ' . $status . ' writing fixture.' );
			}
			$fixture['writing']['posts'][] = $id;
		}
	}
	// WordPress filters term descriptions on save. Store markup that filter would
	// remove, as a plugin or a direct database write could, to test the output.
	remove_filter( 'pre_term_description', 'wp_filter_kses' );
	wp_update_term( $fixture['writing']['terms']['recovery-standards'], 'category', array(
		'description' => '<script>alert(1)</script><p>Direct <strong>writing</strong> &amp; standards</p> [mailpoet_form id="1"] <img src=x onerror=alert(1)> ' . trim( str_repeat( 'word ', 40 ) ),
	) );
	add_filter( 'pre_term_description', 'wp_filter_kses' );
	if ( false === strpos( get_term( $fixture['writing']['terms']['recovery-standards'], 'category' )->description, '<script>' ) ) {
		throw new RuntimeException( 'The unfiltered description fixture was not stored.' );
	}
	update_option( 'proof_seo_fixture', $fixture );
	$links = array();
	foreach ( get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) ) as $term ) {
		$links[ $term->name ] = get_category_link( $term );
	}
	return $fixture + array( 'links' => $links );
}

/**
 * Real-WordPress checks of proof_get_writing_categories() and its template part,
 * with hostile values injected at the rendering boundary and the Projects
 * category reconfigured. Expects the add_writing_categories state.
 */
function proof_seo_fixture_writing_index() {
	$fixture       = get_option( 'proof_seo_fixture' );
	$original_mods = get_theme_mods();
	$checks        = 0;
	$check         = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Writing index: ' . $message ); }
		$checks++;
	};
	$names  = function() { return wp_list_pluck( proof_get_writing_categories(), 'name' ); };
	$render = function() {
		ob_start();
		get_template_part( 'template-parts/work/browse-all' );
		return ob_get_clean();
	};
	$dom = function( $html ) {
		$document = new DOMDocument();
		libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>' );
		libxml_clear_errors();
		return new DOMXPath( $document );
	};
	if ( empty( $fixture['writing'] ) ) {
		throw new RuntimeException( 'Expected the writing category fixture.' );
	}
	try {
		$expected = array( 'Law Enforcement Corrections', 'Articles', 'Discipline Dispatch', 'Recovery Standards', 'Notes' );
		$check( $expected === $names(), 'most posts first, then by name; Projects, its child, empty, draft-only and future-only categories left out' );
		$entries = proof_get_writing_categories();
		$check( array( 14, 3, 2, 2, 1 ) === wp_list_pluck( $entries, 'count' ), 'published post counts' );
		$check( 'Long-form writing that teaches one idea & its practice.' === $entries[1]['description'], 'description becomes plain text' );
		$check( '' === $entries[2]['description'], 'empty description stays empty' );
		$check( 'Direct writing & standards ' . trim( str_repeat( 'word ', 24 ) ) . '&hellip;' === $entries[3]['description'], 'markup, scripts and form shortcodes removed; trimmed to 28 words' );

		$xpath = $dom( $render() );
		$check( 1 === $xpath->query( '//section[@class="proof-work-browse proof-block"]' )->length && 'Browse all writing' === $xpath->query( '//section/div/h2' )->item( 0 )->textContent, 'one section with its h2 heading' );
		$check( $expected === array_map( function( $node ) { return $node->textContent; }, iterator_to_array( $xpath->query( '//article/h3/a' ) ) ), 'h3 links in order' );
		$check( array( '14 posts', '3 posts', '2 posts', '2 posts', '1 post' ) === array_map( function( $node ) { return $node->textContent; }, iterator_to_array( $xpath->query( '//article/p[@class="proof-work-browse-count"]' ) ) ), 'singular and plural counts' );
		$check( 0 === $xpath->query( '(//article)[3]/p[not(@class)]' )->length, 'no empty description paragraph' );
		$check( 0 === $xpath->query( '//script|//img|//form|//*[@onerror or @onload]' )->length, 'stored markup is not rendered' );

		// Hostile values reaching the template through filters must be escaped.
		$hostile_terms = function( $terms ) {
			if ( ! empty( $terms ) && $terms[0] instanceof WP_Term ) {
				$terms[0] = clone $terms[0];
				$terms[0]->name = '<svg onload=alert(1)> & Co';
			}
			return $terms;
		};
		$hostile_link = function( $url ) { return false !== strpos( $url, 'articles' ) ? 'javascript:alert(1)' : $url . '?probe=" onclick="alert(1)'; };
		add_filter( 'get_terms', $hostile_terms, 99 );
		add_filter( 'term_link', $hostile_link, 99 );
		$html  = $render();
		$xpath = $dom( $html );
		remove_filter( 'get_terms', $hostile_terms, 99 );
		remove_filter( 'term_link', $hostile_link, 99 );
		$check( false !== strpos( $html, '&lt;svg onload=alert(1)&gt; &amp; Co' ) && 0 === $xpath->query( '//svg|//*[@onload or @onclick]' )->length, 'names and links are escaped' );
		$check( false === strpos( $html, 'javascript:' ) && false !== strpos( $html, '/?probe=' ) && 0 === $xpath->query( '//*[@onclick]' )->length, 'unsafe link protocols and quotes removed from links' );

		// The configured Projects category is the one left out.
		set_theme_mod( 'proof_projects_writing_category_slug', 'notes' );
		$check( array( 'Law Enforcement Corrections', 'Projects', 'Articles', 'Discipline Dispatch', 'Project child fixture', 'Recovery Standards' ) === $names(), 'reconfigured Projects category is excluded instead' );
		set_theme_mod( 'proof_projects_writing_category_slug', 'missing-writing-fixture' );
		$check( in_array( 'Projects', $names(), true ) && in_array( 'Notes', $names(), true ), 'a missing Projects category excludes nothing' );
		remove_theme_mod( 'proof_projects_writing_category_slug' );

		// A new category appears once it has a published post.
		$term = wp_insert_term( 'Zeta new category', 'category', array( 'slug' => 'zeta-writing-fixture' ) );
		if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
		$check( ! in_array( 'Zeta new category', $names(), true ), 'new empty category stays out' );
		$post = wp_insert_post( array( 'post_title' => 'Zeta fixture', 'post_status' => 'publish', 'post_category' => array( $term['term_id'] ), 'post_content' => '<p>Synthetic.</p>' ), true );
		if ( is_wp_error( $post ) ) { throw new RuntimeException( $post->get_error_message() ); }
		$check( array_merge( $expected, array( 'Zeta new category' ) ) === $names(), 'new category appears after its first post' );
		wp_delete_post( $post, true );
		wp_delete_term( $term['term_id'], 'category' );

		$none = function() { return array(); };
		add_filter( 'get_terms', $none, 99 );
		$check( '' === trim( $render() ), 'no section without categories' );
		remove_filter( 'get_terms', $none, 99 );
		return array( 'checks' => $checks, 'status' => 'PASS' );
	} finally {
		update_option( 'theme_mods_' . get_option( 'stylesheet' ), $original_mods );
	}
}

/** Resize only the known, ordered set of synthetic Projects posts. */
function proof_seo_fixture_resize_projects( $count ) {
	$fixture = get_option( 'proof_seo_fixture' );
	while ( count( $fixture['projects'] ) < $count ) {
		$i = count( $fixture['projects'] );
		$fixture['projects'][] = proof_seo_fixture_post( 'Project fixture ' . $i, 'project-fixture-' . $i, $fixture['terms']['projects'], $i + 1 );
	}
	while ( count( $fixture['projects'] ) > $count ) {
		if ( ! wp_delete_post( array_pop( $fixture['projects'] ), true ) ) {
			throw new RuntimeException( 'Could not remove a disposable project post.' );
		}
	}
	update_option( 'proof_seo_fixture', $fixture );
	return $fixture;
}

/** Verify the resume feed using real WordPress publication and query caching. */
function proof_seo_fixture_resume_feed() {
	$fixture = get_option( 'proof_seo_fixture' );
	$created = array();
	$original_mods = get_theme_mods();
	$original_sticky = get_option( 'sticky_posts' );
	$outer_post = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
	$outer_query = $GLOBALS['wp_query'];
	$checks = 0;
	$check = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Resume feed: ' . $message ); }
		$checks++;
	};
	$ids = function() { return array_map( 'url_to_postid', wp_list_pluck( proof_get_resume_receipts(), 'url' ) ); };
	$make = function( $overrides ) use ( &$created, $fixture ) {
		$id = wp_insert_post( wp_slash( array_merge( array(
			'post_type' => 'post', 'post_status' => 'publish',
			'post_title' => 'Resume feed fixture', 'post_content' => '<p>Ordinary article content.</p>',
			'post_category' => array( $fixture['terms']['projects'] ),
			'post_date' => gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ),
		), $overrides ) ), true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
		$created[] = $id;
		return $id;
	};
	try {
		$expected = array_slice( $fixture['projects'], 0, 4 );
		$check( $expected === $ids(), 'four newest Projects posts in publication order' );
		$older = end( $fixture['projects'] );
		stick_post( $older );
		wp_update_post( array( 'ID' => $older, 'post_content' => 'Edited now, published earlier.' ) );
		$check( $expected === $ids(), 'sticky and last-modified dates do not reorder articles' );
		foreach ( array( 'draft', 'pending', 'future', 'private', 'trash' ) as $status ) {
			$id = $make( array(
				'post_status' => $status,
				'post_date' => gmdate( 'Y-m-d H:i:s', time() + ( 'future' === $status ? DAY_IN_SECONDS : -MINUTE_IN_SECONDS ) ),
			) );
			$check( get_post_status( $id ) === $status, 'fixture status ' . $status );
			$check( $expected === $ids(), 'exclude ' . $status );
		}
		$make( array( 'post_category' => array( $fixture['terms']['notes'] ) ) );
		$make( array( 'post_type' => 'page' ) );
		$make( array( 'post_password' => 'fixture-only' ) );
		$check( $expected === $ids(), 'exclude unrelated posts, pages, and protected content' );
		$new_id = $make( array(
			'post_status' => 'draft', 'post_title' => 'Newest project',
			'post_excerpt' => '<a href="https://example.test/">Useful &amp; clear</a>',
		) );
		$check( $expected === $ids(), 'new draft stays out' );
		wp_update_post( array( 'ID' => $new_id, 'post_status' => 'publish' ) );
		array_unshift( $expected, $new_id );
		$expected = array_slice( $expected, 0, 4 );
		$check( $expected === $ids(), 'publishing replaces the oldest displayed article without manual cache clearing' );
		$items = proof_get_resume_receipts();
		$check( get_the_title( $new_id ) === $items[0]['title'] && get_the_date( '', $new_id ) === $items[0]['label'], 'actual title and publication date' );
		$check( 'Useful & clear' === $items[0]['description'], 'excerpt uses existing plain-text cleanup' );
		$check( $outer_post === ( isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null ) && $outer_query === $GLOBALS['wp_query'], 'outer page loop unchanged' );
		wp_update_post( array( 'ID' => $new_id, 'post_status' => 'draft' ) );
		$check( array_slice( $fixture['projects'], 0, 4 ) === $ids(), 'unpublishing removes the article automatically' );

		set_theme_mod( 'proof_projects_writing_category_slug', 'missing-resume-fixture-category' );
		$check( array() === $ids(), 'missing category must not fall back to all posts' );
		$term = wp_insert_term( 'Resume fixture category', 'category', array( 'slug' => 'resume-fixture-category' ) );
		if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
		try {
			set_theme_mod( 'proof_projects_writing_category_slug', 'resume-fixture-category' );
			$check( array() === $ids(), 'empty category returns no entries' );
			$one = $make( array( 'post_category' => array( $term['term_id'] ) ) );
			$check( array( $one ) === $ids(), 'fewer than four articles render only available entries' );
		} finally {
			wp_delete_term( $term['term_id'], 'category' );
		}
		return array( 'checks' => $checks, 'status' => 'PASS' );
	} finally {
		foreach ( $created as $id ) { wp_delete_post( $id, true ); }
		update_option( 'theme_mods_' . get_option( 'stylesheet' ), $original_mods );
		update_option( 'sticky_posts', $original_sticky );
	}
}

/**
 * 2.2.0: real-WordPress checks of the project card source URL settings, card
 * links and summaries, and the homepage's Build / Write section, including its
 * empty states. On success it leaves the hero buttons as saved on the live
 * site, four synthetic project cards and the three newest posts in place for
 * the runner's HTTP checks; proof_seo_fixture_build_write_cleanup() removes them.
 */
function proof_seo_fixture_build_write() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || ! empty( $fixture['build_write'] ) ) {
		throw new RuntimeException( 'Expected the fixture without Build / Write state.' );
	}
	$checks = 0;
	$check  = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Build / Write: ' . $message ); }
		$checks++;
	};
	$render = function( $slug, $args = array() ) {
		ob_start();
		get_template_part( $slug, null, $args );
		return ob_get_clean();
	};
	$dom = function( $html ) {
		$document = new DOMDocument();
		libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>' );
		libxml_clear_errors();
		return new DOMXPath( $document );
	};
	$texts = function( $xpath, $query ) {
		return array_map( function( $node ) { return trim( $node->textContent ); }, iterator_to_array( $xpath->query( $query ) ) );
	};
	$columns = function( $xpath ) {
		return array_map( function( $node ) { return $node->getAttribute( 'class' ); }, iterator_to_array( $xpath->query( '//div[@class="proof-identity-build-write"]/section' ) ) );
	};
	$card_links = function( $xpath ) {
		return array_map( function( $item ) use ( $xpath ) {
			return array_map( function( $link ) { return array( trim( $link->textContent ), $link->getAttribute( 'href' ), $link->getAttribute( 'aria-label' ) ); }, iterator_to_array( $xpath->query( './/p[@class="proof-project-card-links"]/a', $item ) ) );
		}, iterator_to_array( $xpath->query( '//li[@class="proof-identity-project-item"]' ) ) );
	};

	// Settings: a source URL beside each card's URL, sanitized with esc_url_raw().
	require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
	$customizer = new WP_Customize_Manager();
	proof_customize_register( $customizer );
	$controls = array_keys( $customizer->controls() );
	$number   = 0;
	foreach ( proof_get_project_card_defaults() as $key => $default ) {
		$number++;
		$id      = 'proof_project_' . $key . '_source_url';
		$setting = $customizer->get_setting( $id );
		$control = $customizer->get_control( $id );
		$check( $setting && '' === $setting->default && 'proof_sanitize_url_input' === $setting->sanitize_callback, $id . ' is registered, empty by default and sanitized as a URL' );
		$check( '' === $setting->sanitize( 'javascript:alert(1)' ) && 'https://github.com/proof-fixture/a?x=1&y=2' === $setting->sanitize( 'https://github.com/proof-fixture/a?x=1&y=2' ) && 'http://github.com/proof-fixture/b' === $setting->sanitize( 'github.com/proof-fixture/b' ), $id . ' saves what esc_url_raw() returns' );
		$check( $control && 'proof_projects_cards' === $control->section && 'url' === $control->type && sprintf( 'Card %d source URL', $number ) === $control->label, $id . ' has a URL control labeled Card ' . $number . ' source URL' );
		$check( array_search( $id, $controls, true ) === array_search( 'proof_project_' . $key . '_url', $controls, true ) + 1, $id . ' control directly follows the card URL control' );
		foreach ( array( 'enabled', 'title', 'description', 'link_label', 'url' ) as $field ) {
			$check( $customizer->get_setting( 'proof_project_' . $key . '_' . $field ), 'proof_project_' . $key . '_' . $field . ' keeps its name' );
		}
	}
	foreach ( array( 'primary', 'secondary' ) as $button ) {
		foreach ( array( 'label', 'url' ) as $field ) {
			$id = 'proof_identity_' . $button . '_button_' . $field;
			$check( $customizer->get_setting( $id ) && $customizer->get_control( $id ), $id . ' keeps its name' );
		}
	}

	// The hero as saved on the live site, and four synthetic cards whose saved
	// projects differ from their key names, as on the live site.
	$original_mods = get_theme_mods();
	set_theme_mod( 'proof_identity_primary_button_label', 'See What I Build' );
	set_theme_mod( 'proof_identity_primary_button_url', home_url( '/projects/' ) );
	set_theme_mod( 'proof_identity_secondary_button_label', 'Read What I Write' );
	set_theme_mod( 'proof_identity_secondary_button_url', home_url( '/the-work/' ) );
	$long  = 'A synthetic <strong>web application</strong> card with a <a href="https://webapp.example/notes/">linked note</a> whose description runs past the homepage limit, so the homepage trims it to twenty-five words while the Projects page keeps all of it.';
	$cards = array(
		'bonumark_stream' => array( 'Fixture Web Application', $long, '', 'https://webapp.example/', 'https://github.com/proof-fixture/web-application' ),
		'carceris'        => array( 'Fixture Browser Game', 'A synthetic browser game whose only URL is its GitHub repository.', '', 'https://github.com/proof-fixture/browser-game', '' ),
		'bonumark'        => array( 'Fixture Recovery Notes', 'A synthetic project without any URLs.', '', '', '' ),
		'capsarium'       => array( 'Fixture WordPress Plugin', 'A synthetic plugin with a saved link label & a source URL.', 'Plugin page', 'https://plugin.example/', 'https://github.com/proof-fixture/wordpress-plugin' ),
	);
	$save_cards = function() use ( $cards ) {
		foreach ( $cards as $key => list( $title, $description, $label, $url, $source ) ) {
			foreach ( array( 'enabled' => true, 'title' => $title, 'description' => $description, 'link_label' => $label, 'url' => $url, 'source_url' => $source ) as $field => $value ) {
				set_theme_mod( 'proof_project_' . $key . '_' . $field, $value );
			}
		}
	};
	$save_cards();
	$saved = proof_get_project_cards();
	$summary = 'A synthetic web application card with a linked note whose description runs past the homepage limit, so the homepage trims it to twenty-five words while&hellip;';
	$check( $summary === proof_get_project_card_summary( $saved['bonumark_stream'] ), 'a long description becomes plain text, trimmed to 25 words' );
	$check( 'A synthetic plugin with a saved link label & a source URL.' === proof_get_project_card_summary( $saved['capsarium'] ) && '' === proof_get_project_card_summary( array( 'description' => '' ) ), 'a short description is unchanged and an empty one stays empty' );
	$check( array( 'bonumark_stream', 'carceris', 'bonumark' ) === array_keys( proof_get_visible_project_cards( proof_get_identity_build_write_count() ) ), 'the homepage takes the first three cards in Projects page order' );

	// The three newest posts, with distinct publication times.
	$created = array();
	foreach ( array( 10, 20, 30 ) as $index => $minutes ) {
		$created[] = proof_seo_fixture_post( 'Build write newest ' . ( $index + 1 ), 'build-write-newest-' . ( $index + 1 ), $fixture['terms']['notes'], $minutes / ( 24 * 60 ) );
	}
	$fixture['build_write'] = array( 'posts' => $created, 'mods' => $original_mods );
	update_option( 'proof_seo_fixture', $fixture );

	$html  = $render( 'template-parts/home/build-write' );
	$xpath = $dom( $html );
	$check( array( 'proof-identity-section proof-identity-building', 'proof-identity-section proof-identity-latest-work' ) === $columns( $xpath ), 'one section: building, then writing' );
	$check( array( 'What I’m Building', 'Latest Writing' ) === $texts( $xpath, '//section/div[@class="proof-identity-section-heading"]/h2' ) && 1 === substr_count( $html, '<h2 id="proof-identity-latest-work-title">Latest Writing</h2>' ) && 1 === $xpath->query( '//section[@aria-labelledby="proof-identity-building-title"]/div/h2[@id="proof-identity-building-title"]' )->length, 'column headings, Latest Writing keeping its ID' );
	$check( array( 'Fixture Web Application', 'Fixture Browser Game', 'Fixture Recovery Notes' ) === $texts( $xpath, '//li[@class="proof-identity-project-item"]/h3[@class="proof-identity-project-title"]' ), 'the first three cards' );
	$check( array( html_entity_decode( $summary ), 'A synthetic browser game whose only URL is its GitHub repository.', 'A synthetic project without any URLs.' ) === $texts( $xpath, '//li[@class="proof-identity-project-item"]/p[@class="proof-identity-project-description"]' ), 'card descriptions, the long one trimmed' );
	$check( array(
		array( array( 'Visit site', 'https://webapp.example/', 'Visit site: Fixture Web Application' ), array( 'Source', 'https://github.com/proof-fixture/web-application', 'Source: Fixture Web Application' ) ),
		array( array( 'Source', 'https://github.com/proof-fixture/browser-game', 'Source: Fixture Browser Game' ) ),
		array(),
	) === $card_links( $xpath ) && 2 === $xpath->query( '//p[@class="proof-project-card-links"]' )->length, 'link labels, destinations and accessible names; no link row without URLs' );
	$check( array_map( 'get_permalink', $created ) === array_map( function( $link ) { return $link->getAttribute( 'href' ); }, iterator_to_array( $xpath->query( '//a[@class="proof-identity-latest-link"]' ) ) ), 'the three newest posts, newest first' );
	$check( array( 'Build write newest 1', 'Build write newest 2', 'Build write newest 3' ) === $texts( $xpath, '//span[@class="proof-identity-latest-title"]' ) && array( 'Notes', 'Notes', 'Notes' ) === $texts( $xpath, '//span[@class="proof-identity-latest-label"]' ), 'post titles and category labels' );
	$check( array( array( 'All projects', home_url( '/projects/' ) ), array( 'All writing', home_url( '/the-work/' ) ) ) === array_map( function( $link ) { return array( trim( $link->textContent ), $link->getAttribute( 'href' ) ); }, iterator_to_array( $xpath->query( '//p[@class="proof-identity-build-write-more"]/a' ) ) ), 'All projects and All writing links' );
	$check( $created === array_slice( wp_list_pluck( proof_get_identity_latest_work_query()->posts, 'ID' ), 0, 3 ) && 5 === count( proof_get_identity_latest_work_query()->posts ) && array_slice( $created, 0, 2 ) === wp_list_pluck( proof_get_identity_latest_work_query( 2 )->posts, 'ID' ), 'the query helper selects five by default and takes a count' );
	$check( 3 === $dom( $render( 'template-parts/home/latest-writing' ) )->query( '//li' )->length, 'Latest Writing on its own shows three posts' );

	// Empty columns are left out; with neither, nothing is printed.
	$cards_shown = function( $shown ) use ( $cards ) {
		foreach ( array_keys( $cards ) as $key ) { set_theme_mod( 'proof_project_' . $key . '_enabled', $shown ); }
	};
	$no_posts = function( $posts, $query ) { return 'post' === $query->get( 'post_type' ) ? array() : $posts; };
	$cards_shown( false );
	$check( array( 'proof-identity-section proof-identity-latest-work' ) === $columns( $dom( $render( 'template-parts/home/build-write' ) ) ), 'without project cards, only Latest Writing' );
	$cards_shown( true );
	add_filter( 'posts_pre_query', $no_posts, 10, 2 );
	$check( array( 'proof-identity-section proof-identity-building' ) === $columns( $dom( $render( 'template-parts/home/build-write' ) ) ), 'without posts, only What I’m Building' );
	$check( '' === trim( $render( 'template-parts/home/latest-writing' ) ), 'Latest Writing on its own prints nothing without posts' );
	$cards_shown( false );
	$check( '' === trim( $render( 'template-parts/home/build-write' ) ), 'without either, no section' );
	remove_filter( 'posts_pre_query', $no_posts, 10 );
	$save_cards();

	// Hidden cards and cards without a title or description are skipped.
	set_theme_mod( 'proof_project_bonumark_stream_enabled', false );
	$check( array( 'Fixture Browser Game', 'Fixture Recovery Notes', 'Fixture WordPress Plugin' ) === $texts( $dom( $render( 'template-parts/home/build-write' ) ), '//h3' ), 'a hidden card leaves and the fourth moves up' );
	set_theme_mod( 'proof_project_carceris_title', '' );
	set_theme_mod( 'proof_project_carceris_description', '' );
	$check( array( 'Fixture Recovery Notes', 'Fixture WordPress Plugin' ) === $texts( $dom( $render( 'template-parts/home/build-write' ) ), '//h3' ), 'a card without a title or description is skipped' );
	$save_cards();

	// Hostile saved values are escaped or dropped.
	set_theme_mod( 'proof_project_bonumark_stream_title', '<script>alert(1)</script> & "Co"' );
	set_theme_mod( 'proof_project_bonumark_stream_description', '<img src=x onerror=alert(1)> Useful &amp; safe [mailpoet_form id="1"]' );
	set_theme_mod( 'proof_project_bonumark_stream_url', 'javascript:alert(1)' );
	set_theme_mod( 'proof_project_bonumark_stream_source_url', 'https://github.com/proof-fixture/a?x=1&y=" onclick="alert(1)' );
	$html  = $render( 'template-parts/home/build-write' );
	$xpath = $dom( $html );
	$check( 0 === $xpath->query( '//script|//img|//*[@onerror or @onclick]' )->length && false === strpos( $html, 'javascript:' ) && false === strpos( $html, '[mailpoet' ), 'no injected elements, attributes, protocols or shortcodes' );
	$check( '<script>alert(1)</script> & "Co"' === $texts( $xpath, '//h3' )[0] && 'Useful & safe' === $texts( $xpath, '//p[@class="proof-identity-project-description"]' )[0], 'title escaped; description reduced to plain text' );
	$first = $card_links( $xpath )[0];
	$check( 1 === count( $first ) && 'Source' === $first[0][0] && 0 === strpos( $first[0][1], 'https://github.com/proof-fixture/a?x=1&y=' ) && 'Source: <script>alert(1)</script> & "Co"' === $first[0][2], 'an unsafe card URL is dropped and the source link escaped' );
	$save_cards();
	return array(
		'checks' => $checks,
		'status' => 'PASS',
		'posts'  => array_map( 'get_permalink', $created ),
	);
}

/** Remove the Build / Write posts and restore the theme settings saved before it. */
function proof_seo_fixture_build_write_cleanup() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( empty( $fixture['build_write'] ) ) {
		throw new RuntimeException( 'Expected the Build / Write state.' );
	}
	foreach ( $fixture['build_write']['posts'] as $id ) {
		if ( ! wp_delete_post( $id, true ) ) {
			throw new RuntimeException( 'Could not remove a disposable Build / Write post.' );
		}
	}
	update_option( 'theme_mods_' . get_option( 'stylesheet' ), $fixture['build_write']['mods'] );
	$restored = $fixture['build_write']['mods'] === get_theme_mods();
	unset( $fixture['build_write'] );
	update_option( 'proof_seo_fixture', $fixture );
	return array( 'status' => $restored ? 'PASS' : 'FAIL' );
}

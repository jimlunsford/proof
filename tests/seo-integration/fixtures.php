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
 * 2.1.0: categories for The Work's "Browse All Writing" index. The runner adds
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
		$check( 1 === $xpath->query( '//section[@class="proof-work-browse proof-block"]' )->length && 'Browse All Writing' === $xpath->query( '//section/div/h2' )->item( 0 )->textContent, 'one section with its h2 heading' );
		$check( $expected === array_map( function( $node ) { return $node->textContent; }, iterator_to_array( $xpath->query( '//article/h3[@class="proof-item-title"]/a[@class="proof-item-link"]' ) ) ), 'h3 links in order' );
		// 2.3.0: each card is a shared single-destination item whose title link is its only link.
		$check( 5 === $xpath->query( '//article[@class="proof-route-card proof-work-browse-card proof-item proof-item--card proof-item--destination"]' )->length && 5 === $xpath->query( '//article//a' )->length, 'shared single-destination cards, one link each' );
		$check( array( '14 posts', '3 posts', '2 posts', '2 posts', '1 post' ) === array_map( function( $node ) { return $node->textContent; }, iterator_to_array( $xpath->query( '//article/p[@class="proof-work-browse-count proof-item-meta"]' ) ) ), 'singular and plural counts' );
		$check( 0 === $xpath->query( '(//article)[3]/p[@class="proof-item-description"]' )->length && 2 === $xpath->query( '//article/p[@class="proof-item-description"]' )->length, 'no empty description paragraph; Articles and Recovery Standards have descriptions' );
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

		// 2.7.0: AI & Tech (slug ai-tech) leads once it has a published post,
		// though it has the fewest; the rest keep their order. The slug decides:
		// under another slug, the same category is ordered by its count.
		$urls = function() { return wp_list_pluck( proof_get_writing_categories(), 'url' ); };
		$before = $urls();
		$check( 'ai-tech' === proof_get_writing_lead_category_slug(), 'the lead category is ai-tech' );
		$term = wp_insert_term( 'AI & Tech', 'category', array( 'slug' => 'ai-tech' ) );
		if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
		$check( $before === $urls(), 'an empty AI & Tech stays out' );
		$draft = wp_insert_post( array( 'post_title' => 'AI & Tech draft fixture', 'post_status' => 'draft', 'post_category' => array( $term['term_id'] ), 'post_content' => '<p>Synthetic.</p>' ), true );
		if ( is_wp_error( $draft ) ) { throw new RuntimeException( $draft->get_error_message() ); }
		$check( $before === $urls(), 'an AI & Tech with only a draft stays out' );
		$post = wp_insert_post( array( 'post_title' => 'AI & Tech fixture', 'post_status' => 'publish', 'post_category' => array( $term['term_id'] ), 'post_content' => '<p>Synthetic.</p>' ), true );
		if ( is_wp_error( $post ) ) { throw new RuntimeException( $post->get_error_message() ); }
		$check( array_merge( array( get_category_link( $term['term_id'] ) ), $before ) === $urls(), 'AI & Tech leads with one post, and the rest keep their order' );
		$entries = proof_get_writing_categories();
		$check( 1 === $entries[0]['count'] && $expected === array_slice( $names(), 1 ), 'AI & Tech lists its one post; the others follow, most posts first, then by name' );
		wp_update_term( $term['term_id'], 'category', array( 'slug' => 'ai-tech-elsewhere' ) );
		$check( array_merge( array_slice( $before, 0, 4 ), array( get_category_link( $term['term_id'] ) ), array_slice( $before, 4 ) ) === $urls(), 'under another slug, AI & Tech is ordered by its count, then name: after Recovery Standards, before Notes' );
		wp_delete_post( $post, true );
		wp_delete_post( $draft, true );
		wp_delete_term( $term['term_id'], 'category' );
		$check( $before === $urls(), 'without AI & Tech, the order is as before' );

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
		}, iterator_to_array( $xpath->query( '//li[@class="proof-identity-project-item proof-item proof-item--list proof-item--links"]' ) ) );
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
	$check( array( 'Fixture Web Application', 'Fixture Browser Game', 'Fixture Recovery Notes' ) === $texts( $xpath, '//li[@class="proof-identity-project-item proof-item proof-item--list proof-item--links"]/h3[@class="proof-identity-project-title proof-item-title"]' ), 'the first three cards' );
	$check( array( html_entity_decode( $summary ), 'A synthetic browser game whose only URL is its GitHub repository.', 'A synthetic project without any URLs.' ) === $texts( $xpath, '//li[@class="proof-identity-project-item proof-item proof-item--list proof-item--links"]/p[@class="proof-identity-project-description proof-item-description"]' ), 'card descriptions, the long one trimmed' );
	$check( 0 === $xpath->query( '//li[@class="proof-identity-project-item proof-item proof-item--list proof-item--links"]/h3//a' )->length, 'project titles are plain text; the links sit in the row below' );
	$check( array(
		array( array( 'Visit Site', 'https://webapp.example/', 'Visit Site: Fixture Web Application' ), array( 'Source', 'https://github.com/proof-fixture/web-application', 'Source: Fixture Web Application' ) ),
		array( array( 'Source', 'https://github.com/proof-fixture/browser-game', 'Source: Fixture Browser Game' ) ),
		array(),
	) === $card_links( $xpath ) && 2 === $xpath->query( '//p[@class="proof-project-card-links"]' )->length, 'link labels, destinations and accessible names; no link row without URLs' );
	$check( array_map( 'get_permalink', $created ) === array_map( function( $link ) { return $link->getAttribute( 'href' ); }, iterator_to_array( $xpath->query( '//li[@class="proof-identity-latest-item proof-item proof-item--list proof-item--destination"]/div[@class="proof-identity-latest-copy"]/h3[@class="proof-identity-latest-title proof-item-title"]/a[@class="proof-identity-latest-link proof-item-link"]' ) ) ), 'the three newest posts, newest first' );
	// 2.3.0: each post is a single-destination row whose title is its only link.
	$check( array( 1, 1, 1 ) === array_map( function( $item ) use ( $xpath ) { return $xpath->query( './/a', $item )->length; }, iterator_to_array( $xpath->query( '//li[@class="proof-identity-latest-item proof-item proof-item--list proof-item--destination"]' ) ) ) && array( 'Build write newest 1', 'Build write newest 2', 'Build write newest 3' ) === $texts( $xpath, '//li[@class="proof-identity-latest-item proof-item proof-item--list proof-item--destination"]//a' ), 'one link per post, named by the post title' );
	$check( array( 'Build write newest 1', 'Build write newest 2', 'Build write newest 3' ) === $texts( $xpath, '//li[@class="proof-identity-latest-item proof-item proof-item--list proof-item--destination"]//h3[@class="proof-identity-latest-title proof-item-title"]' ) && array( 'Notes', 'Notes', 'Notes' ) === $texts( $xpath, '//li[@class="proof-identity-latest-item proof-item proof-item--list proof-item--destination"]/p[@class="proof-identity-latest-label proof-item-label"]' ), 'post titles and category labels' );
	$check( array( array( 'All Projects', home_url( '/projects/' ) ), array( 'All Writing', home_url( '/the-work/' ) ) ) === array_map( function( $link ) { return array( trim( $link->textContent ), $link->getAttribute( 'href' ) ); }, iterator_to_array( $xpath->query( '//p[@class="proof-identity-build-write-more"]/a' ) ) ), 'All projects and All writing links' );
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
	$check( array( 'Fixture Browser Game', 'Fixture Recovery Notes', 'Fixture WordPress Plugin' ) === $texts( $dom( $render( 'template-parts/home/build-write' ) ), '//li[@class="proof-identity-project-item proof-item proof-item--list proof-item--links"]/h3' ), 'a hidden card leaves and the fourth moves up' );
	set_theme_mod( 'proof_project_carceris_title', '' );
	set_theme_mod( 'proof_project_carceris_description', '' );
	$check( array( 'Fixture Recovery Notes', 'Fixture WordPress Plugin' ) === $texts( $dom( $render( 'template-parts/home/build-write' ) ), '//li[@class="proof-identity-project-item proof-item proof-item--list proof-item--links"]/h3' ), 'a card without a title or description is skipped' );
	$save_cards();

	// Hostile saved values are escaped or dropped.
	set_theme_mod( 'proof_project_bonumark_stream_title', '<script>alert(1)</script> & "Co"' );
	set_theme_mod( 'proof_project_bonumark_stream_description', '<img src=x onerror=alert(1)> Useful &amp; safe [mailpoet_form id="1"]' );
	set_theme_mod( 'proof_project_bonumark_stream_url', 'javascript:alert(1)' );
	set_theme_mod( 'proof_project_bonumark_stream_source_url', 'https://github.com/proof-fixture/a?x=1&y=" onclick="alert(1)' );
	$html  = $render( 'template-parts/home/build-write' );
	$xpath = $dom( $html );
	$check( 0 === $xpath->query( '//script|//img|//*[@onerror or @onclick]' )->length && false === strpos( $html, 'javascript:' ) && false === strpos( $html, '[mailpoet' ), 'no injected elements, attributes, protocols or shortcodes' );
	$check( '<script>alert(1)</script> & "Co"' === $texts( $xpath, '//li[@class="proof-identity-project-item proof-item proof-item--list proof-item--links"]/h3' )[0] && 'Useful & safe' === $texts( $xpath, '//p[@class="proof-identity-project-description proof-item-description"]' )[0], 'title escaped; description reduced to plain text' );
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

/**
 * 2.4.0: real-WordPress checks of the project card status and Build Notes tag
 * settings, the Build Notes link for every post status, the status line, the
 * Build Notes archive's card, the Open to Work settings and the résumé's
 * Writing link. Runs after proof_seo_fixture_build_write(), whose four
 * synthetic cards it extends. On success it leaves, for the runner's HTTP
 * checks: a notes tag with published posts on card one (with a status), a
 * notes tag with only unpublished posts on card two, a notes tag with no tag
 * on card three, a status on card four, an ordinary tag, and a résumé page.
 * proof_seo_fixture_build_notes_cleanup() removes them.
 */
function proof_seo_fixture_build_notes() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['build_write'] ) || ! empty( $fixture['build_notes'] ) ) {
		throw new RuntimeException( 'Expected the Build / Write state without Build Notes state.' );
	}
	$checks = 0;
	$check  = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Build Notes: ' . $message ); }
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
	$links = function( $html ) use ( $dom ) {
		return array_map( function( $link ) { return array( trim( $link->textContent ), $link->getAttribute( 'href' ), $link->getAttribute( 'aria-label' ) ); }, iterator_to_array( $dom( $html )->query( '//p[@class="proof-project-card-links"]/a' ) ) );
	};

	// Settings: Open to Work's heading and paragraphs in their own section,
	// and a status after each card title and a notes tag after each source URL.
	require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
	$customizer = new WP_Customize_Manager();
	proof_customize_register( $customizer );
	$controls = array_keys( $customizer->controls() );
	$section  = $customizer->get_section( 'proof_open_to_work' );
	$check( $section && 'Website Repair and Upkeep' === $section->title && 0 === strpos( $section->description, 'The Website Repair and Upkeep section on the homepage, after Published Books. It shows only when the heading is filled in.' ) && false === stripos( $section->description, 'Projects' ) && false !== strpos( $section->description, 'The See Services, Work With Jim and Contact links' ) && $section->priority > $customizer->get_section( 'proof_identity_published_books' )->priority, 'Website Repair and Upkeep has its own Customizer section, after Published Books, and its description names its links and, since 2.9.3, the homepage only' );
	$defaults = proof_get_open_to_work_defaults();
	// Since 2.7.0 the theme ships no Open to Work copy: all three defaults are empty.
	$check( array( 'heading' => '', 'first_paragraph' => '', 'second_paragraph' => '' ) === $defaults, 'Open to Work defaults: empty since 2.7.0' );
	$previous = null;
	foreach ( array( 'heading' => array( 'Heading', 'text', 'proof_sanitize_text_input' ), 'first_paragraph' => array( 'First paragraph', 'textarea', 'proof_sanitize_textarea_input' ), 'second_paragraph' => array( 'Second paragraph', 'textarea', 'proof_sanitize_textarea_input' ) ) as $field => list( $label, $type, $sanitizer ) ) {
		$id      = 'proof_open_to_work_' . $field;
		$setting = $customizer->get_setting( $id );
		$control = $customizer->get_control( $id );
		$check( $setting && $defaults[ $field ] === $setting->default && $sanitizer === $setting->sanitize_callback, $id . ' is registered with its default and sanitized as plain text' );
		$check( $control && 'proof_open_to_work' === $control->section && $type === $control->type && $label === $control->label, $id . ' has a ' . $type . ' control labeled ' . $label );
		$check( null === $previous || array_search( $id, $controls, true ) === array_search( $previous, $controls, true ) + 1, $id . ' control follows the one before it' );
		$previous = $id;
	}
	$check( 'Fixture heading' === $customizer->get_setting( 'proof_open_to_work_heading' )->sanitize( ' <b>Fixture</b> heading ' ) && "Line one\nLine two" === $customizer->get_setting( 'proof_open_to_work_second_paragraph' )->sanitize( "<script>alert(1)</script>Line <a href=\"https://example.com/\">one</a>\nLine two" ) && '' === $customizer->get_setting( 'proof_open_to_work_first_paragraph' )->sanitize( '' ), 'Open to Work saves plain text, and an empty paragraph stays empty' );
	$number = 0;
	foreach ( proof_get_project_card_defaults() as $key => $default ) {
		$number++;
		$id      = 'proof_project_' . $key . '_status';
		$setting = $customizer->get_setting( $id );
		$control = $customizer->get_control( $id );
		$check( $setting && '' === $setting->default && 'proof_sanitize_text_input' === $setting->sanitize_callback, $id . ' is registered, empty by default and sanitized as plain text' );
		$check( 'v0.8.2 · November 2026' === $setting->sanitize( ' <em>v0.8.2</em> · November 2026 ' ) && '' === $setting->sanitize( '' ), $id . ' saves plain text' );
		$check( $control && 'proof_projects_cards' === $control->section && 'text' === $control->type && sprintf( 'Card %d status', $number ) === $control->label, $id . ' has a text control labeled Card ' . $number . ' status' );
		$check( array_search( $id, $controls, true ) === array_search( 'proof_project_' . $key . '_title', $controls, true ) + 1, $id . ' control directly follows the card title control' );
		$id      = 'proof_project_' . $key . '_notes_tag';
		$setting = $customizer->get_setting( $id );
		$control = $customizer->get_control( $id );
		$check( $setting && '' === $setting->default && 'proof_sanitize_slug_input' === $setting->sanitize_callback, $id . ' is registered, empty by default and sanitized as a slug' );
		// The Customizer passes the setting to its sanitizer as a second
		// argument; a value with no slug in it must save as an empty string.
		$check( 'proof-build-notes' === $setting->sanitize( ' Proof Build Notes ' ) && 'cafe-notes' === $setting->sanitize( 'Café Notes' ) && '' === $setting->sanitize( '' ) && '' === $setting->sanitize( '!!!' ), $id . ' saves a slug, or an empty string' );
		$check( $control && 'proof_projects_cards' === $control->section && 'text' === $control->type && sprintf( 'Card %d Build Notes tag', $number ) === $control->label, $id . ' has a text control labeled Card ' . $number . ' Build Notes tag' );
		$check( array_search( $id, $controls, true ) === array_search( 'proof_project_' . $key . '_source_url', $controls, true ) + 1, $id . ' control directly follows the source URL control' );
	}

	// Tags: one with published posts (and unpublished ones), one with only
	// unpublished posts, an ordinary tag, and one for the post status cycle.
	$fixture['build_notes'] = array( 'tags' => array(), 'posts' => array(), 'mods' => array() );
	$tag = function( $name, $slug ) use ( &$fixture ) {
		$term = wp_insert_term( $name, 'post_tag', array( 'slug' => $slug ) );
		if ( is_wp_error( $term ) ) {
			throw new RuntimeException( $term->get_error_message() );
		}
		$fixture['build_notes']['tags'][ $slug ] = (int) $term['term_id'];
		update_option( 'proof_seo_fixture', $fixture );
		return (int) $term['term_id'];
	};
	$post = function( $title, $slug, $tag_id, $status, $days ) use ( &$fixture ) {
		$id = wp_insert_post( array(
			'post_title' => $title, 'post_name' => $slug, 'post_status' => 'trash' === $status ? 'publish' : $status,
			'post_content' => '<p>Synthetic regression article. No production content.</p>',
			'post_category' => array( $fixture['terms']['notes'] ),
			'post_date' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
		), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		$fixture['build_notes']['posts'][] = $id;
		update_option( 'proof_seo_fixture', $fixture );
		$tagged = wp_set_post_terms( $id, array( $tag_id ), 'post_tag' );
		if ( is_wp_error( $tagged ) || ( 'trash' === $status && ! wp_trash_post( $id ) ) || $status !== get_post_status( $id ) ) {
			throw new RuntimeException( 'Could not create a ' . $status . ' Build Notes post.' );
		}
		return $id;
	};
	$notes    = $tag( 'Proof build notes', 'proof-build-notes' );
	$empty    = $tag( 'Proof empty notes', 'proof-empty-notes' );
	$ordinary = $tag( 'Proof ordinary tag', 'proof-ordinary-tag' );
	$cycle    = $tag( 'Proof status cycle', 'proof-status-cycle' );
	$cafe     = $tag( 'Café notes', 'cafe-notes' );
	$published = array();
	foreach ( array( 4, 2, 3 ) as $days ) {
		$published[ $days ] = $post( 'Build notes fixture ' . $days, 'build-notes-fixture-' . $days, $notes, 'publish', $days );
	}
	ksort( $published );
	$published = array_values( $published );
	foreach ( array( 'draft', 'pending', 'private', 'trash' ) as $status ) {
		$post( 'Build notes ' . $status . ' fixture', 'build-notes-' . $status . '-fixture', $notes, $status, 1 );
		$post( 'Empty notes ' . $status . ' fixture', 'empty-notes-' . $status . '-fixture', $empty, $status, 1 );
	}
	$post( 'Build notes future fixture', 'build-notes-future-fixture', $notes, 'future', -2 );
	$post( 'Empty notes future fixture', 'empty-notes-future-fixture', $empty, 'future', -2 );
	$plain = $post( 'Ordinary tag fixture', 'ordinary-tag-fixture', $ordinary, 'publish', 5 );
	$post( 'Cafe notes fixture', 'cafe-notes-fixture', $cafe, 'publish', 6 );

	// The link appears only once the tag has a published post: one post, in
	// every status, as a visitor would see the tag archive.
	$cycled = $post( 'Status cycle fixture', 'status-cycle-fixture', $cycle, 'draft', 1 );
	$card   = array( 'title' => 'Fixture Cycle', 'notes_tag' => 'proof-status-cycle' );
	foreach ( array( 'draft', 'pending', 'private', 'future', 'publish', 'trash' ) as $status ) {
		if ( 'trash' === $status ) {
			wp_trash_post( $cycled );
		} else {
			$date = gmdate( 'Y-m-d H:i:s', time() + ( 'future' === $status ? 1 : -1 ) * DAY_IN_SECONDS );
			wp_update_post( array( 'ID' => $cycled, 'post_status' => $status, 'post_date' => $date, 'post_date_gmt' => $date, 'edit_date' => true ) );
		}
		$check( $status === get_post_status( $cycled ), 'the status cycle post is ' . $status );
		$expected = 'publish' === $status ? array( array( 'Build Notes', get_term_link( $cycle, 'post_tag' ), 'Build Notes: Fixture Cycle' ) ) : array();
		$check( $expected === array_map( function( $link ) { return array( $link['label'], $link['url'], $link['name'] ); }, proof_get_project_card_links( $card ) ), 'a tag whose only post is ' . $status . ( 'publish' === $status ? ' gets' : ' gets no' ) . ' Build Notes link' );
	}
	$check( array() === proof_get_project_card_links( array( 'title' => 'Fixture Missing', 'notes_tag' => 'proof-missing-notes' ) ) && false === get_term_by( 'slug', 'proof-missing-notes', 'post_tag' ), 'a notes tag that does not exist gets no link' );
	$check( array() === proof_get_project_card_links( array( 'title' => 'Fixture Empty', 'notes_tag' => 'proof-empty-notes' ) ), 'a tag with only draft, pending, private, future and trashed posts gets no link' );
	$check( array() === proof_get_project_card_links( array( 'title' => 'Fixture Category', 'notes_tag' => 'notes' ) ), 'a category slug is not a tag' );

	$check( array( array( 'Build Notes', get_term_link( $cafe, 'post_tag' ), 'Build Notes: Fixture Cafe' ) ) === array_map( function( $link ) { return array( $link['label'], $link['url'], $link['name'] ); }, proof_get_project_card_links( array( 'title' => 'Fixture Cafe', 'notes_tag' => $customizer->get_setting( 'proof_project_capsarium_notes_tag' )->sanitize( 'Café Notes' ) ) ) ), 'a tag name typed with an accent saves as its slug and finds the tag' );

	// The four synthetic cards: card one gets a notes tag with published posts
	// and a status, card two a tag with no published post, card three a slug
	// with no tag, card four a status and a category's slug.
	$mods = array(
		'proof_project_bonumark_stream_notes_tag' => 'proof-build-notes',
		'proof_project_bonumark_stream_status'    => 'v0.8.2 · November 2026',
		'proof_project_carceris_notes_tag'        => 'proof-empty-notes',
		'proof_project_bonumark_notes_tag'        => 'proof-missing-notes',
		'proof_project_capsarium_notes_tag'       => 'notes',
		'proof_project_capsarium_status'          => 'Plugin directory · 1.2.0',
	);
	foreach ( $mods as $id => $value ) {
		set_theme_mod( $id, $customizer->get_setting( $id )->sanitize( $value ) );
	}
	$fixture['build_notes']['mods'] = array_keys( $mods );
	update_option( 'proof_seo_fixture', $fixture );
	$cards      = proof_get_project_cards();
	$notes_link = array( 'Build Notes', get_term_link( $notes, 'post_tag' ), 'Build Notes: Fixture Web Application' );
	$check( array(
		array( 'Visit Site', 'https://webapp.example/', 'Visit Site: Fixture Web Application' ),
		array( 'Source', 'https://github.com/proof-fixture/web-application', 'Source: Fixture Web Application' ),
		$notes_link,
	) === $links( $render( 'template-parts/projects/card-links', array( 'card' => $cards['bonumark_stream'] ) ) ), 'card one: Visit Site, Source, Build Notes, with accessible names' );
	$check( array( array( 'Source', 'https://github.com/proof-fixture/browser-game', 'Source: Fixture Browser Game' ) ) === $links( $render( 'template-parts/projects/card-links', array( 'card' => $cards['carceris'] ) ) ), 'card two: no Build Notes for a tag without published posts' );
	$check( '' === trim( $render( 'template-parts/projects/card-links', array( 'card' => $cards['bonumark'] ) ) ), 'card three: still no link row' );
	$check( "<p class=\"proof-project-card-status\">v0.8.2 · November 2026</p>\n" === $render( 'template-parts/projects/card-status', array( 'card' => $cards['bonumark_stream'] ) ) && '' === $render( 'template-parts/projects/card-status', array( 'card' => $cards['carceris'] ) ), 'status line markup, and none without a status' );
	$xpath = $dom( $render( 'template-parts/home/build-write' ) );
	$check( array( 'v0.8.2 · November 2026' ) === array_map( function( $node ) { return $node->textContent; }, iterator_to_array( $xpath->query( '//li/h3[@class="proof-identity-project-title proof-item-title"]/following-sibling::*[1][self::p][@class="proof-project-card-status"]' ) ) ) && 1 === $xpath->query( '//p[@class="proof-project-card-status"]' )->length, 'What I’m Building: the status line right under the card title, once' );
	$check( 'Build Notes: Fixture Web Application' === proof_get_build_notes_title( proof_get_build_notes_card( get_term( $notes, 'post_tag' ) ) ) && 'Build Notes: Fixture Browser Game' === proof_get_build_notes_title( proof_get_build_notes_card( get_term( $empty, 'post_tag' ) ) ) && null === proof_get_build_notes_card( get_term( $ordinary, 'post_tag' ) ) && null === proof_get_build_notes_card( get_term( $fixture['terms']['notes'], 'category' ) ), 'the Build Notes card of each tag, and none for an ordinary tag or a category' );
	$check( array( 'Plugin page', 'Source' ) === array_column( $links( $render( 'template-parts/projects/card-links', array( 'card' => $cards['capsarium'] ) ) ), 0 ), 'card four: a category slug adds no Build Notes' );

	// Open to Work, rendered by WordPress with each kind of saved copy. Since
	// 2.7.0 it prints only with a saved heading: with nothing saved, or with a
	// blank heading, it prints nothing. Since 2.9.3 only the homepage prints it,
	// so it has one form.
	$open = function() use ( $render ) {
		return $render( 'template-parts/site/open-to-work' );
	};
	$copy = function( $html ) use ( $dom ) {
		$xpath = $dom( $html );
		return array( trim( $xpath->query( '//h2' )->item( 0 )->textContent ), array_map( function( $node ) { return $node->textContent; }, iterator_to_array( $xpath->query( '//h2/following-sibling::p' ) ) ), array_map( function( $node ) { return trim( $node->textContent ); }, iterator_to_array( $xpath->query( '//div[@class="proof-identity-actions"]/a' ) ) ) );
	};
	$actions = array( 'See Services', 'Work With Jim', 'Contact' );
	$check( '' === $open(), 'with nothing saved, Open to Work prints nothing, not even its heading' );
	set_theme_mod( 'proof_open_to_work_heading', 'Fixture <i>Saved</i> Heading' );
	set_theme_mod( 'proof_open_to_work_first_paragraph', 'First saved & <b>plain</b> paragraph.' );
	set_theme_mod( 'proof_open_to_work_second_paragraph', '' );
	$html = $open();
	$check( array( 'Fixture <i>Saved</i> Heading', array( 'First saved & <b>plain</b> paragraph.' ), $actions ) === $copy( $html ) && false === strpos( $html, '<i>' ) && false === strpos( $html, '<b>' ), 'Open to Work: saved heading and first paragraph, escaped, and no empty second paragraph' );
	set_theme_mod( 'proof_open_to_work_first_paragraph', '' );
	$check( array( 'Fixture <i>Saved</i> Heading', array(), $actions ) === $copy( $open() ), 'Open to Work: a saved heading with both paragraphs empty prints the heading and the links' );
	set_theme_mod( 'proof_open_to_work_heading', '   ' );
	set_theme_mod( 'proof_open_to_work_first_paragraph', 'First saved paragraph.' );
	$check( '' === $open(), 'Open to Work: a blank heading prints nothing, though a paragraph is saved' );
	foreach ( array( 'heading', 'first_paragraph', 'second_paragraph' ) as $field ) { remove_theme_mod( 'proof_open_to_work_' . $field ); }

	// The résumé page, at /resume/, which WordPress renders with page-resume.php.
	$resume = wp_insert_post( array( 'post_title' => 'Résumé', 'post_name' => 'resume', 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => '' ), true );
	if ( is_wp_error( $resume ) ) {
		throw new RuntimeException( $resume->get_error_message() );
	}
	$fixture['build_notes']['page'] = $resume;
	update_option( 'proof_seo_fixture', $fixture );
	$check( home_url( '/resume/' ) === get_permalink( $resume ), 'the résumé page is at /resume/' );

	$archive = function( $tag_id ) {
		return array_map( 'get_permalink', get_posts( array( 'tag_id' => $tag_id, 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids' ) ) );
	};
	$check( array_map( 'get_permalink', $published ) === $archive( $notes ), 'three published notes posts, newest first' );
	return array(
		'checks'  => $checks,
		'status'  => 'PASS',
		'tags'    => array_map( function( $id ) { return get_term_link( $id, 'post_tag' ); }, $fixture['build_notes']['tags'] ),
		'archive' => array(
			'proof-build-notes'  => $published,
			'proof-ordinary-tag' => array( $plain ),
		),
	);
}

/**
 * 2.4.0: save Open to Work copy for the runner's HTTP checks: 'saved' saves a
 * heading and both paragraphs, 'no-second' empties the second paragraph,
 * 'blank' blanks the heading and both paragraphs, and 'default' removes all
 * three settings. Since 2.7.0 the copy is a neutral fixture, 'no-second' and
 * 'blank' save a heading and first paragraph of their own, since the theme
 * ships none, and 'blank' blanks the heading only: with a blank heading, as
 * with nothing saved, no section prints.
 */
function proof_seo_fixture_open_to_work( $state ) {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['build_notes'] ) ) {
		throw new RuntimeException( 'Expected the Build Notes state.' );
	}
	$states = array(
		'saved'     => array( 'Fixture Section Heading', 'First saved paragraph.', 'Second saved paragraph.' ),
		'no-second' => array( 'Fixture Section Heading', 'First saved paragraph.', '' ),
		'blank'     => array( ' ', 'First saved paragraph.', "\n" ),
		'default'   => array( null, null, null ),
	);
	if ( ! isset( $states[ $state ] ) ) {
		throw new RuntimeException( 'Unknown Open to Work state.' );
	}
	foreach ( array( 'heading', 'first_paragraph', 'second_paragraph' ) as $index => $field ) {
		$value = $states[ $state ][ $index ];
		if ( null === $value ) {
			remove_theme_mod( 'proof_open_to_work_' . $field );
		} else {
			set_theme_mod( 'proof_open_to_work_' . $field, $value );
		}
	}
	return proof_get_open_to_work_copy();
}

/**
 * 2.6.0: Follow's YouTube slot, right after LinkedIn. In real WordPress the
 * Customizer registers every slot's label and URL as theme mods, with the
 * slot's default, the sanitize callbacks every slot uses, and controls
 * numbered in slot order: YouTube is Link 5, after LinkedIn's Link 4, and
 * Contact and Facebook follow as Link 6 and 7. Then the runner's state is
 * saved through the Customizer, as an administrator saves it: 'saved' saves
 * a URL and a label, 'blank' saves an empty URL, which hides the link, and
 * 'default' removes both. Returns the homepage's Follow links as the theme
 * reads them back.
 */
function proof_seo_fixture_follow( $state ) {
	$states = array(
		'saved'   => array( 'url' => 'https://video.example/@proof-fixture', 'label' => 'Fixture Videos' ),
		'blank'   => array( 'url' => '', 'label' => null ),
		'default' => array( 'url' => null, 'label' => null ),
	);
	if ( ! isset( $states[ $state ] ) ) {
		throw new RuntimeException( 'Unknown Follow state.' );
	}
	$checks = 0;
	$check  = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Follow: ' . $message ); }
		$checks++;
	};
	require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
	$customizer = new WP_Customize_Manager();
	proof_customize_register( $customizer );
	$defaults = proof_get_identity_social_defaults();
	$slots    = array( 'microblog', 'x', 'github', 'linkedin', 'youtube', 'contact', 'facebook' );
	$check( $slots === array_keys( $defaults ), 'seven slots, YouTube right after LinkedIn' );
	$check( array( 'label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/in/lunsfordjim/' ) === $defaults['linkedin'] && array( 'label' => 'YouTube', 'url' => 'https://www.youtube.com/@jimlunsford' ) === $defaults['youtube'], 'LinkedIn and YouTube default to Jim\'s profile and channel' );
	$controls = array_keys( $customizer->controls() );
	$ids      = array();
	foreach ( $slots as $index => $slot ) {
		foreach ( array( 'label' => array( 'text', 'proof_sanitize_text_input', 'Link %d label' ), 'url' => array( 'url', 'proof_sanitize_url_input', 'Link %d URL' ) ) as $field => list( $type, $sanitizer, $label ) ) {
			$id      = 'proof_identity_social_' . $slot . '_' . $field;
			$ids[]   = $id;
			$setting = $customizer->get_setting( $id );
			$control = $customizer->get_control( $id );
			$check( $setting && $defaults[ $slot ][ $field ] === $setting->default && $sanitizer === $setting->sanitize_callback && 'theme_mod' === $setting->type, $id . ' is a theme mod with its default, sanitized by ' . $sanitizer );
			$check( $control && 'proof_identity_social' === $control->section && $type === $control->type && sprintf( $label, $index + 1 ) === $control->label, $id . ' has a ' . $type . ' control labeled ' . sprintf( $label, $index + 1 ) );
		}
	}
	$check( $ids === array_slice( $controls, (int) array_search( $ids[0], $controls, true ), count( $ids ) ), 'the slots\' controls in slot order, each label before its URL' );
	$user   = get_current_user_id();
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ids' ) );
	$check( ! empty( $admins ), 'the disposable site has an administrator' );
	wp_set_current_user( (int) $admins[0] );
	foreach ( $states[ $state ] as $field => $value ) {
		$id = 'proof_identity_social_youtube_' . $field;
		if ( null === $value ) {
			remove_theme_mod( $id );
			$mods = get_theme_mods();
			$check( ! is_array( $mods ) || ! array_key_exists( $id, $mods ), $id . ' removed' );
		} else {
			$customizer->set_post_value( $id, $value );
			$customizer->get_setting( $id )->save();
			$check( $value === get_theme_mod( $id ), $id . ' saved through the Customizer as ' . ( '' === $value ? 'an empty string' : $value ) );
		}
	}
	wp_set_current_user( $user );
	$links = array_map( function( $link ) { return array( $link['label'], $link['url'] ); }, proof_get_identity_social_links() );
	return array( 'checks' => $checks, 'links' => $links );
}

/** Remove the Build Notes posts, tags, résumé page and theme settings. */
function proof_seo_fixture_build_notes_cleanup() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( empty( $fixture['build_notes'] ) ) {
		throw new RuntimeException( 'Expected the Build Notes state.' );
	}
	$ids = $fixture['build_notes']['posts'];
	if ( ! empty( $fixture['build_notes']['page'] ) ) {
		$ids[] = $fixture['build_notes']['page'];
	}
	foreach ( $ids as $id ) {
		if ( ! wp_delete_post( $id, true ) ) {
			throw new RuntimeException( 'Could not remove a disposable Build Notes post.' );
		}
	}
	foreach ( $fixture['build_notes']['tags'] as $term_id ) {
		if ( true !== wp_delete_term( $term_id, 'post_tag' ) ) {
			throw new RuntimeException( 'Could not remove a disposable Build Notes tag.' );
		}
	}
	foreach ( array_merge( $fixture['build_notes']['mods'], array( 'proof_open_to_work_heading', 'proof_open_to_work_first_paragraph', 'proof_open_to_work_second_paragraph' ) ) as $id ) {
		remove_theme_mod( $id );
	}
	$mods = get_theme_mods();
	$left = array_filter( array_keys( is_array( $mods ) ? $mods : array() ), function( $id ) { return preg_match( '/^proof_(open_to_work_|project_\w+_(notes_tag|status)$)/', $id ); } );
	$tags = get_terms( array( 'taxonomy' => 'post_tag', 'include' => array_values( $fixture['build_notes']['tags'] ), 'hide_empty' => false, 'fields' => 'ids' ) );
	unset( $fixture['build_notes'] );
	update_option( 'proof_seo_fixture', $fixture );
	return array( 'status' => array() === $left && array() === $tags ? 'PASS' : 'FAIL' );
}

/**
 * 2.5.0: real-WordPress checks of the fifth project card and each card's
 * Position, run with the Build Notes state in place: four synthetic cards,
 * card one's notes tag with published posts. The Customizer has the fifth
 * card's settings and controls, numbered 5, and a Position select right after
 * each Show Card; every sanitize_callback that names a core function directly
 * takes one parameter; and the Projects page's writing category slug, saved
 * empty through the Customizer, stores an empty string. Then the fifth card is
 * filled in, with a notes tag on two published posts, for the runner's HTTP
 * checks of each order (proof_seo_fixture_card_order_state()).
 * proof_seo_fixture_card_order_cleanup() removes it all.
 */
function proof_seo_fixture_card_order() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['build_notes'] ) || ! empty( $fixture['card_order'] ) ) {
		throw new RuntimeException( 'Expected the Build Notes state without card order state.' );
	}
	$checks = 0;
	$check  = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Card order: ' . $message ); }
		$checks++;
	};
	$render = function( $slug, $args = array() ) {
		ob_start();
		get_template_part( $slug, null, $args );
		return ob_get_clean();
	};
	$links = function( $html ) {
		$document = new DOMDocument();
		libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>' );
		libxml_clear_errors();
		return array_map( function( $link ) { return array( trim( $link->textContent ), $link->getAttribute( 'href' ), $link->getAttribute( 'aria-label' ) ); }, iterator_to_array( ( new DOMXPath( $document ) )->query( '//p[@class="proof-project-card-links"]/a' ) ) );
	};
	$keys = array( 'bonumark_stream', 'carceris', 'bonumark', 'capsarium', 'fifth' );
	$check( $keys === array_keys( proof_get_project_card_defaults() ) && $keys === array_keys( proof_get_project_cards() ), 'five cards, the fifth after the four, and with no position saved, key order' );
	$check( array( 'bonumark_stream', 'carceris', 'bonumark', 'capsarium' ) === array_keys( proof_get_visible_project_cards() ), 'the empty fifth slot is not shown' );

	// Settings: every card's, the fifth's numbered 5, with Position right after Show Card.
	require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
	$customizer = new WP_Customize_Manager();
	proof_customize_register( $customizer );
	$controls = array_keys( $customizer->controls() );
	$fields   = array(
		'enabled'     => array( 'Show Card %d', 'checkbox', 'proof_sanitize_checkbox_input' ),
		'position'    => array( 'Card %d position', 'select', 'proof_sanitize_card_position_input' ),
		'title'       => array( 'Card %d title', 'text', 'proof_sanitize_text_input' ),
		'status'      => array( 'Card %d status', 'text', 'proof_sanitize_text_input' ),
		'description' => array( 'Card %d description', 'textarea', 'proof_sanitize_rich_text_input' ),
		'link_label'  => array( 'Card %d link label', 'text', 'proof_sanitize_text_input' ),
		'url'         => array( 'Card %d URL', 'url', 'proof_sanitize_url_input' ),
		'source_url'  => array( 'Card %d source URL', 'url', 'proof_sanitize_url_input' ),
		'notes_tag'   => array( 'Card %d Build Notes tag', 'text', 'proof_sanitize_slug_input' ),
	);
	$number = 0;
	foreach ( proof_get_project_card_defaults() as $key => $default ) {
		$number++;
		$ids = array_map( function( $field ) use ( $key ) { return 'proof_project_' . $key . '_' . $field; }, array_keys( $fields ) );
		$check( $ids === array_slice( $controls, (int) array_search( $ids[0], $controls, true ), count( $ids ) ), 'card ' . $number . ': its controls in order, Position right after Show Card ' . $number );
		foreach ( $fields as $field => list( $label, $type, $sanitizer ) ) {
			$id      = 'proof_project_' . $key . '_' . $field;
			$setting = $customizer->get_setting( $id );
			$control = $customizer->get_control( $id );
			$value   = 'position' === $field ? '' : ( 'enabled' === $field ? ! empty( $default['enabled'] ) : $default[ $field ] );
			$check( $setting && $value === $setting->default && $sanitizer === $setting->sanitize_callback && 'theme_mod' === $setting->type, $id . ' is a theme mod with its default, sanitized by ' . $sanitizer );
			$check( $control && 'proof_projects_cards' === $control->section && $type === $control->type && sprintf( $label, $number ) === $control->label, $id . ' has a ' . $type . ' control labeled ' . sprintf( $label, $number ) );
		}
		$check( array( '' => '—', 1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5' ) === $customizer->get_control( 'proof_project_' . $key . '_position' )->choices, 'card ' . $number . ' position: a dash for none, then 1 to 5' );
	}
	$position = $customizer->get_setting( 'proof_project_fifth_position' );
	$check( 1 === $position->sanitize( '1' ) && 5 === $position->sanitize( ' 5 ' ) && '' === $position->sanitize( '' ) && '' === $position->sanitize( '6' ) && '' === $position->sanitize( '0' ) && '' === $position->sanitize( 'first' ), 'Position saves a whole number from 1 to 5, or an empty string' );

	// Every sanitize_callback that names a core function directly takes one
	// parameter, so the setting WordPress passes as a second argument can
	// never come back as the value.
	$direct = array();
	foreach ( $customizer->settings() as $id => $setting ) {
		$callback = $setting->sanitize_callback;
		$check( 0 === strpos( $id, 'proof_' ) && is_string( $callback ) && function_exists( $callback ), $id . ' is sanitized by a named function' );
		if ( 0 !== strpos( $callback, 'proof_' ) ) {
			$direct[ $callback ] = ( new ReflectionFunction( $callback ) )->getNumberOfParameters();
		}
	}
	$check( array() !== $direct && array( 1 ) === array_values( array_unique( $direct ) ), 'every core function named directly as a sanitize_callback takes one parameter: ' . implode( ', ', array_keys( $direct ) ) );
	$check( 3 === ( new ReflectionFunction( 'sanitize_title' ) )->getNumberOfParameters() && 2 === ( new ReflectionFunction( 'esc_url_raw' ) )->getNumberOfParameters() && ! isset( $direct['sanitize_title'] ) && ! isset( $direct['esc_url_raw'] ), 'sanitize_title() and esc_url_raw(), which take more, are only called through theme wrappers' );

	// The Projects page's writing category slug, saved empty through the
	// Customizer as an administrator would: an empty string, not the setting.
	$slug = $customizer->get_setting( 'proof_projects_writing_category_slug' );
	$check( $slug && 'proof_sanitize_slug_input' === $slug->sanitize_callback && 'projects' === $slug->default, 'proof_projects_writing_category_slug is sanitized by proof_sanitize_slug_input()' );
	$check( '' === $slug->sanitize( '' ) && '' === $slug->sanitize( '!!!' ) && 'project-notes' === $slug->sanitize( ' Project Notes ' ) && 'projects' === $slug->sanitize( 'projects' ), 'the category slug saves a slug, or an empty string' );
	$check( $slug === sanitize_title( '', $slug ), 'control: sanitize_title() itself returns the setting it is given for an empty value' );
	$mods     = get_theme_mods();
	$original = is_array( $mods ) && array_key_exists( 'proof_projects_writing_category_slug', $mods ) ? array( $mods['proof_projects_writing_category_slug'] ) : array();
	$fixture['card_order'] = array( 'mods' => array(), 'category_slug' => $original, 'tag' => 0 );
	update_option( 'proof_seo_fixture', $fixture );
	$user   = get_current_user_id();
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ids' ) );
	$check( ! empty( $admins ), 'the disposable site has an administrator' );
	wp_set_current_user( (int) $admins[0] );
	$customizer->set_post_value( 'proof_projects_writing_category_slug', '' );
	$slug->save();
	$check( '' === get_theme_mod( 'proof_projects_writing_category_slug' ) && 'projects' === proof_get_projects_writing_category_slug(), 'saved empty through the Customizer, the category slug stores an empty string, and Projects still lists the projects category' );
	$customizer->set_post_value( 'proof_project_fifth_position', '1' );
	$position->save();
	$check( 1 === get_theme_mod( 'proof_project_fifth_position' ) && 1 === proof_get_project_card_position( 'fifth' ), 'Position saved through the Customizer from the select\'s text: the number 1' );
	wp_set_current_user( $user );
	$original ? set_theme_mod( 'proof_projects_writing_category_slug', $original[0] ) : remove_theme_mod( 'proof_projects_writing_category_slug' );
	$mods = get_theme_mods();
	$check( ( $original ? array( 'proof_projects_writing_category_slug' => $original[0] ) : array() ) === array_intersect_key( is_array( $mods ) ? $mods : array(), array( 'proof_projects_writing_category_slug' => true ) ), 'the category slug is restored' );
	remove_theme_mod( 'proof_project_fifth_position' );

	// The fifth card, filled in and saved as every card is, with a notes tag
	// on two published Projects posts.
	$term = wp_insert_term( 'Proof fifth notes', 'post_tag', array( 'slug' => 'proof-fifth-notes' ) );
	if ( is_wp_error( $term ) ) {
		throw new RuntimeException( $term->get_error_message() );
	}
	$fixture['card_order']['tag'] = (int) $term['term_id'];
	update_option( 'proof_seo_fixture', $fixture );
	foreach ( array( 'project-fixture-3', 'project-fixture-4' ) as $path ) {
		$post = get_page_by_path( $path, OBJECT, 'post' );
		if ( ! $post || 'publish' !== $post->post_status || is_wp_error( wp_set_post_terms( $post->ID, array( (int) $term['term_id'] ), 'post_tag', true ) ) ) {
			throw new RuntimeException( 'Could not tag ' . $path );
		}
	}
	$fifth = array(
		'enabled'     => true,
		'title'       => 'Fixture Fifth Project',
		'description' => 'A synthetic fifth project, new in 2.5.0, with every field filled in.',
		'link_label'  => '',
		'url'         => 'https://fifth.example/',
		'source_url'  => 'https://github.com/proof-fixture/fifth-project',
		'notes_tag'   => 'Proof Fifth Notes',
		'status'      => 'v0.1.0 · December 2026',
	);
	foreach ( $fifth as $field => $value ) {
		$id = 'proof_project_fifth_' . $field;
		set_theme_mod( $id, $customizer->get_setting( $id )->sanitize( $value ) );
		$fixture['card_order']['mods'][] = $id;
	}
	update_option( 'proof_seo_fixture', $fixture );
	$cards = proof_get_project_cards();
	$check( array( 'proof-fifth-notes', 'https://fifth.example/' ) === array( $cards['fifth']['notes_tag'], $cards['fifth']['url'] ) && $keys === array_keys( proof_get_visible_project_cards() ), 'the fifth card reads its settings; shown with no position, it is last' );
	$notes_url = get_term_link( (int) $term['term_id'], 'post_tag' );
	$check( array(
		array( 'Visit Site', 'https://fifth.example/', 'Visit Site: Fixture Fifth Project' ),
		array( 'Source', 'https://github.com/proof-fixture/fifth-project', 'Source: Fixture Fifth Project' ),
		array( 'Build Notes', $notes_url, 'Build Notes: Fixture Fifth Project' ),
	) === $links( $render( 'template-parts/projects/card-links', array( 'card' => $cards['fifth'] ) ) ), 'the fifth card links Visit Site, Source and Build Notes, with accessible names' );
	$check( "<p class=\"proof-project-card-status\">v0.1.0 · December 2026</p>\n" === $render( 'template-parts/projects/card-status', array( 'card' => $cards['fifth'] ) ), 'the fifth card\'s status line' );
	$check( 'Build Notes: Fixture Fifth Project' === proof_get_build_notes_title( proof_get_build_notes_card( get_term( (int) $term['term_id'], 'post_tag' ) ) ), 'the fifth card\'s notes tag is its Build Notes' );
	return array(
		'checks' => $checks,
		'status' => 'PASS',
		'direct' => $direct,
		'tag'    => $notes_url,
		'posts'  => get_posts( array( 'tag_id' => (int) $term['term_id'], 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids' ) ),
	);
}

/**
 * 2.5.0: save the card positions of one order for the runner's HTTP checks,
 * with the fifth card shown unless the state hides it. Returns the order of
 * every card and of the cards shown.
 */
function proof_seo_fixture_card_order_state( $state ) {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['card_order'] ) ) {
		throw new RuntimeException( 'Expected the card order state.' );
	}
	$states = array(
		'fifth-last'         => array( array(), true ),
		'fifth-first'        => array( array( 'fifth' => '1' ), true ),
		'fifth-third'        => array( array( 'fifth' => '3' ), true ),
		'tie'                => array( array( 'fifth' => '1', 'capsarium' => '1' ), true ),
		'card-one-third'     => array( array( 'bonumark_stream' => '3' ), true ),
		'fifth-first-hidden' => array( array( 'fifth' => '1' ), false ),
	);
	if ( ! isset( $states[ $state ] ) ) {
		throw new RuntimeException( 'Unknown card order state.' );
	}
	foreach ( array_keys( proof_get_project_card_defaults() ) as $key ) {
		remove_theme_mod( 'proof_project_' . $key . '_position' );
	}
	foreach ( $states[ $state ][0] as $key => $position ) {
		set_theme_mod( 'proof_project_' . $key . '_position', proof_sanitize_card_position_input( $position ) );
	}
	set_theme_mod( 'proof_project_fifth_enabled', $states[ $state ][1] );
	return array(
		'order' => array_keys( proof_get_project_cards() ),
		'shown' => array_keys( proof_get_visible_project_cards() ),
	);
}

/** Remove the fifth card, every position, and the fifth card's notes tag. */
function proof_seo_fixture_card_order_cleanup() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( empty( $fixture['card_order'] ) ) {
		throw new RuntimeException( 'Expected the card order state.' );
	}
	foreach ( $fixture['card_order']['mods'] as $id ) {
		remove_theme_mod( $id );
	}
	foreach ( array_keys( proof_get_project_card_defaults() ) as $key ) {
		remove_theme_mod( 'proof_project_' . $key . '_position' );
	}
	if ( $fixture['card_order']['tag'] && true !== wp_delete_term( $fixture['card_order']['tag'], 'post_tag' ) ) {
		throw new RuntimeException( 'Could not remove the disposable fifth notes tag.' );
	}
	$mods = get_theme_mods();
	$mods = is_array( $mods ) ? $mods : array();
	$left = array_filter( array_keys( $mods ), function( $id ) { return preg_match( '/^proof_project_(fifth_\w+|\w+_position)$/', $id ); } );
	$slug = $fixture['card_order']['category_slug'] === ( array_key_exists( 'proof_projects_writing_category_slug', $mods ) ? array( $mods['proof_projects_writing_category_slug'] ) : array() );
	$tag  = $fixture['card_order']['tag'] ? get_term( $fixture['card_order']['tag'], 'post_tag' ) : null;
	unset( $fixture['card_order'] );
	update_option( 'proof_seo_fixture', $fixture );
	return array( 'status' => array() === $left && $slug && ! $tag instanceof WP_Term ? 'PASS' : 'FAIL' );
}

/**
 * 2.5.0: render with another installed theme, so the runner can compare the
 * candidate's pages with the previous release's (Proof 2.4.0 in 2.5.0, 2.5.0
 * in 2.5.1, 2.5.1 in 2.5.2, 2.5.2 in 2.6.0, 2.6.0 in 2.7.0, 2.7.0 since
 * 2.8.0) in the same database. Only the template, stylesheet and theme mods
 * options change; no theme switch hooks run. The release gets the
 * candidate's saved settings and, since 2.7.0, each setting whose default
 * the candidate changes and has not saved, as saved (since 2.8.0
 * proof_seo_fixture_2_8_0_defaults()). 'proof' makes the candidate active
 * again and removes the copied mods.
 */
function proof_seo_fixture_use_theme( $slug ) {
	if ( ! in_array( $slug, array( 'proof', 'proof-2-7-0' ), true ) || ! wp_get_theme( $slug )->exists() ) {
		throw new RuntimeException( 'Unknown fixture theme ' . $slug );
	}
	if ( 'proof' === $slug ) {
		delete_option( 'theme_mods_proof-2-7-0' );
	} else {
		$mods = get_option( 'theme_mods_proof' );
		update_option( 'theme_mods_' . $slug, ( is_array( $mods ) ? $mods : array() ) + proof_seo_fixture_2_8_0_defaults() );
	}
	update_option( 'template', $slug );
	update_option( 'stylesheet', $slug );
	return array( 'stylesheet' => get_option( 'stylesheet' ), 'version' => wp_get_theme( $slug )->get( 'Version' ) );
}

/**
 * 2.8.0: the new default of each setting whose default 2.8.0 changes, as
 * JimLunsford.com shows that copy since December 18, 2026: the homepage's
 * Start Here slots, the Projects page's Start Here address and the Bonumark
 * Stream card's description, which the hidden Bonumark card shares since
 * 2.8.0. The runner gives them to Proof 2.7.0 as saved
 * settings (proof_seo_fixture_use_theme()), so the release prints what the
 * candidate must print with nothing saved. A slot the site hides is saved
 * with an empty URL, as the site saves it. Why I Build This Way's address is
 * the one its post has on this site, as the candidate's defaults find it.
 * Call it while the candidate is the active theme.
 */
function proof_seo_fixture_2_8_0_defaults() {
	return array(
		'proof_identity_destination_microblog_url'               => '',
		'proof_identity_destination_the_work_title'              => 'Why I Build This Way',
		'proof_identity_destination_the_work_description'        => 'Why I build web apps, browser games, and publishing software, and the reason behind each project.',
		'proof_identity_destination_the_work_url'                => proof_get_post_url_by_path( 'why-i-build-this-way' ),
		'proof_identity_destination_articles_url'                => '',
		'proof_identity_destination_projects_url'                => '',
		'proof_identity_destination_law_enforcement_url'         => '',
		'proof_identity_destination_core_frameworks_description' => 'The PERIOD Code, How to Rebuild Yourself, The Discipline Loop, and Pure Execution Mode, four systems for values, rebuilding, reinforcement, and execution.',
		'proof_identity_destination_book_url'                    => '',
		'proof_identity_destination_about_title'                 => 'About Jim Lunsford',
		'proof_identity_destination_contact_url'                 => '',
		'proof_projects_start_here_url'                          => proof_get_post_url_by_path( 'why-i-build-this-way' ),
		'proof_project_bonumark_stream_description'              => 'A microblog and short-form publishing platform for people who want their posts, photos, and notes on a site they control, not trapped inside social networks.',
		'proof_project_bonumark_description'                     => 'A microblog and short-form publishing platform for people who want their posts, photos, and notes on a site they control, not trapped inside social networks.',
	);
}

/**
 * 2.8.0: Build Activity in real WordPress. A must-use plugin defines
 * PROOF_GITHUB_TOKEN while the option proof_seo_fixture_github says so, and
 * stands in for GitHub: every request to api.github.com is answered here,
 * never sent. The token is a fixture string, not a secret, and each request
 * is recorded without it: only whether the Authorization header held it, and
 * whether anything else did. The answer is built from the request: for each
 * span of the contribution calendar asked for, every day in it, with a count
 * that follows from its date; for each repository asked for, the data
 * tests/build-activity/answer.json has for it. proof-fixture/private-repo
 * answers as private, so the theme must drop it. In 'http-502' mode GitHub
 * answers HTTP 502.
 *
 * States, in the runner's order:
 * - 'install': the plugin, with the token off.
 * - 'settings': the Customizer's Build Activity section, settings and
 *   controls; then, as an administrator, the username and a start date 120
 *   days back saved through it, and a fifth card linking the private
 *   repository.
 * - 'token': the token on.
 * - 'fetch': the cron event's fetch, answered.
 * - 'order' and 'order-reset': card four at position 1, then without it.
 * - 'fail': the cron event's fetch, answered with HTTP 502.
 * - 'year' and 'year-reset': the start date removed, so the graph is the
 *   last 12 months, and the cron event's fetch, answered; then the start
 *   date saved again and fetched again.
 * - 'no-token': the token off again.
 * - 'report': nothing changes.
 * - 'cleanup': everything above removed.
 *
 * Each returns what the runner checks: the state's checks, the cron event,
 * the requests GitHub got, and what is saved.
 */
function proof_seo_fixture_build_activity( $state ) {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || ( 'install' === $state ) === ! empty( $fixture['build_activity'] ) ) {
		throw new RuntimeException( 'Expected the fixture ' . ( 'install' === $state ? 'without' : 'with' ) . ' the Build Activity state.' );
	}
	$checks = 0;
	$check  = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Build Activity: ' . $message ); }
		$checks++;
	};
	$plugin  = WPMU_PLUGIN_DIR . '/proof-fixture-github.php';
	$github  = function( $changes ) {
		update_option( 'proof_seo_fixture_github', array_merge( (array) get_option( 'proof_seo_fixture_github', array() ), $changes ), false );
	};
	$fifth   = array( 'enabled' => true, 'title' => 'Fixture Private Project', 'description' => 'A synthetic card whose GitHub Source link names a private repository.', 'source_url' => 'https://github.com/proof-fixture/private-repo' );
	$log     = '';
	$saved   = get_option( 'proof_build_activity', null );
	$counted = count( (array) get_option( 'proof_seo_fixture_github_requests', array() ) );
	$result  = array();
	if ( 'install' === $state ) {
		$check( ! file_exists( $plugin ) && ! defined( 'PROOF_GITHUB_TOKEN' ) && false === get_option( 'proof_build_activity' ) && false === get_option( 'proof_build_activity_status' ), 'nothing of Build Activity exists before the fixture' );
		$check( '' === get_theme_mod( 'proof_build_activity_username', '' ) && '' === get_theme_mod( 'proof_build_activity_start_date', '' ) && ! proof_build_activity_is_enabled(), 'nothing is saved, so the block is off' );
		wp_mkdir_p( WPMU_PLUGIN_DIR );
		file_put_contents( $plugin, <<<'PHP'
<?php
// Proof 2.8.0's HTTP fixture: PROOF_GITHUB_TOKEN while the fixture turns it
// on, and a stand-in for GitHub that answers every request to it here.
$proof_fixture_github = get_option( 'proof_seo_fixture_github' );
if ( is_array( $proof_fixture_github ) && ! empty( $proof_fixture_github['token'] ) && ! defined( 'PROOF_GITHUB_TOKEN' ) ) {
	define( 'PROOF_GITHUB_TOKEN', 'proof_fixture_token_not_a_secret' );
}
unset( $proof_fixture_github );
add_filter( 'pre_http_request', function ( $answer, $args, $url ) {
	if ( 0 !== strpos( (string) wp_parse_url( $url, PHP_URL_HOST ) . '/', 'api.github.com/' ) ) {
		return $answer;
	}
	$token   = defined( 'PROOF_GITHUB_TOKEN' ) ? PROOF_GITHUB_TOKEN : 'proof_fixture_token_not_a_secret';
	$headers = isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array();
	$body    = isset( $args['body'] ) && is_string( $args['body'] ) ? $args['body'] : '';
	$others  = $headers;
	unset( $others['Authorization'] );
	$request = json_decode( $body, true );
	$records = (array) get_option( 'proof_seo_fixture_github_requests', array() );
	$records[] = array(
		'url'                 => $url,
		'method'              => isset( $args['method'] ) ? $args['method'] : '',
		'headers'             => array_keys( $headers ),
		'other_headers'       => $others,
		'authorization'       => defined( 'PROOF_GITHUB_TOKEN' ) && isset( $headers['Authorization'] ) && 'bearer ' . PROOF_GITHUB_TOKEN === $headers['Authorization'],
		'token_elsewhere'     => false !== strpos( $url . $body . wp_json_encode( $others ), $token ),
		'timeout'             => isset( $args['timeout'] ) ? $args['timeout'] : null,
		'redirection'         => isset( $args['redirection'] ) ? $args['redirection'] : null,
		'limit_response_size' => isset( $args['limit_response_size'] ) ? $args['limit_response_size'] : null,
		'query'               => is_array( $request ) && isset( $request['query'] ) ? $request['query'] : null,
		'variables'           => is_array( $request ) && isset( $request['variables'] ) ? $request['variables'] : null,
	);
	update_option( 'proof_seo_fixture_github_requests', $records, false );
	$fixture = get_option( 'proof_seo_fixture_github' );
	$mode    = is_array( $fixture ) && isset( $fixture['mode'] ) ? $fixture['mode'] : 'offline';
	if ( 'http-502' === $mode ) {
		return array( 'headers' => array(), 'body' => '{"message":"Bad Gateway"}', 'response' => array( 'code' => 502, 'message' => 'Bad Gateway' ), 'cookies' => array(), 'filename' => null );
	}
	if ( 'answer' !== $mode || ! is_array( $request ) || ! isset( $request['variables'] ) || ! is_array( $request['variables'] ) ) {
		return new WP_Error( 'proof_fixture_offline', 'The fixture sends nothing to GitHub.' );
	}
	$variables = $request['variables'];
	$levels    = array( 'NONE', 'FIRST_QUARTILE', 'SECOND_QUARTILE', 'THIRD_QUARTILE', 'THIRD_QUARTILE', 'FOURTH_QUARTILE' );
	$user      = array( 'login' => 'proof-fixture' );
	for ( $index = 0; isset( $variables[ 'from' . $index ], $variables[ 'to' . $index ] ); $index++ ) {
		$weeks = array();
		$week  = array();
		$last  = new DateTimeImmutable( substr( $variables[ 'to' . $index ], 0, 10 ) );
		for ( $day = new DateTimeImmutable( substr( $variables[ 'from' . $index ], 0, 10 ) ); $day <= $last; $day = $day->modify( '+1 day' ) ) {
			if ( $week && '0' === $day->format( 'w' ) ) {
				$weeks[] = array( 'contributionDays' => $week );
				$week    = array();
			}
			$count  = max( 0, hexdec( substr( md5( $day->format( 'Y-m-d' ) ), 0, 2 ) ) % 9 - 3 );
			$week[] = array( 'date' => $day->format( 'Y-m-d' ), 'contributionCount' => $count, 'contributionLevel' => $levels[ $count ] );
		}
		if ( $week ) {
			$weeks[] = array( 'contributionDays' => $week );
		}
		$user[ 'c' . $index ] = array( 'contributionCalendar' => array( 'weeks' => $weeks ) );
	}
	$answer = json_decode( file_get_contents( WP_CONTENT_DIR . '/themes/proof/tests/build-activity/answer.json' ), true );
	$repos  = array();
	foreach ( $answer['data'] as $key => $value ) {
		if ( preg_match( '/^r(\d+)$/', $key, $match ) && is_array( $value ) ) {
			$repos[ strtolower( $value['nameWithOwner'] ) ] = array( $value, $answer['data'][ 'm' . $match[1] ] );
		}
	}
	$data = array( 'user' => $user );
	for ( $index = 0; isset( $variables[ 'owner' . $index ], $variables[ 'name' . $index ] ); $index++ ) {
		$key                  = strtolower( $variables[ 'owner' . $index ] . '/' . $variables[ 'name' . $index ] );
		$data[ 'r' . $index ] = isset( $repos[ $key ] ) ? $repos[ $key ][0] : null;
		$data[ 'm' . $index ] = isset( $repos[ $key ] ) ? $repos[ $key ][1] : array( 'issueCount' => 0 );
	}
	return array( 'headers' => array( 'content-type' => 'application/json' ), 'body' => wp_json_encode( array( 'data' => $data ) ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );
PHP
		);
		update_option( 'proof_seo_fixture_github', array( 'token' => false, 'mode' => 'offline' ), false );
		update_option( 'proof_seo_fixture_github_requests', array(), false );
		$fixture['build_activity'] = array( 'mods' => array() );
		update_option( 'proof_seo_fixture', $fixture );
	} elseif ( 'settings' === $state ) {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$customizer = new WP_Customize_Manager();
		proof_customize_register( $customizer );
		$section  = $customizer->get_section( 'proof_projects_build_activity' );
		$controls = array_keys( $customizer->controls() );
		$check( $section && 'Projects Page: Build Activity' === $section->title && false !== strpos( $section->description, 'PROOF_GITHUB_TOKEN' ) && false !== strpos( $section->description, 'read-only access to public repositories' ), 'the section Projects Page: Build Activity names the constant and the token it holds' );
		$check( $customizer->get_section( 'proof_projects_cards' )->priority < $section->priority && $section->priority < $customizer->get_section( 'proof_projects_writing' )->priority, 'the section sits between Projects Page: Cards and Projects Page: Writing' );
		foreach ( array( 'proof_build_activity_username' => array( 'proof_sanitize_github_username_input', 'text', 'GitHub Username' ), 'proof_build_activity_start_date' => array( 'proof_sanitize_date_input', 'date', 'Start Date' ) ) as $id => list( $sanitizer, $type, $label ) ) {
			$setting = $customizer->get_setting( $id );
			$control = $customizer->get_control( $id );
			$check( $setting && '' === $setting->default && $sanitizer === $setting->sanitize_callback && 'theme_mod' === $setting->type, $id . ' is a theme mod, empty by default, sanitized by ' . $sanitizer );
			$check( $control && 'proof_projects_build_activity' === $control->section && $type === $control->type && $label === $control->label, $id . ' has a ' . $type . ' control labeled ' . $label );
		}
		$check( array( 'proof_build_activity_username', 'proof_build_activity_start_date' ) === array_values( array_filter( $controls, function( $id ) { return 0 === strpos( $id, 'proof_build_activity_' ); } ) ), 'the username control, then the start date control' );
		$username = $customizer->get_setting( 'proof_build_activity_username' );
		$start    = $customizer->get_setting( 'proof_build_activity_start_date' );
		$check( 'proof-fixture' === $username->sanitize( ' proof-fixture ' ) && '' === $username->sanitize( 'two words' ) && '' === $username->sanitize( '-proof' ) && '' === $username->sanitize( '<b>proof</b>' ), 'the username saves a GitHub username, or an empty string' );
		$check( '2026-08-02' === $start->sanitize( '2026-08-02' ) && '' === $start->sanitize( '2026-02-30' ) && '' === $start->sanitize( 'August 2, 2026' ), 'the start date saves a real YYYY-MM-DD date, or an empty string' );
		$user   = get_current_user_id();
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ids' ) );
		$check( ! empty( $admins ), 'the disposable site has an administrator' );
		wp_set_current_user( (int) $admins[0] );
		$day = ( new DateTimeImmutable( 'now', proof_get_build_activity_timezone() ) )->modify( '-120 days' )->format( 'Y-m-d' );
		foreach ( array( 'proof_build_activity_username' => ' proof-fixture ', 'proof_build_activity_start_date' => $day ) as $id => $value ) {
			$customizer->set_post_value( $id, $value );
			$customizer->get_setting( $id )->save();
		}
		wp_set_current_user( $user );
		$check( 'proof-fixture' === get_theme_mod( 'proof_build_activity_username' ) && $day === get_theme_mod( 'proof_build_activity_start_date' ), 'the username and start date saved through the Customizer' );
		foreach ( $fifth as $field => $value ) {
			set_theme_mod( 'proof_project_fifth_' . $field, $value );
		}
		$fixture['build_activity']['mods']  = array_merge( array( 'proof_build_activity_username', 'proof_build_activity_start_date' ), array_map( function( $field ) { return 'proof_project_fifth_' . $field; }, array_keys( $fifth ) ) );
		$fixture['build_activity']['start'] = $day;
		update_option( 'proof_seo_fixture', $fixture );
		$check( array( 'bonumark_stream' => 'proof-fixture/web-application', 'carceris' => 'proof-fixture/browser-game', 'capsarium' => 'proof-fixture/wordpress-plugin', 'fifth' => 'proof-fixture/private-repo' ) === array_map( function( $project ) { return $project['repo']; }, proof_get_build_activity_projects() ), 'the cards with a GitHub Source link, in the cards\' order: the card without one is left out' );
		$check( ! proof_build_activity_is_enabled() && false === proof_build_activity_fetch(), 'a username but no token: off, and a fetch asks GitHub nothing' );
		$result['start'] = $day;
	} elseif ( 'token' === $state || 'no-token' === $state ) {
		$github( array( 'token' => 'token' === $state ) );
	} elseif ( 'fetch' === $state || 'fail' === $state ) {
		$check( defined( 'PROOF_GITHUB_TOKEN' ) && proof_build_activity_is_enabled(), 'a username and the token: on' );
		$github( array( 'mode' => 'fetch' === $state ? 'answer' : 'http-502' ) );
		$log = tempnam( get_temp_dir(), 'proof-build-activity-log-' );
		ini_set( 'error_log', $log );
		// As WordPress cron runs it: the event's hook, with no arguments.
		do_action( 'proof_build_activity_fetch' );
		ini_restore( 'error_log' );
		$github( array( 'mode' => 'offline' ) );
	} elseif ( 'year' === $state || 'year-reset' === $state ) {
		if ( 'year' === $state ) {
			remove_theme_mod( 'proof_build_activity_start_date' );
		} else {
			set_theme_mod( 'proof_build_activity_start_date', $fixture['build_activity']['start'] );
		}
		$check( proof_build_activity_is_enabled() && ( 'year' === $state ? '' : $fixture['build_activity']['start'] ) === proof_get_build_activity_start_date(), 'on, ' . ( 'year' === $state ? 'with no start date' : 'with the start date saved again' ) );
		$github( array( 'mode' => 'answer' ) );
		do_action( 'proof_build_activity_fetch' );
		$github( array( 'mode' => 'offline' ) );
	} elseif ( 'order' === $state || 'order-reset' === $state ) {
		if ( 'order' === $state ) {
			set_theme_mod( 'proof_project_capsarium_position', 1 );
		} else {
			remove_theme_mod( 'proof_project_capsarium_position' );
		}
		$result['shown'] = array_keys( proof_get_build_activity_projects() );
	} elseif ( 'cleanup' === $state ) {
		foreach ( $fixture['build_activity']['mods'] as $mod ) {
			remove_theme_mod( $mod );
		}
		remove_theme_mod( 'proof_project_capsarium_position' );
		foreach ( array( 'proof_build_activity', 'proof_build_activity_status', 'proof_seo_fixture_github', 'proof_seo_fixture_github_requests' ) as $option ) {
			delete_option( $option );
		}
		wp_clear_scheduled_hook( 'proof_build_activity_fetch' );
		if ( file_exists( $plugin ) ) {
			unlink( $plugin );
		}
		unset( $fixture['build_activity'] );
		update_option( 'proof_seo_fixture', $fixture );
		$mods = get_theme_mods();
		$check( ! file_exists( $plugin ) && false === get_option( 'proof_build_activity' ) && false === get_option( 'proof_build_activity_status' ) && false === wp_next_scheduled( 'proof_build_activity_fetch' ), 'the plugin, the saved data and the cron event removed' );
		$check( ! array_intersect( array( 'proof_build_activity_username', 'proof_build_activity_start_date', 'proof_project_fifth_enabled', 'proof_project_fifth_title', 'proof_project_fifth_source_url', 'proof_project_capsarium_position' ), array_keys( (array) $mods ) ), 'the settings and the fifth card removed' );
		return array( 'status' => 'PASS', 'checks' => $checks );
	} elseif ( 'report' !== $state ) {
		throw new RuntimeException( 'Unknown Build Activity state.' );
	}
	global $wpdb;
	$records = (array) get_option( 'proof_seo_fixture_github_requests', array() );
	$after   = get_option( 'proof_build_activity', null );
	$token   = 'proof_fixture_token_not_a_secret';
	$like    = function( $text ) use ( $wpdb ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_value LIKE %s ORDER BY option_name", '%' . $wpdb->esc_like( $text ) . '%' ) );
	};
	$saved_json = wp_json_encode( array( $after, get_option( 'proof_build_activity_status', null ) ) );
	$logged     = array();
	if ( $log && file_exists( $log ) ) {
		$logged = array_values( array_filter( explode( "\n", (string) file_get_contents( $log ) ) ) );
		unlink( $log );
	}
	return array_merge( $result, array(
		'status'    => 'PASS',
		'checks'    => $checks,
		'token'     => defined( 'PROOF_GITHUB_TOKEN' ),
		'enabled'   => proof_build_activity_is_enabled(),
		'today'     => ( new DateTimeImmutable( 'now', proof_get_build_activity_timezone() ) )->format( 'Y-m-d' ),
		'schedule'  => wp_get_schedule( 'proof_build_activity_fetch' ),
		'next'      => wp_next_scheduled( 'proof_build_activity_fetch' ),
		'time'      => time(),
		'requests'  => array_slice( $records, $counted ),
		'requested' => count( $records ),
		'changed'   => $saved !== $after,
		'saved'     => $after,
		'saved_was' => $saved,
		'outcome'   => get_option( 'proof_build_activity_status', null ),
		'autoload'  => $wpdb->get_results( "SELECT option_name, autoload FROM {$wpdb->options} WHERE option_name IN ( 'proof_build_activity', 'proof_build_activity_status' ) ORDER BY option_name", ARRAY_A ),
		'log'       => $logged,
		// The token is in no option, and the private repository's name and
		// titles are in nothing Build Activity saves; its titles, only in
		// GitHub's answer, are in no option at all.
		'token_options'   => $like( $token ),
		'private_options' => array_merge( $like( 'Private fixture title' ), $like( 'Private fixture release' ) ),
		'private_saved'   => false !== stripos( $saved_json, 'private' ),
	) );
}

/**
 * 2.9.0: saves, through the Customizer's own sanitizer, or removes, the footer
 * copyright line, and returns what was saved.
 */
function proof_seo_fixture_footer_copyright( $value = null ) {
	if ( null === $value ) {
		remove_theme_mod( 'proof_footer_copyright' );
		return array( 'status' => 'PASS', 'saved' => get_theme_mod( 'proof_footer_copyright', '' ) );
	}
	set_theme_mod( 'proof_footer_copyright', proof_sanitize_footer_copyright_input( $value ) );
	return array( 'status' => 'PASS', 'saved' => get_theme_mod( 'proof_footer_copyright', '' ) );
}

/**
 * 2.7.0: an AI & Tech category (slug ai-tech) with one published post, older
 * than every other post, for the runner to check that Browse All Writing
 * lists it first though it has the fewest posts. 'add' adds them after the
 * writing categories; 'remove' removes both again.
 */
function proof_seo_fixture_writing_lead( $state ) {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['writing'] ) || ( 'add' === $state ) === ! empty( $fixture['writing_lead'] ) ) {
		throw new RuntimeException( 'Expected the writing categories ' . ( 'add' === $state ? 'without' : 'with' ) . ' AI & Tech.' );
	}
	if ( 'add' === $state ) {
		$term = wp_insert_term( 'AI & Tech', 'category', array( 'slug' => 'ai-tech' ) );
		if ( is_wp_error( $term ) ) {
			throw new RuntimeException( $term->get_error_message() );
		}
		$post = wp_insert_post( array(
			'post_title' => 'AI & Tech fixture', 'post_name' => 'ai-tech-fixture', 'post_status' => 'publish',
			'post_content' => '<p>Synthetic regression article. No production content.</p>',
			'post_category' => array( $term['term_id'] ), 'post_date' => gmdate( 'Y-m-d H:i:s', time() - 400 * DAY_IN_SECONDS ),
		), true );
		if ( is_wp_error( $post ) ) {
			throw new RuntimeException( $post->get_error_message() );
		}
		$fixture['writing_lead'] = array( 'term' => $term['term_id'], 'post' => $post );
		update_option( 'proof_seo_fixture', $fixture );
		return array( 'status' => 'PASS', 'url' => get_category_link( $term['term_id'] ) );
	}
	if ( 'remove' !== $state ) {
		throw new RuntimeException( 'Unknown writing lead state.' );
	}
	wp_delete_post( $fixture['writing_lead']['post'], true );
	wp_delete_term( $fixture['writing_lead']['term'], 'category' );
	unset( $fixture['writing_lead'] );
	update_option( 'proof_seo_fixture', $fixture );
	return array( 'status' => get_category_by_slug( 'ai-tech' ) ? 'FAIL' : 'PASS' );
}

/**
 * 2.3.0: the renamed template parts, located and rendered on their own, for
 * the runner to find byte for byte in the homepage and The Work it requested
 * in the same state.
 */
function proof_seo_fixture_renamed_parts() {
	$render = function( $slug, $args = array() ) {
		ob_start();
		get_template_part( $slug, null, $args );
		return ob_get_clean();
	};
	set_query_var( 'proof_latest_query', proof_get_recent_work_query() );
	$recent = $render( 'template-parts/work/recent-published' );
	set_query_var( 'proof_latest_query', null );
	wp_reset_postdata();
	return array(
		'theme'            => get_template_directory(),
		'located'          => array(
			'latest-writing'   => locate_template( 'template-parts/home/latest-writing.php' ),
			'recent-published' => locate_template( 'template-parts/work/recent-published.php' ),
			'latest-work'      => locate_template( 'template-parts/home/latest-work.php' ),
		),
		'latest_writing'   => $render( 'template-parts/home/latest-writing' ),
		'recent_published' => $recent,
	);
}

/**
 * 2.3.0: previous and next inside a series. Adds posts around the writing
 * categories' Recovery Standards and Discipline Dispatch posts: a date tie,
 * a post in both series, a post whose primary category is not a series, a
 * child category, posts that are not published, all inserted out of date
 * order. Checks the setting, proof_get_series_navigation() and the template
 * part in real WordPress, and returns the posts the runner requests over
 * HTTP. Runs after the writing index, so no earlier count changes.
 */
function proof_seo_fixture_series() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( empty( $fixture['writing'] ) || ! empty( $fixture['series'] ) ) {
		throw new RuntimeException( 'Expected the writing categories without the series fixture.' );
	}
	$checks = 0;
	$check  = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Series: ' . $message ); }
		$checks++;
	};

	// The setting: a comma-separated list of category slugs, on by default.
	require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
	$customizer = new WP_Customize_Manager();
	proof_customize_register( $customizer );
	$setting = $customizer->get_setting( 'proof_series_categories' );
	$control = $customizer->get_control( 'proof_series_categories' );
	$check( $setting && 'recovery-standards,discipline-dispatch' === $setting->default && 'proof_sanitize_series_categories' === $setting->sanitize_callback, 'proof_series_categories is registered with its default and sanitizer' );
	$check( $control && $customizer->get_section( 'proof_single_post_series' ) && 'proof_single_post_series' === $control->section && 'text' === $control->type && 'Series category slugs' === $control->label, 'proof_series_categories has a text control in the Single Posts: Series section' );
	foreach ( array(
		array( 'recovery-standards,discipline-dispatch', 'recovery-standards,discipline-dispatch' ),
		array( ' Recovery Standards , discipline-dispatch,,recovery-standards ', 'recovery-standards,discipline-dispatch' ),
		array( '<b>Notes</b>, Ünïcode Śeries, !!!', 'notes,unicode-series' ),
		array( ' , , ', '' ),
		array( '', '' ),
		array( array( 'recovery-standards' ), '' ),
	) as list( $value, $expected ) ) {
		$check( $expected === $setting->sanitize( $value ), 'saves ' . wp_json_encode( $value ) . ' as ' . wp_json_encode( $expected ) );
	}
	remove_theme_mod( 'proof_series_categories' );
	$check( array( 'recovery-standards', 'discipline-dispatch' ) === proof_get_series_category_slugs(), 'unsaved, Recovery Standards and Discipline Dispatch are series' );

	$rs  = $fixture['writing']['terms']['recovery-standards'];
	$dd  = $fixture['writing']['terms']['discipline-dispatch'];
	$add = function( $name, $slug, $parent = 0 ) {
		$term = wp_insert_term( $name, 'category', array( 'slug' => $slug, 'parent' => $parent ) );
		if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
		return $term['term_id'];
	};
	$alpha = $add( 'Alpha non-series fixture', 'alpha-non-series-fixture' );
	$child = $add( 'Recovery Standards child fixture', 'recovery-standards-child-fixture', $rs );
	$now   = time();
	$ids   = array();
	$post  = function( $key, $categories, $days, $status = 'publish' ) use ( &$ids, $now ) {
		$id = wp_insert_post( array(
			'post_title' => 'Series fixture ' . $key, 'post_name' => 'series-fixture-' . $key, 'post_status' => $status,
			'post_content' => '<p>Synthetic series article. No production content.</p>',
			'post_category' => $categories, 'post_date' => gmdate( 'Y-m-d H:i:s', $now - $days * DAY_IN_SECONDS ),
		), true );
		if ( is_wp_error( $id ) || get_post_status( $id ) !== $status ) {
			throw new RuntimeException( 'Could not create the ' . $status . ' series fixture ' . $key );
		}
		$ids[ $key ] = $id;
	};
	// Newest first, so post IDs do not follow publish dates. b and c share a
	// publish time; b has the lower ID, so it comes first.
	$post( 'newest', array( $rs ), 20 );
	$post( 'two', array( $rs, $dd ), 30 );
	$post( 'alpha', array( $alpha, $rs ), 35 );
	$post( 'b', array( $rs ), 40 );
	$post( 'c', array( $rs ), 40 );
	$post( 'a', array( $rs ), 50 );
	$post( 'child', array( $child ), 33 );
	$post( 'draft', array( $rs ), 45, 'draft' );
	$post( 'pending', array( $rs ), 44, 'pending' );
	$post( 'private', array( $rs ), 25, 'private' );
	$post( 'future', array( $rs ), -2, 'future' );
	foreach ( array( 'rs0' => 'recovery-standards-0', 'rs1' => 'recovery-standards-1', 'dd0' => 'discipline-dispatch-0', 'dd1' => 'discipline-dispatch-1', 'article' => 'articles-0' ) as $key => $path ) {
		$existing = get_page_by_path( $path, OBJECT, 'post' );
		if ( ! $existing ) { throw new RuntimeException( 'Expected the writing fixture post ' . $path ); }
		$ids[ $key ] = $existing->ID;
	}
	$ids['note'] = $fixture['notes'][0];
	$check( $ids['b'] < $ids['c'] && $ids['newest'] < $ids['a'] && get_post( $ids['b'] )->post_date === get_post( $ids['c'] )->post_date, 'b and c tie on publish time; IDs run against publish order' );
	$primary = function( $key ) use ( &$ids ) { return proof_get_primary_category( $ids[ $key ] )->slug; };
	$check( 'discipline-dispatch' === $primary( 'two' ) && 'alpha-non-series-fixture' === $primary( 'alpha' ) && 'recovery-standards-child-fixture' === $primary( 'child' ), 'primary categories: Discipline Dispatch, a non-series category, a child category' );

	$rs_order = array( 'rs1', 'rs0', 'a', 'b', 'c', 'alpha', 'two', 'newest' );
	$dd_order = array( 'dd1', 'dd0', 'two' );
	$archive  = array( 'recovery-standards' => get_category_link( $rs ), 'discipline-dispatch' => get_category_link( $dd ) );
	$check( 8 === (int) get_term( $rs, 'category' )->count && 3 === (int) get_term( $dd, 'category' )->count, 'the category counts are the series counts' );
	$nav = function( $key ) use ( &$ids ) {
		$nav = proof_get_series_navigation( $ids[ $key ] );
		return $nav ? array( $nav['series']->slug, $nav['previous'], $nav['next'], $nav['count'], $nav['url'] ) : array();
	};
	$expect = function( $order, $key, $slug ) use ( &$ids, $archive ) {
		$at = array_search( $key, $order, true );
		return array( $slug, $at > 0 ? $ids[ $order[ $at - 1 ] ] : 0, $at < count( $order ) - 1 ? $ids[ $order[ $at + 1 ] ] : 0, count( $order ), $archive[ $slug ] );
	};
	foreach ( array_diff( $rs_order, array( 'two' ) ) as $key ) {
		$check( $expect( $rs_order, $key, 'recovery-standards' ) === $nav( $key ), $key . ': Recovery Standards neighbors by publish date, count and archive' );
	}
	foreach ( array_diff( $dd_order, array( 'two' ) ) as $key ) {
		$check( $expect( $dd_order, $key, 'discipline-dispatch' ) === $nav( $key ), $key . ': Discipline Dispatch neighbors by publish date' );
	}
	$check( $expect( $dd_order, 'two', 'discipline-dispatch' ) === $nav( 'two' ) && array( 'discipline-dispatch', $ids['dd0'], 0, 3, $archive['discipline-dispatch'] ) === $nav( 'two' ), 'a post in both series stays in its primary series, Discipline Dispatch' );
	$adjacent = function( $key, $previous ) use ( &$ids ) {
		$GLOBALS['post'] = get_post( $ids[ $key ] );
		$found = get_adjacent_post( true, '', $previous );
		$GLOBALS['post'] = null;
		return $found ? $found->ID : 0;
	};
	$check( $ids['alpha'] === $adjacent( 'two', true ) && $ids['newest'] === $adjacent( 'two', false ), 'control: get_adjacent_post() with in_same_term would have left Discipline Dispatch' );
	$check( array( 'recovery-standards', $ids['c'], $ids['two'], 8, $archive['recovery-standards'] ) === $nav( 'alpha' ), 'a post whose primary category is not a series uses its first series category' );
	foreach ( array( 'child', 'article', 'note', 'draft', 'pending', 'private', 'future' ) as $key ) {
		$check( array() === $nav( $key ), $key . ': no series navigation' );
	}
	$check( array() === proof_get_series_navigation( $fixture['pages']['the-work'] ) && array() === proof_get_series_navigation( 0 ), 'pages and missing posts: no series navigation' );

	// The setting decides which categories are series.
	foreach ( array(
		array( '', array( 'b' => array(), 'two' => array() ) ),
		array( 'missing-series', array( 'b' => array(), 'two' => array() ) ),
		array( 'Recovery Standards', array( 'b' => $expect( $rs_order, 'b', 'recovery-standards' ), 'two' => $expect( $rs_order, 'two', 'recovery-standards' ) ) ),
		array( 'discipline-dispatch', array( 'b' => array(), 'two' => $expect( $dd_order, 'two', 'discipline-dispatch' ) ) ),
		array( 'recovery-standards-child-fixture,alpha-non-series-fixture', array( 'child' => array( 'recovery-standards-child-fixture', 0, 0, 1, get_category_link( $child ) ), 'alpha' => array( 'alpha-non-series-fixture', 0, 0, 1, get_category_link( $alpha ) ) ) ),
	) as list( $value, $cases ) ) {
		set_theme_mod( 'proof_series_categories', $value );
		foreach ( $cases as $key => $expected ) {
			$check( $expected === $nav( $key ), 'setting ' . wp_json_encode( $value ) . ': ' . $key );
		}
	}
	remove_theme_mod( 'proof_series_categories' );

	// The template part, in the loop.
	$render = function( $key ) use ( &$ids ) {
		$GLOBALS['post'] = get_post( $ids[ $key ] );
		setup_postdata( $GLOBALS['post'] );
		ob_start();
		get_template_part( 'template-parts/post/series-nav' );
		$html = ob_get_clean();
		wp_reset_postdata();
		$GLOBALS['post'] = null;
		return $html;
	};
	$rows = function( $html ) {
		$document = new DOMDocument();
		libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>' );
		libxml_clear_errors();
		$xpath = new DOMXPath( $document );
		$nav   = $xpath->query( '//nav' );
		if ( 1 !== $nav->length ) { return array( 'navs' => $nav->length ); }
		$out = array( 'label' => $nav->item( 0 )->getAttribute( 'aria-label' ), 'class' => $nav->item( 0 )->getAttribute( 'class' ), 'list' => $xpath->query( '//nav/ul' )->item( 0 )->getAttribute( 'class' ), 'rows' => array() );
		foreach ( $xpath->query( '//nav/ul/li' ) as $li ) {
			$links = $xpath->query( './/a', $li );
			$label = $xpath->query( './p[@class="proof-item-label"]', $li );
			$out['rows'][] = array(
				'class' => $li->getAttribute( 'class' ),
				'label' => $label->length ? array( $label->item( 0 )->getAttribute( 'id' ), $label->item( 0 )->textContent ) : null,
				'links' => array_map( function( $a ) { return array( $a->parentNode->getAttribute( 'class' ), $a->getAttribute( 'class' ), $a->getAttribute( 'href' ), $a->getAttribute( 'rel' ), $a->getAttribute( 'aria-describedby' ), $a->textContent ); }, iterator_to_array( $links ) ),
			);
		}
		return $out;
	};
	$row = function( $key, $series, $target ) use ( &$ids ) {
		$rel = 'previous' === $key ? 'prev' : 'next';
		return array(
			'class' => 'proof-series-' . $key . ' proof-item proof-item--list proof-item--destination',
			'label' => array( 'proof-series-' . $key . '-label', ( 'previous' === $key ? 'Previous in ' : 'Next in ' ) . $series ),
			'links' => array( array( 'proof-item-title', 'proof-item-link', get_permalink( $ids[ $target ] ), $rel, 'proof-series-' . $key . '-label', get_the_title( $ids[ $target ] ) ) ),
		);
	};
	$all = function( $series, $count, $url ) {
		return array( 'class' => 'proof-series-all proof-item proof-item--list proof-item--destination', 'label' => null, 'links' => array( array( 'proof-item-title', 'proof-item-link', $url, '', '', 'All ' . $series . ' Posts (' . $count . ')' ) ) );
	};
	$block = function( $series, $rows ) {
		return array( 'label' => $series . ' Series', 'class' => 'proof-series-nav', 'list' => 'proof-series-list proof-item-list', 'rows' => $rows );
	};
	$rs_all = $all( 'Recovery Standards', 8, $archive['recovery-standards'] );
	$check( $block( 'Recovery Standards', array( $row( 'next', 'Recovery Standards', 'rs0' ), $rs_all ) ) === $rows( $render( 'rs1' ) ), 'first post: Next and the archive, no Previous' );
	$check( $block( 'Recovery Standards', array( $row( 'previous', 'Recovery Standards', 'a' ), $row( 'next', 'Recovery Standards', 'c' ), $rs_all ) ) === $rows( $render( 'b' ) ), 'middle post: Previous, Next and the archive' );
	$check( $block( 'Recovery Standards', array( $row( 'previous', 'Recovery Standards', 'two' ), $rs_all ) ) === $rows( $render( 'newest' ) ), 'last post: Previous and the archive, no Next' );
	$check( $block( 'Discipline Dispatch', array( $row( 'previous', 'Discipline Dispatch', 'dd0' ), $all( 'Discipline Dispatch', 3, $archive['discipline-dispatch'] ) ) ) === $rows( $render( 'two' ) ), 'post in both series: Discipline Dispatch only' );
	$check( '' === trim( $render( 'article' ) ) && '' === trim( $render( 'child' ) ), 'posts outside any series print nothing' );
	set_theme_mod( 'proof_series_categories', '' );
	$check( '' === trim( $render( 'b' ) ), 'an empty setting prints nothing' );
	remove_theme_mod( 'proof_series_categories' );

	// Hostile names and titles reaching the template through filters are escaped.
	$hostile_title = function( $title, $id ) use ( &$ids ) { return $ids['a'] === $id ? '<img src=x onerror=alert(1)> & "A"' : $title; };
	$hostile_terms = function( $terms ) {
		foreach ( $terms as $index => $term ) {
			if ( $term instanceof WP_Term && 'recovery-standards' === $term->slug ) {
				$terms[ $index ] = clone $term;
				$terms[ $index ]->name = '<svg onload=alert(1)> & "RS"';
			}
		}
		return $terms;
	};
	add_filter( 'the_title', $hostile_title, 99, 2 );
	add_filter( 'get_the_categories', $hostile_terms, 99 );
	$html = $render( 'b' );
	remove_filter( 'the_title', $hostile_title, 99 );
	remove_filter( 'get_the_categories', $hostile_terms, 99 );
	$check( false !== strpos( $html, '&lt;img src=x onerror=alert(1)&gt; &amp; &quot;A&quot;' ) && false !== strpos( $html, 'aria-label="&lt;svg onload=alert(1)&gt; &amp; &quot;RS&quot; Series"' ) && false === strpos( $html, '<img' ) && false === strpos( $html, '<svg' ), 'titles and series names are escaped' );

	$fixture['series'] = $ids;
	update_option( 'proof_seo_fixture', $fixture );
	$posts = array();
	foreach ( $ids as $key => $id ) {
		$posts[ $key ] = array( 'url' => get_permalink( $id ), 'title' => get_the_title( $id ) );
	}
	return array( 'checks' => $checks, 'status' => 'PASS', 'posts' => $posts, 'archives' => $archive );
}

/**
 * 2.5.1: pages that print the rest of the labels 2.5.1 title-cases, added
 * last, after every listing above has been counted: a Topic Hub page whose
 * content runs to two pages and whose Core Reading has a published post, an
 * ordinary page and a post whose content runs to two pages, and the post the
 * Discipline Dispatch archive's Start Here link leads to. The post and the
 * page in two pages are filed in Notes, which is not a series.
 */
function proof_seo_fixture_labels() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['series'] ) || ! empty( $fixture['labels'] ) ) {
		throw new RuntimeException( 'Expected the series fixture without the 2.5.1 label pages.' );
	}
	$notes = get_category_by_slug( 'notes' );
	if ( ! $notes instanceof WP_Term ) {
		throw new RuntimeException( 'Expected the Notes category.' );
	}
	$paged = '<p>Synthetic first page. No production content.</p><!--nextpage--><p>Synthetic second page.</p>';
	$day   = 400;
	$add   = function( $args ) use ( $notes, &$day ) {
		$args += array( 'post_type' => 'post', 'post_status' => 'publish', 'post_content' => '<p>Synthetic label fixture. No production content.</p>' );
		if ( 'post' === $args['post_type'] ) {
			$args += array( 'post_category' => array( $notes->term_id ), 'post_date' => gmdate( 'Y-m-d H:i:s', time() - ( $day++ ) * DAY_IN_SECONDS ) );
		}
		$id = wp_insert_post( $args, true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		return $id;
	};
	$ids = array(
		'core'       => $add( array( 'post_title' => 'Core Reading fixture', 'post_name' => 'prevent-relapse-in-recovery' ) ),
		'start_here' => $add( array( 'post_title' => 'Discipline Dispatch Start Here fixture', 'post_name' => 'what-is-the-discipline-dispatch' ) ),
		'post'       => $add( array( 'post_title' => 'Two-page post fixture', 'post_name' => 'proof-paged-post-fixture', 'post_content' => $paged ) ),
		'page'       => $add( array( 'post_type' => 'page', 'post_title' => 'Two-page page fixture', 'post_name' => 'proof-paged-page-fixture', 'post_content' => $paged ) ),
		'hub'        => $add( array( 'post_type' => 'page', 'post_title' => 'Topic Hub fixture', 'post_name' => 'relapse-prevention-and-stability', 'post_content' => $paged ) ),
	);
	update_post_meta( $ids['hub'], '_wp_page_template', 'templates/template-topic-hub.php' );
	$fixture['labels'] = $ids;
	update_option( 'proof_seo_fixture', $fixture );
	return array( 'status' => 'PASS', 'urls' => array_map( 'get_permalink', $ids ) );
}

/** 2.5.1: remove the label pages. */
function proof_seo_fixture_labels_cleanup() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['labels'] ) ) {
		throw new RuntimeException( 'Expected the 2.5.1 label pages.' );
	}
	foreach ( $fixture['labels'] as $id ) {
		if ( ! wp_delete_post( $id, true ) ) {
			throw new RuntimeException( 'Could not remove a 2.5.1 label page.' );
		}
	}
	unset( $fixture['labels'] );
	update_option( 'proof_seo_fixture', $fixture );
	return array( 'status' => 'PASS' );
}

/**
 * 2.5.2: the category label above each post in an archive feed. Adds three
 * published posts on February 3, 2001, an hour apart, by a new author, each in
 * a different category (Projects, Notes and a new "Proof Feed & Labels", whose
 * name needs escaping), all with one new ordinary tag and a word only they
 * contain, for the runner's day, author, tag, category and search pages. Runs
 * with the Build Notes state in place. In real WordPress it then renders
 * archive.php as the main query of the Build Notes tag, the new tag, the day
 * and the author, and records proof_show_feed_category as each feed card is
 * rendered, when get_footer() runs and after the template: false for every
 * card on a tag archive, unset on the day and author archives, and clear
 * after the loop every time. proof_seo_fixture_feed_labels_cleanup() removes
 * the posts, the terms and the author.
 */
function proof_seo_fixture_feed_labels() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['build_notes'] ) || ! empty( $fixture['feed_labels'] ) ) {
		throw new RuntimeException( 'Expected the Build Notes state without the 2.5.2 feed label posts.' );
	}
	$checks = 0;
	$check  = function( $condition, $message ) use ( &$checks ) {
		if ( ! $condition ) { throw new RuntimeException( 'Feed labels: ' . $message ); }
		$checks++;
	};
	$fixture['feed_labels'] = array( 'posts' => array() );
	update_option( 'proof_seo_fixture', $fixture );
	$author = wp_insert_user( array( 'user_login' => 'proof-feed-author', 'user_pass' => wp_generate_password( 24 ), 'display_name' => 'Proof Feed Author', 'role' => 'author' ) );
	if ( is_wp_error( $author ) ) {
		throw new RuntimeException( $author->get_error_message() );
	}
	$fixture['feed_labels']['author'] = (int) $author;
	update_option( 'proof_seo_fixture', $fixture );
	foreach ( array( 'category' => array( 'Proof Feed & Labels', 'proof-feed-labels' ), 'post_tag' => array( 'Proof feed labels tag', 'proof-feed-labels-tag' ) ) as $taxonomy => list( $name, $slug ) ) {
		$term = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
		if ( is_wp_error( $term ) ) {
			throw new RuntimeException( $term->get_error_message() );
		}
		$fixture['feed_labels'][ $taxonomy ] = (int) $term['term_id'];
		update_option( 'proof_seo_fixture', $fixture );
	}
	$tag  = $fixture['feed_labels']['post_tag'];
	$hour = 12;
	foreach ( array( $fixture['terms']['projects'], $fixture['terms']['notes'], $fixture['feed_labels']['category'] ) as $term_id ) {
		$id = wp_insert_post( array(
			'post_title' => 'Feed label fixture ' . $hour, 'post_name' => 'feed-label-fixture-' . $hour, 'post_status' => 'publish', 'post_author' => $author,
			'post_content' => '<p>Synthetic proof-feed-label regression article. No production content.</p>',
			'post_category' => array( $term_id ), 'post_date' => sprintf( '2001-02-03 %02d:00:00', $hour-- ),
		), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		$fixture['feed_labels']['posts'][] = $id;
		update_option( 'proof_seo_fixture', $fixture );
		if ( is_wp_error( wp_set_post_terms( $id, array( $tag ), 'post_tag' ) ) || 'publish' !== get_post_status( $id ) ) {
			throw new RuntimeException( 'Could not publish and tag a feed label post.' );
		}
	}
	$ids = $fixture['feed_labels']['posts'];
	// Each post's label, as post-feed.php prints it: its primary category, escaped.
	$labels = array_map( function( $id ) { return esc_html( proof_get_primary_category( $id )->name ); }, $ids );
	$check( array( 'Projects', 'Notes', 'Proof Feed &amp; Labels' ) === $labels, 'the three posts are in Projects, Notes and Proof Feed & Labels, newest first, and the last label is escaped once' );
	$day = get_posts( array( 'year' => 2001, 'monthnum' => 2, 'day' => 3, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	$check( $ids === array_map( 'intval', $day ), 'February 3, 2001 has exactly the three posts, newest first' );

	// archive.php in real WordPress, as each archive's main query.
	add_action( 'get_template_part_template-parts/archive/post-feed', function() {
		$GLOBALS['proof_feed_label_vars'][] = get_query_var( 'proof_show_feed_category', 'unset' );
	} );
	add_action( 'get_footer', function() {
		$GLOBALS['proof_feed_label_footer'] = get_query_var( 'proof_show_feed_category', 'unset' );
	} );
	$render = function( $args ) {
		$GLOBALS['wp_query'] = $GLOBALS['wp_the_query'] = new WP_Query( $args );
		$GLOBALS['proof_feed_label_vars']   = array();
		$GLOBALS['proof_feed_label_footer'] = 'not called';
		ob_start();
		include get_template_directory() . '/archive.php';
		$html  = ob_get_clean();
		$state = array(
			'html'   => $html,
			'tag'    => is_tag(),
			'vars'   => $GLOBALS['proof_feed_label_vars'],
			'footer' => $GLOBALS['proof_feed_label_footer'],
			'after'  => get_query_var( 'proof_show_feed_category', 'unset' ),
			'labels' => preg_match_all( '#<p class="proof-kicker proof-kicker-linked proof-item-label">([^<]*)</p>#', $html, $found ) ? $found[1] : array(),
			'cards'  => preg_match_all( '#<article id="post-(\d+)" class="[^"]*proof-feed-item[^"]*">#', $html, $found ) ? array_map( 'intval', $found[1] ) : array(),
		);
		wp_reset_query();
		return $state;
	};
	$build_notes = get_term( $fixture['build_notes']['tags']['proof-build-notes'], 'post_tag' );
	$archives = array(
		'Build Notes tag' => array( array( 'tag' => $build_notes->slug ), array_fill( 0, 3, false ), array() ),
		'ordinary tag'    => array( array( 'tag' => 'proof-feed-labels-tag' ), array( false, false, false ), array() ),
		'day'             => array( array( 'year' => 2001, 'monthnum' => 2, 'day' => 3 ), array( 'unset', 'unset', 'unset' ), $labels ),
		'author'          => array( array( 'author' => $author ), array( 'unset', 'unset', 'unset' ), $labels ),
	);
	$cards = array();
	foreach ( $archives as $name => list( $args, $vars, $printed ) ) {
		$state = $render( $args );
		$check( 3 === count( $state['cards'] ) && $state['tag'] === ( false !== strpos( $name, 'tag' ) ), $name . ' archive: three cards, and is_tag() is ' . ( $state['tag'] ? 'true' : 'false' ) );
		$check( $vars === $state['vars'], $name . ' archive: proof_show_feed_category is ' . ( $state['tag'] ? 'false' : 'not set' ) . ' for every card' );
		$check( 'unset' === $state['footer'] && 'unset' === $state['after'], $name . ' archive: proof_show_feed_category is clear when get_footer() runs and after the template' );
		$check( $printed === $state['labels'], $name . ' archive: ' . ( $printed ? 'every card keeps its category label' : 'no card has a category label' ) );
		$cards[ $name ] = $state['cards'];
	}
	$check( $ids === $cards['ordinary tag'] && $ids === $cards['day'] && $ids === $cards['author'], 'the new tag, the day and the author list the same three posts, newest first' );
	$check( false !== strpos( $render( array( 'tag' => $build_notes->slug ) )['html'], '<p class="proof-link-row proof-build-notes-links"><a href="' . esc_url( proof_get_projects_url() ) . '">All Projects</a></p>' ), 'the Build Notes tag archive keeps its All Projects link' );
	// A feed card rendered after a tag archive, in the same request, has its label.
	$render( array( 'tag' => 'proof-feed-labels-tag' ) );
	$GLOBALS['post'] = get_post( $ids[1] );
	setup_postdata( $GLOBALS['post'] );
	ob_start();
	get_template_part( 'template-parts/archive/post-feed' );
	$after = ob_get_clean();
	wp_reset_postdata();
	$check( false !== strpos( $after, '<p class="proof-kicker proof-kicker-linked proof-item-label">Notes</p>' ), 'a feed card rendered after a tag archive prints its label again' );
	return array(
		'status' => 'PASS',
		'checks' => $checks,
		'posts'  => $ids,
		'labels' => $labels,
		'search' => 'proof-feed-label',
		'urls'   => array(
			'day'      => get_day_link( 2001, 2, 3 ),
			'author'   => get_author_posts_url( $author ),
			'tag'      => get_term_link( $tag, 'post_tag' ),
			'category' => get_term_link( $fixture['feed_labels']['category'], 'category' ),
		),
	);
}

/** 2.5.2: remove the feed label posts, their category, tag and author. */
function proof_seo_fixture_feed_labels_cleanup() {
	$fixture = get_option( 'proof_seo_fixture' );
	if ( ! $fixture || empty( $fixture['feed_labels'] ) ) {
		throw new RuntimeException( 'Expected the 2.5.2 feed label posts.' );
	}
	$state = $fixture['feed_labels'];
	foreach ( $state['posts'] as $id ) {
		if ( ! wp_delete_post( $id, true ) ) {
			throw new RuntimeException( 'Could not remove a feed label post.' );
		}
	}
	foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
		if ( ! empty( $state[ $taxonomy ] ) && true !== wp_delete_term( $state[ $taxonomy ], $taxonomy ) ) {
			throw new RuntimeException( 'Could not remove the feed label ' . $taxonomy . '.' );
		}
	}
	if ( ! empty( $state['author'] ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		if ( ! wp_delete_user( $state['author'] ) ) {
			throw new RuntimeException( 'Could not remove the feed label author.' );
		}
	}
	unset( $fixture['feed_labels'] );
	update_option( 'proof_seo_fixture', $fixture );
	$left = get_posts( array( 'post__in' => $state['posts'] ? $state['posts'] : array( 0 ), 'post_type' => 'any', 'post_status' => 'any', 'fields' => 'ids' ) );
	$terms = get_terms( array( 'taxonomy' => array( 'category', 'post_tag' ), 'slug' => array( 'proof-feed-labels', 'proof-feed-labels-tag' ), 'hide_empty' => false, 'fields' => 'ids' ) );
	return array( 'status' => array() === $left && array() === $terms && ! get_user_by( 'login', 'proof-feed-author' ) ? 'PASS' : 'FAIL' );
}

/** 2.3.0: save proof_series_categories, or remove it with null. */
function proof_seo_fixture_series_setting( $value ) {
	if ( null === $value ) {
		remove_theme_mod( 'proof_series_categories' );
	} else {
		set_theme_mod( 'proof_series_categories', $value );
	}
	return array( 'slugs' => proof_get_series_category_slugs() );
}

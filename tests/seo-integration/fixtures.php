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

<?php
/**
 * Helper functions for the Proof theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function proof_get_editorial_note() {
	$default = 'This site holds my writing on AI and technology, a back catalog on discipline and recovery, and the projects I build. It is personal and educational, not medical or clinical care.';
	return trim( get_theme_mod( 'proof_editorial_note', $default ) );
}

/**
 * Since 2.9.0: the footer's copyright line as saved in the Customizer, limited
 * to plain text and links, or an empty string, which leaves the footer's
 * default line (the current year and the site name) in place.
 */
function proof_get_footer_copyright() {
	$value = get_theme_mod( 'proof_footer_copyright', '' );
	return is_scalar( $value ) ? trim( wp_kses( (string) $value, proof_footer_copyright_allowed_html() ) ) : '';
}

function proof_get_how_written_url() {
	return home_url( '/how-this-content-is-written/' );
}

/**
 * Determine which editorial note, if any, belongs on a single post.
 *
 * Existing site taxonomy remains the primary signal. Project writing and
 * Builder Receipts intentionally receive no recovery boilerplate. Recovery
 * lanes receive the recovery safety note. Articles use a narrow post-name
 * fallback so clearly recovery- or health-adjacent long-form pieces keep the
 * appropriate safety language even when their lane is simply "Articles".
 *
 * @param int $post_id Post ID.
 * @return string One of: recovery, general, none.
 */
function proof_get_about_writing_context( $post_id = 0 ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();

	if ( ! $post_id ) {
		return 'general';
	}

	$post_name = (string) get_post_field( 'post_name', $post_id );

	if ( 0 === strpos( $post_name, 'builder-receipt-' ) ) {
		return 'none';
	}

	$category_slugs = array();
	$categories     = get_the_category( $post_id );

	foreach ( $categories as $category ) {
		if ( $category instanceof WP_Term && ! empty( $category->slug ) ) {
			$category_slugs[] = $category->slug;
		}
	}

	$project_slug = proof_get_projects_writing_category_slug();

	if ( $project_slug && in_array( $project_slug, $category_slugs, true ) ) {
		return 'none';
	}

	foreach ( $category_slugs as $category_slug ) {
		if ( 'recovery' === $category_slug || 0 === strpos( $category_slug, 'recovery-' ) ) {
			return 'recovery';
		}
	}

	$recovery_terms = array(
		'recovery',
		'addiction',
		'sobriety',
		'sober',
		'relapse',
		'mental-health',
		'depression',
		'anxiety',
		'trauma',
	);

	if ( has_tag( $recovery_terms, $post_id ) ) {
		return 'recovery';
	}

	if ( in_array( 'articles', $category_slugs, true ) || in_array( 'notes', $category_slugs, true ) ) {
		foreach ( $recovery_terms as $term ) {
			if ( false !== strpos( $post_name, $term ) ) {
				return 'recovery';
			}
		}
	}

	return 'general';
}

function proof_get_about_url() {
	return home_url( '/about-jim-lunsford-discipline/' );
}

function proof_get_the_work_url() {
	return home_url( '/the-work/' );
}

function proof_get_projects_url() {
	return home_url( '/projects/' );
}

function proof_get_microblog_url() {
	return 'https://jimlunsford.net';
}

function proof_get_projects_description() {
	$default = 'The web apps, browser games, and publishing software I build and maintain, plus the build notes behind them.';
	return trim( get_theme_mod( 'proof_projects_description', $default ) );
}

function proof_get_projects_start_here_url() {
	$default = proof_get_post_url_by_path( 'why-i-build-this-way' );
	return esc_url( get_theme_mod( 'proof_projects_start_here_url', $default ) );
}

/**
 * Project card defaults. The keys are persistent setting identities, not
 * project names: saved values may hold different projects than the keys
 * suggest. Never rename them. Since 2.4.0 each card also has a Build Notes
 * tag (notes_tag, a post tag slug) and a status line (status, plain text),
 * both empty by default. Since 2.5.0 a fifth card, key fifth, follows the
 * others: hidden, with every text field empty, so it shows nothing until it
 * is filled in and shown. Where cards appear is a separate setting, Position
 * (see proof_get_project_cards()). Since 2.8.0 the Bonumark Stream card's
 * description is the live card's text, and the hidden bonumark card has the
 * same text, so no default holds retired wording.
 */
function proof_get_project_card_defaults() {
	$bonumark_stream = 'A microblog and short-form publishing platform for people who want their posts, photos, and notes on a site they control, not trapped inside social networks.';

	return array(
		'bonumark_stream' => array(
			'enabled'     => true,
			'title'       => 'Bonumark Stream',
			'description' => $bonumark_stream,
			'link_label'  => '',
			'url'         => '',
			'source_url'  => '',
			'notes_tag'   => '',
			'status'      => '',
		),
		'carceris' => array(
			'enabled'     => true,
			'title'       => 'Carceris',
			'description' => 'A corrections-focused tool shaped by real jail experience and practical facility needs. It is being built for clear records, usable workflows, accountability, and pressure-tested use.',
			'link_label'  => '',
			'url'         => '',
			'source_url'  => '',
			'notes_tag'   => '',
			'status'      => '',
		),
		'bonumark' => array(
			'enabled'     => false,
			'title'       => 'Bonumark',
			'description' => $bonumark_stream,
			'link_label'  => '',
			'url'         => '',
			'source_url'  => '',
			'notes_tag'   => '',
			'status'      => '',
		),
		'capsarium' => array(
			'enabled'     => false,
			'title'       => 'Capsarium',
			'description' => 'A configurable, people-centered record and note system for clients, inmates, coaching contacts, referrals, and other human-centered work.',
			'link_label'  => '',
			'url'         => '',
			'source_url'  => '',
			'notes_tag'   => '',
			'status'      => '',
		),
		'fifth' => array(
			'enabled'     => false,
			'title'       => '',
			'description' => '',
			'link_label'  => '',
			'url'         => '',
			'source_url'  => '',
			'notes_tag'   => '',
			'status'      => '',
		),
	);
}

/**
 * Every project card with its saved settings, keyed by card key, in display
 * order. With no position saved, that is key order: bonumark_stream,
 * carceris, bonumark, capsarium, fifth. Since 2.5.0 each card's Position
 * setting can move it; see proof_sort_project_cards(). The Projects page,
 * the homepage's What I'm Building column and Build Notes archives all
 * follow this order.
 *
 * @return array[] Cards keyed by card key.
 */
function proof_get_project_cards() {
	$cards     = proof_get_project_card_defaults();
	$positions = array();

	foreach ( $cards as $card_key => &$card ) {
		$card['enabled']     = (bool) get_theme_mod( 'proof_project_' . $card_key . '_enabled', $card['enabled'] );
		$card['title']       = trim( get_theme_mod( 'proof_project_' . $card_key . '_title', $card['title'] ) );
		$card['description'] = trim( get_theme_mod( 'proof_project_' . $card_key . '_description', $card['description'] ) );
		$card['link_label']  = trim( get_theme_mod( 'proof_project_' . $card_key . '_link_label', $card['link_label'] ) );
		$card['url']         = esc_url( get_theme_mod( 'proof_project_' . $card_key . '_url', $card['url'] ) );
		$card['source_url']  = esc_url( get_theme_mod( 'proof_project_' . $card_key . '_source_url', $card['source_url'] ) );
		$card['notes_tag']   = sanitize_title( (string) get_theme_mod( 'proof_project_' . $card_key . '_notes_tag', $card['notes_tag'] ) );
		$card['status']      = trim( (string) get_theme_mod( 'proof_project_' . $card_key . '_status', $card['status'] ) );
		// Since 2.5.0. Kept apart, so each card keeps the fields it had.
		$positions[ $card_key ] = proof_get_project_card_position( $card_key );
	}

	unset( $card );

	return proof_sort_project_cards( $cards, $positions );
}

/**
 * Since 2.5.0: a project card's saved position, from 1 to the number of
 * cards, or 0 when none is saved (or what is saved is not a position).
 *
 * @param string $card_key Card key.
 * @return int
 */
function proof_get_project_card_position( $card_key ) {
	return (int) proof_sanitize_card_position_input( get_theme_mod( 'proof_project_' . $card_key . '_position', '' ) );
}

/**
 * Since 2.5.0: project cards in display order. A card with a saved position
 * takes that place, counting every card, shown or hidden. Cards without one
 * keep key order and fill the places left. Cards that share a position keep
 * key order, one after another. With no position saved, the order is key
 * order, exactly as before 2.5.0.
 *
 * For example, with only the fifth card at position 1, the order is fifth,
 * bonumark_stream, carceris, bonumark, capsarium; with only bonumark_stream
 * at position 3, it is carceris, bonumark, bonumark_stream, capsarium, fifth.
 *
 * @param array[] $cards     Cards keyed by card key, in key order.
 * @param int[]   $positions Saved positions keyed by card key: 0, or no
 *                           entry, for none.
 * @return array[] The same cards, keyed by card key, in display order.
 */
function proof_sort_project_cards( $cards, $positions ) {
	$placed = array();
	$rest   = array();
	$index  = 0;

	foreach ( array_keys( $cards ) as $card_key ) {
		$position = isset( $positions[ $card_key ] ) ? absint( $positions[ $card_key ] ) : 0;

		if ( $position ) {
			$placed[] = array(
				'position' => $position,
				'index'    => $index,
				'key'      => $card_key,
			);
		} else {
			$rest[] = $card_key;
		}

		++$index;
	}

	// Position, then key order. Every index differs, so the result does not
	// depend on the sort being stable, which it is not before PHP 8.
	usort(
		$placed,
		function( $a, $b ) {
			return $a['position'] === $b['position'] ? $a['index'] - $b['index'] : $a['position'] - $b['position'];
		}
	);

	$sorted = array();
	$total  = count( $cards );

	for ( $place = 1; $place <= $total; $place++ ) {
		if ( $placed && ( $placed[0]['position'] <= $place || ! $rest ) ) {
			$next     = array_shift( $placed );
			$card_key = $next['key'];
		} else {
			$card_key = array_shift( $rest );
		}

		$sorted[ $card_key ] = $cards[ $card_key ];
	}

	return $sorted;
}

/**
 * The project cards the Projects page shows, in display order (key order,
 * or by Position since 2.5.0; see proof_sort_project_cards()): enabled cards
 * with a title or a description. The homepage's What I'm Building column
 * shows the first proof_get_identity_build_write_count() of them.
 *
 * @param int $limit Most cards to return; 0 returns them all.
 * @return array[] Cards from proof_get_project_cards(), keyed by card key.
 */
function proof_get_visible_project_cards( $limit = 0 ) {
	$cards = array_filter(
		proof_get_project_cards(),
		function( $card ) {
			return ! empty( $card['enabled'] ) && ( ! empty( $card['title'] ) || ! empty( $card['description'] ) );
		}
	);
	$limit = absint( $limit );

	return $limit ? array_slice( $cards, 0, $limit, true ) : $cards;
}

/**
 * Whether a URL is on github.com, where a project's source usually lives.
 *
 * @param string $url URL.
 * @return bool
 */
function proof_is_github_url( $url ) {
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );

	return in_array( $host, array( 'github.com', 'www.github.com' ), true );
}

/**
 * A project card's links, in display order. The card's URL comes first,
 * labeled with its saved link label, or "Visit Site" when that label is
 * empty. When that URL is on github.com and the card has no source URL, the
 * fallback label is "Source" instead, because the URL already leads to the
 * source. The source URL follows, labeled "Source". Since 2.4.0 a third link,
 * "Build Notes", leads to the archive of the card's notes tag, when
 * proof_get_project_card_notes_url() finds one. A link without a URL is left
 * out, so a card without URLs has no links.
 *
 * @param array $card A card from proof_get_project_cards().
 * @return array[] Each link has url, label (the visible text) and name (the
 *                 accessible name: the label, then the card title).
 */
function proof_get_project_card_links( $card ) {
	$field = function( $key ) use ( $card ) {
		return isset( $card[ $key ] ) ? trim( (string) $card[ $key ] ) : '';
	};
	$url        = $field( 'url' );
	$source_url = $field( 'source_url' );
	$link_label = $field( 'link_label' );
	$title      = $field( 'title' );
	$notes_url  = proof_get_project_card_notes_url( $card );
	$links      = array();

	if ( '' !== $url ) {
		if ( '' !== $link_label ) {
			$label = $link_label;
		} elseif ( '' === $source_url && proof_is_github_url( $url ) ) {
			$label = __( 'Source', 'proof' );
		} else {
			$label = __( 'Visit Site', 'proof' );
		}

		$links[] = array(
			'url'   => $url,
			'label' => $label,
		);
	}

	if ( '' !== $source_url ) {
		$links[] = array(
			'url'   => $source_url,
			'label' => __( 'Source', 'proof' ),
		);
	}

	if ( '' !== $notes_url ) {
		$links[] = array(
			'url'   => $notes_url,
			'label' => __( 'Build Notes', 'proof' ),
		);
	}

	foreach ( $links as &$link ) {
		$link['name'] = proof_get_project_card_link_name( $link['label'], $title );
	}

	unset( $link );

	return $links;
}

/**
 * The accessible name of a project card link: its label, then the card title,
 * as in "Source: Example", or the label alone when the card has no title.
 * Since 2.4.0 a Build Notes archive uses the same text as its title.
 *
 * @param string $label Link label.
 * @param string $title Card title.
 * @return string Plain text.
 */
function proof_get_project_card_link_name( $label, $title ) {
	$title = trim( (string) $title );

	/* translators: 1: link label, such as "Source", 2: project title */
	return '' !== $title ? sprintf( __( '%1$s: %2$s', 'proof' ), $label, $title ) : $label;
}

/**
 * Since 2.4.0: where a project card's Build Notes link leads. That is the
 * archive of the post tag whose slug is the card's notes_tag, but only when
 * the tag exists and has at least one published post, so the link never
 * leads to a 404 or an empty archive. The check asks for the same posts a
 * visitor's tag archive lists: published posts of the post type.
 *
 * @param array $card A card from proof_get_project_cards().
 * @return string The tag archive URL, or an empty string.
 */
function proof_get_project_card_notes_url( $card ) {
	$slug = isset( $card['notes_tag'] ) ? trim( (string) $card['notes_tag'] ) : '';

	if ( '' === $slug ) {
		return '';
	}

	$term = get_term_by( 'slug', $slug, 'post_tag' );

	if ( ! $term instanceof WP_Term ) {
		return '';
	}

	$published = get_posts(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'tag_id'                 => (int) $term->term_id,
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	if ( empty( $published ) ) {
		return '';
	}

	$url = get_term_link( $term );

	return is_string( $url ) ? $url : '';
}

/**
 * Since 2.4.0: the project card whose notes tag is the given tag, which makes
 * that tag's archive the card's Build Notes. Cards the Projects page shows
 * come first, in its order, then hidden cards in the same display order (see
 * proof_get_project_cards()), so a tag set on a shown card and a hidden one
 * names the shown card.
 *
 * @param WP_Term|null $term A post tag. Defaults to the tag of the current
 *                           tag archive.
 * @return array|null A card from proof_get_project_cards(), or null.
 */
function proof_get_build_notes_card( $term = null ) {
	if ( null === $term ) {
		$term = is_tag() ? get_queried_object() : null;
	}

	if ( ! $term instanceof WP_Term || 'post_tag' !== $term->taxonomy || '' === (string) $term->slug ) {
		return null;
	}

	foreach ( proof_get_visible_project_cards() + proof_get_project_cards() as $card ) {
		if ( $term->slug === $card['notes_tag'] ) {
			return $card;
		}
	}

	return null;
}

/**
 * Since 2.4.0: a Build Notes archive's title, in plain text: "Build Notes:"
 * and the card title, the accessible name of the card's Build Notes link.
 *
 * @param array $card A card from proof_get_project_cards().
 * @return string
 */
function proof_get_build_notes_title( $card ) {
	return proof_get_project_card_link_name( __( 'Build Notes', 'proof' ), isset( $card['title'] ) ? $card['title'] : '' );
}

/**
 * A card description as plain text, trimmed to about 25 words, for the
 * homepage's What I'm Building column. The Projects page shows it in full.
 *
 * @param array $card  A card from proof_get_project_cards().
 * @param int   $words Word limit.
 * @return string Plain text, ending in an ellipsis entity when trimmed.
 */
function proof_get_project_card_summary( $card, $words = 25 ) {
	$text = isset( $card['description'] ) ? proof_clean_excerpt_source( $card['description'] ) : '';

	return '' === $text ? '' : wp_trim_words( $text, absint( $words ), '&hellip;' );
}

/**
 * How many projects and posts the homepage's Build / Write section shows in
 * each column.
 */
function proof_get_identity_build_write_count() {
	return 3;
}


function proof_get_projects_writing_heading() {
	$default = 'Project Writing';
	return trim( get_theme_mod( 'proof_projects_writing_heading', $default ) );
}
/**
 * The category slug of the Projects page's writing section. Since 2.5.0 it is
 * read with proof_sanitize_slug_input(), so anything saved that is not a
 * slug, such as the setting object the field's earlier sanitize_callback could
 * store, falls back to projects instead of breaking the page.
 */
function proof_get_projects_writing_category_slug() {
	$slug = proof_sanitize_slug_input( get_theme_mod( 'proof_projects_writing_category_slug', 'projects' ) );

	return $slug ? $slug : 'projects';
}

function proof_get_projects_writing_posts_per_page() {
	return 6;
}

function proof_get_projects_writing_current_page() {
	return max(
		1,
		absint( get_query_var( 'paged' ) ),
		absint( get_query_var( 'page' ) )
	);
}

function proof_get_projects_writing_query() {
	return new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => proof_get_projects_writing_posts_per_page(),
			'category_name'       => proof_get_projects_writing_category_slug(),
			'paged'               => proof_get_projects_writing_current_page(),
			'ignore_sticky_posts' => true,
		)
	);
}

function proof_get_projects_writing_archive_url() {
	$term = get_category_by_slug( proof_get_projects_writing_category_slug() );

	if ( $term instanceof WP_Term ) {
		return get_category_link( $term );
	}

	return '';
}

function proof_get_the_work_description() {
	$default = 'A guide to my writing: AI and technology now, plus the back catalog on discipline and recovery and the frameworks that came out of it.';
	return trim( get_theme_mod( 'proof_the_work_description', $default ) );
}

function proof_get_the_work_start_here_url() {
	$default = proof_get_post_url_by_path( 'start-here-raise-your-standards' );
	return esc_url( get_theme_mod( 'proof_the_work_start_here_url', $default ) );
}

function proof_get_subscribe_url() {
	return home_url( '/subscribe/' );
}

function proof_get_contact_url() {
	return home_url( '/contact-jim-lunsford/' );
}

/**
 * Open to Work's default copy. Since 2.4.0 its heading and two paragraphs are
 * Customizer settings (proof_open_to_work_heading, _first_paragraph and
 * _second_paragraph); its links stay in template-parts/site/open-to-work.php.
 * Since 2.7.0 the theme ships no copy for them: all three defaults are empty,
 * the copy is whatever the site saves, and with no heading saved the section
 * does not print.
 */
function proof_get_open_to_work_defaults() {
	return array(
		'heading'          => '',
		'first_paragraph'  => '',
		'second_paragraph' => '',
	);
}

/**
 * Open to Work's heading and paragraphs as saved, in plain text, trimmed. An
 * empty paragraph is left out. With nothing saved the heading is empty and
 * there are no paragraphs, so template-parts/site/open-to-work.php prints
 * nothing.
 *
 * @return array 'heading' (string) and 'paragraphs' (zero to two strings, in
 *               order).
 */
function proof_get_open_to_work_copy() {
	$defaults = proof_get_open_to_work_defaults();
	$copy     = array(
		'heading'    => trim( (string) get_theme_mod( 'proof_open_to_work_heading', $defaults['heading'] ) ),
		'paragraphs' => array(),
	);

	foreach ( array( 'first_paragraph', 'second_paragraph' ) as $field ) {
		$paragraph = trim( (string) get_theme_mod( 'proof_open_to_work_' . $field, $defaults[ $field ] ) );

		if ( '' !== $paragraph ) {
			$copy['paragraphs'][] = $paragraph;
		}
	}

	return $copy;
}

/**
 * Whether the front page hides the site masthead. Since 2.1.0 the setting
 * defaults to false, so the homepage shows the masthead unless it is set.
 */
function proof_is_front_header_hidden() {
	return is_front_page() && (bool) get_theme_mod( 'proof_identity_hide_front_nav', false );
}

function proof_get_identity_name() {
	$default = 'Jim Lunsford';
	return trim( get_theme_mod( 'proof_identity_name', $default ) );
}

function proof_get_identity_line() {
	$default = '';
	return trim( get_theme_mod( 'proof_identity_line', $default ) );
}

function proof_get_identity_bio() {
	$default = 'I build and maintain web applications, browser games, and publishing software, using AI workflows I built for coding and publishing. I write about AI and technology, and I\'ve published books on discipline and recovery. I build on my own time because I love the work. If something I\'ve built or written helps you, it did its job.';
	return trim( get_theme_mod( 'proof_identity_bio', $default ) );
}

function proof_get_identity_primary_button_label() {
	$default = 'Visit the Microblog';
	return trim( get_theme_mod( 'proof_identity_primary_button_label', $default ) );
}

function proof_get_identity_primary_button_url() {
	$default = proof_get_microblog_url();
	return esc_url( get_theme_mod( 'proof_identity_primary_button_url', $default ) );
}

function proof_get_identity_secondary_button_label() {
	$default = 'Contact';
	return trim( get_theme_mod( 'proof_identity_secondary_button_label', $default ) );
}

function proof_get_identity_secondary_button_url() {
	$default = proof_get_contact_url();
	return esc_url( get_theme_mod( 'proof_identity_secondary_button_url', $default ) );
}

/**
 * Return optimized front-page identity avatar markup.
 *
 * Proof keeps the Customizer-selected attachment as the source of truth, then
 * creates a few small lossy WebP derivatives in the uploads directory. This
 * avoids serving a heavy lossless source file for a portrait that is rendered
 * at a small size while preserving the ability to change the image later.
 *
 * @param int $attachment_id Image attachment ID.
 * @return string Image markup.
 */
function proof_get_identity_avatar_image( $attachment_id ) {
	$attachment_id = absint( $attachment_id );

	if ( ! $attachment_id ) {
		return '';
	}

	$sizes = '(max-width: 420px) 46vw, (max-width: 720px) 188px, 140px';
	$alt   = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );

	if ( '' === $alt ) {
		$alt = proof_get_identity_name();
	}

	$attrs = array(
		'class'         => 'proof-identity-avatar-image',
		'alt'           => $alt,
		'loading'       => 'eager',
		'decoding'      => 'async',
		'fetchpriority' => 'high',
		'sizes'         => $sizes,
	);

	$fallback = wp_get_attachment_image( $attachment_id, 'medium', false, $attrs );
	$mime     = get_post_mime_type( $attachment_id );

	if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return $fallback;
	}

	$source_path = get_attached_file( $attachment_id );

	if ( ! $source_path || ! is_readable( $source_path ) ) {
		return $fallback;
	}

	$uploads = wp_upload_dir();

	if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) || empty( $uploads['baseurl'] ) ) {
		return $fallback;
	}

	$cache_dir = trailingslashit( $uploads['basedir'] ) . 'proof-cache';
	$cache_url = trailingslashit( $uploads['baseurl'] ) . 'proof-cache';

	if ( ! is_dir( $cache_dir ) && ! wp_mkdir_p( $cache_dir ) ) {
		return $fallback;
	}

	$source_mtime = filemtime( $source_path );
	$source_mtime = $source_mtime ? (int) $source_mtime : 0;
	$cache_key    = 'proof-avatar-v1-' . $attachment_id . '-' . $source_mtime;
	$targets      = array( 160, 200, 400 );
	$generated    = array();

	foreach ( $targets as $size ) {
		$filename = $cache_key . '-' . $size . '.webp';
		$path     = trailingslashit( $cache_dir ) . $filename;
		$url      = trailingslashit( $cache_url ) . $filename;

		if ( ! file_exists( $path ) ) {
			$editor = wp_get_image_editor( $source_path );

			if ( is_wp_error( $editor ) ) {
				continue;
			}

			$resized = $editor->resize( $size, $size, true );

			if ( is_wp_error( $resized ) ) {
				continue;
			}

			$quality = $editor->set_quality( 75 );

			if ( is_wp_error( $quality ) ) {
				continue;
			}

			$saved = $editor->save( $path, 'image/webp' );

			if ( is_wp_error( $saved ) ) {
				continue;
			}
		}

		if ( file_exists( $path ) ) {
			$generated[ $size ] = $url;
		}
	}

	if ( empty( $generated[160] ) || empty( $generated[200] ) || empty( $generated[400] ) ) {
		return $fallback;
	}

	return sprintf(
		'<img src="%1$s" srcset="%2$s 160w, %3$s 200w, %4$s 400w" sizes="%5$s" width="200" height="200" class="proof-identity-avatar-image" alt="%6$s" loading="eager" decoding="async" fetchpriority="high">',
		esc_url( $generated[200] ),
		esc_url( $generated[160] ),
		esc_url( $generated[200] ),
		esc_url( $generated[400] ),
		esc_attr( $sizes ),
		esc_attr( $alt )
	);
}

function proof_get_identity_profile_image_id() {
	$image_id = absint( get_theme_mod( 'proof_identity_profile_image_id', 0 ) );

	if ( $image_id ) {
		return $image_id;
	}

	$image_id = absint( get_theme_mod( 'proof_author_block_image_id', 0 ) );

	if ( $image_id ) {
		return $image_id;
	}

	return absint( get_theme_mod( 'custom_logo', 0 ) );
}

function proof_get_identity_destinations_heading() {
	$default = 'Start Here';
	return trim( get_theme_mod( 'proof_identity_destinations_heading', $default ) );
}

function proof_get_articles_url() {
	return home_url( '/articles/' );
}

function proof_get_core_frameworks_url() {
	return home_url( '/core-frameworks/' );
}

/**
 * The homepage Start Here slots, in display order. The keys are persistent
 * setting identities, not destinations: the_work holds Why I Build This Way.
 * Since 2.8.0 the defaults are what JimLunsford.com shows: that post, Core
 * Frameworks and About Jim Lunsford, with their live text. Every other slot
 * keeps its title and description but has no default URL, so it stays hidden
 * until a URL is saved, and a reset can't bring back the cards the site
 * retired. The post's slot links its permalink while it is published, and
 * the home page without it, as The Work's Start Here cards do.
 */
function proof_get_identity_destination_defaults() {
	return array(
		'microblog'          => array(
			'title'       => 'Microblog',
			'description' => 'Short posts, project updates, photos, training notes, cats, code progress, and the parts of life that do not need to become full articles.',
			'url'         => '',
		),
		'the_work'           => array(
			'title'       => 'Why I Build This Way',
			'description' => 'Why I build web apps, browser games, and publishing software, and the reason behind each project.',
			'url'         => proof_get_post_url_by_path( 'why-i-build-this-way' ),
		),
		'articles'           => array(
			'title'       => 'Articles',
			'description' => 'Longform writing on discipline, resilience, recovery, and growth for those committed to building strength, clarity, and lasting change.',
			'url'         => '',
		),
		'projects'           => array(
			'title'       => 'Projects',
			'description' => 'The web apps, browser games, and publishing software I build and maintain, plus the build notes behind them.',
			'url'         => '',
		),
		'law_enforcement'   => array(
			'title'       => 'Law Enforcement & Corrections',
			'description' => 'Firsthand stories from my years in law enforcement and corrections, including investigations, arrests, warrant service, and the experiences that shaped me.',
			'url'         => '',
		),
		'core_frameworks'    => array(
			'title'       => 'Core Frameworks',
			'description' => 'The PERIOD Code, How to Rebuild Yourself, The Discipline Loop, and Pure Execution Mode, four systems for values, rebuilding, reinforcement, and execution.',
			'url'         => proof_get_core_frameworks_url(),
		),
		'book'               => array(
			'title'       => 'Books',
			'description' => 'Books on discipline, ownership, self-trust, and rebuilding your life.',
			'url'         => '',
		),
		'about'              => array(
			'title'       => 'About Jim Lunsford',
			'description' => 'The longer version of who I am, what shaped me, and why this work exists.',
			'url'         => proof_get_about_url(),
		),
		'contact'            => array(
			'title'       => 'Contact',
			'description' => 'Reach out if something I am building, writing, or sharing connects with you.',
			'url'         => '',
		),
		'recovery_beyond_aa' => array(
			'title'       => 'Recovery Beyond AA',
			'description' => 'Writing for people who want recovery rooted in ownership, autonomy, standards, and self-governance.',
			'url'         => '',
		),
	);
}

function proof_get_identity_destination_links() {
	$links = proof_get_identity_destination_defaults();

	foreach ( $links as $link_key => &$link ) {
		$link['title']       = trim( get_theme_mod( 'proof_identity_destination_' . $link_key . '_title', $link['title'] ) );
		$link['description'] = trim( get_theme_mod( 'proof_identity_destination_' . $link_key . '_description', $link['description'] ) );
		$link['url']         = esc_url( get_theme_mod( 'proof_identity_destination_' . $link_key . '_url', $link['url'] ) );
	}

	unset( $link );

	return array_values(
		array_filter(
			$links,
			function( $link ) {
				return ! empty( $link['title'] ) && ! empty( $link['url'] );
			}
		)
	);
}

/**
 * Four curated homepage books, in display order. Book pages own the full copy.
 *
 * The attachment IDs are JimLunsford.com defaults, not portable media assets.
 * Customizer values replace these defaults without a template change.
 * Keys are persistent setting identities, not display positions: keep `one`
 * for The PERIOD Code and `two` for The Disciplined Operator. New slots
 * `three` and `four` display between them without migrating saved values.
 */
function proof_get_identity_published_books_defaults() {
	return array(
		'one' => array(
			'title'       => 'The PERIOD Code',
			'description' => 'Six non-negotiable values to take back your life and keep it.',
			'url'         => home_url( '/period-code/' ),
			'image_id'    => 2586,
		),
		'three' => array(
			'title'       => 'How to Rebuild Yourself',
			'description' => 'Raise standards, build structure, create proof, and become someone you can trust.',
			'url'         => home_url( '/how-to-rebuild-yourself/' ),
			'image_id'    => 2690,
		),
		'four' => array(
			'title'       => 'The Discipline Loop',
			'description' => 'Repeated action creates proof, rebuilds self-trust, and stabilizes identity.',
			'url'         => home_url( '/discipline-loop/' ),
			'image_id'    => 2698,
		),
		'two' => array(
			'title'       => 'The Disciplined Operator',
			'description' => 'A manifesto for self-command.',
			'url'         => 'https://disciplinedoperator.com/',
			'image_id'    => 2615,
		),
	);
}

function proof_get_identity_published_books() {
	$books = proof_get_identity_published_books_defaults();

	foreach ( $books as $key => &$book ) {
		$prefix              = 'proof_identity_published_books_' . $key . '_';
		$book['title']       = trim( get_theme_mod( $prefix . 'title', $book['title'] ) );
		$book['description'] = trim( get_theme_mod( $prefix . 'description', $book['description'] ) );
		$book['url']         = esc_url( get_theme_mod( $prefix . 'url', $book['url'] ) );
		$book['image_id']    = absint( get_theme_mod( $prefix . 'image_id', $book['image_id'] ) );
	}
	unset( $book );

	return array_values(
		array_filter(
			$books,
			function( $book ) {
				return '' !== $book['title'] && '' !== $book['url'] && wp_attachment_is_image( $book['image_id'] );
			}
		)
	);
}

/**
 * Newest published posts for the homepage's Latest Writing column, by
 * original publication date. Every category and featured post is eligible and
 * sticky status is ignored. Keep this separate from the curated exclusions
 * used by other feeds.
 *
 * @param int $count Most posts to select. The homepage asks for
 *                   proof_get_identity_build_write_count() (three).
 * @return WP_Query
 */
function proof_get_identity_latest_work_query( $count = 5 ) {
	return new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, absint( $count ) ),
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}

function proof_get_identity_gallery_image_ids() {
	$image_ids = array();

	for ( $index = 1; $index <= 4; $index++ ) {
		$image_id = absint( get_theme_mod( 'proof_identity_gallery_image_' . $index . '_id', 0 ) );

		if ( $image_id ) {
			$image_ids[] = $image_id;
		}
	}

	return $image_ids;
}

function proof_get_identity_social_heading() {
	$default = 'Follow';
	return trim( get_theme_mod( 'proof_identity_social_heading', $default ) );
}

function proof_get_identity_social_defaults() {
	return array(
		'microblog' => array(
			'label' => 'Microblog',
			'url'   => proof_get_microblog_url(),
		),
		'x'         => array(
			'label' => 'X',
			'url'   => 'https://x.com/jimlunsford',
		),
		'github'    => array(
			'label' => 'GitHub',
			'url'   => 'https://github.com/jimlunsford',
		),
		'linkedin'  => array(
			'label' => 'LinkedIn',
			'url'   => 'https://www.linkedin.com/in/lunsfordjim/',
		),
		'youtube'   => array(
			'label' => 'YouTube',
			'url'   => 'https://www.youtube.com/@jimlunsford',
		),
		'contact'   => array(
			'label' => 'Contact',
			'url'   => '',
		),
		'facebook'  => array(
			'label' => 'Facebook',
			'url'   => '',
		),
	);
}

function proof_get_identity_social_links() {
	$links = proof_get_identity_social_defaults();

	foreach ( $links as $link_key => &$link ) {
		$link['label'] = trim( get_theme_mod( 'proof_identity_social_' . $link_key . '_label', $link['label'] ) );
		$link['url']   = esc_url( get_theme_mod( 'proof_identity_social_' . $link_key . '_url', $link['url'] ) );
	}

	unset( $link );

	return array_values(
		array_filter(
			$links,
			function( $link ) {
				return ! empty( $link['label'] ) && ! empty( $link['url'] );
			}
		)
	);
}

function proof_get_category_archive_url( $slug ) {
	$term = get_category_by_slug( $slug );

	if ( $term instanceof WP_Term ) {
		return get_category_link( $term );
	}

	return home_url( '/' );
}

function proof_get_post_id_by_path( $path, $post_type = 'post' ) {
	$post = get_page_by_path( $path, OBJECT, $post_type );
	return $post instanceof WP_Post && proof_is_published_post( $post->ID, $post_type ) ? (int) $post->ID : 0;
}

/**
 * Curated links on public theme pages may only resolve published content.
 *
 * @param int    $post_id   Candidate post ID.
 * @param string $post_type Expected post type.
 * @return bool Whether this ID is a published post of the expected type.
 */
function proof_is_published_post( $post_id, $post_type = 'post' ) {
	$post_id = absint( $post_id );

	if ( ! $post_id ) {
		return false;
	}

	$post = get_post( $post_id );

	return $post instanceof WP_Post && $post_type === $post->post_type && 'publish' === $post->post_status;
}

function proof_get_post_url_by_path( $path, $post_type = 'post' ) {
	$post_id = proof_get_post_id_by_path( $path, $post_type );
	return $post_id ? get_permalink( $post_id ) : home_url( '/' );
}

function proof_get_featured_post_ids_by_path( $paths, $post_type = 'post' ) {
	$ids = array();

	foreach ( $paths as $path ) {
		$post_id = proof_get_post_id_by_path( $path, $post_type );
		if ( $post_id ) {
			$ids[] = $post_id;
		}
	}

	return $ids;
}

function proof_get_home_featured_paths() {
	return array(
		'start-here-raise-your-standards',
		'ownership-in-recovery',
		'how-to-rebuild-self-trust-in-recovery',
		'how-to-rebuild-your-identity-after-addiction',
	);
}

function proof_get_home_featured_ids() {
	return proof_get_featured_post_ids_by_path( proof_get_home_featured_paths() );
}

function proof_get_recent_work_query( $args = array() ) {
	$defaults         = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 8,
		'post__not_in'        => proof_get_home_featured_ids(),
		'ignore_sticky_posts' => true,
	);
	$project_category = get_category_by_slug( proof_get_projects_writing_category_slug() );

	$parsed_args = wp_parse_args( $args, $defaults );

	if ( $project_category instanceof WP_Term ) {
		$excluded_categories = isset( $parsed_args['category__not_in'] ) ? (array) $parsed_args['category__not_in'] : array();
		$excluded_categories[] = (int) $project_category->term_id;

		$parsed_args['category__not_in'] = array_values( array_unique( array_filter( $excluded_categories ) ) );
	}

	return new WP_Query( $parsed_args );
}

function proof_get_start_here_heading() {
	$default = 'New Here? Start Here.';
	return trim( get_theme_mod( 'proof_start_here_heading', $default ) );
}

/**
 * The Work's Start Here cards, in the order they print. The keys are setting
 * identities (proof_start_here_{key}_title, _description and _url), not
 * descriptions of the cards: since 2.7.0 the defaults are the four cards
 * JimLunsford.com saves, in its order, so 'about' holds Core Frameworks and
 * the About card is 'optional_2'.
 */
function proof_get_start_here_card_defaults() {
	return array(
		'primary'   => array(
			'title'       => 'How I Actually Build Software With AI',
			'description' => 'The system behind my AI-assisted development: one chat decides what should happen, another carries out the work, and I decide what happens next.',
			'url'         => proof_get_post_url_by_path( 'how-i-actually-build-software-with-ai' ),
		),
		'about'     => array(
			'title'       => 'Core Frameworks',
			'description' => 'The main systems behind my work: The PERIOD Code, How to Rebuild Yourself, Pure Execution Mode and The Discipline Loop. Start here to understand how the doctrine fits together.',
			'url'         => proof_get_core_frameworks_url(),
		),
		'optional_1' => array(
			'title'       => 'Start Here: Raise Your Standards',
			'description' => 'A direct introduction to the core idea behind this work: higher standards, discipline, proof, and rebuilding without dependency.',
			'url'         => proof_get_post_url_by_path( 'start-here-raise-your-standards' ),
		),
		'optional_2' => array(
			'title'       => 'About Jim Lunsford',
			'description' => 'The story behind the work: addiction, trauma, loss, law enforcement, recovery work, family, hard resets, and the standards that shape what I build, write, and share.',
			'url'         => proof_get_about_url(),
		),
	);
}

function proof_get_start_here_cards() {
	$cards = proof_get_start_here_card_defaults();

	foreach ( $cards as $card_key => &$card ) {
		$card['title']       = trim( get_theme_mod( 'proof_start_here_' . $card_key . '_title', $card['title'] ) );
		$card['description'] = trim( get_theme_mod( 'proof_start_here_' . $card_key . '_description', $card['description'] ) );
		$card['url']         = esc_url( get_theme_mod( 'proof_start_here_' . $card_key . '_url', $card['url'] ) );
	}

	unset( $card );

	return $cards;
}

function proof_get_pillars_heading() {
	$default = 'The Five Pillars';
	return trim( get_theme_mod( 'proof_pillars_heading', $default ) );
}

function proof_get_pillars_intro() {
	$default = 'The core ideas in my discipline and recovery writing: Higher Standards, Discipline, Self-Trust, Identity Rebuild, and Recovery Without Dependency. Together, they show people how to rebuild themselves with structure, proof, and long-term strength.';
	return trim( get_theme_mod( 'proof_pillars_intro', $default ) );
}

function proof_get_pillar_defaults() {
	return array(
		'standards' => array(
			'title'       => 'Higher Standards',
			'description' => 'Change starts when excuses lose authority and the minimum standard rises.',
			'links'       => array(
				array(
					'label' => 'Start Here: Raise Your Standards',
					'url'   => proof_get_post_url_by_path( 'start-here-raise-your-standards' ),
				),
				array(
					'label' => 'How to Raise Your Standards in Recovery',
					'url'   => proof_get_post_url_by_path( 'how-to-raise-your-standards-in-recovery' ),
				),
				array(
					'label' => 'What Are Recovery Standards?',
					'url'   => proof_get_post_url_by_path( 'what-are-recovery-standards' ),
				),
			),
		),
		'discipline' => array(
			'title'       => 'Discipline',
			'description' => 'Discipline is the operating system that replaces drift and keeps change moving.',
			'links'       => array(
				array(
					'label' => 'What Discipline Really Is',
					'url'   => proof_get_post_url_by_path( 'what-discipline-really-is' ),
				),
				array(
					'label' => 'The Discipline Loop',
					'url'   => proof_get_post_url_by_path( 'the-discipline-loop' ),
				),
				array(
					'label' => 'The Discipline Dispatch',
					'url'   => proof_get_category_archive_url( 'discipline-dispatch' ),
				),
			),
		),
		'self-trust' => array(
			'title'       => 'Self-Trust',
			'description' => 'Self-trust is rebuilt through proof, repeated action, and visible patterns.',
			'links'       => array(
				array(
					'label' => 'How to Rebuild Self-Trust in Recovery',
					'url'   => proof_get_post_url_by_path( 'how-to-rebuild-self-trust-in-recovery' ),
				),
				array(
					'label' => 'Ownership in Recovery',
					'url'   => proof_get_post_url_by_path( 'ownership-in-recovery' ),
				),
				array(
					'label' => 'Recovery Standard: Self-Trust Is Built',
					'url'   => proof_get_post_url_by_path( 'recovery-standard-evidence-over-promises' ),
				),
			),
		),
		'identity'   => array(
			'title'       => 'Identity Rebuild',
			'description' => 'Lasting change requires identity reconstruction, not just behavior management.',
			'links'       => array(
				array(
					'label' => 'How to Rebuild Your Identity After Addiction',
					'url'   => proof_get_post_url_by_path( 'how-to-rebuild-your-identity-after-addiction' ),
				),
				array(
					'label' => 'Why Life Feels Empty After Early Recovery',
					'url'   => proof_get_post_url_by_path( 'why-life-feels-empty-after-early-recovery' ),
				),
				array(
					'label' => 'Identity After Rock Bottom',
					'url'   => proof_get_post_url_by_path( 'identity-after-rock-bottom' ),
				),
			),
		),
		'dependency' => array(
			'title'       => 'Recovery Without Dependency',
			'description' => 'Real recovery should increase freedom, not permanent reliance on an institution or label.',
			'links'       => array(
				array(
					'label' => 'Start Here: What Is Recovery Beyond AA?',
					'url'   => proof_get_post_url_by_path( 'start-here-what-is-recovery-beyond-aa' ),
				),
				array(
					'label' => 'Recovery Beyond AA',
					'url'   => proof_get_category_archive_url( 'recovery-beyond-aa' ),
				),
				array(
					'label' => 'False Success and Real Failure',
					'url'   => proof_get_post_url_by_path( 'recovery-beyond-aa-false-success-and-real-failure' ),
				),
			),
		),
	);
}

function proof_get_pillar_data() {
	$pillars = proof_get_pillar_defaults();

	foreach ( $pillars as $pillar_key => &$pillar ) {
		$pillar['title']       = trim( get_theme_mod( 'proof_pillar_' . $pillar_key . '_title', $pillar['title'] ) );
		$pillar['description'] = trim( get_theme_mod( 'proof_pillar_' . $pillar_key . '_description', $pillar['description'] ) );

		foreach ( $pillar['links'] as $index => &$link ) {
			$link_number   = $index + 1;
			$default_label = $link['label'];
			$default_url   = $link['url'];

			$link['label'] = trim( get_theme_mod( 'proof_pillar_' . $pillar_key . '_link_' . $link_number . '_label', $default_label ) );
			$link['url']   = esc_url( get_theme_mod( 'proof_pillar_' . $pillar_key . '_link_' . $link_number . '_url', $default_url ) );
		}
	}

	unset( $link, $pillar );

	return $pillars;
}

function proof_get_problem_routing_heading() {
	$default = 'Start With the Problem You Are Facing';
	return trim( get_theme_mod( 'proof_problem_routing_heading', $default ) );
}

function proof_get_problem_routing_intro() {
	$default = 'If you already know the problem you are trying to solve, start there. These paths help new readers find the part of the work that matches what they are facing right now.';
	return trim( get_theme_mod( 'proof_problem_routing_intro', $default ) );
}

function proof_get_problem_route_defaults() {
	return array(
		'relapse' => array(
			'title'       => 'Relapse and Instability',
			'description' => 'Start with structure that holds when life gets stressful.',
			'url'         => proof_get_post_url_by_path( 'prevent-relapse-in-recovery' ),
		),
		'empty' => array(
			'title'       => 'Empty Early Recovery',
			'description' => 'Read this when quiet feels more like a void than peace.',
			'url'         => proof_get_post_url_by_path( 'why-life-feels-empty-after-early-recovery' ),
		),
		'trust' => array(
			'title'       => 'Broken Self-Trust',
			'description' => 'Rebuild trust through proof, not promises.',
			'url'         => proof_get_post_url_by_path( 'how-to-rebuild-self-trust-in-recovery' ),
		),
		'identity' => array(
			'title'       => 'Identity Collapse',
			'description' => 'Start here when the old identity is gone and nothing stable has replaced it yet.',
			'url'         => proof_get_post_url_by_path( 'how-to-rebuild-your-identity-after-addiction' ),
		),
		'dependency' => array(
			'title'       => 'Recovery Without Dependency',
			'description' => 'Read the essays that challenge permanent powerlessness and borrowed stability.',
			'url'         => proof_get_category_archive_url( 'recovery-beyond-aa' ),
		),
		'discipline' => array(
			'title'       => 'Need More Structure and Discipline',
			'description' => 'Start here if you need stronger daily structure, clearer standards, and a more disciplined way to rebuild.',
			'url'         => proof_get_post_url_by_path( 'what-discipline-really-is' ),
		),
	);
}

function proof_get_problem_routes() {
	$routes = proof_get_problem_route_defaults();

	foreach ( $routes as $route_key => &$route ) {
		$route['title']       = trim( get_theme_mod( 'proof_problem_route_' . $route_key . '_title', $route['title'] ) );
		$route['description'] = trim( get_theme_mod( 'proof_problem_route_' . $route_key . '_description', $route['description'] ) );
		$route['url']         = esc_url( get_theme_mod( 'proof_problem_route_' . $route_key . '_url', $route['url'] ) );
	}

	unset( $route );

	return array_values( $routes );
}

/**
 * The category The Work's "Browse All Writing" index lists first, by slug.
 * Since 2.7.0 it is AI & Tech, the site's current writing.
 *
 * @return string A category slug.
 */
function proof_get_writing_lead_category_slug() {
	return 'ai-tech';
}

/**
 * The Work's "Browse All Writing" index: every category with published posts,
 * except the configured Projects category and any categories beneath it. Since
 * 2.7.0 the lead category (proof_get_writing_lead_category_slug()) comes first
 * when it has a post; the rest follow with most posts first, then by name. New
 * categories appear once they have a post.
 *
 * @return array[] Each entry has name, url, description (plain text, trimmed
 *                 like excerpts) and count (the category's published posts).
 */
function proof_get_writing_categories() {
	$args = array(
		'taxonomy'     => 'category',
		'hide_empty'   => true,
		'hierarchical' => false,
	);

	$projects = get_category_by_slug( proof_get_projects_writing_category_slug() );
	if ( $projects instanceof WP_Term ) {
		$args['exclude_tree'] = array( (int) $projects->term_id );
	}

	$terms = get_terms( $args );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	$lead = proof_get_writing_lead_category_slug();

	usort(
		$terms,
		function ( $a, $b ) use ( $lead ) {
			$a_leads = $lead === $a->slug;
			if ( $a_leads !== ( $lead === $b->slug ) ) {
				return $a_leads ? -1 : 1;
			}

			if ( (int) $a->count !== (int) $b->count ) {
				return (int) $b->count - (int) $a->count;
			}

			$by_name = strnatcasecmp( $a->name, $b->name );
			return 0 !== $by_name ? $by_name : (int) $a->term_id - (int) $b->term_id;
		}
	);

	$categories = array();
	foreach ( $terms as $term ) {
		$categories[] = array(
			'name'        => $term->name,
			'url'         => get_category_link( $term ),
			'description' => wp_trim_words( proof_clean_excerpt_source( $term->description ), 28, '&hellip;' ),
			'count'       => (int) $term->count,
		);
	}

	return $categories;
}

function proof_get_lane_data() {
	$law_intro_post_id = proof_get_post_id_by_path( 'why-i-loved-the-work' );
	return array(
		'articles'             => array(
			'title'          => 'Articles',
			'description'    => 'Long-form writing that fully teaches a concept, framework, or hard-earned lesson.',
			'start_here_url' => proof_get_post_url_by_path( 'start-here-raise-your-standards' ),
			'featured_paths' => array(
				'how-to-raise-your-standards-in-recovery',
				'ownership-in-recovery',
				'how-to-rebuild-self-trust-in-recovery',
				'how-to-rebuild-your-identity-after-addiction',
			),
		),
		'notes'                => array(
			'title'          => 'Notes',
			'description'    => 'Working thoughts, reflections, and observations shared for those who value clarity, awareness, and continual refinement.',
			'start_here_url' => proof_get_post_url_by_path( 'start-here-raise-your-standards' ),
			'featured_paths' => array(
				'why-this-site-looks-the-way-it-does',
				'stop-waiting-for-life-to-get-easier',
				'if-its-meant-to-be-is-a-lie',
				'why-discipline-isnt-about-willpower',
			),
		),
		'law-enforcement-corrections' => array(
			'title'          => 'Law Enforcement & Corrections',
			'description'    => '', // Read the editable WordPress category description.
			'start_here_url' => $law_intro_post_id ? get_permalink( $law_intro_post_id ) : '',
			'featured_paths' => array(
				'why-i-loved-the-work',
			),
		),
		'recovery-standards'   => array(
			'title'          => 'Recovery Standards',
			'description'    => 'Direct writing on stability, standards, self-governance, and the conditions that protect long-term recovery.',
			'start_here_url' => proof_get_post_url_by_path( 'what-are-recovery-standards' ),
			'featured_paths' => array(
				'what-are-recovery-standards',
				'recovery-standard-standards-replace-rules',
				'recovery-standard-evidence-over-promises',
				'recovery-standard-structure-before-insight',
			),
		),
		'discipline-dispatch'  => array(
			'title'          => 'Discipline Dispatch',
			'description'    => 'Direct execution-focused writing on discipline, ownership, identity, and standards.',
			'start_here_url' => proof_get_post_url_by_path( 'what-is-the-discipline-dispatch' ),
			'featured_paths' => array(
				'what-is-the-discipline-dispatch',
				'discipline-dispatch-do-something-today',
				'discipline-dispatch-discipline-is-not-a-mood',
				'discipline-dispatch-change-your-inputs',
			),
		),
		'recovery-beyond-aa'   => array(
			'title'          => 'Recovery Beyond AA',
			'description'    => 'Long-form essays challenging dependency-based recovery models and arguing for ownership, discipline, and autonomy.',
			'start_here_url' => proof_get_post_url_by_path( 'start-here-what-is-recovery-beyond-aa' ),
			'featured_paths' => array(
				'start-here-what-is-recovery-beyond-aa',
				'recovery-beyond-aa-false-success-and-real-failure',
				'recovery-beyond-aa-the-lie-of-powerlessness',
				'recovery-beyond-aa-dependency-culture',
			),
		),
	);
}

function proof_get_lane_config( $slug = '' ) {
	$lanes = proof_get_lane_data();
	return $slug && isset( $lanes[ $slug ] ) ? $lanes[ $slug ] : array();
}

function proof_get_lane_featured_urls( $slug, $lane = array() ) {
	if ( empty( $slug ) ) {
		return array();
	}

	if ( empty( $lane ) ) {
		$lane = proof_get_lane_config( $slug );
	}

	if ( empty( $lane['featured_paths'] ) || ! is_array( $lane['featured_paths'] ) ) {
		return array();
	}

	$urls = array();

	foreach ( $lane['featured_paths'] as $index => $featured_path ) {
		$link_number = $index + 1;
		$default_url = proof_get_post_url_by_path( $featured_path );
		$custom_url  = trim( (string) get_theme_mod( 'proof_archive_' . $slug . '_core_post_' . $link_number . '_url', $default_url ) );

		$urls[] = $custom_url ? esc_url_raw( $custom_url ) : $default_url;
	}

	return array_values( array_filter( $urls ) );
}

/**
 * Do not empty the new story category main query when all published posts
 * are presented as featured. An empty main query causes The SEO Framework to
 * noindex the category and omit its canonical, despite visible featured posts.
 * The archive template suppresses their duplicate feed entries on page one.
 */
function proof_category_keep_featured_in_query( $slug, $term, $featured_ids ) {
    return 'law-enforcement-corrections' === $slug
        && $term instanceof WP_Term
        && (int) $term->count > 0
        && (int) $term->count === count( $featured_ids );
}

function proof_get_lane_featured_post_ids( $slug, $lane = array() ) {
	$urls = proof_get_lane_featured_urls( $slug, $lane );
	$ids  = array();

	foreach ( $urls as $url ) {
		$post_id = url_to_postid( $url );

		if ( proof_is_published_post( $post_id ) ) {
			$ids[] = (int) $post_id;
		}
	}

	return array_values( array_unique( array_filter( $ids ) ) );
}

function proof_get_topic_hub_data( $slug ) {
	$hubs = array(
		'relapse-prevention-and-stability' => array(
			'title'       => 'Relapse Prevention and Stability',
			'intro'       => 'Relapse prevention comes from standards, structure, identity, and systems, not willpower alone.',
			'paths'       => array(
				'prevent-relapse-in-recovery',
				'why-relapse-after-recovery-happens-when-life-gets-better',
				'what-recovery-requires-after-sobriety',
				'why-life-feels-empty-after-early-recovery',
				'recovery-standard-structure-before-insight',
				'recovery-standard-stability-over-intensity',
				'recovery-standard-stress-proves-standards',
				'recovery-standard-stability-is-proof',
			),
		),
		'identity-rebuild-after-addiction' => array(
			'title'       => 'Identity Rebuild After Addiction',
			'intro'       => 'The deeper battle is identity. The work is not only to stop destroying yourself, but to become someone different through proof.',
			'paths'       => array(
				'how-to-rebuild-your-identity-after-addiction',
				'identity-after-rock-bottom',
				'how-to-rebuild-self-trust-in-recovery',
				'why-life-feels-empty-after-early-recovery',
				'how-to-build-purpose-in-recovery',
				'recovery-standard-evidence-over-promises',
				'recovery-standard-readiness-is-behavioral',
				'recovery-standard-progress-is-quiet',
			),
		),
		'discipline-as-the-operating-system' => array(
			'title'       => 'Discipline as the Operating System',
			'intro'       => 'Discipline is the structure that reduces negotiation and keeps change moving after the decision has been made.',
			'paths'       => array(
				'what-discipline-really-is',
				'the-discipline-loop',
				'comfort-is-the-silent-killer',
				'freedom-and-discipline',
				'discipline-dispatch-do-something-today',
				'discipline-dispatch-discipline-is-not-a-mood',
				'recovery-standard-discipline-internalized',
				'recovery-standard-stop-waiting-for-motivation',
			),
		),
		'recovery-beyond-aa-hub' => array(
			'title'       => 'Recovery Beyond AA',
			'intro'       => 'These essays challenge dependency, powerlessness, and borrowed stability, then point toward recovery built on ownership and discipline.',
			'paths'       => array(
				'start-here-what-is-recovery-beyond-aa',
				'recovery-beyond-aa-false-success-and-real-failure',
				'recovery-beyond-aa-the-lie-of-powerlessness',
				'recovery-beyond-aa-the-meeting-mentality',
				'recovery-beyond-aa-dogma-over-discipline',
				'recovery-beyond-aa-the-religion-problem',
				'recovery-beyond-aa-identity-in-chains',
				'recovery-beyond-aa-dependency-culture',
			),
		),
	);

	return isset( $hubs[ $slug ] ) ? $hubs[ $slug ] : array();
}

function proof_clean_excerpt_source( $content ) {
	$content = (string) $content;

	if ( '' === trim( $content ) ) {
		return '';
	}

	if ( function_exists( 'parse_blocks' ) && function_exists( 'serialize_blocks' ) && has_blocks( $content ) ) {
		$content = serialize_blocks( proof_filter_excerpt_blocks( parse_blocks( $content ) ) );
	}

	$content = preg_replace( '/<form\b[^>]*>.*?<\/form>/is', ' ', $content );
	$content = preg_replace( '/\[(mailpoet_form|mailpoet_signup|newsletter_form|wpforms|contact-form-7|gravityform|formidable|fluentform|subscribe)[^\]]*\]/i', ' ', $content );
	$content = strip_shortcodes( $content );
	$content = preg_replace( '/<!--\s*\/?wp:[^>]*-->/i', ' ', $content );
	$content = wp_strip_all_tags( $content, true );
	$content = html_entity_decode( $content, ENT_QUOTES, get_bloginfo( 'charset' ) );
	$content = proof_remove_excerpt_noise_phrases( $content );
	$content = preg_replace( '/\s+/', ' ', $content );

	return trim( $content );
}

function proof_filter_excerpt_blocks( $blocks ) {
	if ( empty( $blocks ) || ! is_array( $blocks ) ) {
		return array();
	}

	$filtered = array();

	foreach ( $blocks as $block ) {
		if ( ! is_array( $block ) ) {
			continue;
		}

		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			// Each null fragment serializes the child at the same position. Remove
			// that placeholder with its child, preserving surrounding wrapper HTML.
			$children              = $block['innerBlocks'];
			$block['innerBlocks']   = array();
			$inner_content         = array();
			$child_index           = 0;
			foreach ( $block['innerContent'] as $fragment ) {
				if ( null !== $fragment ) {
					$inner_content[] = $fragment;
					continue;
				}
				$child = proof_filter_excerpt_blocks( array( $children[ $child_index++ ] ) );
				if ( $child ) {
					$block['innerBlocks'][] = $child[0];
					$inner_content[]       = null;
				}
			}
			$block['innerContent'] = $inner_content;
		}

		if ( proof_is_excerpt_noise_block( $block ) ) {
			continue;
		}

		$filtered[] = $block;
	}

	return $filtered;
}

function proof_is_excerpt_noise_block( $block ) {
	$block_name = isset( $block['blockName'] ) ? strtolower( (string) $block['blockName'] ) : '';
	$form_block_names = array(
		'jetpack/subscriptions',
		'mailpoet/subscription-form',
		'wpforms/form-selector',
	);
	if ( in_array( $block_name, $form_block_names, true ) ) {
		return true;
	}

	// Containers may mix useful narrative with a form. Their children are
	// filtered independently; a word such as "newsletter" is not a form.
	if ( ! empty( $block['innerBlocks'] ) ) {
		return false;
	}
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( serialize_block( $block ), true ) ) );
	return (bool) preg_match( '/^(?:Get the Work|Delivered when published|Email Address|Subscribe(?: to (?:(?:the|my|our) )?newsletter)?|Sign up for (?:(?:the|my|our) )?newsletter|Articles on discipline, recovery, identity, and ownership)[.!:]?$/i', $text );
}

function proof_remove_excerpt_noise_phrases( $text ) {
	$text = (string) $text;

	$patterns = array(
		// The form may already be removed, including its Email Address label.
		// Compact HTML need not leave whitespace between these exact CTA labels.
		'/\bGet the Work\s*Articles on discipline, recovery, identity, and ownership\.\s*Delivered when published\.(?:\s*Email Address\s*(?:Subscribe)?)?/i',
		'/\bGet the Work\s+.*?\s+Delivered when published\.\s+Email Address\s*(Subscribe)?\b/i',
		'/\bDelivered when published\.\s+Email Address\s*(Subscribe)?\b/i',
	);

	foreach ( $patterns as $pattern ) {
		$text = preg_replace( $pattern, ' ', $text );
	}

	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

function proof_get_clean_excerpt( $post_id = 0, $word_limit = 28 ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();

	if ( ! $post_id || post_password_required( $post_id ) ) {
		return '';
	}

	$source = has_excerpt( $post_id ) ? get_post_field( 'post_excerpt', $post_id ) : get_post_field( 'post_content', $post_id );
	$text   = proof_clean_excerpt_source( $source );

	if ( '' === $text && has_excerpt( $post_id ) ) {
		$text = proof_clean_excerpt_source( get_post_field( 'post_content', $post_id ) );
	}

	if ( '' === $text ) {
		return '';
	}

	return wp_trim_words( $text, absint( $word_limit ), '&hellip;' );
}

function proof_get_read_time( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$content = get_post_field( 'post_content', $post_id );
	$words   = str_word_count( wp_strip_all_tags( $content ) );
	$minutes = max( 1, (int) ceil( $words / 220 ) );

	return sprintf(
		/* translators: %s: reading time in minutes */
		_n( '%s minute', '%s minutes', $minutes, 'proof' ),
		number_format_i18n( $minutes )
	);
}

function proof_get_primary_category( $post_id = 0 ) {
	$post_id    = $post_id ? $post_id : get_the_ID();
	$categories = get_the_category( $post_id );

	if ( ! empty( $categories ) && $categories[0] instanceof WP_Term ) {
		return $categories[0];
	}

	return null;
}

/**
 * Series navigation, since 2.3.0. A series is a category whose slug is listed
 * in the proof_series_categories setting.
 */
function proof_get_series_categories_default() {
	return 'recovery-standards,discipline-dispatch';
}

function proof_get_series_category_slugs() {
	$value = proof_sanitize_series_categories( get_theme_mod( 'proof_series_categories', proof_get_series_categories_default() ) );

	return '' === $value ? array() : explode( ',', $value );
}

/**
 * The series a post belongs to: its primary category when that is a series,
 * otherwise the first of its categories that is one. Null when it is in none,
 * or when the setting is empty.
 */
function proof_get_post_series( $post_id = 0 ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();
	$slugs   = proof_get_series_category_slugs();

	if ( ! $post_id || empty( $slugs ) ) {
		return null;
	}

	$primary = proof_get_primary_category( $post_id );

	if ( $primary instanceof WP_Term && in_array( $primary->slug, $slugs, true ) ) {
		return $primary;
	}

	foreach ( get_the_category( $post_id ) as $category ) {
		if ( $category instanceof WP_Term && in_array( $category->slug, $slugs, true ) ) {
			return $category;
		}
	}

	return null;
}

/**
 * Previous and next for a published post inside its one series. The order is
 * the publish date, oldest first, with the post ID breaking ties, among the
 * series category's own published posts: posts filed only in a child category
 * do not count, and a post that is also in another series never leads there.
 * get_adjacent_post() is not used, because with in_same_term it follows every
 * category the post shares.
 *
 * Returns an empty array when there is nothing to show; otherwise 'series'
 * (the WP_Term), 'previous' and 'next' (post IDs, 0 for none), 'count' and
 * 'url' (the category archive).
 */
function proof_get_series_navigation( $post_id = 0 ) {
	$post_id = $post_id ? absint( $post_id ) : get_the_ID();
	$post    = $post_id ? get_post( $post_id ) : null;

	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return array();
	}

	$series = proof_get_post_series( $post->ID );

	if ( ! $series ) {
		return array();
	}

	$ids = array_map(
		'intval',
		get_posts(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'category__in'           => array( (int) $series->term_id ),
				'orderby'                => array(
					'date' => 'ASC',
					'ID'   => 'ASC',
				),
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'suppress_filters'       => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		)
	);

	$position = array_search( (int) $post->ID, $ids, true );

	if ( false === $position ) {
		return array();
	}

	$url = get_category_link( $series );

	return array(
		'series'   => $series,
		'previous' => $position > 0 ? $ids[ $position - 1 ] : 0,
		'next'     => $position < count( $ids ) - 1 ? $ids[ $position + 1 ] : 0,
		'count'    => count( $ids ),
		'url'      => is_string( $url ) ? $url : '',
	);
}

function proof_the_posts_grid( $query ) {
	if ( ! $query->have_posts() ) {
		echo '<p>' . esc_html__( 'Nothing published here yet.', 'proof' ) . '</p>';
		return;
	}

	echo '<div class="proof-post-feed">';

	while ( $query->have_posts() ) {
		$query->the_post();
		get_template_part( 'template-parts/archive/post-feed' );
	}

	echo '</div>';
	wp_reset_postdata();
}

function proof_get_author_block_heading() {
	$default = 'Jim Lunsford';
	return trim( get_theme_mod( 'proof_author_block_heading', $default ) );
}

function proof_get_author_block_text() {
	$default = 'Jim Lunsford builds and maintains web applications, browser games, and publishing software, using AI workflows he built for coding and publishing. He writes about AI and technology, and has published books on discipline and recovery.';
	return trim( get_theme_mod( 'proof_author_block_text', $default ) );
}

function proof_get_author_block_link_label() {
	$default = 'Read the Full About Page';
	return trim( get_theme_mod( 'proof_author_block_link_label', $default ) );
}

function proof_get_author_block_link_url() {
	$default = proof_get_about_url();
	return esc_url_raw( trim( get_theme_mod( 'proof_author_block_link_url', $default ) ) );
}

function proof_get_avatar_markup() {
	$image_id = absint( get_theme_mod( 'proof_author_block_image_id', 0 ) );

	if ( $image_id ) {
		$image = wp_get_attachment_image(
			$image_id,
			'large',
			false,
			array(
				'class' => 'proof-author-avatar',
				'alt'   => proof_get_author_block_heading(),
			)
		);

		if ( $image ) {
			return $image;
		}
	}

	$user = get_user_by( 'email', get_bloginfo( 'admin_email' ) );

	if ( ! $user ) {
		return '';
	}

	return get_avatar( $user->ID, 144, '', proof_get_author_block_heading(), array( 'class' => 'proof-author-avatar' ) );
}

/**
 * Resume page helpers.
 */
function proof_get_resume_headline() {
	return 'Web Applications | Product Development | Publishing Software | Technical Operations';
}

function proof_get_resume_summary() {
	return 'I build and maintain web applications, browser games, and publishing software. My work includes original products, custom themes, and the modernization of a legacy PHP game. I define requirements, direct AI-assisted implementation, evaluate the results, and manage testing, documentation, deployment, and ongoing maintenance. My background also includes government IT, computer repair, staff training, and operational roles requiring independent judgment and accurate documentation.';
}

function proof_get_resume_interest_line() {
	return 'Open to remote opportunities and the right role in the Columbus, Indiana area.';
}

function proof_get_resume_capabilities() {
	return array(
		array(
			'title' => 'Web Applications & Publishing',
			'items' => array(
				'WordPress administration and custom theme development workflows',
				'PHP, TypeScript, JavaScript, HTML, CSS, and SQL projects',
				'Preact, Vite, MariaDB, and MySQL',
				'Content architecture, Markdown, and publishing workflows',
				'Technical SEO, metadata, and internal linking',
			),
		),
		array(
			'title' => 'Product & Implementation',
			'items' => array(
				'Requirements definition, workflow design, and acceptance criteria',
				'Product scope, priorities, and implementation review',
				'Functional and regression testing',
				'Responsive layout, navigation, and accessibility review',
				'Release validation, deployment, and production checks',
			),
		),
		array(
			'title' => 'Support & Technical Operations',
			'items' => array(
				'Technical troubleshooting and issue triage',
				'User guidance, documentation, and staff training',
				'Linux, Nginx, Redis, and site configuration',
				'TLS certificates, backups, and recovery procedures',
				'Production maintenance and defect verification',
			),
		),
		array(
			'title' => 'AI-Assisted Development & Testing',
			'items' => array(
				'Directed AI-assisted implementation',
				'Review of implementation against requirements',
				'Git and GitHub source control',
				'GitHub Actions and Playwright testing workflows',
				'Browser developer tools and documented verification',
			),
		),
	);
}

function proof_get_resume_selected_work() {
	return array(
		array(
			'label'       => 'Browser Game',
			'title'       => 'Free Country',
			'description' => 'A free-to-play browser game for phones, set in an invaded Columbus, Indiana. I planned it in a design document and build plan, then directed it phase by phase: each phase goes through reviewed pull requests, is deployed to a dev server, and is played through before the next one starts. The code is public on GitHub. Project technologies: PHP, MariaDB.',
			'links'       => array(
				array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/freecountry' ),
				array( 'label' => 'Project Website', 'url' => 'https://freecountrygame.com/' ),
			),
		),
		array(
			'label'       => 'Publishing Platform',
			'title'       => 'Bonumark Stream',
			'description' => 'An open-source publishing platform supporting short-form posts, media, customizable themes, content portability, and optional ActivityPub federation. I direct product requirements, development priorities, testing, documentation, and releases. The work includes defining the separation between application behavior and theme presentation, evaluating publishing workflows, and maintaining a production installation for everyday use. Project technologies: PHP, MariaDB/MySQL.',
			'links'       => array(
				array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/bonumarkstream' ),
				array( 'label' => 'Project Website', 'url' => 'https://bonumark.org/' ),
			),
		),
		array(
			'label'       => 'Legacy Modernization',
			'title'       => 'Legend of the Green Dragon: Resurrection',
			'description' => 'A preservation and modernization project for the classic browser role-playing game Legend of the Green Dragon. I directed the work to support current PHP and database environments, address security issues and defects, and introduce a responsive interface while preserving the original gameplay. My responsibilities included defining scope, reviewing changes, testing installation and gameplay, and accepting release candidates. Project technologies: PHP, MariaDB/MySQL.',
			'links'       => array(
				array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/legend-of-the-green-dragon-resurrection' ),
				array( 'label' => 'Live Application', 'url' => 'https://legendofthegreendragon.com/' ),
			),
		),
		array(
			'label'       => 'Web Application',
			'title'       => 'Only Empowerment',
			'description' => 'A free educational application built around four frameworks I authored: The PERIOD Code, How to Rebuild Yourself, The Discipline Loop, and Pure Execution Mode. It combines teaching, worked examples, and optional interactive practice. I directed the product structure, content, interactions, accessibility requirements, testing, and production launch. The application includes complete reading editions that work without JavaScript and requires no accounts or submission of practice responses. Project technologies: TypeScript, Preact, Vite.',
			'links'       => array(
				array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/only-empowerment' ),
				array( 'label' => 'Live Application', 'url' => 'https://onlyempowerment.com/' ),
			),
		),
		array(
			'label'       => 'WordPress Theme',
			'title'       => 'Proof',
			'description' => 'A WordPress theme developed for JimLunsford.com to support articles, books, projects, archives, and long-form reading. I direct theme requirements, development, and evaluation. I also manage the site’s publishing workflow, content structure, metadata, internal linking, responsive presentation, and ongoing maintenance. Project technologies: PHP, CSS, JavaScript.',
			'links'       => array(
				array( 'label' => 'Source Code', 'url' => 'https://github.com/jimlunsford/proof' ),
				array( 'label' => 'Live Website', 'url' => 'https://jimlunsford.com/' ),
			),
		),
	);
}

function proof_get_resume_experience() {
	return array(
		array(
			'role'     => 'Jail Officer',
			'employer' => 'Brown County Sheriff\'s Office',
			'dates'    => '2018 to 2020, 2023 to 2025, 2026 to Present',
			'location' => 'Nashville, Indiana',
			'bullets'  => array(
				'Maintain safety and daily operations in a correctional environment requiring independent judgment, policy compliance, and accurate records.',
				'Respond to incidents, de-escalate conflicts, and coordinate with officers, courts, medical providers, and other staff.',
				'Handle sensitive information and communicate clearly during routine operations and emergencies.',
			),
		),
		array(
			'role'     => 'Recovery Specialist',
			'employer' => 'Centerstone',
			'dates'    => 'March 2025 to March 2026',
			'location' => 'Columbus, Indiana',
			'bullets'  => array(
				'Led individual and group sessions, translating recovery and life-skill concepts into practical instruction.',
				'Documented client progress and coordinated with multidisciplinary teams.',
				'Adapted communication and instruction to people with different backgrounds and levels of understanding.',
			),
		),
		array(
			'role'     => 'Field Officer / Field Training Officer',
			'employer' => 'Johnson County Court Services',
			'dates'    => 'November 2020 to June 2023',
			'location' => 'Franklin, Indiana',
			'bullets'  => array(
				'Managed an independent caseload involving investigations, court requirements, compliance monitoring, and detailed documentation.',
				'Coordinated with courts, law enforcement, treatment providers, and community resources.',
				'Trained and evaluated new officers, translating policies and field procedures into daily practice.',
			),
		),
		array(
			'role'     => 'Reserve Police Officer',
			'employer' => 'Town of Prince\'s Lakes',
			'dates'    => 'September 2021 to September 2024',
			'location' => 'Prince\'s Lakes, Indiana',
			'bullets'  => array(
				'Conducted investigations, interviews, evidence collection, emergency response, and court testimony.',
				'Maintained incident documentation and coordinated with other responders in unpredictable situations.',
			),
		),
		array(
			'role'     => 'Loss Prevention Officer',
			'employer' => 'Fresh Encounter Inc.',
			'dates'    => 'March 2020 to February 2021',
			'location' => 'Indiana',
			'bullets'  => array(
				'Conducted investigations and surveillance, documented incidents, and coordinated with law enforcement.',
			),
		),
		array(
			'role'     => 'Custodian / Night Custodial Foreman / Building Manager / Lead Custodian',
			'employer' => 'Bartholomew Consolidated School Corporation',
			'dates'    => '1997 to 2005, 2007 to 2011',
			'location' => 'Columbus, Indiana',
			'bullets'  => array(
				'Held progressively responsible positions overseeing building operations, staff coordination, daily workflows, and facility standards.',
			),
		),
	);
}

function proof_get_resume_technical_experience() {
	return array(
		array(
			'role'     => 'Network Technician',
			'employer' => 'Bartholomew County Government',
			'dates'    => 'February 2011 to February 2012',
			'location' => 'Columbus, Indiana',
			'bullets'  => array(
				'Provided end-user support for computers, printers, workstations, user access, and network-related issues.',
				'Diagnosed technical problems and explained solutions to users in a government environment.',
			),
		),
		array(
			'role'     => 'Computer Repair Technician',
			'employer' => 'Midwest Computer Solutions',
			'dates'    => '2005 to 2007',
			'location' => 'Indiana',
			'bullets'  => array(
				'Diagnosed and repaired hardware and software problems.',
				'Installed and configured operating systems, applications, and peripherals.',
				'Resolved performance issues and provided customer-facing technical support.',
			),
		),
	);
}

function proof_get_resume_receipts() {
	$category = get_category_by_slug( proof_get_projects_writing_category_slug() );

	if ( ! ( $category instanceof WP_Term ) ) {
		return array();
	}

	$query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => 4,
			'cat'                 => (int) $category->term_id,
			'orderby'             => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);

	$articles = array();

	// Read posts by ID without changing the resume page's outer loop.
	foreach ( $query->posts as $article ) {
		$articles[] = array(
			'label'       => get_the_date( '', $article->ID ),
			'title'       => get_the_title( $article->ID ),
			'description' => proof_get_clean_excerpt( $article->ID, 28 ),
			'url'         => get_permalink( $article->ID ),
		);
	}

	return $articles;
}

function proof_get_resume_training() {
	return array(
		'High School Diploma',
		'Certified Peer Recovery Coach - Associate',
		'Moral Reconation Therapy Facilitator',
		'Goodwill Career Coach & Navigator',
		'NASM Fitness & Nutrition specializations',
	);
}

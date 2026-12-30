<?php
/**
 * Proof theme functions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/helpers.php';
require_once get_template_directory() . '/inc/projects-pagination-seo.php';
require_once get_template_directory() . '/inc/the-work-pagination.php';
require_once get_template_directory() . '/inc/build-activity.php';

function proof_setup() {
	load_theme_textdomain( 'proof', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 120, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );

	add_editor_style( 'assets/css/editor-style.css' );

	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'proof' ),
			'footer'  => __( 'Footer Menu', 'proof' ),
		)
	);
}
add_action( 'after_setup_theme', 'proof_setup' );

function proof_content_width() {
	$GLOBALS['content_width'] = 840;
}
add_action( 'after_setup_theme', 'proof_content_width', 0 );

function proof_enqueue_assets() {
	$theme_version = wp_get_theme()->get( 'Version' );
	$theme_css     = get_template_directory() . '/assets/css/theme.css';
	$style_version = $theme_version . '-' . filemtime( get_stylesheet_directory() . '/style.css' );
	$asset_version = file_exists( $theme_css ) ? $theme_version . '-' . filemtime( $theme_css ) : $theme_version;

	wp_enqueue_style( 'proof-style', get_stylesheet_uri(), array(), $style_version );
	wp_enqueue_style( 'proof-theme', get_template_directory_uri() . '/assets/css/theme.css', array( 'proof-style' ), $asset_version );

	if ( is_front_page() ) {
		// The identity hub's critical CSS only styles the homepage.
		wp_add_inline_style( 'proof-theme', proof_get_identity_hub_critical_css() );
	}

	// Keep the approved book addition scoped to the homepage and available
	// alongside its critical layout styles, including with deferred CSS plugins.
	$books_css = get_template_directory() . '/assets/css/homepage-books.css';
	if ( is_front_page() && is_readable( $books_css ) ) {
		wp_add_inline_style( 'proof-theme', file_get_contents( $books_css ) );
	}

	wp_enqueue_script(
		'proof-navigation',
		get_template_directory_uri() . '/assets/js/navigation.js',
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);

	wp_localize_script(
		'proof-navigation',
		'proofLabels',
		array(
			'menuOpen'    => __( 'Menu', 'proof' ),
			'menuClose'   => __( 'Close', 'proof' ),
			'searchLabel' => __( 'Search', 'proof' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'proof_enqueue_assets' );

/**
 * Keep category routing and the displayed feed on the same main query.
 * Proof owns the 12-post category page size, independent of Reading settings.
 */
function proof_configure_category_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_category() ) {
		return;
	}

	$term = $query->get_queried_object();
	$slug = $term instanceof WP_Term ? $term->slug : '';
	$featured_ids = proof_get_lane_featured_post_ids( $slug );
	// Keep the featured-only category index nonempty for canonical/robots SEO.
	if ( proof_category_keep_featured_in_query( $slug, $term, $featured_ids ) ) {
		$featured_ids = array();
	}
	$excluded_ids = array_map( 'absint', (array) $query->get( 'post__not_in' ) );

	$query->set( 'post_type', 'post' );
	$query->set( 'post_status', 'publish' );
	$query->set( 'posts_per_page', 12 );
	$query->set( 'ignore_sticky_posts', true );
	$query->set( 'post__not_in', array_values( array_unique( array_merge( $excluded_ids, $featured_ids ) ) ) );
}
add_action( 'pre_get_posts', 'proof_configure_category_query' );

function proof_get_identity_hub_critical_css() {
	return '
		.proof-identity-home{width:min(calc(100% - 2.5rem),880px);padding:3rem 0 4.25rem;margin-left:auto;margin-right:auto;}
		.proof-front-header-hidden .proof-identity-home{padding-top:3.75rem;}
		.proof-identity-card{padding:0 0 2.65rem;border-bottom:2px solid var(--proof-rule,#202020);}
		.proof-identity-profile{display:grid;grid-template-columns:auto minmax(0,1fr);align-items:start;gap:1.3rem 1.8rem;}
		.proof-identity-avatar{width:clamp(6.5rem,14vw,8.75rem);aspect-ratio:1;border:1px solid var(--proof-soft-border,#d7d7cf);border-radius:999px;overflow:hidden;background:var(--proof-surface,#fff);flex:none;box-shadow:0 0 0 4px var(--proof-surface,#fff);}
		.proof-identity-avatar-image{width:100%!important;height:100%!important;object-fit:cover;display:block;}
		.proof-identity-name{margin:0;font-size:clamp(2.4rem,6vw,4rem);font-weight:700;line-height:.96;letter-spacing:-.045em;color:var(--proof-text,#171717);text-wrap:balance;}
		.proof-identity-line{max-width:52ch;margin:.65rem 0 0;font-size:clamp(1.05rem,2.1vw,1.25rem);font-weight:700;line-height:1.33;color:var(--proof-text,#171717);text-wrap:balance;}
		.proof-identity-bio{max-width:62ch;margin:1.35rem 0 0;color:var(--proof-text,#171717);line-height:1.68;}
		.proof-identity-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.35rem;}
		.proof-identity-actions.proof-identity-hero-actions{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);width:fit-content;max-width:100%;}
		.proof-identity-section{padding:2.5rem 0 0;}
		.proof-identity-section-heading{margin-bottom:1.15rem;}
		.proof-identity-section h2,.proof-identity-section-heading h2{margin:0;font-size:clamp(1.35rem,2.4vw,1.75rem);line-height:1.12;letter-spacing:-.025em;}
		.proof-identity-section-heading p{max-width:58ch;margin:.65rem 0 0;color:var(--proof-secondary,#4a4a4a);line-height:1.62;}
		.proof-identity-social-list{display:flex;flex-wrap:wrap;gap:.55rem .75rem;margin:0;padding:0;list-style:none;}
		.proof-identity-social-item{margin:0;padding:0;list-style:none;}
		.proof-item{--proof-item-gap:.6rem;position:relative;display:grid;grid-template-columns:minmax(0,1fr);align-content:start;gap:var(--proof-item-gap);margin:0;padding:1rem 0 0;border-top:1px solid var(--proof-soft-border,#d7d7cf);background:transparent;list-style:none;overflow-wrap:break-word;}
		.proof-item--list{--proof-item-gap:.35rem;padding-bottom:1rem;}
		.proof-item-list{margin:0;padding:0;list-style:none;}
		.proof-item-title{margin:0;color:var(--proof-text,#171717);font-weight:700;}
		.proof-item--card .proof-item-title{font-size:clamp(1.2rem,2vw,1.65rem);line-height:1.15;letter-spacing:-.02em;}
		.proof-item--list .proof-item-title{font-size:1.03rem;line-height:1.28;}
		.proof-item--destination .proof-item-title{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:start;column-gap:1rem;}
		.proof-item--destination .proof-item-title::after{content:"\\2192";color:var(--proof-muted,#646464);font-weight:700;}
		.proof-item--destination:hover .proof-item-title::after,.proof-item--destination:focus-within .proof-item-title::after{color:var(--proof-text,#171717);}
		.proof-item-link,.proof-item-link:hover,.proof-item-link:focus{color:var(--proof-text,#171717);text-decoration:none;}
		.proof-item-link::after{content:"";position:absolute;inset:0;}
		.proof-item-link:hover,.proof-item-link:focus-visible{text-decoration:underline;text-decoration-thickness:1px;text-underline-offset:.12em;}
		.proof-item-link:focus-visible{outline:none;}
		.proof-item-link:focus-visible::after{outline:2px solid var(--proof-link,#0d67c6);outline-offset:6px;}
		.proof-item-meta,.proof-item-label{margin:0;color:var(--proof-muted,#646464);font-size:.8125rem;line-height:1.45;}
		.proof-item-meta{display:flex;flex-wrap:wrap;gap:0 1rem;}
		.proof-item-label{font-weight:700;letter-spacing:.08em;text-transform:uppercase;}
		.proof-item-description{max-width:66ch;margin:0;color:var(--proof-secondary,#4a4a4a);font-size:1rem;line-height:1.6;}
		.proof-item-description p{margin:0;}
		.proof-item-description p+p{margin-top:.65em;}
		.proof-item .proof-project-card-links{margin:.2rem 0 0;}
		.proof-project-card-links{display:flex;flex-wrap:wrap;gap:.35rem 1.25rem;font-size:1rem;font-weight:700;}
		.proof-project-card-status{margin:0;color:var(--proof-muted,#646464);font-size:.8125rem;line-height:1.45;}
		.proof-identity-latest-copy{display:contents;}
		.proof-identity-build-write{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);column-gap:2.5rem;overflow-wrap:break-word;}
		.proof-identity-build-write-more{margin:1rem 0 0;font-size:.94rem;font-weight:700;}
		@media (max-width:880px){.proof-identity-build-write{grid-auto-flow:row;}}
		.proof-identity-image-strip{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;padding:2.5rem 0 0;}
		.proof-identity-strip-item{aspect-ratio:1;overflow:hidden;border:1px solid var(--proof-soft-border,#d7d7cf);background:var(--proof-surface,#fff);}
		.proof-identity-strip-image{width:100%!important;height:100%!important;object-fit:cover;display:block;}
		.proof-identity-social{padding-top:2.2rem;}
		.proof-identity-social h2{margin-bottom:.9rem;}
		.proof-identity-social-link{display:inline-flex;align-items:center;min-height:2.25rem;padding:.35rem .65rem;border:1px solid var(--proof-soft-border,#d7d7cf);color:var(--proof-text,#171717);font-size:.95rem;font-weight:700;text-decoration:none;background:var(--proof-surface,#fff);}
		.proof-identity-social-link:hover,.proof-identity-social-link:focus{border-color:var(--proof-text,#171717);color:var(--proof-link,#0d67c6);}
		@media (max-width:720px){.proof-identity-home{width:min(calc(100% - 2rem),880px);padding-top:1.9rem;padding-bottom:3rem;}.proof-front-header-hidden .proof-identity-home{padding-top:1.7rem;}.proof-identity-card{padding-bottom:2rem;}.proof-identity-profile{grid-template-columns:1fr;justify-items:center;text-align:center;gap:1rem;}.proof-identity-avatar{width:clamp(9.5rem,46vw,11.75rem);margin-left:auto;margin-right:auto;}.proof-identity-copy{width:100%;text-align:center;}.proof-identity-name{font-size:clamp(2.3rem,13vw,3.25rem);}.proof-identity-line{margin-top:.6rem;margin-left:auto;margin-right:auto;font-size:clamp(1.05rem,4.5vw,1.2rem);line-height:1.34;}.proof-identity-bio{margin-top:1.05rem;text-align:left;}.proof-identity-actions{gap:.8rem;}.proof-identity-actions .proof-button{width:100%;}.proof-identity-actions.proof-identity-hero-actions{width:100%;}.proof-identity-section{padding-top:2.3rem;}.proof-identity-image-strip{grid-template-columns:repeat(2,minmax(0,1fr));}.proof-identity-social-list{display:flex;flex-wrap:wrap;gap:.55rem .65rem;}.proof-identity-social-link{display:inline-flex;width:auto;justify-content:center;min-height:2.15rem;}.proof-footer{padding:1.65rem 0 2.1rem;}.proof-footer-meta{font-size:.88rem;line-height:1.55;}.proof-footer-social,.proof-footer-copyright,.proof-footer-links,.proof-footer-sites,.proof-footer-note{margin:.28rem 0;}}
		@media (max-width:640px){.proof-identity-actions.proof-identity-hero-actions{grid-auto-flow:row;}}
		@media (max-width:420px){.proof-identity-name{font-size:clamp(2.15rem,14vw,2.8rem);}.proof-identity-line{font-size:1.04rem;}}
	';
}

function proof_body_classes( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'proof-front-page';
		$classes[] = 'proof-identity-hub-front';

		if ( proof_is_front_header_hidden() ) {
			$classes[] = 'proof-front-nav-minimal';
			$classes[] = 'proof-front-header-hidden';
		}
	}

	if ( is_single() ) {
		$classes[] = 'proof-single';
	}

	if ( is_category() ) {
		$classes[] = 'proof-category';
	}

	if ( is_page_template( 'page-projects.php' ) || is_page( 'projects' ) ) {
		$classes[] = 'proof-projects-page-body';
	}

	if ( is_page_template( 'page-resume.php' ) || is_page( 'resume' ) ) {
		$classes[] = 'proof-resume-page-body';
	}

	// Contact form styles key on this class. The page is identified by the
	// address the theme links to (proof_get_contact_url()), not a page ID.
	if ( is_page( 'contact-jim-lunsford' ) ) {
		$classes[] = 'proof-contact-page-body';
	}

	return $classes;
}
add_filter( 'body_class', 'proof_body_classes' );

function proof_excerpt_more( $more ) {
	if ( is_admin() ) {
		return $more;
	}

	return '&hellip;';
}
add_filter( 'excerpt_more', 'proof_excerpt_more' );

function proof_custom_excerpt_length( $length ) {
	if ( is_admin() ) {
		return $length;
	}

	return 28;
}
add_filter( 'excerpt_length', 'proof_custom_excerpt_length' );

function proof_archive_title( $title ) {
	if ( is_category() ) {
		return single_cat_title( '', false );
	}

	if ( is_tag() ) {
		// Since 2.4.0 a project card's notes tag is titled as its Build Notes.
		$build_notes = proof_get_build_notes_card();

		if ( $build_notes ) {
			return esc_html( proof_get_build_notes_title( $build_notes ) );
		}

		return single_tag_title( '', false );
	}

	return $title;
}
add_filter( 'get_the_archive_title', 'proof_archive_title' );


function proof_sanitize_text_input( $value ) {
	return sanitize_text_field( $value );
}

function proof_sanitize_textarea_input( $value ) {
	return sanitize_textarea_field( $value );
}


/**
 * Since 2.9.0: the footer copyright line allows plain text and links only.
 * A link keeps href, target and rel; nothing else survives.
 */
function proof_footer_copyright_allowed_html() {
	return array(
		'a' => array(
			'href'   => array(),
			'target' => array(),
			'rel'    => array(),
		),
	);
}

function proof_sanitize_footer_copyright_input( $value ) {
	return trim( wp_kses( is_scalar( $value ) ? (string) $value : '', proof_footer_copyright_allowed_html() ) );
}

function proof_sanitize_rich_text_input( $value ) {
	return wp_kses(
		$value,
		array(
			'a'      => array(
				'href'   => array(),
				'title'  => array(),
				'target' => array(),
				'rel'    => array(),
			),
			'br'     => array(),
			'em'     => array(),
			'strong' => array(),
		)
	);
}

/**
 * Card descriptions sit inside the card's single link. Keep emphasis and
 * line breaks, but preserve only the text of any previously embedded links.
 */
function proof_card_description_allowed_html() {
	return array(
		'br'     => array(),
		'em'     => array(),
		'strong' => array(),
	);
}

function proof_sanitize_card_description_input( $value ) {
	return wp_kses( $value, proof_card_description_allowed_html() );
}

function proof_sanitize_url_input( $value ) {
	return esc_url_raw( $value );
}

/**
 * Since 2.4.0: a slug, sanitized with sanitize_title(). The Customizer passes
 * the setting as a second argument, which sanitize_title() would return in
 * place of a value that sanitizes to nothing, so it is called with the value
 * alone: an empty or unusable value saves as an empty string. Used by each
 * project card's Build Notes tag and, since 2.5.0, the Projects page's
 * writing category slug.
 */
function proof_sanitize_slug_input( $value ) {
	return is_scalar( $value ) ? sanitize_title( (string) $value ) : '';
}

/**
 * Since 2.5.0: a project card position, a whole number from 1 to the number
 * of cards. Anything else, including an empty value, saves as an empty
 * string: no position, so the card keeps key order.
 *
 * @param mixed $value Submitted or saved value.
 * @return int|string
 */
function proof_sanitize_card_position_input( $value ) {
	if ( is_int( $value ) ) {
		$position = $value;
	} elseif ( is_string( $value ) && preg_match( '/^\s*([0-9]+)\s*$/', $value, $digits ) ) {
		$position = (int) $digits[1];
	} else {
		return '';
	}

	return $position >= 1 && $position <= count( proof_get_project_card_defaults() ) ? $position : '';
}


function proof_sanitize_checkbox_input( $checked ) {
	return ( isset( $checked ) && true === (bool) $checked );
}

/**
 * Since 2.3.0: proof_series_categories holds category slugs separated by
 * commas. Each entry is reduced to a valid slug with sanitize_title(); empty
 * entries and repeats are dropped, and the result is saved as "a,b". An empty
 * result turns series navigation off.
 */
function proof_sanitize_series_categories( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	$slugs = array();

	foreach ( explode( ',', (string) $value ) as $entry ) {
		$slug = sanitize_title( $entry );

		if ( '' !== $slug && ! in_array( $slug, $slugs, true ) ) {
			$slugs[] = $slug;
		}
	}

	return implode( ',', $slugs );
}

function proof_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'proof_theme_options',
		array(
			'title'    => __( 'Proof Theme', 'proof' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_section(
		'proof_identity_hub',
		array(
			'title'    => __( 'Homepage: Identity', 'proof' ),
			'priority' => 31,
		)
	);

	$wp_customize->add_section(
		'proof_identity_destinations',
		array(
			'title'       => __( 'Homepage: Start Here Links', 'proof' ),
			'description' => __( 'Use these numbered link slots in any order. Leave a link URL blank to remove that link from the front page without leaving a gap.', 'proof' ),
			'priority'    => 32,
		)
	);

	$wp_customize->add_section(
		'proof_open_to_work',
		array(
			'title'       => __( 'Website Repair and Upkeep', 'proof' ),
			'description' => __( 'The Website Repair and Upkeep section on the homepage, after Published Books, and on page one of Projects, after the project cards. It shows only when the heading is filled in. Leave a paragraph blank to leave it out. The See Services, Work With Jim and Contact links are not edited here.', 'proof' ),
			'priority'    => 33,
		)
	);

	$wp_customize->add_section(
		'proof_identity_images',
		array(
			'title'    => __( 'Homepage: Image Row', 'proof' ),
			'priority' => 34,
		)
	);

	$wp_customize->add_section(
		'proof_identity_social',
		array(
			'title'       => __( 'Homepage: Follow', 'proof' ),
			'description' => __( 'Use these numbered social link slots in any order. Leave a link URL blank to remove that link from the front page without leaving a gap.', 'proof' ),
			'priority'    => 35,
		)
	);




	$wp_customize->add_section(
		'proof_the_work_header',
		array(
			'title'    => __( 'The Work Page: Header', 'proof' ),
			'priority' => 34,
		)
	);

	$wp_customize->add_section(
		'proof_projects_header',
		array(
			'title'    => __( 'Projects Page: Header', 'proof' ),
			'priority' => 35,
		)
	);

	$wp_customize->add_section(
		'proof_projects_cards',
		array(
			'title'       => __( 'Projects Page: Cards', 'proof' ),
			'description' => __( 'The Projects page lists every card with Show Card checked and a title or description, in card order unless a card has a position. The homepage shows the first three of them beside the latest writing.', 'proof' ),
			'priority'    => 36,
		)
	);

	// 2.8.0: Build Activity, after the cards on page one of Projects.
	$wp_customize->add_section(
		'proof_projects_build_activity',
		array(
			'title'       => __( 'Projects Page: Build Activity', 'proof' ),
			'description' => __( 'Build Activity shows on page one of Projects, after the project cards, when a GitHub username is saved here and wp-config.php defines PROOF_GITHUB_TOKEN: a fine-grained GitHub token with read-only access to public repositories. WordPress fetches the data from GitHub twice a day, and the page shows the saved copy.', 'proof' ),
			'priority'    => 36.5,
		)
	);

	$wp_customize->add_section(
		'proof_projects_writing',
		array(
			'title'       => __( 'Projects Page: Writing', 'proof' ),
			'description' => __( 'Controls the normal WordPress posts shown under the project cards.', 'proof' ),
			'priority'    => 37,
		)
	);

	$wp_customize->add_section(
		'proof_front_page_start_here',
		array(
			'title'    => __( 'The Work Page: Start Here', 'proof' ),
			'priority' => 37,
		)
	);

	$wp_customize->add_section(
		'proof_front_page_pillars',
		array(
			'title'    => __( 'The Work Page: Five Pillars', 'proof' ),
			'priority' => 38,
		)
	);

	$wp_customize->add_section(
		'proof_front_page_problem_routing',
		array(
			'title'    => __( 'The Work Page: Problem Routing', 'proof' ),
			'priority' => 39,
		)
	);

	$wp_customize->add_section(
		'proof_archive_core_posts',
		array(
			'title'    => __( 'Archive Pages: Core Posts', 'proof' ),
			'priority' => 40,
		)
	);

	$wp_customize->add_section(
		'proof_single_post_author_block',
		array(
			'title'    => __( 'Single Posts: Author Block', 'proof' ),
			'priority' => 41,
		)
	);

	$wp_customize->add_section(
		'proof_single_post_series',
		array(
			'title'       => __( 'Single Posts: Series', 'proof' ),
			'description' => __( 'A post in one of these categories shows the previous and next posts in that category, by publish date, and a link to all of its posts.', 'proof' ),
			'priority'    => 42,
		)
	);

	$open_to_work = proof_get_open_to_work_defaults();

	$settings = array(
		'proof_identity_name'          => array(
			'label'             => __( 'Name', 'proof' ),
			'default'           => 'Jim Lunsford',
			'type'              => 'text',
			'section'           => 'proof_identity_hub',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_identity_line'          => array(
			'label'             => __( 'Identity line', 'proof' ),
			'default'           => '',
			'type'              => 'textarea',
			'section'           => 'proof_identity_hub',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		'proof_identity_bio'           => array(
			'label'             => __( 'Short bio', 'proof' ),
			'default'           => 'I build and maintain web applications, browser games, and publishing software, using AI workflows I built for coding and publishing. I write about AI and technology, and I\'ve published books on discipline and recovery. I build on my own time because I love the work. If something I\'ve built or written helps you, it did its job.',
			'type'              => 'textarea',
			'section'           => 'proof_identity_hub',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		'proof_identity_primary_button_label' => array(
			'label'             => __( 'Primary button label', 'proof' ),
			'default'           => 'Visit the Microblog',
			'type'              => 'text',
			'section'           => 'proof_identity_hub',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_identity_primary_button_url' => array(
			'label'             => __( 'Primary button URL', 'proof' ),
			'default'           => proof_get_microblog_url(),
			'type'              => 'url',
			'section'           => 'proof_identity_hub',
			'sanitize_callback' => 'proof_sanitize_url_input',
		),
		'proof_identity_secondary_button_label' => array(
			'label'             => __( 'Secondary button label', 'proof' ),
			'default'           => 'Contact',
			'type'              => 'text',
			'section'           => 'proof_identity_hub',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_identity_secondary_button_url' => array(
			'label'             => __( 'Secondary button URL', 'proof' ),
			'default'           => proof_get_contact_url(),
			'type'              => 'url',
			'section'           => 'proof_identity_hub',
			'sanitize_callback' => 'proof_sanitize_url_input',
		),
		'proof_identity_destinations_heading' => array(
			'label'             => __( 'Destination section heading', 'proof' ),
			'default'           => 'Start Here',
			'type'              => 'text',
			'section'           => 'proof_identity_destinations',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),


		'proof_identity_social_heading' => array(
			'label'             => __( 'Social section heading', 'proof' ),
			'default'           => 'Follow',
			'type'              => 'text',
			'section'           => 'proof_identity_social',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_identity_hide_front_nav' => array(
			'label'             => __( 'Hide the normal site header on the front page', 'proof' ),
			'default'           => false,
			'type'              => 'checkbox',
			'section'           => 'proof_identity_hub',
			'sanitize_callback' => 'proof_sanitize_checkbox_input',
		),
		// Since 2.4.0. Plain text, escaped where template-parts/site/open-to-work.php prints it.
		'proof_open_to_work_heading'   => array(
			'label'             => __( 'Heading', 'proof' ),
			'default'           => $open_to_work['heading'],
			'type'              => 'text',
			'section'           => 'proof_open_to_work',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_open_to_work_first_paragraph' => array(
			'label'             => __( 'First paragraph', 'proof' ),
			'default'           => $open_to_work['first_paragraph'],
			'type'              => 'textarea',
			'section'           => 'proof_open_to_work',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		'proof_open_to_work_second_paragraph' => array(
			'label'             => __( 'Second paragraph', 'proof' ),
			'default'           => $open_to_work['second_paragraph'],
			'type'              => 'textarea',
			'section'           => 'proof_open_to_work',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),






		'proof_the_work_description' => array(
			'label'             => __( 'The Work page description', 'proof' ),
			'default'           => 'A guide to my writing: AI and technology now, plus the back catalog on discipline and recovery and the frameworks that came out of it.',
			'type'              => 'textarea',
			'section'           => 'proof_the_work_header',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		'proof_the_work_start_here_url' => array(
			'label'             => __( 'The Work page Start Here URL', 'proof' ),
			'default'           => proof_get_post_url_by_path( 'start-here-raise-your-standards' ),
			'type'              => 'url',
			'section'           => 'proof_the_work_header',
			'sanitize_callback' => 'proof_sanitize_url_input',
		),
		'proof_projects_description' => array(
			'label'             => __( 'Projects page description', 'proof' ),
			'default'           => 'The web apps, browser games, and publishing software I build and maintain, plus the build notes behind them.',
			'type'              => 'textarea',
			'section'           => 'proof_projects_header',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		'proof_projects_start_here_url' => array(
			'label'             => __( 'Projects page Start Here URL', 'proof' ),
			'default'           => proof_get_post_url_by_path( 'why-i-build-this-way' ),
			'type'              => 'url',
			'section'           => 'proof_projects_header',
			'sanitize_callback' => 'proof_sanitize_url_input',
		),

		'proof_projects_writing_heading' => array(
			'label'             => __( 'Project writing heading', 'proof' ),
			'default'           => 'Project Writing',
			'type'              => 'text',
			'section'           => 'proof_projects_writing',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),		'proof_projects_writing_category_slug' => array(
			'label'             => __( 'Project writing category slug', 'proof' ),
			'default'           => 'projects',
			'type'              => 'text',
			'section'           => 'proof_projects_writing',
			// Since 2.5.0. sanitize_title() itself would return the setting
			// object the Customizer passes when the value has no slug in it.
			'sanitize_callback' => 'proof_sanitize_slug_input',
		),
		'proof_editorial_note'         => array(
			'label'             => __( 'Footer editorial note', 'proof' ),
			'default'           => 'This site holds my writing on AI and technology, a back catalog on discipline and recovery, and the projects I build. It is personal and educational, not medical or clinical care.',
			'type'              => 'textarea',
			'section'           => 'proof_theme_options',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		// Since 2.9.0. Empty by default: the footer then prints the year and the
		// site name, as before.
		'proof_footer_copyright'       => array(
			'label'             => __( 'Footer copyright line', 'proof' ),
			'description'       => __( 'Leave empty to show the current year and the site name. Plain text and links only.', 'proof' ),
			'default'           => '',
			'type'              => 'textarea',
			'section'           => 'proof_theme_options',
			'sanitize_callback' => 'proof_sanitize_footer_copyright_input',
		),
		'proof_start_here_heading'      => array(
			'label'             => __( 'The Work section heading', 'proof' ),
			'default'           => 'New Here? Start Here.',
			'type'              => 'text',
			'section'           => 'proof_front_page_start_here',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_pillars_heading'        => array(
			'label'             => __( 'The Work section heading', 'proof' ),
			'default'           => 'The Five Pillars',
			'type'              => 'text',
			'section'           => 'proof_front_page_pillars',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_pillars_intro'          => array(
			'label'             => __( 'The Work section intro', 'proof' ),
			'default'           => 'The core ideas in my discipline and recovery writing: Higher Standards, Discipline, Self-Trust, Identity Rebuild, and Recovery Without Dependency. Together, they show people how to rebuild themselves with structure, proof, and long-term strength.',
			'type'              => 'textarea',
			'section'           => 'proof_front_page_pillars',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		'proof_problem_routing_heading' => array(
			'label'             => __( 'The Work problem routing heading', 'proof' ),
			'default'           => 'Start With the Problem You Are Facing',
			'type'              => 'text',
			'section'           => 'proof_front_page_problem_routing',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_problem_routing_intro'   => array(
			'label'             => __( 'The Work problem routing intro', 'proof' ),
			'default'           => 'If you already know the problem you are trying to solve, start there. These paths help new readers find the part of the work that matches what they are facing right now.',
			'type'              => 'textarea',
			'section'           => 'proof_front_page_problem_routing',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		'proof_author_block_heading'   => array(
			'label'             => __( 'Author block heading', 'proof' ),
			'default'           => 'Jim Lunsford',
			'type'              => 'text',
			'section'           => 'proof_single_post_author_block',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_author_block_text'      => array(
			'label'             => __( 'Author block text', 'proof' ),
			'default'           => 'Jim Lunsford builds and maintains web applications, browser games, and publishing software, using AI workflows he built for coding and publishing. He writes about AI and technology, and has published books on discipline and recovery.',
			'type'              => 'textarea',
			'section'           => 'proof_single_post_author_block',
			'sanitize_callback' => 'proof_sanitize_textarea_input',
		),
		'proof_author_block_link_label' => array(
			'label'             => __( 'Author block link label', 'proof' ),
			'default'           => 'Read the Full About Page',
			'type'              => 'text',
			'section'           => 'proof_single_post_author_block',
			'sanitize_callback' => 'proof_sanitize_text_input',
		),
		'proof_author_block_link_url'   => array(
			'label'             => __( 'Author block link URL', 'proof' ),
			'default'           => proof_get_about_url(),
			'type'              => 'url',
			'section'           => 'proof_single_post_author_block',
			'sanitize_callback' => 'proof_sanitize_url_input',
		),
	);

	foreach ( $settings as $setting_id => $args ) {
		$wp_customize->add_setting(
			$setting_id,
			array(
				'default'           => $args['default'],
				'sanitize_callback' => $args['sanitize_callback'],
			)
		);

		$wp_customize->add_control(
			$setting_id,
			array(
				'section' => $args['section'],
				'label'   => $args['label'],
				'type'    => $args['type'],
			) + ( isset( $args['description'] ) ? array( 'description' => $args['description'] ) : array() )
		);
	}

	// 2.8.0: Build Activity's username and start date. Both are empty by
	// default, which leaves the block off on any site that doesn't set them.
	$wp_customize->add_setting(
		'proof_build_activity_username',
		array(
			'default'           => '',
			'sanitize_callback' => 'proof_sanitize_github_username_input',
		)
	);

	$wp_customize->add_control(
		'proof_build_activity_username',
		array(
			'section'     => 'proof_projects_build_activity',
			'label'       => __( 'GitHub Username', 'proof' ),
			'type'        => 'text',
			'description' => __( 'Leave blank to turn Build Activity off.', 'proof' ),
		)
	);

	$wp_customize->add_setting(
		'proof_build_activity_start_date',
		array(
			'default'           => '',
			'sanitize_callback' => 'proof_sanitize_date_input',
		)
	);

	$wp_customize->add_control(
		'proof_build_activity_start_date',
		array(
			'section'     => 'proof_projects_build_activity',
			'label'       => __( 'Start Date', 'proof' ),
			'type'        => 'date',
			'description' => __( 'The first day the graph shows. Leave blank for the last 12 months.', 'proof' ),
		)
	);

	$wp_customize->add_setting(
		'proof_series_categories',
		array(
			'default'           => proof_get_series_categories_default(),
			'sanitize_callback' => 'proof_sanitize_series_categories',
		)
	);

	$wp_customize->add_control(
		'proof_series_categories',
		array(
			'section'     => 'proof_single_post_series',
			'label'       => __( 'Series category slugs', 'proof' ),
			'type'        => 'text',
			'description' => __( 'Category slugs separated by commas, such as recovery-standards,discipline-dispatch. Leave blank to turn series navigation off.', 'proof' ),
		)
	);

	$wp_customize->add_setting(
		'proof_author_block_image_id',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'proof_author_block_image_id',
			array(
				'section'   => 'proof_single_post_author_block',
				'label'     => __( 'Author block image', 'proof' ),
				'mime_type' => 'image',
			)
		)
	);


	$wp_customize->add_setting(
		'proof_identity_profile_image_id',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'proof_identity_profile_image_id',
			array(
				'section'   => 'proof_identity_hub',
				'label'     => __( 'Homepage profile image', 'proof' ),
				'mime_type' => 'image',
			)
		)
	);

	for ( $index = 1; $index <= 4; $index++ ) {
		$wp_customize->add_setting(
			'proof_identity_gallery_image_' . $index . '_id',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);

		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'proof_identity_gallery_image_' . $index . '_id',
				array(
					'section'   => 'proof_identity_images',
					'label'     => sprintf( __( 'Image row image %d', 'proof' ), $index ),
					'mime_type' => 'image',
				)
			)
		);
	}

	$identity_destination_defaults = proof_get_identity_destination_defaults();
	$link_number                   = 1;

	foreach ( $identity_destination_defaults as $link_key => $link ) {

		$wp_customize->add_setting(
			'proof_identity_destination_' . $link_key . '_title',
			array(
				'default'           => $link['title'],
				'sanitize_callback' => 'proof_sanitize_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_identity_destination_' . $link_key . '_title',
			array(
				'section'     => 'proof_identity_destinations',
				'label'       => sprintf( __( 'Link %d title', 'proof' ), $link_number ),
				'type'        => 'text',
				'description' => __( 'Use this slot for any homepage destination. Leave the title or URL blank to hide it.', 'proof' ),
			)
		);

		$wp_customize->add_setting(
			'proof_identity_destination_' . $link_key . '_description',
			array(
				'default'           => $link['description'],
				'sanitize_callback' => 'proof_sanitize_card_description_input',
			)
		);

		$wp_customize->add_control(
			'proof_identity_destination_' . $link_key . '_description',
			array(
				'section'     => 'proof_identity_destinations',
				'label'       => sprintf( __( 'Link %d description', 'proof' ), $link_number ),
				'type'        => 'textarea',
				'description' => __( 'Optional. The whole card is one link, so links inside this description are shown as text.', 'proof' ),
			)
		);

		$wp_customize->add_setting(
			'proof_identity_destination_' . $link_key . '_url',
			array(
				'default'           => $link['url'],
				'sanitize_callback' => 'proof_sanitize_url_input',
			)
		);

		$wp_customize->add_control(
			'proof_identity_destination_' . $link_key . '_url',
			array(
				'section'     => 'proof_identity_destinations',
				'label'       => sprintf( __( 'Link %d URL', 'proof' ), $link_number ),
				'type'        => 'url',
				'description' => __( 'Leave blank to remove this link. Remaining links close the gap automatically.', 'proof' ),
			)
		);
		$link_number++;
	}

	$wp_customize->add_section(
		'proof_identity_published_books',
		array(
			'title'       => __( 'Homepage: Published Books', 'proof' ),
			'description' => __( 'Four compact book features, numbered in display order. Leave a title, URL, or cover blank to hide a slot. Full descriptions and purchase links belong on the book pages.', 'proof' ),
			'priority'    => 32.5,
		)
	);

	$book_number = 1;
	foreach ( proof_get_identity_published_books_defaults() as $key => $book ) {
		$prefix = 'proof_identity_published_books_' . $key . '_';
		foreach ( array( 'title' => 'text', 'description' => 'textarea', 'url' => 'url' ) as $field => $type ) {
			$wp_customize->add_setting(
				$prefix . $field,
				array(
					'default'           => $book[ $field ],
					'sanitize_callback' => 'url' === $field ? 'proof_sanitize_url_input' : 'proof_sanitize_text_input',
				)
			);
			$wp_customize->add_control(
				$prefix . $field,
				array(
					'section' => 'proof_identity_published_books',
					'label'   => sprintf( __( 'Book %1$d %2$s', 'proof' ), $book_number, $field ),
					'type'    => $type,
				)
			);
		}
		$wp_customize->add_setting( $prefix . 'image_id', array( 'default' => $book['image_id'], 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				$prefix . 'image_id',
				array(
					'section'   => 'proof_identity_published_books',
					'label'     => sprintf( __( 'Book %d cover', 'proof' ), $book_number ),
					'mime_type' => 'image',
				)
			)
		);
		$book_number++;
	}

	$identity_social_defaults = proof_get_identity_social_defaults();
	$link_number              = 1;

	foreach ( $identity_social_defaults as $link_key => $link ) {

		$wp_customize->add_setting(
			'proof_identity_social_' . $link_key . '_label',
			array(
				'default'           => $link['label'],
				'sanitize_callback' => 'proof_sanitize_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_identity_social_' . $link_key . '_label',
			array(
				'section'     => 'proof_identity_social',
				'label'       => sprintf( __( 'Link %d label', 'proof' ), $link_number ),
				'type'        => 'text',
				'description' => __( 'Use this slot for any social or outside link. Leave the label or URL blank to hide it.', 'proof' ),
			)
		);

		$wp_customize->add_setting(
			'proof_identity_social_' . $link_key . '_url',
			array(
				'default'           => $link['url'],
				'sanitize_callback' => 'proof_sanitize_url_input',
			)
		);

		$wp_customize->add_control(
			'proof_identity_social_' . $link_key . '_url',
			array(
				'section'     => 'proof_identity_social',
				'label'       => sprintf( __( 'Link %d URL', 'proof' ), $link_number ),
				'type'        => 'url',
				'description' => __( 'Leave blank to remove this link. Remaining links close the gap automatically.', 'proof' ),
			)
		);
		$link_number++;
	}



	$start_here_card_defaults = proof_get_start_here_card_defaults();

	foreach ( array_keys( $start_here_card_defaults ) as $index => $card_key ) {
		$card = $start_here_card_defaults[ $card_key ];
		$card_name = ! empty( $card['title'] ) ? $card['title'] : sprintf( __( 'Start Here card %d', 'proof' ), $index + 1 );

		$wp_customize->add_setting(
			'proof_start_here_' . $card_key . '_title',
			array(
				'default'           => $card['title'],
				'sanitize_callback' => 'proof_sanitize_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_start_here_' . $card_key . '_title',
			array(
				'section' => 'proof_front_page_start_here',
				'label'   => sprintf( __( '%s title', 'proof' ), $card_name ),
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			'proof_start_here_' . $card_key . '_description',
			array(
				'default'           => $card['description'],
				'sanitize_callback' => 'proof_sanitize_rich_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_start_here_' . $card_key . '_description',
			array(
				'section'     => 'proof_front_page_start_here',
				'label'       => sprintf( __( '%s description', 'proof' ), $card_name ),
				'type'        => 'textarea',
				'description' => __( 'Basic links are allowed in this field. When the card has a URL, the whole card is one link, so links inside this description are shown as text.', 'proof' ),
			)
		);

		$wp_customize->add_setting(
			'proof_start_here_' . $card_key . '_url',
			array(
				'default'           => $card['url'],
				'sanitize_callback' => 'proof_sanitize_url_input',
			)
		);

		$wp_customize->add_control(
			'proof_start_here_' . $card_key . '_url',
			array(
				'section' => 'proof_front_page_start_here',
				'label'   => sprintf( __( '%s URL', 'proof' ), $card_name ),
				'type'    => 'url',
			)
		);
	}


	$project_card_defaults = proof_get_project_card_defaults();
	$card_number = 0;
	// Since 2.5.0: Position choices. The dash is no position.
	$project_card_positions = array( '' => '—' );

	for ( $position = 1; $position <= count( $project_card_defaults ); $position++ ) {
		$project_card_positions[ $position ] = (string) $position;
	}

	foreach ( $project_card_defaults as $card_key => $card ) {
		++$card_number;

		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_enabled',
			array(
				'default'           => ! empty( $card['enabled'] ),
				'sanitize_callback' => 'proof_sanitize_checkbox_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_enabled',
			array(
				'section' => 'proof_projects_cards',
				'label'   => sprintf( __( 'Show Card %d', 'proof' ), $card_number ),
				'type'    => 'checkbox',
			)
		);

		// Since 2.5.0. Empty, the default, is no position: the card keeps key
		// order. See proof_sort_project_cards().
		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_position',
			array(
				'default'           => '',
				'sanitize_callback' => 'proof_sanitize_card_position_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_position',
			array(
				'section'     => 'proof_projects_cards',
				'label'       => sprintf( __( 'Card %d position', 'proof' ), $card_number ),
				'type'        => 'select',
				'choices'     => $project_card_positions,
				'description' => __( 'Optional. Where this card appears, counting every card, shown or hidden. A card with a position takes that place; cards without one keep card order around it. Cards with the same position keep card order.', 'proof' ),
			)
		);

		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_title',
			array(
				'default'           => $card['title'],
				'sanitize_callback' => 'proof_sanitize_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_title',
			array(
				'section' => 'proof_projects_cards',
				'label'   => sprintf( __( 'Card %d title', 'proof' ), $card_number ),
				'type'    => 'text',
			)
		);

		// Since 2.4.0. Plain text, printed under the card title.
		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_status',
			array(
				'default'           => $card['status'],
				'sanitize_callback' => 'proof_sanitize_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_status',
			array(
				'section'     => 'proof_projects_cards',
				'label'       => sprintf( __( 'Card %d status', 'proof' ), $card_number ),
				'type'        => 'text',
				'description' => __( 'Optional. A short line under the card title, such as “v0.8.2 · November 2026”. Leave blank to show none.', 'proof' ),
			)
		);

		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_description',
			array(
				'default'           => $card['description'],
				'sanitize_callback' => 'proof_sanitize_rich_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_description',
			array(
				'section'     => 'proof_projects_cards',
				'label'       => sprintf( __( 'Card %d description', 'proof' ), $card_number ),
				'type'        => 'textarea',
				'description' => __( 'Basic links are allowed in this field.', 'proof' ),
			)
		);

		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_link_label',
			array(
				'default'           => $card['link_label'],
				'sanitize_callback' => 'proof_sanitize_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_link_label',
			array(
				'section'     => 'proof_projects_cards',
				'label'       => sprintf( __( 'Card %d link label', 'proof' ), $card_number ),
				'type'        => 'text',
				'description' => __( 'Optional. The text of the link to the card URL, which shows only when the URL is set. Left blank, it reads “Visit Site”, or “Source” when the URL is on github.com and the card has no source URL.', 'proof' ),
			)
		);

		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_url',
			array(
				'default'           => $card['url'],
				'sanitize_callback' => 'proof_sanitize_url_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_url',
			array(
				'section' => 'proof_projects_cards',
				'label'   => sprintf( __( 'Card %d URL', 'proof' ), $card_number ),
				'type'    => 'url',
			)
		);

		// Since 2.2.0. proof_sanitize_url_input() applies esc_url_raw().
		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_source_url',
			array(
				'default'           => $card['source_url'],
				'sanitize_callback' => 'proof_sanitize_url_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_source_url',
			array(
				'section'     => 'proof_projects_cards',
				'label'       => sprintf( __( 'Card %d source URL', 'proof' ), $card_number ),
				'type'        => 'url',
				'description' => __( 'Optional. Where the source code lives. Shown after the card URL as “Source”.', 'proof' ),
			)
		);

		// Since 2.4.0. A post tag slug, sanitized with sanitize_title().
		$wp_customize->add_setting(
			'proof_project_' . $card_key . '_notes_tag',
			array(
				'default'           => $card['notes_tag'],
				'sanitize_callback' => 'proof_sanitize_slug_input',
			)
		);

		$wp_customize->add_control(
			'proof_project_' . $card_key . '_notes_tag',
			array(
				'section'     => 'proof_projects_cards',
				'label'       => sprintf( __( 'Card %d Build Notes tag', 'proof' ), $card_number ),
				'type'        => 'text',
				'description' => __( 'Optional. The slug of a post tag from Posts > Tags, such as project-notes. Once the tag has a published post, “Build Notes” follows the card’s other links and leads to every post with that tag.', 'proof' ),
			)
		);
	}

	$pillar_defaults = proof_get_pillar_defaults();

	foreach ( $pillar_defaults as $pillar_key => $pillar ) {
		$pillar_name = $pillar['title'];

		$wp_customize->add_setting(
			'proof_pillar_' . $pillar_key . '_title',
			array(
				'default'           => $pillar['title'],
				'sanitize_callback' => 'proof_sanitize_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_pillar_' . $pillar_key . '_title',
			array(
				'section' => 'proof_front_page_pillars',
				'label'   => sprintf( __( '%s title', 'proof' ), $pillar_name ),
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			'proof_pillar_' . $pillar_key . '_description',
			array(
				'default'           => $pillar['description'],
				'sanitize_callback' => 'proof_sanitize_textarea_input',
			)
		);

		$wp_customize->add_control(
			'proof_pillar_' . $pillar_key . '_description',
			array(
				'section' => 'proof_front_page_pillars',
				'label'   => sprintf( __( '%s description', 'proof' ), $pillar_name ),
				'type'    => 'textarea',
			)
		);

		foreach ( $pillar['links'] as $index => $link ) {
			$link_number = $index + 1;

			$wp_customize->add_setting(
				'proof_pillar_' . $pillar_key . '_link_' . $link_number . '_label',
				array(
					'default'           => $link['label'],
					'sanitize_callback' => 'proof_sanitize_text_input',
				)
			);

			$wp_customize->add_control(
				'proof_pillar_' . $pillar_key . '_link_' . $link_number . '_label',
				array(
					'section' => 'proof_front_page_pillars',
					'label'   => sprintf( __( '%1$s link %2$d label', 'proof' ), $pillar_name, $link_number ),
					'type'    => 'text',
				)
			);

			$wp_customize->add_setting(
				'proof_pillar_' . $pillar_key . '_link_' . $link_number . '_url',
				array(
					'default'           => $link['url'],
					'sanitize_callback' => 'proof_sanitize_url_input',
				)
			);

			$wp_customize->add_control(
				'proof_pillar_' . $pillar_key . '_link_' . $link_number . '_url',
				array(
					'section' => 'proof_front_page_pillars',
					'label'   => sprintf( __( '%1$s link %2$d URL', 'proof' ), $pillar_name, $link_number ),
					'type'    => 'url',
				)
			);
		}
	}


	$lane_defaults = proof_get_lane_data();

	foreach ( $lane_defaults as $lane_key => $lane ) {
		$lane_name = $lane['title'];

		foreach ( $lane['featured_paths'] as $index => $featured_path ) {
			$link_number = $index + 1;
			$default_url = proof_get_post_url_by_path( $featured_path );

			$wp_customize->add_setting(
				'proof_archive_' . $lane_key . '_core_post_' . $link_number . '_url',
				array(
					'default'           => $default_url,
					'sanitize_callback' => 'proof_sanitize_url_input',
				)
			);

			$wp_customize->add_control(
				'proof_archive_' . $lane_key . '_core_post_' . $link_number . '_url',
				array(
					'section' => 'proof_archive_core_posts',
					'label'   => sprintf( __( '%1$s core post %2$d URL', 'proof' ), $lane_name, $link_number ),
					'type'    => 'url',
				)
			);
		}
	}

	$problem_route_defaults = proof_get_problem_route_defaults();

	foreach ( $problem_route_defaults as $route_key => $route ) {
		$route_name = $route['title'];

		$wp_customize->add_setting(
			'proof_problem_route_' . $route_key . '_title',
			array(
				'default'           => $route['title'],
				'sanitize_callback' => 'proof_sanitize_text_input',
			)
		);

		$wp_customize->add_control(
			'proof_problem_route_' . $route_key . '_title',
			array(
				'section' => 'proof_front_page_problem_routing',
				'label'   => sprintf( __( '%s title', 'proof' ), $route_name ),
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			'proof_problem_route_' . $route_key . '_description',
			array(
				'default'           => $route['description'],
				'sanitize_callback' => 'proof_sanitize_textarea_input',
			)
		);

		$wp_customize->add_control(
			'proof_problem_route_' . $route_key . '_description',
			array(
				'section' => 'proof_front_page_problem_routing',
				'label'   => sprintf( __( '%s description', 'proof' ), $route_name ),
				'type'    => 'textarea',
			)
		);

		$wp_customize->add_setting(
			'proof_problem_route_' . $route_key . '_url',
			array(
				'default'           => $route['url'],
				'sanitize_callback' => 'proof_sanitize_url_input',
			)
		);

		$wp_customize->add_control(
			'proof_problem_route_' . $route_key . '_url',
			array(
				'section' => 'proof_front_page_problem_routing',
				'label'   => sprintf( __( '%s URL', 'proof' ), $route_name ),
				'type'    => 'url',
			)
		);
	}
}
add_action( 'customize_register', 'proof_customize_register' );
function proof_primary_menu_fallback() {
	echo '<ul class="proof-primary-menu">';
	echo '<li><a href="' . esc_url( proof_get_post_url_by_path( 'start-here-raise-your-standards' ) ) . '">' . esc_html__( 'Start Here', 'proof' ) . '</a></li>';
	echo '<li><a href="' . esc_url( proof_get_category_archive_url( 'articles' ) ) . '">' . esc_html__( 'Articles', 'proof' ) . '</a></li>';
	echo '<li><a href="' . esc_url( proof_get_category_archive_url( 'notes' ) ) . '">' . esc_html__( 'Notes', 'proof' ) . '</a></li>';
	echo '<li><a href="' . esc_url( proof_get_category_archive_url( 'recovery-standards' ) ) . '">' . esc_html__( 'Recovery Standards', 'proof' ) . '</a></li>';
	echo '<li><a href="' . esc_url( proof_get_category_archive_url( 'discipline-dispatch' ) ) . '">' . esc_html__( 'Discipline Dispatch', 'proof' ) . '</a></li>';
	echo '<li><a href="' . esc_url( proof_get_category_archive_url( 'recovery-beyond-aa' ) ) . '">' . esc_html__( 'Recovery Beyond AA', 'proof' ) . '</a></li>';
	echo '<li><a href="' . esc_url( proof_get_about_url() ) . '">' . esc_html__( 'About', 'proof' ) . '</a></li>';
	echo '</ul>';
}

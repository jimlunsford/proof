<?php
/**
 * The Work page pagination.
 *
 * The Work is a curated page whose Recent Published Work list is not
 * paginated, but WordPress still routes /the-work/page/N/ to it and would
 * serve page one's content with HTTP 200. Reject those requests the same way
 * invalid Projects pages are rejected: a true 404 with no canonical guessing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the main query is The Work, by its template or its slug.
 */
function proof_is_the_work_page() {
	return ! is_admin() && ( is_page_template( 'page-the-work.php' ) || is_page( 'the-work' ) );
}

/**
 * Return a true 404 for any The Work listing page beyond the first.
 */
function proof_the_work_reject_pagination() {
	if ( absint( get_query_var( 'paged' ) ) <= 1 || ! proof_is_the_work_page() ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();

	// A nonexistent The Work page must not be guessed back into a redirect.
	remove_action( 'template_redirect', 'redirect_canonical' );
}
add_action( 'template_redirect', 'proof_the_work_reject_pagination', 1 );

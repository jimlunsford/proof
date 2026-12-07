<?php
/**
 * Generic archive template. Since 2.4.0 a tag archive that is a project
 * card's Build Notes (see proof_get_build_notes_card()) is titled "Build
 * Notes:" and the card title, by proof_archive_title(), and links back to
 * Projects. Other archives are unchanged. Since 2.5.1 no archive prints a
 * kicker above its title, as category archives (category.php) never have.
 * Since 2.5.2 a tag archive's posts carry no category label, as a category
 * archive's do not: the proof_show_feed_category query var is false for the
 * loop and cleared after it, as category.php does. Date and author archives
 * keep the label, because their posts mix categories.
 */

get_header();

if ( is_tag() ) {
	set_query_var( 'proof_show_feed_category', false );
}
?>

<div class="proof-container proof-archive-layout">
	<header class="proof-section-heading proof-block">
		<h1 class="proof-page-title"><?php the_archive_title(); ?></h1>
		<?php the_archive_description( '<div class="proof-archive-description">', '</div>' ); ?>
		<?php if ( proof_get_build_notes_card() ) : ?>
			<p class="proof-link-row proof-build-notes-links"><a href="<?php echo esc_url( proof_get_projects_url() ); ?>"><?php esc_html_e( 'All Projects', 'proof' ); ?></a></p>
		<?php endif; ?>
	</header>

	<?php if ( have_posts() ) : ?>
		<section class="proof-block">
			<h2 class="screen-reader-text"><?php esc_html_e( 'Archived Posts', 'proof' ); ?></h2>
			<div class="proof-post-feed">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/archive/post-feed' );
			endwhile;
			?>
			</div>
		</section>

		<?php the_posts_pagination( array( 'screen_reader_text' => __( 'Posts Pagination', 'proof' ), 'aria_label' => __( 'Posts Pagination', 'proof' ) ) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing found.', 'proof' ); ?></p>
	<?php endif; ?>
</div>

<?php
set_query_var( 'proof_show_feed_category', null );
get_footer();

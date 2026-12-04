<?php
/**
 * 404 template.
 */

get_header();
?>

<div class="proof-container proof-error-layout">
	<section class="proof-block">
		<h1 class="proof-page-title"><?php esc_html_e( 'Page not found.', 'proof' ); ?></h1>
		<p class="proof-error-intro"><?php esc_html_e( 'The link may be broken, the page may have moved, or the URL may be off. Use search or start with one of these paths.', 'proof' ); ?></p>
		<div class="proof-404-search">
			<?php get_search_form(); ?>
		</div>
	</section>

	<?php get_template_part( 'template-parts/site/recovery-routes' ); ?>
</div>

<?php
get_footer();

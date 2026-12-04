<?php
/**
 * Latest Writing: the newest published posts, as the right-hand column of the
 * homepage's Build / Write section (template-parts/home/build-write.php),
 * which passes its query. Included on its own, it selects the same number of
 * posts. The heading keeps its proof-identity-latest-work-title ID.
 *
 * Named template-parts/home/latest-work.php before 2.3.0.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$latest_work_query = isset( $args['query'] ) && $args['query'] instanceof WP_Query
	? $args['query']
	: proof_get_identity_latest_work_query( proof_get_identity_build_write_count() );

if ( ! $latest_work_query->have_posts() ) {
	return;
}
?>
<section class="proof-identity-section proof-identity-latest-work" aria-labelledby="proof-identity-latest-work-title">
	<div class="proof-identity-section-heading">
		<h2 id="proof-identity-latest-work-title"><?php esc_html_e( 'Latest Writing', 'proof' ); ?></h2>
	</div>

	<ul class="proof-identity-latest-list">
		<?php while ( $latest_work_query->have_posts() ) : ?>
			<?php
			$latest_work_query->the_post();
			$category = proof_get_primary_category();
			$excerpt  = proof_get_clean_excerpt();
			?>
			<li class="proof-identity-latest-item">
				<a class="proof-identity-latest-link" href="<?php echo esc_url( get_permalink() ); ?>">
					<?php if ( $category ) : ?>
						<span class="proof-identity-latest-label"><?php echo esc_html( $category->name ); ?></span>
					<?php endif; ?>

					<span class="proof-identity-latest-copy">
						<span class="proof-identity-latest-title"><?php echo esc_html( get_the_title() ); ?></span>
						<?php if ( '' !== $excerpt ) : ?>
								<span class="proof-identity-latest-description"><?php echo esc_html( $excerpt ); ?></span>
						<?php endif; ?>
					</span>
				</a>
			</li>
		<?php endwhile; ?>
	</ul>

	<p class="proof-identity-build-write-more"><a href="<?php echo esc_url( proof_get_the_work_url() ); ?>"><?php esc_html_e( 'All writing', 'proof' ); ?></a></p>
</section>
<?php wp_reset_postdata(); ?>

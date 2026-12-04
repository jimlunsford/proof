<?php
/**
 * The Work page: every writing category, from proof_get_writing_categories().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$proof_writing_categories = proof_get_writing_categories();

if ( empty( $proof_writing_categories ) ) {
	return;
}
?>
<section class="proof-work-browse proof-block">
	<div class="proof-section-heading">
		<h2><?php esc_html_e( 'Browse all writing', 'proof' ); ?></h2>
	</div>

	<div class="proof-route-grid">
		<?php foreach ( $proof_writing_categories as $proof_writing_category ) : ?>
			<article class="proof-route-card proof-work-browse-card">
				<h3><a href="<?php echo esc_url( $proof_writing_category['url'] ); ?>"><?php echo esc_html( $proof_writing_category['name'] ); ?></a></h3>
				<?php
				$proof_writing_count = sprintf(
					/* translators: %s: number of published posts in the category. */
					_n( '%s post', '%s posts', $proof_writing_category['count'], 'proof' ),
					number_format_i18n( $proof_writing_category['count'] )
				);
				?>
				<p class="proof-work-browse-count"><?php echo esc_html( $proof_writing_count ); ?></p>
				<?php if ( '' !== $proof_writing_category['description'] ) : ?>
					<p><?php echo esc_html( $proof_writing_category['description'] ); ?></p>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>
</section>

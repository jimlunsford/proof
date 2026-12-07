<?php
/**
 * Build / Write: the homepage's two doors, right after the hero.
 *
 * What I'm Building shows the first three project cards the Projects page
 * shows, in the same order: card order, or each card's Position when one is
 * set (since 2.5.0; see proof_sort_project_cards()). Each has its status line
 * (since 2.4.0), trimmed description and links. Latest Writing shows the three
 * newest posts. A column with nothing to show is left out and the other takes
 * the full width; with neither, the section is omitted. The columns sit side
 * by side above 880px and stack below, building first.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$count        = proof_get_identity_build_write_count();
$cards        = proof_get_visible_project_cards( $count );
$latest_query = proof_get_identity_latest_work_query( $count );

if ( empty( $cards ) && ! $latest_query->have_posts() ) {
	return;
}
?>
<div class="proof-identity-build-write">
	<?php if ( ! empty( $cards ) ) : ?>
		<section class="proof-identity-section proof-identity-building" aria-labelledby="proof-identity-building-title">
			<div class="proof-identity-section-heading">
				<h2 id="proof-identity-building-title"><?php esc_html_e( 'What I’m Building', 'proof' ); ?></h2>
			</div>

			<ul class="proof-identity-project-list proof-item-list">
				<?php foreach ( $cards as $card ) : ?>
					<?php $summary = proof_get_project_card_summary( $card ); ?>
					<li class="proof-identity-project-item proof-item proof-item--list proof-item--links">
						<?php if ( ! empty( $card['title'] ) ) : ?>
							<h3 class="proof-identity-project-title proof-item-title"><?php echo esc_html( $card['title'] ); ?></h3>
						<?php endif; ?>

						<?php get_template_part( 'template-parts/projects/card-status', null, array( 'card' => $card ) ); ?>

						<?php if ( '' !== $summary ) : ?>
							<p class="proof-identity-project-description proof-item-description"><?php echo esc_html( $summary ); ?></p>
						<?php endif; ?>

						<?php get_template_part( 'template-parts/projects/card-links', null, array( 'card' => $card ) ); ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<p class="proof-identity-build-write-more"><a href="<?php echo esc_url( proof_get_projects_url() ); ?>"><?php esc_html_e( 'All Projects', 'proof' ); ?></a></p>
		</section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/home/latest-writing', null, array( 'query' => $latest_query ) ); ?>
</div>

<?php
/**
 * The Work page pillars section.
 *
 * Each pillar is a multi-link item: a plain title, its description, and its
 * links in the project card link row.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="proof-work-pillars proof-home-pillars proof-block">
	<div class="proof-section-heading">
		<h2><?php echo esc_html( proof_get_pillars_heading() ); ?></h2>
		<p><?php echo esc_html( proof_get_pillars_intro() ); ?></p>
	</div>

	<div class="proof-pillar-grid">
		<?php foreach ( proof_get_pillar_data() as $pillar ) : ?>
			<?php
			$proof_pillar_links = array();
			foreach ( $pillar['links'] as $link ) {
				if ( ! empty( $link['label'] ) ) {
					$proof_pillar_links[] = $link;
				}
			}
			?>
			<section class="proof-pillar-card proof-item proof-item--card proof-item--links">
				<h3 class="proof-item-title"><?php echo esc_html( $pillar['title'] ); ?></h3>
				<p class="proof-item-description"><?php echo esc_html( $pillar['description'] ); ?></p>
				<?php if ( ! empty( $proof_pillar_links ) ) : ?>
					<p class="proof-project-card-links">
						<?php foreach ( $proof_pillar_links as $link ) : ?>
							<a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>
</section>

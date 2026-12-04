<?php
/**
 * The Work page start-here section.
 *
 * A card with a title and a URL is a single-destination item: its title is
 * its only link and covers the whole card, so links saved in its description
 * show as text. A card without a URL keeps a plain title and its description
 * links.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="proof-work-start-here proof-home-start-here proof-block">
	<div class="proof-section-heading">
		<h2><?php echo esc_html( proof_get_start_here_heading() ); ?></h2>
	</div>

	<div class="proof-start-grid">
		<?php foreach ( proof_get_start_here_cards() as $card ) : ?>
			<?php if ( empty( $card['title'] ) && empty( $card['description'] ) ) : ?>
				<?php continue; ?>
			<?php endif; ?>

			<?php $proof_start_destination = ! empty( $card['title'] ) && ! empty( $card['url'] ); ?>
			<article class="proof-start-card proof-item proof-item--card<?php echo $proof_start_destination ? ' proof-item--destination' : ''; ?>">
				<?php if ( $proof_start_destination ) : ?>
					<h3 class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( $card['url'] ); ?>"><?php echo esc_html( $card['title'] ); ?></a></h3>
				<?php elseif ( ! empty( $card['title'] ) ) : ?>
					<h3 class="proof-item-title"><?php echo esc_html( $card['title'] ); ?></h3>
				<?php endif; ?>

				<?php if ( ! empty( $card['description'] ) ) : ?>
					<p class="proof-item-description"><?php echo $proof_start_destination ? wp_kses( $card['description'], proof_card_description_allowed_html() ) : wp_kses_post( $card['description'] ); ?></p>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>
</section>

<?php
/**
 * Recovery routes shared by the 404 page and searches with no results.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="proof-block">
	<div class="proof-section-heading">
		<h2><?php esc_html_e( 'Get Back on Track', 'proof' ); ?></h2>
		<p><?php esc_html_e( 'These are the clearest ways back into the site.', 'proof' ); ?></p>
	</div>

	<div class="proof-route-grid">
		<article class="proof-route-card proof-item proof-item--card proof-item--destination">
			<h3 class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( proof_get_post_url_by_path( 'start-here-raise-your-standards' ) ); ?>"><?php esc_html_e( 'Start Here', 'proof' ); ?></a></h3>
			<p class="proof-item-description"><?php esc_html_e( 'Begin with the core idea behind the work and the clearest way into the site.', 'proof' ); ?></p>
		</article>

		<article class="proof-route-card proof-item proof-item--card proof-item--destination">
			<h3 class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( proof_get_category_archive_url( 'articles' ) ); ?>"><?php esc_html_e( 'Articles', 'proof' ); ?></a></h3>
			<p class="proof-item-description"><?php esc_html_e( 'Read the long-form articles that teach the deeper frameworks and ideas.', 'proof' ); ?></p>
		</article>

		<article class="proof-route-card proof-item proof-item--card proof-item--destination">
			<h3 class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( proof_get_category_archive_url( 'recovery-standards' ) ); ?>"><?php esc_html_e( 'Recovery Standards', 'proof' ); ?></a></h3>
			<p class="proof-item-description"><?php esc_html_e( 'Go straight to short, direct standards for recovery, structure, and self-governance.', 'proof' ); ?></p>
		</article>

		<article class="proof-route-card proof-item proof-item--card proof-item--destination">
			<h3 class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( proof_get_category_archive_url( 'discipline-dispatch' ) ); ?>"><?php esc_html_e( 'Discipline Dispatch', 'proof' ); ?></a></h3>
			<p class="proof-item-description"><?php esc_html_e( 'Find shorter writing on discipline, ownership, identity, and standards.', 'proof' ); ?></p>
		</article>

		<article class="proof-route-card proof-item proof-item--card proof-item--destination">
			<h3 class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( proof_get_category_archive_url( 'recovery-beyond-aa' ) ); ?>"><?php esc_html_e( 'Recovery Beyond AA', 'proof' ); ?></a></h3>
			<p class="proof-item-description"><?php esc_html_e( 'Read the essays for a recovery path built on autonomy instead of dependency.', 'proof' ); ?></p>
		</article>

		<article class="proof-route-card proof-item proof-item--card proof-item--destination">
			<h3 class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( home_url( '/about-jim-lunsford-discipline/' ) ); ?>"><?php esc_html_e( 'About Jim Lunsford', 'proof' ); ?></a></h3>
			<p class="proof-item-description"><?php esc_html_e( 'Get the background behind the writing, the mission, and the person behind the site.', 'proof' ); ?></p>
		</article>
	</div>
</section>

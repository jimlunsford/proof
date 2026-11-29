<?php
/**
 * Employment and selected work opportunities on the homepage.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="proof-identity-section proof-identity-opportunities" aria-labelledby="proof-identity-opportunities-title">
	<div class="proof-identity-section-heading">
		<h2 id="proof-identity-opportunities-title"><?php esc_html_e( 'Open to opportunities', 'proof' ); ?></h2>
		<p><?php esc_html_e( 'I’m interested in remote employment and the right role in the Columbus, Indiana area, particularly in web applications, WordPress, publishing systems, testing, and technical operations.', 'proof' ); ?></p>
		<p><?php esc_html_e( 'I’m also open to selected project work, speaking, training, and recovery or rebuilding conversations.', 'proof' ); ?></p>
	</div>
	<div class="proof-identity-actions">
		<a class="proof-button proof-button-primary" href="<?php echo esc_url( home_url( '/resume/' ) ); ?>"><?php esc_html_e( 'View Résumé', 'proof' ); ?></a>
		<a href="<?php echo esc_url( home_url( '/work-with-jim/' ) ); ?>"><?php esc_html_e( 'Work With Jim', 'proof' ); ?></a>
		<a href="<?php echo esc_url( proof_get_contact_url() ); ?>"><?php esc_html_e( 'Contact', 'proof' ); ?></a>
	</div>
</section>

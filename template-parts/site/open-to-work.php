<?php
/**
 * Open to Work: employment first, then selected project work, with links to
 * the résumé, Work With Jim and Contact. Its copy and links live only here.
 *
 * The homepage prints it after Published Books, with its own section classes.
 * The Projects page passes array( 'context' => 'projects' ) and prints it on
 * page one, between the project cards and Project Notes, as one of its
 * sections.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( isset( $args['context'] ) && 'projects' === $args['context'] ) {
	$proof_open_to_work = array(
		'section' => 'proof-project-open-to-work proof-block',
		'heading' => 'proof-section-heading',
		'id'      => 'proof-project-open-to-work-heading',
	);
} else {
	$proof_open_to_work = array(
		'section' => 'proof-identity-section proof-identity-opportunities',
		'heading' => 'proof-identity-section-heading',
		'id'      => 'proof-identity-opportunities-title',
	);
}
?>
<section class="<?php echo esc_attr( $proof_open_to_work['section'] ); ?>" aria-labelledby="<?php echo esc_attr( $proof_open_to_work['id'] ); ?>">
	<div class="<?php echo esc_attr( $proof_open_to_work['heading'] ); ?>">
		<h2 id="<?php echo esc_attr( $proof_open_to_work['id'] ); ?>"><?php esc_html_e( 'Open to Work', 'proof' ); ?></h2>
		<p><?php esc_html_e( 'I’m interested in remote employment and the right role in the Columbus, Indiana area, particularly in web applications, WordPress, publishing systems, testing, and technical operations.', 'proof' ); ?></p>
		<p><?php esc_html_e( 'I’m also open to selected project work, speaking, training, and recovery or rebuilding conversations.', 'proof' ); ?></p>
	</div>
	<div class="proof-identity-actions">
		<a class="proof-button proof-button-primary" href="<?php echo esc_url( home_url( '/resume/' ) ); ?>"><?php esc_html_e( 'View Résumé', 'proof' ); ?></a>
		<a href="<?php echo esc_url( home_url( '/work-with-jim/' ) ); ?>"><?php esc_html_e( 'Work With Jim', 'proof' ); ?></a>
		<a href="<?php echo esc_url( proof_get_contact_url() ); ?>"><?php esc_html_e( 'Contact', 'proof' ); ?></a>
	</div>
</section>

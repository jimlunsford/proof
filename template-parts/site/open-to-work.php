<?php
/**
 * Website Repair and Upkeep: a heading and up to two paragraphs, then links to
 * the services page on phoenix233.com, Work With Jim and Contact. Since 2.4.0
 * the heading and paragraphs are Customizer settings, read by
 * proof_get_open_to_work_copy(): an empty paragraph prints nothing. Since
 * 2.7.0 the theme ships no copy, so the section prints only when a heading is
 * saved; with none, it prints nothing. The links live only here. Before 2.9.2
 * the section had another name. This file, the settings, the functions and the
 * classes keep theirs, because the site's text is saved under those settings.
 *
 * The homepage prints it after Published Books, with its own section classes.
 * The Projects page passes array( 'context' => 'projects' ) and prints it on
 * page one, between the project cards and Project Notes, as one of its
 * sections. The paragraph loop's tags sit at the margin so the printed markup
 * keeps the indentation it had before the copy became editable.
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

$proof_open_to_work_copy = proof_get_open_to_work_copy();

if ( '' === $proof_open_to_work_copy['heading'] ) {
	return;
}
?>
<section class="<?php echo esc_attr( $proof_open_to_work['section'] ); ?>" aria-labelledby="<?php echo esc_attr( $proof_open_to_work['id'] ); ?>">
	<div class="<?php echo esc_attr( $proof_open_to_work['heading'] ); ?>">
		<h2 id="<?php echo esc_attr( $proof_open_to_work['id'] ); ?>"><?php echo esc_html( $proof_open_to_work_copy['heading'] ); ?></h2>
<?php foreach ( $proof_open_to_work_copy['paragraphs'] as $proof_open_to_work_paragraph ) : ?>
		<p><?php echo esc_html( $proof_open_to_work_paragraph ); ?></p>
<?php endforeach; ?>
	</div>
	<div class="proof-identity-actions">
		<a class="proof-button proof-button-primary" href="https://phoenix233.com/services.html" rel="noopener noreferrer"><?php esc_html_e( 'See Services', 'proof' ); ?></a>
		<a href="<?php echo esc_url( home_url( '/work-with-jim/' ) ); ?>"><?php esc_html_e( 'Work With Jim', 'proof' ); ?></a>
		<a href="<?php echo esc_url( proof_get_contact_url() ); ?>"><?php esc_html_e( 'Contact', 'proof' ); ?></a>
	</div>
</section>

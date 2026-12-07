<?php
/**
 * A project card's link row: the card's URL, then its source URL and, since
 * 2.4.0, its Build Notes. See proof_get_project_card_links() for the labels.
 * Prints nothing when the card has no links. The Projects page and the
 * homepage's What I'm Building column both use it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$card  = isset( $args['card'] ) && is_array( $args['card'] ) ? $args['card'] : array();
$links = proof_get_project_card_links( $card );

if ( empty( $links ) ) {
	return;
}
?>
<p class="proof-project-card-links">
	<?php foreach ( $links as $link ) : ?>
		<a href="<?php echo esc_url( $link['url'] ); ?>"<?php echo $link['name'] !== $link['label'] ? ' aria-label="' . esc_attr( $link['name'] ) . '"' : ''; ?>><?php echo esc_html( $link['label'] ); ?></a>
	<?php endforeach; ?>
</p>

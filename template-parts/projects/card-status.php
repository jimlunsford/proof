<?php
/**
 * A project card's status line, since 2.4.0: its saved status, such as
 * "v0.8.2 · November 2026", as plain text right under the card title. Prints
 * nothing when the status is empty. The Projects page and the homepage's What
 * I'm Building column both use it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$card   = isset( $args['card'] ) && is_array( $args['card'] ) ? $args['card'] : array();
$status = isset( $card['status'] ) ? trim( (string) $card['status'] ) : '';

if ( '' === $status ) {
	return;
}
?>
<p class="proof-project-card-status"><?php echo esc_html( $status ); ?></p>

<?php
/**
 * Previous and next inside a series, since 2.3.0. single.php prints it after
 * the post content and before About This Writing. See
 * proof_get_series_navigation() for which posts it shows.
 *
 * The rows use the shared list style: each title is its row's only link.
 * The Previous and Next labels describe their links.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$proof_series_nav = proof_get_series_navigation( get_the_ID() );

if ( empty( $proof_series_nav ) ) {
	return;
}

$proof_series_name = $proof_series_nav['series']->name;
$proof_series_rows = array();

if ( $proof_series_nav['previous'] ) {
	$proof_series_rows[] = array(
		'key'   => 'previous',
		'rel'   => 'prev',
		/* translators: %s: series (category) name. */
		'label' => sprintf( __( 'Previous in %s', 'proof' ), $proof_series_name ),
		'id'    => $proof_series_nav['previous'],
	);
}

$proof_series_all = sprintf(
	/* translators: 1: series (category) name, 2: number of published posts in it. */
	__( 'All %1$s Posts (%2$s)', 'proof' ),
	$proof_series_name,
	number_format_i18n( $proof_series_nav['count'] )
);

if ( $proof_series_nav['next'] ) {
	$proof_series_rows[] = array(
		'key'   => 'next',
		'rel'   => 'next',
		/* translators: %s: series (category) name. */
		'label' => sprintf( __( 'Next in %s', 'proof' ), $proof_series_name ),
		'id'    => $proof_series_nav['next'],
	);
}
?>
<nav class="proof-series-nav" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: series (category) name. */ __( '%s Series', 'proof' ), $proof_series_name ) ); ?>">
	<ul class="proof-series-list proof-item-list">
		<?php foreach ( $proof_series_rows as $proof_series_row ) : ?>
			<li class="proof-series-<?php echo esc_attr( $proof_series_row['key'] ); ?> proof-item proof-item--list proof-item--destination">
				<p class="proof-item-label" id="proof-series-<?php echo esc_attr( $proof_series_row['key'] ); ?>-label"><?php echo esc_html( $proof_series_row['label'] ); ?></p>
				<p class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( get_permalink( $proof_series_row['id'] ) ); ?>" rel="<?php echo esc_attr( $proof_series_row['rel'] ); ?>" aria-describedby="proof-series-<?php echo esc_attr( $proof_series_row['key'] ); ?>-label"><?php echo esc_html( get_the_title( $proof_series_row['id'] ) ); ?></a></p>
			</li>
		<?php endforeach; ?>

		<?php if ( '' !== $proof_series_nav['url'] ) : ?>
			<li class="proof-series-all proof-item proof-item--list proof-item--destination">
				<p class="proof-item-title"><a class="proof-item-link" href="<?php echo esc_url( $proof_series_nav['url'] ); ?>"><?php echo esc_html( $proof_series_all ); ?></a></p>
			</li>
		<?php endif; ?>
	</ul>
</nav>

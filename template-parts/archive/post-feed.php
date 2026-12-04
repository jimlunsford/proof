<?php
/**
 * Archive feed item: a single-destination card (see the shared item rules in
 * assets/css/theme.css). The post title is the item's only link; it covers
 * the whole card. The category label is plain text.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$category           = proof_get_primary_category( get_the_ID() );
$show_feed_category = get_query_var( 'proof_show_feed_category', true );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'proof-feed-item proof-item proof-item--card proof-item--destination' ); ?>>
	<?php if ( $category && $show_feed_category ) : ?>
		<p class="proof-kicker proof-kicker-linked proof-item-label"><?php echo esc_html( $category->name ); ?></p>
	<?php endif; ?>

	<h3 class="proof-feed-title proof-item-title"><a class="proof-item-link" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>

	<div class="proof-feed-meta proof-item-meta">
		<span><?php echo esc_html( get_the_date() ); ?></span>
		<span><?php echo esc_html( proof_get_read_time() ); ?></span>
	</div>

	<?php $proof_clean_excerpt = proof_get_clean_excerpt( get_the_ID() ); ?>
	<?php if ( '' !== $proof_clean_excerpt ) : ?>
		<div class="proof-feed-excerpt proof-item-description">
			<p><?php echo esc_html( $proof_clean_excerpt ); ?></p>
		</div>
	<?php endif; ?>
</article>

<?php
/**
 * Build Activity, on page one of Projects after the project cards, since
 * 2.8.0. Prints nothing unless proof_get_build_activity_view() has data to
 * show: see inc/build-activity.php.
 *
 * On a narrow screen each Recently Shipped row stacks. The CSS that stacks
 * them takes a table's semantics away in some browsers, so the table and its
 * parts carry their roles, and screen readers still read it as a table.
 */

$proof_build_activity = proof_get_build_activity_view();

if ( ! $proof_build_activity ) {
	return;
}

wp_enqueue_script( 'proof-build-activity', get_template_directory_uri() . '/assets/js/build-activity.js', array(), wp_get_theme()->get( 'Version' ), true );
?>
<section class="proof-build-activity proof-block" aria-labelledby="proof-build-activity-heading">
	<div class="proof-section-heading">
		<h2 id="proof-build-activity-heading"><?php esc_html_e( 'Build Activity', 'proof' ); ?></h2>
		<p><?php echo esc_html( $proof_build_activity['description'] ); ?></p>
	</div>

	<div class="proof-build-activity-layout">
		<div class="proof-build-activity-chart">
			<div class="proof-build-activity-graph" role="region" aria-label="<?php esc_attr_e( 'Contribution Graph', 'proof' ); ?>" tabindex="0">
				<p class="screen-reader-text"><?php echo esc_html( $proof_build_activity['summary'] ); ?></p>
				<div class="proof-build-activity-calendar">
					<div class="proof-build-activity-months" aria-hidden="true">
						<?php for ( $proof_week = 0; $proof_week < $proof_build_activity['weeks']; $proof_week++ ) : ?>
							<span><?php echo isset( $proof_build_activity['months'][ $proof_week ] ) ? esc_html( $proof_build_activity['months'][ $proof_week ] ) : ''; ?></span>
						<?php endfor; ?>
					</div>
					<div class="proof-build-activity-grid">
						<div class="proof-build-activity-weekdays" aria-hidden="true">
							<span></span><span><?php esc_html_e( 'Mon', 'proof' ); ?></span><span></span><span><?php esc_html_e( 'Wed', 'proof' ); ?></span><span></span><span><?php esc_html_e( 'Fri', 'proof' ); ?></span><span></span>
						</div>
						<ol class="proof-build-activity-days" data-offset="<?php echo esc_attr( $proof_build_activity['offset'] ); ?>">
							<?php foreach ( $proof_build_activity['days'] as $proof_day ) : ?>
								<li class="proof-build-activity-day" data-level="<?php echo esc_attr( $proof_day['level'] ); ?>" data-date="<?php echo esc_attr( $proof_day['date'] ); ?>" title="<?php echo esc_attr( $proof_day['text'] ); ?>"><span class="screen-reader-text"><?php echo esc_html( $proof_day['text'] ); ?></span></li>
							<?php endforeach; ?>
						</ol>
					</div>
				</div>
			</div>
			<div class="proof-build-activity-key">
				<p class="proof-build-activity-readout" aria-hidden="true" hidden><?php esc_html_e( 'Point at a day to see its date and count.', 'proof' ); ?></p>
				<p class="proof-build-activity-legend" aria-hidden="true">
					<span><?php esc_html_e( 'Less', 'proof' ); ?></span>
					<?php for ( $proof_level = 0; $proof_level <= 4; $proof_level++ ) : ?>
						<span class="proof-build-activity-swatch" data-level="<?php echo esc_attr( $proof_level ); ?>"></span>
					<?php endfor; ?>
					<span><?php esc_html_e( 'More', 'proof' ); ?></span>
				</p>
			</div>
		</div>

		<ul class="proof-build-activity-counts">
			<?php foreach ( $proof_build_activity['counts'] as $proof_count ) : ?>
				<li><span class="proof-build-activity-number"><?php echo esc_html( number_format_i18n( $proof_count['number'] ) ); ?></span> <span class="proof-build-activity-label"><?php echo esc_html( $proof_count['label'] ); ?></span></li>
			<?php endforeach; ?>
		</ul>
	</div>

	<?php if ( $proof_build_activity['rows'] ) : ?>
		<h3 id="proof-build-activity-shipped-heading" class="proof-build-activity-subheading"><?php esc_html_e( 'Recently Shipped', 'proof' ); ?></h3>
		<div class="proof-build-activity-table">
			<table role="table" aria-labelledby="proof-build-activity-shipped-heading">
				<thead role="rowgroup">
					<tr role="row">
						<th role="columnheader" scope="col"><?php esc_html_e( 'Project', 'proof' ); ?></th>
						<th role="columnheader" scope="col"><?php esc_html_e( 'Latest Shipped', 'proof' ); ?></th>
						<th role="columnheader" scope="col"><?php esc_html_e( 'Date', 'proof' ); ?></th>
						<th role="columnheader" scope="col"><?php esc_html_e( 'Notes', 'proof' ); ?></th>
					</tr>
				</thead>
				<tbody role="rowgroup">
					<?php foreach ( $proof_build_activity['rows'] as $proof_row ) : ?>
						<tr role="row">
							<th role="rowheader" scope="row"><?php echo esc_html( $proof_row['project'] ); ?></th>
							<td role="cell"><?php echo esc_html( $proof_row['shipped'] ); ?></td>
							<td role="cell"><?php if ( '' !== $proof_row['date'] ) : ?><time datetime="<?php echo esc_attr( $proof_row['date'] ); ?>"><?php echo esc_html( $proof_row['date_text'] ); ?></time><?php endif; ?></td>
							<td role="cell"><?php if ( '' !== $proof_row['notes_url'] ) : ?><a href="<?php echo esc_url( $proof_row['notes_url'] ); ?>" aria-label="<?php echo esc_attr( $proof_row['notes_name'] ); ?>"><?php esc_html_e( 'Build Notes', 'proof' ); ?></a><?php endif; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

	<p class="proof-build-activity-updated"><?php echo esc_html( $proof_build_activity['updated'] ); ?> <a href="<?php echo esc_url( $proof_build_activity['profile_url'] ); ?>"><?php esc_html_e( 'Full History on GitHub', 'proof' ); ?></a></p>
</section>

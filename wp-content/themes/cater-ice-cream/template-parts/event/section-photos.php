<?php
/**
 * Event photo gallery (Christmas, 2026-12-10, owner request): real event photos at the bottom of
 * the page in an even grid (2 per row on phones, 3 on tablets, 4 on desktop), each opening the
 * full-size photo. Alt text comes from the Media Library and describes only what is visible.
 * Fields: Event page composition → Photo gallery.
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

$cic_p = $args['vm']['photos'];
echo cic_theme_section_open( 'cic-event', $args['section'], 'cic-section cic-photos' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
?>
	<div class="cic-container">
		<?php if ( '' !== $cic_p['heading'] ) : ?>
			<h2 class="cic-center"><?php echo $cic_p['heading']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered. ?><?php echo 'christmas' === $args['vm']['layout'] ? cic_theme_motif( 'holly', 'cic-photos__holly' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static decorative SVG. ?></h2>
		<?php endif; ?>
		<?php if ( '' !== $cic_p['intro'] ) : ?>
			<p class="cic-section-intro cic-center"><?php echo esc_html( $cic_p['intro'] ); ?></p>
		<?php endif; ?>
		<ul class="cic-photos__grid" role="list">
			<?php foreach ( $cic_p['items'] as $cic_image ) : ?>
				<?php
				$cic_full = wp_get_attachment_image_url( $cic_image, 'full' );
				$cic_alt  = trim( (string) get_post_meta( $cic_image, '_wp_attachment_image_alt', true ) );
				?>
				<li class="cic-photos__item">
					<a class="cic-photos__link" href="<?php echo esc_url( (string) $cic_full ); ?>"<?php echo '' === $cic_alt ? ' aria-label="' . esc_attr__( 'Open the full-size photo', 'cater-ice-cream' ) . '"' : ''; ?>>
						<?php echo cic_theme_image( $cic_image, '(max-width: 599px) 50vw, (max-width: 1023px) 33vw, 300px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

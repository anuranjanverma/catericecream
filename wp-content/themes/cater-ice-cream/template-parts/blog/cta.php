<?php
/**
 * Closing call panel for blog views (shared .cic-call-panel; quote URL and phone from the global
 * contact settings only).
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

$cic_contact = cic_theme_contact();
?>
<section class="cic-call-panel cic-blog-cta" aria-labelledby="cic-blog-cta-title">
	<div class="cic-container cic-call-panel__inner">
		<h2 class="cic-call-panel__title" id="cic-blog-cta-title"><?php esc_html_e( 'Ready to plan your ice cream catering?', 'cater-ice-cream' ); ?></h2>
		<div class="cic-call-panel__actions">
			<a class="cic-button cic-button--inverse" href="<?php echo esc_url( $cic_contact['quote_url'] ); ?>" data-cic-quote-link><?php echo esc_html( $cic_contact['quote_label'] ); ?> <span aria-hidden="true">→</span></a>
			<?php if ( '' !== $cic_contact['phone_href'] ) : ?>
				<a class="cic-call-panel__phone" href="<?php echo esc_url( $cic_contact['phone_href'] ); ?>"><?php echo esc_html( $cic_contact['call_label'] . ' ' . $cic_contact['phone'] ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
/**
 * FAQ accordion (native details/summary; keyboard accessible without JavaScript).
 * Args: items (q, a; answers may contain links), heading (optional 'h3': questions as headings).
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $args['items'] ) ) {
	return;
}
?>
<div class="cic-accordion">
	<?php foreach ( $args['items'] as $cic_faq ) : ?>
		<details class="cic-accordion__item">
			<summary><?php echo 'h3' === ( $args['heading'] ?? '' ) ? '<h3 class="cic-accordion__q">' . esc_html( $cic_faq['q'] ) . '</h3>' : esc_html( $cic_faq['q'] ); ?></summary>
			<div class="cic-accordion__panel"><p><?php echo \CIC\Content\ViewModel::prose( $cic_faq['a'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered. ?></p></div>
		</details>
	<?php endforeach; ?>
</div>

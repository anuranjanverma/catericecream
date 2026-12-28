<?php
/**
 * Treat text section: centred heading and one paragraph (Flavors, Why choose us).
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

$cic_c = $args['vm'][ $args['section']['key'] ];
echo cic_theme_section_open( 'cic-treat', $args['section'], 'cic-section cic-treat-copy' . ( 'flavors' === $args['section']['key'] ? ' cic-band' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
?>
	<div class="cic-container">
		<h2 class="cic-center"><?php echo $cic_c['heading']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered. ?></h2>
		<p class="cic-treat-copy__text"><?php echo $cic_c['text']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered (ViewModel::prose). ?></p>
	</div>
</section>

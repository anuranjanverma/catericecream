<?php
/**
 * Treat "how it works": the shared numbered strip from the homepage.
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

echo cic_theme_section_open( 'cic-treat', $args['section'], 'cic-section cic-band' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
?>
	<div class="cic-container">
		<?php get_template_part( 'template-parts/components/process', null, array( 'process' => $args['vm']['process'] ) ); ?>
	</div>
</section>

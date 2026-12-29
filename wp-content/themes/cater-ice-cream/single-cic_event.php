<?php
/**
 * Single event. Each composition (designs/04 Birthday, 05 Wedding, 06 Anniversary, 07 Corporate;
 * Graduation Parties and Proms added 2026-10-22, the seasonal Christmas page 2026-12-10, New Year 2026-12-28, Valentine's Day 2026-12-29, from the
 * same component families) has its own
 * approved sections and order (CIC\Content\Fields::EVENT_LAYOUT_SECTIONS) and its own
 * section variants where the references differ, so the pages are not one reordered template.
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

/** Section variants per composition; anything not listed uses section-{key}.php (Birthday's). */
$cic_variants = array(
	'wedding'     => array( 'hero' => 'hero-wedding', 'treats' => 'treats-brands', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
	'graduation'  => array( 'hero' => 'hero-split', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
	'prom'        => array( 'hero' => 'hero-wedding', 'treats' => 'treats-brands', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
	'anniversary' => array( 'hero' => 'hero-split', 'treats' => 'treats-brands', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
	'corporate'   => array( 'hero' => 'hero-split', 'treats' => 'treats-brands', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
	'christmas'   => array( 'hero' => 'hero-split', 'treats' => 'treats-brands', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
	'new-year'    => array( 'hero' => 'hero-split', 'treats' => 'treats-brands', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
	'valentines'  => array( 'hero' => 'hero-split', 'treats' => 'treats-brands', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
	'standard'    => array( 'hero' => 'hero-split', 'treats' => 'treats-brands', 'planning' => 'planning-band', 'quote' => 'quote-panel' ),
);

get_header();
while ( have_posts() ) {
	the_post();
	if ( class_exists( '\CIC\Content\ViewModel' ) ) {
		$cic_vm  = \CIC\Content\ViewModel::event( get_the_ID() );
		$cic_map = $cic_variants[ $cic_vm['layout'] ] ?? array();
		?>
		<article class="cic-event cic-event--<?php echo esc_attr( $cic_vm['layout'] ); ?>" data-cic-event="<?php echo esc_attr( $cic_vm['key'] ); ?>">
			<?php
			foreach ( $cic_vm['sections'] as $cic_section ) {
				get_template_part( 'template-parts/event/section', $cic_map[ $cic_section['key'] ] ?? $cic_section['key'], array( 'vm' => $cic_vm, 'section' => $cic_section ) );
			}
			// "Popular Event Venues" (2026-11-21) follows every composition's approved sections; it
			// takes the occasion palette of the last section and renders nothing without venues.
			$cic_last = end( $cic_vm['sections'] );
			get_template_part(
				'template-parts/components/venue-list',
				null,
				array(
					'prefix'  => 'cic-event',
					'section' => array( 'key' => 'venues', 'preset' => $cic_last ? (string) $cic_last['preset'] : '' ),
					'venues'  => $cic_vm['venues'],
				)
			);
			?>
		</article>
		<?php
	} else {
		get_template_part( 'template-parts/content' );
	}
}
get_footer();

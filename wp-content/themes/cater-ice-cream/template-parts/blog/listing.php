<?php
/**
 * Blog listing (posts page and post archives): hero, category filter, featured newest post on
 * the first page of the posts page, card grid, pagination and the closing call panel.
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

$cic_blog  = cic_theme_blog_page();
$cic_home  = is_home();
$cic_paged = max( 1, (int) get_query_var( 'paged' ) );

if ( $cic_home ) {
	$cic_title = $cic_blog['title'];
	$cic_intro = $cic_blog['id'] ? (string) get_the_excerpt( $cic_blog['id'] ) : '';
	if ( '' === trim( $cic_intro ) ) {
		$cic_intro = __( 'Ideas and planning tips for ice cream catering at birthdays, weddings, office events and more.', 'cater-ice-cream' );
	}
	$cic_trail = array( array( __( 'Home', 'cater-ice-cream' ), home_url( '/' ) ), array( $cic_title, '' ) );
} else {
	$cic_title = wp_strip_all_tags( get_the_archive_title() );
	if ( is_category() || is_tag() ) {
		$cic_title = single_term_title( '', false );
	}
	$cic_intro = wp_strip_all_tags( (string) get_the_archive_description() );
	$cic_trail = array( array( __( 'Home', 'cater-ice-cream' ), home_url( '/' ) ) );
	if ( '' !== $cic_blog['url'] ) {
		$cic_trail[] = array( $cic_blog['title'], $cic_blog['url'] );
	}
	$cic_trail[] = array( $cic_title, '' );
}

// Category filter: only useful once two or more categories have posts.
$cic_cats = get_categories( array( 'hide_empty' => true ) );
$cic_cats = array_values( array_filter( $cic_cats, static fn( $c ) => 'uncategorized' !== $c->slug ) );

$cic_ids = array();
while ( have_posts() ) {
	the_post();
	$cic_ids[] = get_the_ID();
}
wp_reset_postdata();
$cic_featured = ( $cic_home && 1 === $cic_paged && $cic_ids ) ? array_shift( $cic_ids ) : 0;
?>
<div class="cic-blog">
	<section class="cic-blog-hero">
		<div class="cic-container cic-container--wide cic-blog-hero__inner">
			<div class="cic-blog-hero__text">
				<?php echo cic_theme_breadcrumbs( $cic_trail ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<p class="cic-eyebrow"><?php esc_html_e( 'Tips & ideas', 'cater-ice-cream' ); ?></p>
				<h1 class="cic-blog-hero__title"><?php echo esc_html( $cic_title ); ?></h1>
				<?php if ( '' !== trim( $cic_intro ) ) : ?>
					<p class="cic-lead"><?php echo esc_html( $cic_intro ); ?></p>
				<?php endif; ?>
			</div>
			<span class="cic-blog-hero__mascot"><?php echo cic_theme_mascot( 200, array( 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
		</div>
	</section>

	<div class="cic-section cic-blog-list">
		<div class="cic-container cic-container--wide">
			<?php if ( count( $cic_cats ) > 1 ) : ?>
				<nav class="cic-blog-filter" aria-label="<?php esc_attr_e( 'Blog categories', 'cater-ice-cream' ); ?>">
					<ul>
						<?php if ( '' !== $cic_blog['url'] ) : ?>
							<li><a href="<?php echo esc_url( $cic_blog['url'] ); ?>"<?php echo $cic_home ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All articles', 'cater-ice-cream' ); ?></a></li>
						<?php endif; ?>
						<?php foreach ( $cic_cats as $cic_cat ) : ?>
							<li><a href="<?php echo esc_url( get_category_link( $cic_cat ) ); ?>"<?php echo is_category( $cic_cat->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $cic_cat->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<?php if ( ! $cic_featured && ! $cic_ids ) : ?>
				<p class="cic-blog-empty"><?php esc_html_e( 'New articles are on the way. Check back soon.', 'cater-ice-cream' ); ?></p>
			<?php endif; ?>

			<?php if ( $cic_featured ) : ?>
				<?php get_template_part( 'template-parts/blog/card', null, array( 'id' => $cic_featured, 'featured' => true, 'priority' => 'lcp' ) ); ?>
			<?php endif; ?>

			<?php if ( $cic_ids ) : ?>
				<div class="cic-blog-grid">
					<?php foreach ( $cic_ids as $cic_id ) : ?>
						<?php get_template_part( 'template-parts/blog/card', null, array( 'id' => $cic_id ) ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php
			the_posts_pagination(
				array(
					'class'              => 'cic-blog-pagination',
					'mid_size'           => 1,
					'prev_text'          => '<span aria-hidden="true">←</span> ' . __( 'Newer', 'cater-ice-cream' ),
					'next_text'          => __( 'Older', 'cater-ice-cream' ) . ' <span aria-hidden="true">→</span>',
					'screen_reader_text' => __( 'More articles', 'cater-ice-cream' ),
				)
			);
			?>
		</div>
	</div>

	<?php get_template_part( 'template-parts/blog/cta' ); ?>
</div>

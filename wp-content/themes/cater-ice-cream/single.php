<?php
/**
 * Single blog article: hero (breadcrumbs, category, title, excerpt as lead, date + reading time),
 * optional featured image, readable text column with a sticky "On this page" list and quote card
 * (desktop), related articles and the closing call panel. No author byline, comments or share
 * widgets. Other post types keep their own templates; anything else falls back to index.php.
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_singular( 'post' ) ) {
	require get_template_directory() . '/index.php';
	return;
}

get_header();
while ( have_posts() ) {
	the_post();
	$cic_id       = get_the_ID();
	$cic_blog     = cic_theme_blog_page();
	$cic_cat      = cic_theme_post_category( $cic_id );
	$cic_minutes  = cic_theme_reading_time( $cic_id );
	$cic_body     = cic_theme_heading_anchors( (string) apply_filters( 'the_content', get_the_content() ) );
	$cic_thumb    = (int) get_post_thumbnail_id( $cic_id );
	$cic_contact  = cic_theme_contact();
	$cic_updated  = get_the_modified_date( 'U' ) - get_the_date( 'U' ) > DAY_IN_SECONDS;
	$cic_related  = cic_theme_related_posts( $cic_id );

	$cic_trail = array( array( __( 'Home', 'cater-ice-cream' ), home_url( '/' ) ) );
	if ( '' !== $cic_blog['url'] ) {
		$cic_trail[] = array( $cic_blog['title'], $cic_blog['url'] );
	}
	$cic_trail[] = array( get_the_title(), '' );
	?>
	<div class="cic-blog cic-blog-single">
		<header class="cic-blog-hero cic-blog-hero--post<?php echo $cic_thumb ? ' cic-blog-hero--has-image' : ''; ?>">
			<div class="cic-container cic-blog-hero__post">
				<?php echo cic_theme_breadcrumbs( $cic_trail ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<?php if ( $cic_cat ) : ?>
					<p><a class="cic-blog-chip" href="<?php echo esc_url( get_category_link( $cic_cat ) ); ?>"><?php echo esc_html( $cic_cat->name ); ?></a></p>
				<?php endif; ?>
				<h1 class="cic-blog-hero__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="cic-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<p class="cic-blog-meta">
					<?php echo cic_theme_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'F j, Y' ) ); ?></time>
					<?php if ( $cic_updated ) : ?>
						<span aria-hidden="true">·</span>
						<?php /* translators: %s: date. */ ?>
						<span><?php echo esc_html( sprintf( __( 'Updated %s', 'cater-ice-cream' ), get_the_modified_date( 'F j, Y' ) ) ); ?></span>
					<?php endif; ?>
					<span aria-hidden="true">·</span>
					<?php /* translators: %d: minutes. */ ?>
					<span><?php echo esc_html( sprintf( _n( '%d min read', '%d min read', $cic_minutes, 'cater-ice-cream' ), $cic_minutes ) ); ?></span>
				</p>
			</div>
		</header>

		<?php if ( $cic_thumb ) : ?>
			<figure class="cic-container cic-blog-post__figure">
				<?php echo cic_theme_image( $cic_thumb, '(max-width: 1023px) 100vw, 960px', 'lcp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
				<?php $cic_caption = wp_get_attachment_caption( $cic_thumb ); ?>
				<?php if ( $cic_caption ) : ?>
					<figcaption class="cic-caption"><?php echo esc_html( $cic_caption ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>

		<div class="cic-section cic-blog-post">
			<div class="cic-container cic-container--wide cic-blog-post__grid">
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'cic-blog-post__article' ); ?>>
					<div class="cic-prose"><?php echo $cic_body['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output. ?></div>
					<?php
					wp_link_pages(
						array(
							'before' => '<nav class="cic-blog-pagination" aria-label="' . esc_attr__( 'Article pages', 'cater-ice-cream' ) . '">',
							'after'  => '</nav>',
						)
					);
					?>
					<?php if ( '' !== $cic_blog['url'] ) : ?>
						<p class="cic-blog-post__back"><a class="cic-text-link" href="<?php echo esc_url( $cic_blog['url'] ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( 'All articles', 'cater-ice-cream' ); ?></a></p>
					<?php endif; ?>
				</article>

				<aside class="cic-blog-aside" aria-label="<?php esc_attr_e( 'Article tools', 'cater-ice-cream' ); ?>">
					<?php if ( count( $cic_body['sections'] ) >= 3 ) : ?>
						<nav class="cic-blog-toc" aria-labelledby="cic-blog-toc-title">
							<p class="cic-blog-toc__title" id="cic-blog-toc-title"><?php esc_html_e( 'On this page', 'cater-ice-cream' ); ?></p>
							<ol>
								<?php foreach ( $cic_body['sections'] as $cic_section ) : ?>
									<li><a href="#<?php echo esc_attr( $cic_section['id'] ); ?>"><?php echo esc_html( $cic_section['label'] ); ?></a></li>
								<?php endforeach; ?>
							</ol>
						</nav>
					<?php endif; ?>
					<div class="cic-blog-quote">
						<span class="cic-blog-quote__mascot"><?php echo cic_theme_mascot( 88 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
						<p class="cic-blog-quote__title"><?php esc_html_e( 'Planning an event?', 'cater-ice-cream' ); ?></p>
						<p><?php esc_html_e( 'Share your date, guest count and location, and we’ll put together a quote.', 'cater-ice-cream' ); ?></p>
						<a class="cic-button" href="<?php echo esc_url( $cic_contact['quote_url'] ); ?>" data-cic-quote-link><?php echo esc_html( $cic_contact['quote_label'] ); ?> <span aria-hidden="true">→</span></a>
						<?php if ( '' !== $cic_contact['phone_href'] ) : ?>
							<a class="cic-blog-quote__phone" href="<?php echo esc_url( $cic_contact['phone_href'] ); ?>"><?php echo cic_theme_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><?php echo esc_html( $cic_contact['call_label'] . ' ' . $cic_contact['phone'] ); ?></a>
						<?php endif; ?>
					</div>
				</aside>
			</div>
		</div>

		<?php if ( $cic_related ) : ?>
			<section class="cic-section cic-blog-related" aria-labelledby="cic-blog-related-title">
				<div class="cic-container cic-container--wide">
					<h2 class="cic-blog-related__title" id="cic-blog-related-title"><?php esc_html_e( 'Keep reading', 'cater-ice-cream' ); ?></h2>
					<div class="cic-blog-grid">
						<?php foreach ( $cic_related as $cic_rel ) : ?>
							<?php get_template_part( 'template-parts/blog/card', null, array( 'id' => $cic_rel, 'heading' => 'h3' ) ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/blog/cta' ); ?>
	</div>
	<?php
}
get_footer();

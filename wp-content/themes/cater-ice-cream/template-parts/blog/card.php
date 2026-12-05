<?php
/**
 * Post card (blog listing, related posts). The whole card is clickable through the title link.
 *
 * Args: id (post ID), featured (bool, wide layout), heading (h2|h3), priority (lazy|eager|lcp).
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

$cic_id       = (int) $args['id'];
$cic_featured = ! empty( $args['featured'] );
$cic_tag      = ( $args['heading'] ?? 'h2' ) === 'h3' ? 'h3' : 'h2';
$cic_cat      = cic_theme_post_category( $cic_id );
$cic_minutes  = cic_theme_reading_time( $cic_id );
$cic_sizes    = $cic_featured ? '(max-width: 899px) 100vw, 640px' : '(max-width: 639px) 100vw, (max-width: 1023px) 50vw, 400px';
?>
<article class="cic-card cic-blog-card<?php echo $cic_featured ? ' cic-blog-card--featured' : ''; ?>">
	<div class="cic-blog-card__media"><?php echo cic_theme_post_media( $cic_id, $cic_sizes, $args['priority'] ?? 'lazy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup / escaped helper. ?></div>
	<div class="cic-blog-card__body">
		<?php if ( $cic_cat ) : ?>
			<p class="cic-blog-chip"><?php echo esc_html( $cic_cat->name ); ?></p>
		<?php endif; ?>
		<<?php echo $cic_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed h2/h3. ?> class="cic-blog-card__title"><a href="<?php echo esc_url( get_permalink( $cic_id ) ); ?>"><?php echo esc_html( get_the_title( $cic_id ) ); ?></a></<?php echo $cic_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed h2/h3. ?>>
		<p class="cic-blog-card__excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $cic_id ) ) ); ?></p>
		<p class="cic-blog-meta">
			<time datetime="<?php echo esc_attr( get_the_date( 'c', $cic_id ) ); ?>"><?php echo esc_html( get_the_date( 'M j, Y', $cic_id ) ); ?></time>
			<span aria-hidden="true">·</span>
			<?php /* translators: %d: minutes. */ ?>
			<span><?php echo esc_html( sprintf( _n( '%d min read', '%d min read', $cic_minutes, 'cater-ice-cream' ), $cic_minutes ) ); ?></span>
		</p>
		<p class="cic-blog-card__more" aria-hidden="true"><?php esc_html_e( 'Read article', 'cater-ice-cream' ); ?> <span>→</span></p>
	</div>
</article>

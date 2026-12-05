<?php
/**
 * Blog (posts) helpers and assets: listing (home.php / archive.php) and article (single.php).
 * Presentation only: no post meta, no schema (Yoast owns Article markup), no author byline.
 *
 * @package CaterIceCream
 */

defined( 'ABSPATH' ) || exit;

/**
 * True on any view that renders blog posts (posts page, post archives, single post).
 */
function cic_theme_is_blog(): bool {
	if ( is_singular( 'post' ) || is_home() ) {
		return true;
	}
	if ( is_post_type_archive() || is_tax() ) {
		return false; // Products and events keep their own templates.
	}
	return is_category() || is_tag() || is_author() || is_date();
}

/**
 * The blog listing: title and URL of the "Posts page" (Settings → Reading), else the home URL.
 *
 * @return array{id: int, title: string, url: string}
 */
function cic_theme_blog_page(): array {
	$id = (int) get_option( 'page_for_posts' );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return array( 'id' => $id, 'title' => get_the_title( $id ), 'url' => (string) get_permalink( $id ) );
	}
	return array( 'id' => 0, 'title' => __( 'Blog', 'cater-ice-cream' ), 'url' => '' );
}

/**
 * Estimated reading time in minutes (220 words per minute, at least 1).
 */
function cic_theme_reading_time( int $post_id ): int {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );
	return max( 1, (int) round( $words / 220 ) );
}

/**
 * The post's first category (the primary Yoast category when one is set), or null.
 */
function cic_theme_post_category( int $post_id ): ?WP_Term {
	$primary = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );
	if ( $primary ) {
		$term = get_term( $primary, 'category' );
		if ( $term instanceof WP_Term ) {
			return $term;
		}
	}
	$terms = get_the_category( $post_id );
	return $terms ? $terms[0] : null;
}

/**
 * Adds unique ids to the article's H2 headings and returns them for the "On this page" list.
 *
 * @return array{content: string, sections: array<int, array{id: string, label: string}>}
 */
function cic_theme_heading_anchors( string $content ): array {
	$sections = array();
	$used     = array();
	$content  = (string) preg_replace_callback(
		'#<h2([^>]*)>(.*?)</h2>#s',
		static function ( array $m ) use ( &$sections, &$used ): string {
			$label = trim( wp_strip_all_tags( $m[2] ) );
			if ( preg_match( '/\sid="([^"]+)"/', $m[1], $own ) ) {
				$slug = $own[1];
			} else {
				$slug = sanitize_title( $label ) ?: 'section';
			}
			$base = $slug;
			$n    = 2;
			while ( isset( $used[ $slug ] ) ) {
				$slug = $base . '-' . $n++;
			}
			$used[ $slug ] = true;
			$sections[]    = array( 'id' => $slug, 'label' => $label );
			$attrs         = preg_replace( '/\sid="[^"]*"/', '', $m[1] );
			return '<h2' . $attrs . ' id="' . esc_attr( $slug ) . '">' . $m[2] . '</h2>';
		},
		$content
	);
	return array( 'content' => $content, 'sections' => $sections );
}

/**
 * Up to $count other published posts, same category first, then the newest.
 *
 * @return int[]
 */
function cic_theme_related_posts( int $post_id, int $count = 3 ): array {
	$ids  = array();
	$cats = wp_get_post_categories( $post_id );
	$base = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'fields'              => 'ids',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $cats ) {
		$ids = get_posts( $base + array( 'posts_per_page' => $count, 'category__in' => $cats, 'post__not_in' => array( $post_id ) ) );
	}
	if ( count( $ids ) < $count ) {
		$more = get_posts( $base + array( 'posts_per_page' => $count - count( $ids ), 'post__not_in' => array_merge( array( $post_id ), $ids ) ) );
		$ids  = array_merge( $ids, $more );
	}
	return array_map( 'intval', $ids );
}

/**
 * Card image: the featured image, else a branded placeholder (never a stand-in photo).
 */
function cic_theme_post_media( int $post_id, string $sizes, string $priority = 'lazy' ): string {
	$thumb = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb ) {
		return cic_theme_image( $thumb, $sizes, $priority );
	}
	return '<span class="cic-blog-placeholder" aria-hidden="true">' . cic_theme_mascot( 160 ) . '</span>';
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( ! cic_theme_is_blog() ) {
			return;
		}
		wp_enqueue_style( 'cic-compositions', get_template_directory_uri() . '/assets/css/compositions.css', array( 'cic-main' ), cic_theme_asset_version( 'assets/css/compositions.css' ) );
		wp_enqueue_style( 'cic-blog', get_template_directory_uri() . '/assets/css/blog.css', array( 'cic-compositions' ), cic_theme_asset_version( 'assets/css/blog.css' ) );
	},
	20
);

/** Shorter automatic excerpts on cards (manual excerpts are used as written). */
add_filter(
	'excerpt_length',
	static fn( int $length ): int => cic_theme_is_blog() ? 28 : $length
);

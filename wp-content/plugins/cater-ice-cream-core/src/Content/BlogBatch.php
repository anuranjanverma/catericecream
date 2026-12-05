<?php
/**
 * Blog batch of 2026-12-05 (ten "Planning Tips" articles): add as Drafts, publish in order, roll
 * back to Draft. Used by the CLI tool (dev/tools/content/blog-posts-20261205.php) and the browser
 * importer (API/import-blog-posts.php), so local and live run the same code.
 *
 * Data: data/blog-20261205/posts.json (built from docs/content/blog/05–14 by
 * dev/tools/content/blog-batch-build-20261205.php) and data/blog-20261205/images/*.webp.
 * Records are matched by slug / title and by asset key, never by database ID.
 *
 * Safety: add-only (an existing slug or title is never changed); publish touches only this batch's
 * Drafts; unpublish (rollback) returns only this batch's published posts to Draft and deletes nothing.
 *
 * @package CIC
 */

namespace CIC\Content;

defined( 'ABSPATH' ) || exit;

final class BlogBatch {

	public const BATCH = '20261205';
	public const META  = '_cic_blog_batch';

	public static function dir(): string {
		return CIC_CORE_DIR . 'data/blog-20261205';
	}

	/**
	 * @return array<int, array<string, string>>|null Posts in publishing order, or null when the data is missing.
	 */
	public static function data(): ?array {
		$file = self::dir() . '/posts.json';
		if ( ! is_readable( $file ) ) {
			return null;
		}
		$data = json_decode( (string) file_get_contents( $file ), true );
		return is_array( $data['posts'] ?? null ) ? $data['posts'] : null;
	}

	/**
	 * This batch's posts keyed by slug.
	 *
	 * @return array<string, \WP_Post>
	 */
	public static function existing(): array {
		$out = array();
		foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => array( 'draft', 'publish', 'pending', 'future', 'private' ), 'numberposts' => -1, 'meta_key' => self::META, 'meta_value' => self::BATCH ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$out[ $p->post_name ] = $p;
		}
		return $out;
	}

	/**
	 * Add missing posts as Drafts (with media). Dry run reports only.
	 *
	 * @return array<int, array<string, mixed>> One row per post.
	 */
	public static function add( bool $dry ): array {
		$posts = self::data();
		if ( null === $posts ) {
			return array( array( 'slug' => '', 'result' => 'error', 'note' => 'Data file missing.' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$cat = get_term_by( 'slug', 'planning-tips', 'category' );
		if ( ! $cat && ! $dry ) {
			$term = wp_insert_term( 'Planning Tips', 'category', array( 'slug' => 'planning-tips' ) );
			$cat  = is_wp_error( $term ) ? null : get_term( $term['term_id'], 'category' );
		}
		$author = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
		$author = $author ? (int) $author[0] : get_current_user_id();
		$yoast  = defined( 'WPSEO_VERSION' ) && class_exists( 'WPSEO_Meta' );
		$rows   = array();

		foreach ( $posts as $p ) {
			$slug  = sanitize_title( $p['slug'] );
			$clash = get_page_by_path( $slug, OBJECT, array( 'post', 'page' ) );
			$same  = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'title' => $p['title'], 'numberposts' => 1 ) );
			if ( $clash || $same ) {
				$e      = $clash ? $clash : $same[0];
				$rows[] = array( 'slug' => $slug, 'title' => $p['title'], 'result' => 'kept', 'post' => $e->ID, 'status' => $e->post_status, 'note' => 'Already exists; not changed.' );
				continue;
			}
			if ( $dry ) {
				$rows[] = array( 'slug' => $slug, 'title' => $p['title'], 'result' => 'would add', 'note' => 'Draft + featured image ' . $p['featured_image'] );
				continue;
			}
			$thumb   = self::media( $p['featured_image'], $p['featured_alt'], $p['featured_caption'], $p['title'] );
			$content = self::blocks( $p['body'] );
			$id      = wp_insert_post(
				array(
					'post_type'     => 'post',
					'post_status'   => 'draft',
					'post_title'    => $p['title'],
					'post_name'     => $slug,
					'post_content'  => $content,
					'post_excerpt'  => $p['excerpt'],
					'post_author'   => $author,
					'post_category' => $cat ? array( (int) $cat->term_id ) : array(),
					'meta_input'    => array( self::META => self::BATCH ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				$rows[] = array( 'slug' => $slug, 'title' => $p['title'], 'result' => 'error', 'note' => $id->get_error_message() );
				continue;
			}
			if ( $thumb ) {
				set_post_thumbnail( $id, $thumb );
			}
			if ( $yoast ) {
				\WPSEO_Meta::set_value( 'title', (string) preg_replace( '/\s*\|\s*CaterIceCream\.com$/', ' %%sep%% %%sitename%%', $p['yoast_title'] ), $id );
				\WPSEO_Meta::set_value( 'metadesc', $p['meta_description'], $id );
				\WPSEO_Meta::set_value( 'focuskw', $p['focus_keyword'], $id );
			}
			$rows[] = array( 'slug' => $slug, 'title' => $p['title'], 'result' => 'added', 'post' => $id, 'status' => 'draft', 'media' => $thumb );
		}
		return $rows;
	}

	/**
	 * Publish this batch's Drafts in data order (one at a time, each verified), or roll back.
	 *
	 * @param string $to "publish" or "draft".
	 * @return array<int, array<string, mixed>>
	 */
	public static function set_status( string $to, bool $dry ): array {
		$from     = 'publish' === $to ? 'draft' : 'publish';
		$existing = self::existing();
		$rows     = array();
		foreach ( (array) self::data() as $p ) {
			$post = $existing[ sanitize_title( $p['slug'] ) ] ?? null;
			if ( ! $post ) {
				$rows[] = array( 'slug' => $p['slug'], 'title' => $p['title'], 'result' => 'missing', 'note' => 'Not imported yet.' );
				continue;
			}
			if ( $from !== $post->post_status ) {
				$rows[] = array( 'slug' => $post->post_name, 'title' => $p['title'], 'result' => 'skipped', 'post' => $post->ID, 'status' => $post->post_status );
				continue;
			}
			if ( ! $dry ) {
				$res = wp_update_post( array( 'ID' => $post->ID, 'post_status' => $to ), true );
				clean_post_cache( $post->ID );
				if ( is_wp_error( $res ) || get_post_status( $post->ID ) !== $to ) {
					$rows[] = array( 'slug' => $post->post_name, 'title' => $p['title'], 'result' => 'error', 'post' => $post->ID, 'note' => 'Status did not change; stopped here.' );
					break;
				}
			}
			$rows[] = array( 'slug' => $post->post_name, 'title' => $p['title'], 'result' => $dry ? 'would set ' . $to : $to, 'post' => $post->ID, 'status' => $dry ? $post->post_status : $to, 'url' => (string) get_permalink( $post->ID ) );
		}
		return $rows;
	}

	/** Attachment for an image of this batch (found by asset key, else imported). */
	private static function media( string $file, string $alt, string $caption, string $title ): int {
		$file  = basename( $file );
		$key   = 'blog-' . preg_replace( '/\.webp$/', '', $file );
		$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_cic_asset_id', 'meta_value' => $key, 'numberposts' => 1, 'fields' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $found ) {
			return (int) $found[0];
		}
		$src = self::dir() . '/images/' . $file;
		if ( ! is_readable( $src ) || 'image/webp' !== wp_check_filetype( $src )['type'] ) {
			return 0;
		}
		$tmp = wp_tempnam( $file );
		copy( $src, $tmp );
		$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $title, array( 'post_excerpt' => $caption ) );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return 0;
		}
		update_post_meta( $id, '_cic_asset_id', $key );
		update_post_meta( $id, '_cic_asset_sha256', hash_file( 'sha256', $src ) );
		update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
		return (int) $id;
	}

	/** Inline Markdown → HTML (text escaped first). Site links become absolute for this site. */
	private static function inline( string $text ): string {
		$html = esc_html( $text );
		$html = (string) preg_replace_callback(
			'/\[([^\]]+)\]\(([^)\s]+)\)/',
			static function ( $m ) {
				$url = html_entity_decode( $m[2] );
				if ( preg_match( '#^/blog/([a-z0-9-]+)/$#', $url, $b ) ) {
					$url = home_url( user_trailingslashit( $b[1] ) ); // /%postname%/ permalinks.
				} elseif ( '/' === substr( $url, 0, 1 ) ) {
					$url = home_url( $url );
				}
				return '<a href="' . esc_url( $url ) . '">' . $m[1] . '</a>';
			},
			$html
		);
		$html = (string) preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html );
		return (string) preg_replace( '/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/', '<em>$1</em>', $html );
	}

	private static function block( string $name, string $inner, array $attrs = array() ): string {
		return '<!-- wp:' . $name . ( $attrs ? ' ' . wp_json_encode( $attrs ) : '' ) . " -->\n" . $inner . "\n<!-- /wp:" . $name . ' -->';
	}

	/** Markdown body → core block markup. */
	public static function blocks( string $md ): string {
		$lines = preg_split( '/\R/', trim( $md ) );
		$out   = array();
		$count = count( $lines );
		for ( $i = 0; $i < $count; $i++ ) {
			$line = rtrim( $lines[ $i ] );
			if ( '' === trim( $line ) ) {
				continue;
			}
			if ( preg_match( '/^!\[([^\]]+)\]\(images\/([a-z0-9-]+\.webp)\s+"([^"]*)"\)$/', trim( $line ), $m ) ) {
				$id    = self::media( $m[2], $m[1], '', $m[1] );
				$src   = $id ? (string) wp_get_attachment_image_url( $id, 'large' ) : '';
				$out[] = self::block( 'image', '<figure class="wp-block-image size-large"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $m[1] ) . '" class="wp-image-' . $id . '"/><figcaption class="wp-element-caption">' . esc_html( $m[3] ) . '</figcaption></figure>', array( 'id' => $id, 'sizeSlug' => 'large', 'linkDestination' => 'none' ) );
				continue;
			}
			if ( preg_match( '/^(#{2,4})\s+(.+)$/', $line, $m ) ) {
				$level = strlen( $m[1] );
				$out[] = self::block( 'heading', '<h' . $level . ' class="wp-block-heading">' . self::inline( $m[2] ) . '</h' . $level . '>', 2 === $level ? array() : array( 'level' => $level ) );
				continue;
			}
			if ( preg_match( '/^(\s*)([-*]|\d+\.)\s+/', $line, $m ) ) {
				$ordered = ctype_digit( rtrim( $m[2], '.' ) );
				$items   = array();
				while ( $i < $count && preg_match( '/^\s*([-*]|\d+\.)\s+(.+)$/', rtrim( $lines[ $i ] ), $li ) ) {
					$items[] = self::block( 'list-item', '<li>' . self::inline( $li[2] ) . '</li>' );
					$i++;
				}
				$i--;
				$tag   = $ordered ? 'ol' : 'ul';
				$out[] = self::block( 'list', '<' . $tag . ' class="wp-block-list">' . implode( "\n", $items ) . '</' . $tag . '>', $ordered ? array( 'ordered' => true ) : array() );
				continue;
			}
			if ( '|' === substr( ltrim( $line ), 0, 1 ) ) {
				$rows = array();
				while ( $i < $count && '|' === substr( ltrim( $lines[ $i ] ), 0, 1 ) ) {
					$rows[] = rtrim( $lines[ $i ] );
					$i++;
				}
				$i--;
				$cells = static fn( string $row ): array => array_map( 'trim', explode( '|', trim( trim( $row ), '|' ) ) );
				$head  = $cells( array_shift( $rows ) );
				$rows  = array_filter( $rows, static fn( $r ) => ! preg_match( '/^\|?\s*:?-{3,}/', trim( $r ) ) );
				$html  = '<figure class="wp-block-table"><table><thead><tr>';
				foreach ( $head as $c ) {
					$html .= '<th>' . self::inline( $c ) . '</th>';
				}
				$html .= '</tr></thead><tbody>';
				foreach ( $rows as $r ) {
					$html .= '<tr>';
					foreach ( $cells( $r ) as $c ) {
						$html .= '<td>' . self::inline( $c ) . '</td>';
					}
					$html .= '</tr>';
				}
				// Auto layout: words stay whole and the figure scrolls sideways on narrow screens.
				$out[] = self::block( 'table', $html . '</tbody></table></figure>', array( 'hasFixedLayout' => false ) );
				continue;
			}
			if ( '>' === substr( ltrim( $line ), 0, 1 ) ) {
				$text = array();
				while ( $i < $count && '>' === substr( ltrim( $lines[ $i ] ), 0, 1 ) ) {
					$text[] = trim( ltrim( trim( $lines[ $i ] ), '>' ) );
					$i++;
				}
				$i--;
				$out[] = self::block( 'quote', '<blockquote class="wp-block-quote">' . self::block( 'paragraph', '<p>' . self::inline( implode( ' ', $text ) ) . '</p>' ) . '</blockquote>' );
				continue;
			}
			$text = array( trim( $line ) );
			while ( $i + 1 < $count && '' !== trim( $lines[ $i + 1 ] ) && ! preg_match( '/^(#{2,4}\s|\s*([-*]|\d+\.)\s|\s*[|>]|!\[)/', $lines[ $i + 1 ] ) ) {
				$text[] = trim( $lines[ ++$i ] );
			}
			$out[] = self::block( 'paragraph', '<p>' . self::inline( implode( ' ', $text ) ) . '</p>' );
		}
		return implode( "\n\n", $out );
	}

	/** Purge the SiteGround page cache when the SG Optimizer plugin is active. */
	public static function purge_page_cache(): bool {
		if ( function_exists( 'sg_cachepress_purge_everything' ) ) {
			sg_cachepress_purge_everything();
			return true;
		}
		return false;
	}
}

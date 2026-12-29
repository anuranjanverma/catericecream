<?php
/**
 * wp-admin page "Events → Content update 2026-12-25": previews and applies ContentUpdate from the
 * browser (same pattern as ChristmasPage; front-end login checks looped on staging, wp-admin does
 * not). Administrators only. Opening the page only shows the plan (dry run); writing needs the
 * button (POST + nonce). Compare-and-set: wp-admin edits are kept; nothing is deleted.
 *
 * @package CIC
 */

namespace CIC\Content;

use CIC\Site\PageCache;

defined( 'ABSPATH' ) || exit;

final class ContentUpdatePage {

	public const SLUG  = 'cic-content-update';
	public const NONCE = 'cic_content_update';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}

	public static function allowed(): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'edit_others_posts' ) && current_user_can( 'upload_files' ) && current_user_can( 'edit_theme_options' );
	}

	public static function url(): string {
		return admin_url( 'edit.php?post_type=' . EventType::POST_TYPE . '&page=' . self::SLUG );
	}

	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=' . EventType::POST_TYPE, __( 'Content update', 'cater-ice-cream-core' ), __( 'Content update', 'cater-ice-cream-core' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	private function table( string $title, array $list ): void {
		$err = array_filter( $list, static fn( $r ) => 'error' === $r['result'] );
		echo '<h2>' . esc_html( $title ) . ( $err ? ' — ' . esc_html__( 'with errors', 'cater-ice-cream-core' ) : '' ) . '</h2>';
		echo '<table class="widefat striped" style="max-width:960px"><thead><tr><th>' . esc_html__( 'Result', 'cater-ice-cream-core' ) . '</th><th>' . esc_html__( 'Step', 'cater-ice-cream-core' ) . '</th><th>' . esc_html__( 'Note', 'cater-ice-cream-core' ) . '</th></tr></thead><tbody>';
		foreach ( $list as $r ) {
			echo '<tr><td>' . esc_html( $r['result'] ) . '</td><td>' . esc_html( $r['step'] ) . '</td><td>' . esc_html( $r['note'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public function render(): void {
		if ( ! self::allowed() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to run this update.', 'cater-ice-cream-core' ), '', array( 'response' => 403 ) );
		}
		$done  = array();
		$cache = '';
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			check_admin_referer( self::NONCE );
			wp_raise_memory_limit( 'admin' );
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$done  = ContentUpdate::run( false );
			$cache = PageCache::purge(); // Visitors would otherwise keep getting pages saved before (or during) the update.
		}
		$plan = ContentUpdate::run( true );
		$todo = array_filter( $plan, static fn( $r ) => str_starts_with( $r['result'], 'would' ) );
		$errs = array_filter( $plan, static fn( $r ) => 'error' === $r['result'] );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Content update', 'cater-ice-cream-core' ); ?></h1>
			<p><?php esc_html_e( 'Our Treats copy and FAQs, Home headings, paragraphs, FAQs and event card text, and twelve replacement photos (SEO content and images audits, 2026-12-25); Dippin\' Dots page copy, new sections and FAQs; the New Year Party event; Christmas hidden from menus and lists but still live and indexed (2026-12-28); the Valentine\'s Day event, hidden the same way (2026-12-29). Anything edited in wp-admin is kept. Nothing is deleted. Take a backup first on a live site.', 'cater-ice-cream-core' ); ?></p>
			<?php
			if ( $done ) {
				$this->table( __( 'Done just now', 'cater-ice-cream-core' ), $done );
				if ( PageCache::PURGED === $cache ) {
					echo '<div class="notice notice-success inline"><p>' . esc_html__( 'The page cache was cleared, so visitors see the changes now.', 'cater-ice-cream-core' ) . '</p></div>';
				} elseif ( PageCache::FAILED === $cache ) {
					echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The page cache could not be cleared. Clear it in SiteGround: Site Tools → Speed → Caching → Dynamic Cache.', 'cater-ice-cream-core' ) . '</p></div>';
				}
			}
			$this->table( __( 'Plan for this site', 'cater-ice-cream-core' ), $plan );
			?>
			<h2><?php esc_html_e( 'Apply', 'cater-ice-cream-core' ); ?></h2>
			<?php if ( $errs ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'The plan has errors. Fix them (usually: deploy the current Cater Ice Cream Core plugin) before applying.', 'cater-ice-cream-core' ); ?></p></div>
			<?php elseif ( $todo ) : ?>
				<p><?php echo esc_html( sprintf( /* translators: %d: number of changes. */ __( '%d changes will be made.', 'cater-ice-cream-core' ), count( $todo ) ) ); ?></p>
				<form method="post" action="<?php echo esc_url( self::url() ); ?>">
					<?php wp_nonce_field( self::NONCE ); ?>
					<?php submit_button( __( 'Apply the content update', 'cater-ice-cream-core' ), 'primary', 'submit', false ); ?>
				</form>
			<?php else : ?>
				<p><?php esc_html_e( 'Everything is in place. Nothing to do.', 'cater-ice-cream-core' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}

<?php
/**
 * wp-admin page "Events → Christmas page" (2026-12-10): installs the Christmas event page with
 * CIC\Content\ChristmasBatch. It replaces the front-end /API/import-christmas.php screen, whose
 * login check looped on staging (the front-end request did not see the login); wp-admin uses
 * WordPress's own login handling and is never page-cached. /API/import-christmas.php now only
 * forwards here.
 *
 * Safety: administrators only (manage_options + edit_others_posts + upload_files +
 * edit_theme_options). A visit only shows the plan (dry run); writing needs a form button (POST +
 * nonce). Add-only install; "Roll back" sets only the Christmas event to Draft; nothing is deleted.
 *
 * @package CIC
 */

namespace CIC\Content;

defined( 'ABSPATH' ) || exit;

final class ChristmasPage {

	public const SLUG  = 'cic-christmas-page';
	public const NONCE = 'cic_christmas_page';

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
		add_submenu_page( 'edit.php?post_type=' . EventType::POST_TYPE, __( 'Christmas page', 'cater-ice-cream-core' ), __( 'Christmas page', 'cater-ice-cream-core' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	public function render(): void {
		if ( ! self::allowed() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to install the Christmas page.', 'cater-ice-cream-core' ), '', array( 'response' => 403 ) );
		}
		$data   = ChristmasBatch::data();
		$action = '';
		$rows   = array();
		if ( null !== $data && 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			check_admin_referer( self::NONCE );
			$action = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
			if ( 'install' === $action ) {
				// Importing 14 photos (with resized copies) and a clip can take a while on shared hosting.
				wp_raise_memory_limit( 'admin' );
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
				$rows = ChristmasBatch::install( false );
			} elseif ( 'rollback' === $action ) {
				$rows = array( ChristmasBatch::set_status( 'draft', false ) );
			} elseif ( 'restore' === $action ) {
				$rows = array( ChristmasBatch::set_status( 'publish', false ) );
			}
			if ( $rows ) {
				BlogBatch::purge_page_cache();
			}
		}
		$preview = null !== $data ? ChristmasBatch::install( true ) : array();
		$todo    = array_filter( $preview, static fn( $r ) => str_starts_with( $r['result'], 'would' ) || 'error' === $r['result'] );
		$event   = ChristmasBatch::event_id();
		$status  = $event ? (string) get_post_status( $event ) : '';
		$tables  = $rows ? array( __( 'Done', 'cater-ice-cream-core' ) => $rows ) : array();
		$tables[ __( 'Plan for this site', 'cater-ice-cream-core' ) ] = $preview;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Christmas Party event page', 'cater-ice-cream-core' ); ?></h1>
			<?php if ( null === $data ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'The package is missing (core plugin data/christmas-20261210/). Deploy the current Cater Ice Cream Core plugin first.', 'cater-ice-cream-core' ); ?></p></div>
			<?php else : ?>
				<?php foreach ( $tables as $title => $list ) : ?>
					<?php $err = array_filter( $list, static fn( $r ) => 'error' === $r['result'] ); ?>
					<h2><?php echo esc_html( $title ); ?><?php echo $err ? ' — ' . esc_html__( 'with errors', 'cater-ice-cream-core' ) : ''; ?></h2>
					<table class="widefat striped" style="max-width:900px">
						<thead><tr><th><?php esc_html_e( 'Result', 'cater-ice-cream-core' ); ?></th><th><?php esc_html_e( 'Step', 'cater-ice-cream-core' ); ?></th><th><?php esc_html_e( 'Note', 'cater-ice-cream-core' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $list as $r ) : ?>
							<tr><td><?php echo esc_html( $r['result'] ); ?></td><td><?php echo esc_html( $r['step'] ); ?></td><td><?php echo esc_html( $r['note'] ?? '' ); ?></td></tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endforeach; ?>

				<h2><?php esc_html_e( 'Install', 'cater-ice-cream-core' ); ?></h2>
				<?php if ( $todo ) : ?>
					<p><?php echo esc_html( sprintf( /* translators: %d: number of media files. */ __( 'Creates the Christmas Party event (published), imports its %d photos and clips, fills the page’s empty photo fields and adds the menu link under Events. The link shows only from October 1 to December 31. Existing content is never changed.', 'cater-ice-cream-core' ), count( $data['items'] ) ) ); ?></p>
					<form method="post" action="<?php echo esc_url( self::url() ); ?>">
						<?php wp_nonce_field( self::NONCE ); ?>
						<input type="hidden" name="do" value="install">
						<?php submit_button( __( 'Install the Christmas page', 'cater-ice-cream-core' ), 'primary', 'submit', false ); ?>
					</form>
				<?php else : ?>
					<p><?php esc_html_e( 'Everything is in place.', 'cater-ice-cream-core' ); ?>
					<?php if ( 'publish' === $status ) : ?>
						<a href="<?php echo esc_url( (string) get_permalink( $event ) ); ?>"><?php esc_html_e( 'View the page', 'cater-ice-cream-core' ); ?></a>
					<?php endif; ?>
					</p>
				<?php endif; ?>

				<?php if ( $event ) : ?>
					<h2><?php esc_html_e( 'Roll back / restore', 'cater-ice-cream-core' ); ?></h2>
					<p><?php echo esc_html( sprintf( /* translators: %s: post status. */ __( 'Status now: %s. Roll back sets only the Christmas event to Draft (its page, cards and menu link disappear). Nothing is deleted.', 'cater-ice-cream-core' ), $status ) ); ?></p>
					<form method="post" action="<?php echo esc_url( self::url() ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Change the Christmas event status on this site?', 'cater-ice-cream-core' ) ); ?>');">
						<?php wp_nonce_field( self::NONCE ); ?>
						<input type="hidden" name="do" value="<?php echo 'publish' === $status ? 'rollback' : 'restore'; ?>">
						<?php submit_button( 'publish' === $status ? __( 'Set the Christmas event to Draft', 'cater-ice-cream-core' ) : __( 'Publish the Christmas event', 'cater-ice-cream-core' ), 'publish' === $status ? 'secondary' : 'primary', 'submit', false ); ?>
					</form>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}

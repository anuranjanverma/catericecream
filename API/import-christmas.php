<?php
/**
 * Browser importer for the Christmas event page (2026-12-10).
 * Open https://<site>/API/import-christmas.php while logged in as an administrator.
 *
 * Safety:
 *   - Logged-out visitors are sent to the WordPress login; only administrators (manage_options +
 *     edit_others_posts + upload_files + edit_theme_options) can use it. A GET only shows the plan.
 *   - Writing needs a form button (POST + nonce). Never cached, never indexed.
 *   - Add-only (CIC\Content\ChristmasBatch): the regular seeder creates the event and its pairings
 *     (never overwrites edits); photos/clips are reused by asset key, so retries never duplicate;
 *     a field is filled only while it is empty; the menu link is added once, under "Events".
 *   - "Roll back" sets only the Christmas event to Draft. Nothing is deleted.
 *
 * @package CIC
 */

// Load WordPress from the site root (this file lives in /API/).
require_once dirname( __DIR__ ) . '/wp-load.php';

nocache_headers();
header( 'X-Robots-Tag: noindex, nofollow', true );
header( 'Content-Type: text/html; charset=utf-8' );

if ( ! is_user_logged_in() ) {
	auth_redirect(); // Sends to wp-login.php and back here; exits.
}
if ( ! class_exists( '\CIC\Content\ChristmasBatch' ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_others_posts' ) || ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_theme_options' ) ) {
	wp_die( esc_html__( 'Sorry, you are not allowed to import the Christmas page.', 'cater-ice-cream-core' ), '', array( 'response' => 403 ) );
}

use CIC\Content\BlogBatch;
use CIC\Content\ChristmasBatch;

$cic_data   = ChristmasBatch::data();
$cic_action = '';
$cic_rows   = array();

if ( null !== $cic_data && 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
	check_admin_referer( 'cic_api_import_christmas' );
	$cic_action = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	if ( 'install' === $cic_action ) {
		$cic_rows = ChristmasBatch::install( false );
	} elseif ( 'rollback' === $cic_action ) {
		$cic_rows = array( ChristmasBatch::set_status( 'draft', false ) );
	} elseif ( 'restore' === $cic_action ) {
		$cic_rows = array( ChristmasBatch::set_status( 'publish', false ) );
	}
	if ( $cic_rows ) {
		BlogBatch::purge_page_cache();
	}
}
$cic_preview = null !== $cic_data ? ChristmasBatch::install( true ) : array();
$cic_todo    = array_filter( $cic_preview, static fn( $r ) => str_starts_with( $r['result'], 'would' ) || 'error' === $r['result'] );
$cic_event   = ChristmasBatch::event_id();
$cic_status  = $cic_event ? (string) get_post_status( $cic_event ) : '';
$cic_self    = home_url( '/API/import-christmas.php' );
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Import the Christmas page</title>
<style>
body{margin:0;background:#f0f0f1;color:#1d2327;font:15px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
main{max-width:860px;margin:32px auto;padding:0 16px}
.card{background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:20px 24px;margin:0 0 16px}
h1{font-size:24px;margin:0 0 16px}h2{font-size:17px;margin:0 0 10px}
.ok{border-left:4px solid #00a32a}.warn{border-left:4px solid #dba617}.err{border-left:4px solid #d63638}
table{border-collapse:collapse;width:100%}td,th{text-align:left;padding:4px 8px;border-bottom:1px solid #f0f0f1;vertical-align:top}
button{font:inherit;padding:8px 16px;border-radius:4px;border:1px solid #2271b1;background:#2271b1;color:#fff;cursor:pointer}
button.secondary{background:#fff;color:#b32d2e;border-color:#b32d2e}small{color:#50575e}
</style>
</head>
<body>
<main>
<h1>Christmas Party event page (2026-12-10)</h1>

<?php if ( null === $cic_data ) : ?>
	<div class="card err"><p>The package is missing (core plugin <code>data/christmas-20261210/</code>). Deploy the current Cater Ice Cream Core plugin first.</p></div>
<?php else : ?>

	<?php
	$cic_tables = array();
	if ( $cic_rows ) {
		$cic_tables['Done'] = $cic_rows;
	}
	$cic_tables['Plan for this site'] = $cic_preview;
	?>
	<?php foreach ( $cic_tables as $cic_title => $cic_list ) : ?>
		<?php $cic_err = array_filter( $cic_list, static fn( $r ) => 'error' === $r['result'] ); ?>
		<div class="card <?php echo $cic_err ? 'err' : ( 'Done' === $cic_title ? 'ok' : '' ); ?>">
			<h2><?php echo esc_html( $cic_title ); ?></h2>
			<table>
				<tr><th>Result</th><th>Step</th><th>Note</th></tr>
				<?php foreach ( $cic_list as $cic_r ) : ?>
					<tr><td><?php echo esc_html( $cic_r['result'] ); ?></td><td><?php echo esc_html( $cic_r['step'] ); ?></td><td><small><?php echo esc_html( $cic_r['note'] ?? '' ); ?></small></td></tr>
				<?php endforeach; ?>
			</table>
		</div>
	<?php endforeach; ?>

	<div class="card <?php echo $cic_todo ? 'warn' : 'ok'; ?>">
		<h2>Install</h2>
		<?php if ( $cic_todo ) : ?>
			<p>Creates the <strong>Christmas Party</strong> event (published), imports its <?php echo count( $cic_data['items'] ); ?> photos and clips, fills the page’s empty photo fields and adds the menu link under Events. The link shows only from October 1 to December 31. Existing content is never changed.</p>
			<form method="post" action="<?php echo esc_url( $cic_self ); ?>">
				<?php wp_nonce_field( 'cic_api_import_christmas' ); ?>
				<input type="hidden" name="do" value="install">
				<p><button type="submit">Install the Christmas page</button></p>
			</form>
		<?php else : ?>
			<p>Everything is in place.
			<?php if ( 'publish' === $cic_status ) : ?>
				<a href="<?php echo esc_url( (string) get_permalink( $cic_event ) ); ?>">View the page</a>
			<?php endif; ?>
			</p>
		<?php endif; ?>
	</div>

	<?php if ( $cic_event ) : ?>
		<div class="card">
			<h2>Roll back / restore</h2>
			<p><small>Status now: <strong><?php echo esc_html( $cic_status ); ?></strong>. Roll back sets only the Christmas event to Draft (its page, cards and menu link disappear). Nothing is deleted.</small></p>
			<form method="post" action="<?php echo esc_url( $cic_self ); ?>" onsubmit="return confirm('Change the Christmas event status on this site?');">
				<?php wp_nonce_field( 'cic_api_import_christmas' ); ?>
				<?php if ( 'publish' === $cic_status ) : ?>
					<input type="hidden" name="do" value="rollback">
					<button type="submit" class="secondary">Set the Christmas event to Draft</button>
				<?php else : ?>
					<input type="hidden" name="do" value="restore">
					<button type="submit">Publish the Christmas event</button>
				<?php endif; ?>
			</form>
		</div>
	<?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>

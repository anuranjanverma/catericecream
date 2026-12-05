<?php
/**
 * Browser importer for the blog batch of 2026-12-05 (ten "Planning Tips" articles).
 * Open https://<site>/API/import-blog-posts.php while logged in as an administrator.
 *
 * Safety:
 *   - Logged-out visitors are sent to the WordPress login; only administrators (manage_options +
 *     publish_posts + upload_files) can use it. Nothing is written on a GET: the page shows the state.
 *   - Writing needs a form button (POST + nonce). Never cached, never indexed.
 *   - Add-only (CIC\Content\BlogBatch): an existing post with the same slug or title is never changed;
 *     images are reused by asset key, so retries never duplicate anything.
 *   - "Publish" publishes only this batch's Drafts, in order, verifying each one before the next.
 *   - "Roll back" returns only this batch's published posts to Draft. Nothing is deleted.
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
if ( ! class_exists( '\CIC\Content\BlogBatch' ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_posts' ) || ! current_user_can( 'upload_files' ) ) {
	wp_die( esc_html__( 'Sorry, you are not allowed to import blog posts.', 'cater-ice-cream-core' ), '', array( 'response' => 403 ) );
}

use CIC\Content\BlogBatch;

$cic_data   = BlogBatch::data();
$cic_action = '';
$cic_rows   = array();

if ( null !== $cic_data && 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
	check_admin_referer( 'cic_api_import_blog_posts' );
	$cic_action = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	if ( 'import' === $cic_action ) {
		$cic_rows = BlogBatch::add( false );
	} elseif ( 'publish' === $cic_action ) {
		$cic_rows = BlogBatch::set_status( 'publish', false );
		BlogBatch::purge_page_cache();
	} elseif ( 'rollback' === $cic_action ) {
		$cic_rows = BlogBatch::set_status( 'draft', false );
		BlogBatch::purge_page_cache();
	}
}
$cic_existing = null !== $cic_data ? BlogBatch::existing() : array();
$cic_preview  = null !== $cic_data ? BlogBatch::add( true ) : array();
$cic_to_add   = count( array_filter( $cic_preview, static fn( $r ) => 'would add' === $r['result'] ) );
$cic_drafts   = count( array_filter( $cic_existing, static fn( $p ) => 'draft' === $p->post_status ) );
$cic_live     = count( array_filter( $cic_existing, static fn( $p ) => 'publish' === $p->post_status ) );
$cic_self     = home_url( '/API/import-blog-posts.php' );
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Import blog posts</title>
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
<h1>Blog batch 2026-12-05: ten “Planning Tips” articles</h1>

<?php if ( null === $cic_data ) : ?>
	<div class="card err"><p>The batch data is missing (core plugin <code>data/blog-20261205/posts.json</code>). Deploy the current Cater Ice Cream Core plugin first.</p></div>
<?php else : ?>

	<?php if ( $cic_rows ) : ?>
		<?php $cic_err = array_filter( $cic_rows, static fn( $r ) => 'error' === $r['result'] ); ?>
		<div class="card <?php echo $cic_err ? 'err' : 'ok'; ?>">
			<h2><?php echo esc_html( array( 'import' => 'Imported as Drafts', 'publish' => 'Published', 'rollback' => 'Rolled back to Draft' )[ $cic_action ] ?? 'Done' ); ?></h2>
			<table>
				<tr><th>Result</th><th>Post</th><th>Slug</th></tr>
				<?php foreach ( $cic_rows as $cic_r ) : ?>
					<tr>
						<td><?php echo esc_html( $cic_r['result'] ); ?></td>
						<td><?php echo isset( $cic_r['post'] ) ? '#' . (int) $cic_r['post'] : ''; ?></td>
						<td><?php echo isset( $cic_r['url'] ) && 'publish' === ( $cic_r['status'] ?? '' ) ? '<a href="' . esc_url( $cic_r['url'] ) . '">' . esc_html( $cic_r['slug'] ) . '</a>' : esc_html( $cic_r['slug'] ); ?><?php echo isset( $cic_r['note'] ) ? ' <small>' . esc_html( $cic_r['note'] ) . '</small>' : ''; ?></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php if ( 'import' !== $cic_action ) : ?>
				<p><small>The page cache was refreshed where SiteGround Optimizer is active.</small></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="card">
		<h2>On this site</h2>
		<p>Batch posts: <strong><?php echo count( $cic_existing ); ?></strong> of <?php echo count( $cic_data ); ?> · Draft: <strong><?php echo (int) $cic_drafts; ?></strong> · Published: <strong><?php echo (int) $cic_live; ?></strong></p>
		<table>
			<tr><th>#</th><th>Article</th><th>Status</th></tr>
			<?php foreach ( $cic_data as $cic_i => $cic_p ) : ?>
				<?php $cic_post = $cic_existing[ sanitize_title( $cic_p['slug'] ) ] ?? null; ?>
				<tr>
					<td><?php echo (int) $cic_i + 5; ?></td>
					<td><?php echo esc_html( $cic_p['title'] ); ?><br><small>/<?php echo esc_html( $cic_p['slug'] ); ?>/</small></td>
					<td><?php echo $cic_post ? esc_html( $cic_post->post_status ) . ' (#' . (int) $cic_post->ID . ')' : 'not imported'; ?></td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>

	<div class="card <?php echo $cic_to_add ? 'warn' : 'ok'; ?>">
		<h2>Step 1: Import as Drafts</h2>
		<?php if ( $cic_to_add ) : ?>
			<p><strong><?php echo (int) $cic_to_add; ?></strong> articles would be added as <strong>Draft</strong>, each with its featured image (category “Planning Tips”, Yoast title, description and focus keyphrase). Existing posts are never changed.</p>
			<form method="post" action="<?php echo esc_url( $cic_self ); ?>">
				<?php wp_nonce_field( 'cic_api_import_blog_posts' ); ?>
				<input type="hidden" name="do" value="import">
				<p><button type="submit">Import <?php echo (int) $cic_to_add; ?> drafts</button></p>
			</form>
		<?php else : ?>
			<p>Nothing to add: every article of this batch is already on this site (or a post with the same slug/title exists).</p>
		<?php endif; ?>
		<?php foreach ( array_filter( $cic_preview, static fn( $r ) => 'kept' === $r['result'] && empty( $cic_existing[ $r['slug'] ] ) ) as $cic_r ) : ?>
			<p><small>Not imported because a different post already uses “<?php echo esc_html( $cic_r['slug'] ); ?>” (#<?php echo (int) $cic_r['post']; ?>, <?php echo esc_html( $cic_r['status'] ); ?>).</small></p>
		<?php endforeach; ?>
	</div>

	<div class="card">
		<h2>Step 2: Review, then publish</h2>
		<p><small>Review the drafts in <a href="<?php echo esc_url( admin_url( 'edit.php?post_status=draft&post_type=post' ) ); ?>">Posts → Drafts</a> first. Publishing goes in order, one post at a time, and stops at the first problem.</small></p>
		<form method="post" action="<?php echo esc_url( $cic_self ); ?>" onsubmit="return confirm('Publish this batch\'s drafts on this site?');">
			<?php wp_nonce_field( 'cic_api_import_blog_posts' ); ?>
			<input type="hidden" name="do" value="publish">
			<button type="submit" <?php disabled( 0 === $cic_drafts ); ?>>Publish <?php echo (int) $cic_drafts; ?> drafts</button>
		</form>
	</div>

	<div class="card">
		<h2>Roll back</h2>
		<p><small>Returns this batch’s published articles to Draft. Nothing is deleted; other posts are not touched.</small></p>
		<form method="post" action="<?php echo esc_url( $cic_self ); ?>" onsubmit="return confirm('Return this batch\'s published articles to Draft?');">
			<?php wp_nonce_field( 'cic_api_import_blog_posts' ); ?>
			<input type="hidden" name="do" value="rollback">
			<button type="submit" class="secondary" <?php disabled( 0 === $cic_live ); ?>>Return <?php echo (int) $cic_live; ?> published articles to Draft</button>
		</form>
	</div>
<?php endif; ?>
</main>
</body>
</html>

<?php
/**
 * Tools → WBW Thumbnails: status, on/off and a "make them now" button.
 *
 * @package WBW_Site_Design
 */

defined( 'ABSPATH' ) || exit;

class WBWSD_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_wbwsd_save', array( __CLASS__, 'save' ) );
	}

	public static function menu() {
		add_management_page( 'WBW Thumbnails', 'WBW Thumbnails', 'manage_options', 'wbw-thumbnails', array( __CLASS__, 'page' ) );
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'wbwsd_save' );
		$msg = 'saved';
		if ( isset( $_POST['wbwsd_run'] ) ) {
			$n   = WBWSD_Thumbs::backfill( 20 );
			$msg = 'made-' . $n;
		} elseif ( isset( $_POST['wbwsd_retry'] ) ) {
			delete_post_meta_by_key( WBWSD_Thumbs::META_FAIL );
			delete_transient( 'wbwsd_missing' );
		} else {
			update_option( 'wbwsd_auto', empty( $_POST['wbwsd_auto'] ) ? '0' : '1' );
			WBWSD_Thumbs::schedule();
		}
		wp_safe_redirect( admin_url( 'tools.php?page=wbw-thumbnails&wbwsd=' . rawurlencode( $msg ) ) );
		exit;
	}

	public static function page() {
		delete_transient( 'wbwsd_missing' );
		$ok      = WBWSD_Thumbs::supported();
		$missing = WBWSD_Thumbs::missing_count();
		$auto    = WBWSD_Thumbs::auto_enabled();
		$next    = wp_next_scheduled( WBWSD_Thumbs::CRON );
		$msg     = isset( $_GET['wbwsd'] ) ? sanitize_text_field( wp_unslash( $_GET['wbwsd'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="wrap">
			<h1>WBW Thumbnails</h1>
			<?php if ( 0 === strpos( $msg, 'made-' ) ) : ?>
				<div class="notice notice-success"><p><?php echo esc_html( sprintf( '%d featured images made.', (int) substr( $msg, 5 ) ) ); ?></p></div>
			<?php elseif ( $msg ) : ?>
				<div class="notice notice-success"><p>Saved.</p></div>
			<?php endif; ?>
			<p>Every published post without a featured image gets a branded image (title on the site colours, 1200 × 630). New posts get one as soon as they are published; older posts are done a few at a time in the background. An image you set yourself is never replaced.</p>
			<table class="widefat striped" style="max-width:640px">
				<tr><th>Image support on this server (GD + FreeType)</th><td><?php echo $ok ? '<strong style="color:#008a20">Yes</strong>' : '<strong style="color:#b32d2e">No: grids show a designed placeholder instead</strong>'; ?></td></tr>
				<tr><th>Posts still without a featured image</th><td><?php echo (int) $missing; ?></td></tr>
				<tr><th>Next background run</th><td><?php echo $next ? esc_html( human_time_diff( time(), $next ) ) : '—'; ?></td></tr>
			</table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:1.5em">
				<input type="hidden" name="action" value="wbwsd_save">
				<?php wp_nonce_field( 'wbwsd_save' ); ?>
				<p><label><input type="checkbox" name="wbwsd_auto" value="1" <?php checked( $auto ); ?>> Make featured images automatically</label></p>
				<p>
					<button class="button button-primary">Save</button>
					<?php if ( $ok && $missing ) : ?>
						<button class="button" name="wbwsd_run" value="1">Make the next 20 now</button>
					<?php endif; ?>
					<button class="button-link" name="wbwsd_retry" value="1">Retry posts that failed</button>
				</p>
			</form>
			<h2>Product grid</h2>
			<p>Put <code>[wbw_product_grid type="plugin"]</code> (or <code>theme</code>, <code>template</code>, <code>all</code>) on a page to show every product from <strong>WBW Keys → Products</strong> as cards, newest first: 4 columns on computers, 2 on phones. A product's card uses its tutorial page's featured image (or a made one) and the page's excerpt as the summary.</p>
			<p>Add <code>category="automotive"</code> to show one category. <code>[wbw_category_grid]</code> shows a card for each category, and <code>[wbw_product_finder]</code> shows every plugin with a search box and category buttons. Set a plugin's category in <strong>WBW Keys → Products</strong>. A category with only one plugin is shown under Website Tools until it has two.</p>
		</div>
		<?php
	}
}

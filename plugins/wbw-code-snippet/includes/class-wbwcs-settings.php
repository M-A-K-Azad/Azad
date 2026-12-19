<?php
/**
 * Settings > WBW Code Snippet: global default theme, button labels and a theme gallery.
 *
 * @package WBWCodeSnippet
 */

defined( 'ABSPATH' ) || exit;

class WBWCS_Settings {

	const OPTION = 'wbwcs_settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWCS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		add_options_page(
			__( 'WBW Code Snippet', 'wbw-code-snippet' ),
			__( 'Code Snippet', 'wbw-code-snippet' ),
			'manage_options',
			'wbw-code-snippet',
			array( __CLASS__, 'page' )
		);
	}

	public static function register() {
		register_setting(
			'wbwcs_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	public static function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$themes = WBWCS_Renderer::themes();
		return array(
			'theme'        => isset( $input['theme'], $themes[ $input['theme'] ] ) ? $input['theme'] : 'dark',
			'copy_label'   => sanitize_text_field( $input['copy_label'] ?? 'Copy' ),
			'copied_label' => sanitize_text_field( $input['copied_label'] ?? 'Copied!' ),
		);
	}

	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=wbw-code-snippet' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wbw-code-snippet' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_wbw-code-snippet' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wbwcs-admin', WBWCS_URL . 'assets/css/admin.css', array(), WBWCS_VERSION );
		wp_enqueue_style( 'wbwcs-frontend' );
		wp_enqueue_script( 'wbwcs-frontend' );
		wp_add_inline_script(
			'wbwcs-frontend',
			"document.addEventListener('DOMContentLoaded',function(){var tabs=document.querySelectorAll('.wbwcs-tabs a');function show(id){tabs.forEach(function(t){t.classList.toggle('is-active',t.getAttribute('href')==='#'+id);});document.querySelectorAll('.wbwcs-panel').forEach(function(p){p.classList.toggle('is-active',p.getAttribute('data-panel')===id);});}tabs.forEach(function(t){t.addEventListener('click',function(e){e.preventDefault();var id=t.getAttribute('href').slice(1);show(id);history.replaceState(null,'','#'+id);});});var h=location.hash.slice(1);if(h&&document.querySelector('.wbwcs-panel[data-panel=\"'+h+'\"]')){show(h);}var sel=document.getElementById('wbwcs_theme'),pv=document.querySelector('#wbwcs-live .wbwcs-wrap');if(sel&&pv){sel.addEventListener('change',function(){pv.className=pv.className.replace(/wbwcs-theme-[a-z]+/,'wbwcs-theme-'+sel.value);});}['copy','copied'].forEach(function(k){var i=document.getElementById('wbwcs_'+k);if(i&&pv){i.addEventListener('input',function(){pv.setAttribute('data-'+k+'-label',i.value);if(k==='copy'){var t=pv.querySelector('.wbwcs-copy-text');if(t){t.textContent=i.value;}}});}});document.querySelectorAll('.wbwcs-pick-theme').forEach(function(b){b.addEventListener('click',function(){if(sel){sel.value=b.getAttribute('data-theme');sel.dispatchEvent(new Event('change'));}show('settings');window.scrollTo({top:0,behavior:'smooth'});});});});"
		);
	}

	private static function license_box() {
		if ( wbwcs_licensed() ) {
			echo '<span class="wbwcs-pill ok">● ' . esc_html__( 'Free key active', 'wbw-code-snippet' ) . '</span>';
			return;
		}
		echo '<span class="wbwcs-pill off">● ' . esc_html__( 'Not activated', 'wbw-code-snippet' ) . '</span> ';
		echo '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( WBW_License_Client::renew_url( WBWCS_SLUG ) ) . '">' . esc_html__( 'Get free key →', 'wbw-code-snippet' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">' . esc_html__( 'Enter key', 'wbw-code-snippet' ) . '</a>';
	}

	/** Render with themes even before activation, so the owner can design first. */
	private static function demo( $args ) {
		add_filter( 'wbwcs_force_full_render', '__return_true' );
		$html = WBWCS_Renderer::render( $args );
		remove_filter( 'wbwcs_force_full_render', '__return_true' );
		return $html;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$opts   = WBWCS_Renderer::options();
		$themes = WBWCS_Renderer::themes();
		$sample = "<?php\n// Register a custom post type\nfunction my_register_book_cpt() {\n\tregister_post_type( 'book', array(\n\t\t'label'  => 'Books',\n\t\t'public' => true,\n\t) );\n}\nadd_action( 'init', 'my_register_book_cpt' );";
		?>
		<div class="wrap wbwcs-wrap-admin">
			<hr class="wp-header-end">
			<div class="wbwcs-hero">
				<div class="wbwcs-logo">WBW</div>
				<div class="wbwcs-hero-t">
					<h1><?php esc_html_e( 'WBW Code Snippet', 'wbw-code-snippet' ); ?> <span class="wbwcs-ver">v<?php echo esc_html( WBWCS_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Beautiful syntax-highlighted code with 9 themes and a one-click copy button – for Gutenberg, Elementor and shortcodes.', 'wbw-code-snippet' ); ?></p>
				</div>
				<div class="wbwcs-hero-l"><?php self::license_box(); ?></div>
			</div>

			<?php if ( ! wbwcs_licensed() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Until you activate the free key, your snippets show on the site as plain code (no themes, highlighting or copy button). You can set everything up here first.', 'wbw-code-snippet' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwcs-tabs" role="tablist">
				<a href="#settings" class="is-active" role="tab"><?php esc_html_e( 'Settings', 'wbw-code-snippet' ); ?></a>
				<a href="#gallery" role="tab"><?php esc_html_e( 'Theme Gallery', 'wbw-code-snippet' ); ?></a>
				<a href="#how-to" role="tab"><?php esc_html_e( 'How to Use', 'wbw-code-snippet' ); ?></a>
			</nav>

			<div class="wbwcs-form">
				<section class="wbwcs-panel is-active" data-panel="settings">
					<div class="wbwcs-cols">
						<form method="post" action="options.php">
							<?php settings_fields( 'wbwcs_group' ); ?>
							<table class="form-table" role="presentation">
								<tr>
									<th scope="row"><label for="wbwcs_theme"><?php esc_html_e( 'Default theme', 'wbw-code-snippet' ); ?></label></th>
									<td>
										<select id="wbwcs_theme" name="<?php echo esc_attr( self::OPTION ); ?>[theme]">
											<?php foreach ( $themes as $slug => $label ) : ?>
												<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $opts['theme'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
										<p class="description"><?php esc_html_e( 'Used by every snippet whose theme is "Use global default".', 'wbw-code-snippet' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="wbwcs_copy"><?php esc_html_e( 'Copy button text', 'wbw-code-snippet' ); ?></label></th>
									<td><input type="text" id="wbwcs_copy" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[copy_label]" value="<?php echo esc_attr( $opts['copy_label'] ); ?>"></td>
								</tr>
								<tr>
									<th scope="row"><label for="wbwcs_copied"><?php esc_html_e( 'After-copy text', 'wbw-code-snippet' ); ?></label></th>
									<td><input type="text" id="wbwcs_copied" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[copied_label]" value="<?php echo esc_attr( $opts['copied_label'] ); ?>"></td>
								</tr>
							</table>
							<div class="wbwcs-save"><?php submit_button( __( 'Save changes', 'wbw-code-snippet' ), 'primary large', 'submit', false ); ?></div>
						</form>
						<div class="wbwcs-preview-box" id="wbwcs-live">
							<h3><?php esc_html_e( 'Live preview', 'wbw-code-snippet' ); ?></h3>
							<?php
							echo self::demo( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the renderer.
								array(
									'code'           => $sample,
									'language'       => 'php',
									'theme'          => $opts['theme'],
									'title'          => 'functions.php',
									'highlightLines' => '3',
									'windowDots'     => true,
								)
							);
							?>
						</div>
					</div>
				</section>

				<section class="wbwcs-panel" data-panel="gallery">
					<div class="wbwcs-gallery">
						<?php foreach ( $themes as $slug => $label ) : ?>
							<div>
								<?php
								echo self::demo( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the renderer.
									array(
										'code'           => $sample,
										'language'       => 'php',
										'theme'          => $slug,
										'title'          => $label,
										'highlightLines' => '3',
										'windowDots'     => true,
									)
								);
								?>
								<button type="button" class="button-link wbwcs-pick-theme" data-theme="<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Use as default →', 'wbw-code-snippet' ); ?></button>
							</div>
						<?php endforeach; ?>
					</div>
				</section>

				<section class="wbwcs-panel" data-panel="how-to"><?php self::how_to(); ?></section>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		?>
		<div class="wbwcs-howto">
			<div class="wbwcs-steps">
				<div class="wbwcs-step"><b>1</b><h4><?php esc_html_e( 'Activate your free key', 'wbw-code-snippet' ); ?></h4><p><?php esc_html_e( 'Click “Get free key”, enter your site address and email, copy the key and paste it in Settings → WBW Licenses → Save & check.', 'wbw-code-snippet' ); ?></p></div>
				<div class="wbwcs-step"><b>2</b><h4><?php esc_html_e( 'Pick a default theme', 'wbw-code-snippet' ); ?></h4><p><?php esc_html_e( 'Choose one of 9 themes in Settings or the Theme Gallery, and set your own Copy / Copied! button text.', 'wbw-code-snippet' ); ?></p></div>
				<div class="wbwcs-step"><b>3</b><h4><?php esc_html_e( 'Add your code', 'wbw-code-snippet' ); ?></h4><p><?php esc_html_e( 'Gutenberg: add the “WBW Code Snippet” block. Elementor: drag the “WBW Code Snippet” widget. Anywhere else: use the shortcode below.', 'wbw-code-snippet' ); ?></p></div>
				<div class="wbwcs-step"><b>4</b><h4><?php esc_html_e( 'Style each snippet', 'wbw-code-snippet' ); ?></h4><p><?php esc_html_e( 'Set the language, a file-name title, line numbers, highlighted lines, window dots, font size and max height per snippet.', 'wbw-code-snippet' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcode', 'wbw-code-snippet' ); ?></h3>
			<div class="wbwcs-sc">[wbw_code lang="php" title="functions.php" theme="dark" lines="2,4-6" dots="yes"]
your code here
[/wbw_code]</div>
			<p class="description"><?php esc_html_e( 'Options: lang, title, theme, lines, line_numbers, copy, badge, dots, wrap, max_height, font_size (yes / no for on-off options).', 'wbw-code-snippet' ); ?></p>
			<h3><?php esc_html_e( 'Features', 'wbw-code-snippet' ); ?></h3>
			<ul class="wbwcs-feat">
				<li><?php esc_html_e( 'Gutenberg block, Elementor widget and [wbw_code] shortcode', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( '9 themes, including Auto light / dark by visitor', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( '25 languages: HTML, CSS, JS, PHP, Python, SQL, Bash and more', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( 'One-click copy button with your own labels', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( 'Line numbers and line highlighting (e.g. 2,5-7)', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( 'Mac-style window dots, file-name title and language badge', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( 'Font size, max height with scroll, wrap long lines', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( 'Convert core Code / Preformatted blocks in one click', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( 'Replaces Premium Code Snippet – old blocks and widgets keep working', 'wbw-code-snippet' ); ?></li>
				<li><?php esc_html_e( 'Lightweight: no jQuery, assets load only on pages with code', 'wbw-code-snippet' ); ?></li>
			</ul>
			<p><a class="button button-primary" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-code-snippet-plugin/"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-code-snippet' ); ?></a></p>
		</div>
		<?php
	}
}

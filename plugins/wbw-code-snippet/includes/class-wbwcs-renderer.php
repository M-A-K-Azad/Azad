<?php
/**
 * Shared renderer: turns settings + raw code into the final HTML.
 * The Gutenberg block and the Elementor widget both call WBWCS_Renderer::render().
 *
 * @package WBWCodeSnippet
 */

defined( 'ABSPATH' ) || exit;

class WBWCS_Renderer {

	/**
	 * Languages shown in the dropdowns. Key = Prism language id.
	 * Every key here must exist in assets/js/wbwcs-prism.js (or be "plain").
	 */
	public static function languages() {
		return array(
			'markup'     => 'HTML',
			'css'        => 'CSS',
			'scss'       => 'SCSS',
			'javascript' => 'JavaScript',
			'typescript' => 'TypeScript',
			'jsx'        => 'React JSX',
			'php'        => 'PHP',
			'python'     => 'Python',
			'json'       => 'JSON',
			'bash'       => 'Bash / Shell',
			'sql'        => 'SQL',
			'java'       => 'Java',
			'kotlin'     => 'Kotlin',
			'swift'      => 'Swift',
			'c'          => 'C',
			'cpp'        => 'C++',
			'csharp'     => 'C#',
			'go'         => 'Go',
			'ruby'       => 'Ruby',
			'rust'       => 'Rust',
			'yaml'       => 'YAML',
			'markdown'   => 'Markdown',
			'docker'     => 'Dockerfile',
			'powershell' => 'PowerShell',
			'diff'       => 'Diff',
			'plain'      => 'Plain text',
		);
	}

	/** Theme slug => label. "auto" follows the visitor's light/dark system setting. */
	public static function themes() {
		return array(
			'light'     => __( 'Light', 'wbw-code-snippet' ),
			'dark'      => __( 'Dark', 'wbw-code-snippet' ),
			'purple'    => __( 'Purple', 'wbw-code-snippet' ),
			'monokai'   => __( 'Monokai', 'wbw-code-snippet' ),
			'ocean'     => __( 'Ocean', 'wbw-code-snippet' ),
			'solarized' => __( 'Solarized Dark', 'wbw-code-snippet' ),
			'forest'    => __( 'Forest', 'wbw-code-snippet' ),
			'sunrise'   => __( 'Sunrise (warm light)', 'wbw-code-snippet' ),
			'auto'      => __( 'Auto (light / dark by visitor)', 'wbw-code-snippet' ),
		);
	}

	/** Global plugin options (Settings > WBW Code Snippet). */
	public static function options() {
		$defaults = array(
			'theme'       => 'dark',
			'copy_label'  => __( 'Copy', 'wbw-code-snippet' ),
			'copied_label' => __( 'Copied!', 'wbw-code-snippet' ),
		);
		$saved = get_option( 'wbwcs_settings', array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}

	/** Default values for a single snippet. */
	public static function defaults() {
		return array(
			'code'            => '',
			'language'        => 'javascript',
			'theme'           => 'default', // "default" = use the global option.
			'title'           => '',
			'showLineNumbers' => true,
			'highlightLines'  => '',
			'wrapLines'       => false,
			'showLanguage'    => true,
			'showCopy'        => true,
			'windowDots'      => false,
			'fontSize'        => 0, // 0 = CSS default.
			'maxHeight'       => 0, // 0 = no limit.
			'className'       => '',
			'anchor'          => '',
			'align'           => '',
		);
	}

	/** Map common aliases to Prism ids. */
	public static function normalize_language( $lang ) {
		$lang  = strtolower( trim( (string) $lang ) );
		$alias = array(
			'html' => 'markup', 'xml' => 'markup', 'svg' => 'markup',
			'js' => 'javascript', 'ts' => 'typescript', 'sh' => 'bash', 'shell' => 'bash',
			'py' => 'python', 'cs' => 'csharp', 'c++' => 'cpp', 'rb' => 'ruby', 'rs' => 'rust',
			'yml' => 'yaml', 'md' => 'markdown', 'text' => 'plain', 'txt' => 'plain', 'none' => 'plain',
			'ps1' => 'powershell',
		);
		if ( isset( $alias[ $lang ] ) ) {
			$lang = $alias[ $lang ];
		}
		return isset( self::languages()[ $lang ] ) ? $lang : 'plain';
	}

	/**
	 * Build the HTML for one snippet.
	 *
	 * @param array $args Snippet settings (see defaults()).
	 * @return string HTML. Already escaped / safe to echo.
	 */
	public static function render( $args ) {
		$a = wp_parse_args( (array) $args, self::defaults() );

		$code = str_replace( array( "\r\n", "\r" ), "\n", (string) $a['code'] );
		$code = trim( $code, "\n" );
		if ( '' === trim( $code ) ) {
			return '';
		}

		// No active key: keep the code readable, but without themes, highlighting or the copy button.
		if ( function_exists( 'wbwcs_licensed' ) && ! wbwcs_licensed() && ! apply_filters( 'wbwcs_force_full_render', false ) ) {
			return self::render_basic( $code, $a );
		}

		// Make sure assets are loaded wherever this is rendered.
		wp_enqueue_style( 'wbwcs-frontend' );
		wp_enqueue_script( 'wbwcs-frontend' );

		$opts   = self::options();
		$themes = self::themes();
		$lang   = self::normalize_language( $a['language'] );
		$theme  = isset( $themes[ $a['theme'] ] ) ? $a['theme'] : ( isset( $themes[ $opts['theme'] ] ) ? $opts['theme'] : 'dark' );

		$show_numbers = filter_var( $a['showLineNumbers'], FILTER_VALIDATE_BOOLEAN );
		$wrap_lines   = filter_var( $a['wrapLines'], FILTER_VALIDATE_BOOLEAN );
		$show_lang    = filter_var( $a['showLanguage'], FILTER_VALIDATE_BOOLEAN );
		$show_copy    = filter_var( $a['showCopy'], FILTER_VALIDATE_BOOLEAN );
		$dots         = filter_var( $a['windowDots'], FILTER_VALIDATE_BOOLEAN );
		$title        = sanitize_text_field( $a['title'] );
		$has_header   = $dots || '' !== $title || $show_lang || $show_copy;

		// Only digits, commas, dashes and spaces are allowed in the highlight list.
		$highlight = preg_replace( '/[^0-9,\-\s]/', '', (string) $a['highlightLines'] );
		$highlight = trim( $highlight );

		$classes = array( 'wbwcs-wrap', 'wbwcs-theme-' . $theme );
		if ( $dots ) {
			$classes[] = 'wbwcs-has-dots';
		}
		if ( $wrap_lines ) {
			$classes[] = 'wbwcs-wrap-lines';
		}
		if ( ! empty( $a['align'] ) ) {
			$classes[] = 'align' . sanitize_html_class( $a['align'] );
		}
		if ( ! empty( $a['className'] ) ) {
			foreach ( preg_split( '/\s+/', trim( $a['className'] ) ) as $extra ) {
				$classes[] = sanitize_html_class( $extra );
			}
		}

		$style = '';
		if ( absint( $a['fontSize'] ) > 0 ) {
			$style .= '--wbwcs-font-size:' . absint( $a['fontSize'] ) . 'px;';
		}
		if ( absint( $a['maxHeight'] ) > 0 ) {
			$style .= '--wbwcs-max-height:' . absint( $a['maxHeight'] ) . 'px;';
		}

		$wrap_attrs  = ' class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '"';
		$wrap_attrs .= $a['anchor'] ? ' id="' . esc_attr( $a['anchor'] ) . '"' : '';
		$wrap_attrs .= $style ? ' style="' . esc_attr( $style ) . '"' : '';
		$wrap_attrs .= ' data-copy-label="' . esc_attr( $opts['copy_label'] ) . '"';
		$wrap_attrs .= ' data-copied-label="' . esc_attr( $opts['copied_label'] ) . '"';

		$pre_classes = 'wbwcs-pre' . ( $show_numbers ? ' line-numbers' : '' );
		$pre_attrs   = ' class="' . esc_attr( $pre_classes ) . '" tabindex="0"';
		if ( '' !== $highlight ) {
			$pre_attrs .= ' data-line="' . esc_attr( $highlight ) . '"';
		}

		$langs = self::languages();

		ob_start();
		echo '<div' . $wrap_attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- attributes escaped above.

		if ( $has_header ) {
			echo '<div class="wbwcs-header">';
			if ( $dots ) {
				echo '<span class="wbwcs-dots" aria-hidden="true"><i></i><i></i><i></i></span>';
			}
			echo '<span class="wbwcs-title">' . esc_html( $title ) . '</span>';
			if ( $show_lang ) {
				echo '<span class="wbwcs-lang">' . esc_html( $langs[ $lang ] ) . '</span>';
			}
			if ( $show_copy ) {
				echo '<button type="button" class="wbwcs-copy" aria-label="' . esc_attr__( 'Copy code to clipboard', 'wbw-code-snippet' ) . '">'
					. '<svg class="wbwcs-ico-copy" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>'
					. '<svg class="wbwcs-ico-check" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>'
					. '<span class="wbwcs-copy-text">' . esc_html( $opts['copy_label'] ) . '</span>'
					. '</button>';
			}
			echo '</div>';
		}

		// htmlspecialchars (not esc_html) so already-encoded entities in the user's code stay visible as typed.
		echo '<pre' . $pre_attrs . '><code class="language-' . esc_attr( $lang ) . '">' // phpcs:ignore WordPress.Security.EscapeOutput
			. htmlspecialchars( $code, ENT_NOQUOTES, 'UTF-8' )
			. '</code></pre>';
		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * Plain fallback used while the free key is not active, so visitors never see broken or missing code.
	 *
	 * @param string $code Raw code.
	 * @param array  $a    Snippet settings.
	 * @return string
	 */
	public static function render_basic( $code, $a ) {
		$id    = ! empty( $a['anchor'] ) ? ' id="' . esc_attr( $a['anchor'] ) . '"' : '';
		$title = sanitize_text_field( $a['title'] );
		$out   = '<div class="wbwcs-basic"' . $id . '>';
		if ( '' !== $title ) {
			$out .= '<p class="wbwcs-basic-title"><strong>' . esc_html( $title ) . '</strong></p>';
		}
		$out .= '<pre class="wbwcs-basic-pre" style="overflow:auto;white-space:pre;"><code>'
			. htmlspecialchars( $code, ENT_NOQUOTES, 'UTF-8' )
			. '</code></pre></div>';
		return $out;
	}
}

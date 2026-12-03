<?php
/**
 * Front-end theme-isolation helpers.
 *
 * Wraps affiliate portal UI in a Declarative Shadow DOM so the active theme's
 * CSS cannot cross the boundary. See docs/superpowers/specs for the design.
 *
 * @since   3.7.0
 * @package WC_Affiliate
 */

// Block direct web access, but stay loadable under CLI. Composer pulls this file
// in through the `files` autoload (app/Helpers/functions.php), which runs before
// WordPress defines ABSPATH — so a bare `exit` here silently ends PHPUnit, PHPStan
// and WP-CLI runs with status 0. There is no HTTP request to guard against in CLI.
defined( 'ABSPATH' ) || 'cli' === PHP_SAPI || exit;

if ( ! function_exists( 'wca_get_isolated_style_url' ) ) {
	/**
	 * Absolute URL of the compiled portal stylesheet (RTL-aware).
	 *
	 * @return string
	 */
	function wca_get_isolated_style_url(): string {
		$file = is_rtl() ? 'build/affiliate-dashboard-rtl.css' : 'build/affiliate-dashboard.css';
		$path = WC_AFFILIATE_PLUGIN_DIR . $file;

		// Version by the file's mtime so browsers refetch whenever the CSS actually
		// changes — the in-shadow <link> is otherwise cached indefinitely. Falls
		// back to the plugin version if the file is unreadable.
		$ver = file_exists( $path ) ? (string) filemtime( $path ) : WC_AFFILIATE_VERSION;

		return WC_AFFILIATE_PLUGIN_URL . $file . '?ver=' . rawurlencode( $ver );
	}
}

if ( ! function_exists( 'wca_get_isolated_stylesheets' ) ) {
	/**
	 * Additional stylesheets to load inside the isolated shadow roots, after core's.
	 *
	 * Extensions (e.g. Pro) whose markup renders inside the portal's shadow roots
	 * register their compiled CSS here instead of enqueueing it at document level,
	 * where its Preflight would reset the surrounding theme and could not reach
	 * shadow content anyway. Entries without a readable `path` are dropped.
	 *
	 * @since 3.9.2
	 *
	 * @return array<int, array{path: string, url: string}> LTR file path and URL of each stylesheet.
	 */
	function wca_get_isolated_stylesheets(): array {
		/**
		 * Filter the extra stylesheets injected into the isolated shadow roots.
		 *
		 * Each entry is `array( 'path' => <absolute LTR .css path>, 'url' => <its URL> )`.
		 * A `-rtl.css` sibling is used automatically on RTL sites when it exists.
		 *
		 * @since 3.9.2
		 *
		 * @param array $sheets Extra stylesheets. Default empty.
		 */
		$sheets = apply_filters( 'wc_affiliate_isolated_stylesheets', array() );

		$valid = array();
		foreach ( (array) $sheets as $sheet ) {
			if ( ! is_array( $sheet ) || empty( $sheet['path'] ) || empty( $sheet['url'] ) ) {
				continue;
			}
			if ( ! is_string( $sheet['path'] ) || ! is_string( $sheet['url'] ) || ! is_readable( $sheet['path'] ) ) {
				continue;
			}
			$valid[] = array(
				'path' => $sheet['path'],
				'url'  => $sheet['url'],
			);
		}

		return $valid;
	}
}

if ( ! function_exists( 'wca_get_isolated_style_urls' ) ) {
	/**
	 * URLs of every stylesheet to inject into the isolated shadow roots, core's first.
	 *
	 * @since 3.9.2
	 *
	 * @return string[]
	 */
	function wca_get_isolated_style_urls(): array {
		$urls = array( wca_get_isolated_style_url() );

		foreach ( wca_get_isolated_stylesheets() as $sheet ) {
			$path = $sheet['path'];
			$url  = $sheet['url'];

			if ( is_rtl() ) {
				$rtl_path = preg_replace( '/\.css$/', '-rtl.css', $path );
				if ( $rtl_path && $rtl_path !== $path && is_readable( $rtl_path ) ) {
					$path = $rtl_path;
					$url  = (string) preg_replace( '/\.css(?=$|\?)/', '-rtl.css', $url );
				}
			}

			$urls[] = $url . '?ver=' . rawurlencode( (string) filemtime( $path ) );
		}

		return $urls;
	}
}

if ( ! function_exists( 'wca_render_isolated' ) ) {
	/**
	 * Wrap front-end HTML in an open Declarative Shadow DOM with the portal CSS injected inside.
	 *
	 * Inherited CSS properties (font, color, line-height, direction …) pierce the
	 * shadow boundary, so they are reset on `:host`; element-level resets come from
	 * the compiled stylesheet's Preflight, loaded via the in-shadow `<link>`.
	 *
	 * @param string $inner_html Server-rendered portal markup (already escaped by its template).
	 * @param string $context    Short slug identifying the screen (e.g. 'login', 'pending').
	 * @return string
	 */
	function wca_render_isolated( string $inner_html, string $context = '' ): string {
		$links = '';
		foreach ( wca_get_isolated_style_urls() as $css_url ) {
			// Loaded inside the shadow root, where wp_enqueue_style() cannot reach.
			$links .= '<link rel="stylesheet" href="' . esc_url( $css_url ) . '">'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet
		}

		$host_reset = ':host{all:initial;font-family:Inter,system-ui,sans-serif;'
			. 'font-size:16px;line-height:1.5;color:#3c3c42;text-align:start;'
			. 'direction:' . ( is_rtl() ? 'rtl' : 'ltr' ) . ';display:block;}';

		// The inner markup is wrapped in a real element (`.wca-shadow-body`) because
		// jQuery cannot attach delegated events to a ShadowRoot node (acceptData()
		// rejects nodeType 11); front.js binds to this element instead.
		$html = sprintf(
			'<div class="wca-isolated-root" data-context="%1$s">'
				. '<template shadowrootmode="open">'
				. '%2$s'
				. '<style>%3$s</style>'
				. '<div class="wca-shadow-body">%4$s</div>'
				. '</template>'
			. '</div>',
			esc_attr( $context ),
			$links,
			$host_reset,
			$inner_html
		);

		/**
		 * Filter the isolated portal output (allows disabling or extending isolation).
		 *
		 * @param string $html       Wrapped HTML.
		 * @param string $inner_html Original inner HTML.
		 * @param string $context    Screen slug.
		 */
		return apply_filters( 'wc_affiliate_isolated_output', $html, $inner_html, $context );
	}
}

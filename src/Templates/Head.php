<?php
/**
 * The `<title>` element and the description meta tag.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Templates;

use Native_SEO\Context;

/**
 * Puts the rendered title into WordPress' own title pipeline and prints the
 * meta description next to the JSON-LD.
 *
 * The title goes through `pre_get_document_title`, the one filter that runs
 * before core assembles anything, so there is exactly one `<title>` on the
 * page and it is the theme that still prints it (ADR 0011). Themes that read
 * the separator get the configured one through `document_title_separator`.
 */
final class Head {

	/**
	 * Hook into the front end.
	 */
	public function register(): void {
		add_filter( 'pre_get_document_title', array( $this, 'document_title' ) );
		add_filter( 'document_title_separator', array( $this, 'document_title_separator' ) );
		add_action( 'wp_head', array( $this, 'print_description' ), 1 );
	}

	/**
	 * Answer `pre_get_document_title` with the rendered title.
	 *
	 * An empty result — the user cleared the template for this context — lets
	 * core assemble its own title, which is what the page had before the
	 * plugin was installed.
	 *
	 * The answer is escaped here, because nothing after this point does it: a
	 * non-empty answer short-circuits `wp_get_document_title()` before the
	 * `document_title` filter and its `esc_html`, and `_wp_render_title_tag()`
	 * echoes the result as it is. `Context::title()` itself stays plain text;
	 * Open Graph and the JSON-LD graph escape it for their own contexts. A
	 * title another filter already produced belongs to that filter and is
	 * passed through untouched, so it is never escaped twice.
	 *
	 * @param string $title Title another filter already produced.
	 */
	public function document_title( $title ): string {
		if ( is_string( $title ) && '' !== $title ) {
			return $title;
		}

		return esc_html( Context::title() );
	}

	/**
	 * Answer `document_title_separator` with the configured separator.
	 *
	 * Core's default is `-`; a theme that prints its own title reads this
	 * filter, and should see what the settings page shows.
	 *
	 * @param string $separator Core's separator.
	 */
	public function document_title_separator( $separator ): string {
		$configured = Renderer::current()->separator();

		return '' !== $configured ? $configured : (string) $separator;
	}

	/**
	 * Print `<meta name="description">`, unless there is nothing to say.
	 */
	public function print_description(): void {
		if ( is_feed() || is_embed() || is_robots() || is_trackback() ) {
			return;
		}

		$description = Context::description();

		if ( '' === $description ) {
			return;
		}

		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
	}
}

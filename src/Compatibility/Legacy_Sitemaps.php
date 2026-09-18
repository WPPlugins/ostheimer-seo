<?php
/**
 * Redirects of the sitemap URLs a site had under Yoast SEO.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Compatibility;

use Native_SEO\Options;

/**
 * Answers the old Yoast SEO sitemap URLs with a permanent redirect to the
 * core sitemap index instead of a 404.
 *
 * Yoast SEO serves `/sitemap_index.xml` and one `/{type}-sitemap.xml` per
 * post type and taxonomy (paginated as `/{type}-sitemap2.xml`). Search
 * consoles keep those URLs on file long after the plugin is gone, and every
 * crawl of them after a migration is an error until the console is updated
 * by hand. Core serves its own index at `/wp-sitemap.xml`, which lists every
 * provider, so a 301 there is enough to move the crawler over (ADR 0024).
 *
 * Only a request that would otherwise be a 404 is touched: the class runs at
 * `template_redirect` after core has resolved the query, so a page, a
 * rewrite rule of another plugin or core's own `/sitemap.xml` handling
 * always wins. It is registered only while no other SEO suite is active
 * (see {@see \Native_SEO\Plugin::boot()}); while Yoast SEO serves its own
 * sitemaps, nothing here runs.
 */
final class Legacy_Sitemaps {

	/**
	 * Option key of the switch inside the main option row.
	 */
	public const OPTION_KEY = 'legacy_sitemap_redirects';

	/**
	 * Hook into the front end, before core's canonical redirect.
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'maybe_redirect' ), 0 );
	}

	/**
	 * Turn the redirects on. Called by the Yoast SEO import: the import is
	 * the evidence that the site's old sitemap URLs are known to crawlers.
	 *
	 * Deliberately unconditional and idempotent. The setting is a plain
	 * checkbox, so a site that wants the URLs to 404 again unticks it after
	 * the import; the import does not try to guess that intent.
	 */
	public static function enable(): void {
		$settings = Options::all();

		if ( ! empty( $settings[ self::OPTION_KEY ] ) ) {
			return;
		}

		$settings[ self::OPTION_KEY ] = true;

		update_option( Options::OPTION_NAME, Options::sanitize( $settings ) );
	}

	/**
	 * Redirect a 404 for one of the old sitemap paths to the core index.
	 */
	public function maybe_redirect(): void {
		if ( ! is_404() || empty( Options::get( self::OPTION_KEY ) ) ) {
			return;
		}

		$path = isset( $GLOBALS['wp'] ) && is_string( $GLOBALS['wp']->request ?? null ) ? $GLOBALS['wp']->request : '';

		if ( ! self::is_legacy_path( $path ) ) {
			return;
		}

		$target = get_sitemap_url( 'index' );
		$target = is_string( $target ) ? $target : '';

		/**
		 * Filters the URL an old Yoast SEO sitemap URL redirects to.
		 *
		 * Return an empty string to leave the request a 404.
		 *
		 * @since 1.3.0
		 *
		 * @param string $target The core sitemap index URL, or '' when core sitemaps are disabled.
		 * @param string $path   The requested path, relative to the home URL, without slashes.
		 */
		$target = (string) apply_filters( 'native_seo_legacy_sitemap_redirect', $target, $path );

		if ( '' === $target ) {
			return;
		}

		wp_safe_redirect( $target, 301 );
		exit;
	}

	/**
	 * Whether a request path is one of the sitemap URLs Yoast SEO serves.
	 *
	 * Matches the index (`sitemap_index.xml`), the plain `sitemap.xml` that
	 * Yoast rewrites to its index, and every `{slug}-sitemap.xml` provider,
	 * paginated or not (`post-sitemap.xml`, `post-sitemap2.xml`,
	 * `product_cat-sitemap.xml`). Core's own `wp-sitemap*.xml` files never
	 * match, whatever else is registered: a match there would redirect the
	 * target to itself.
	 *
	 * Pure function, covered by the unit suite.
	 *
	 * @param string $path Request path relative to the home URL, with or without slashes.
	 */
	public static function is_legacy_path( string $path ): bool {
		$path = trim( $path, '/' );

		if ( 'sitemap_index.xml' === $path || 'sitemap.xml' === $path ) {
			return true;
		}

		return 1 === preg_match( '#^(?!wp-sitemap)[a-z0-9_-]+-sitemap[0-9]*\.xml$#', $path );
	}
}

<?php
/**
 * Compatibility with the AdSimple Magazine theme.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Compatibility;

/**
 * Lets AdSimple Magazine know that Ostheimer SEO owns metadata and Schema.
 *
 * The theme deliberately prints its own social and Schema fallbacks when it
 * cannot identify an SEO provider. Its Schema fallback exposes a provider
 * filter; the older social fallback has named callbacks that can be removed
 * after the theme has loaded.
 */
final class AdSimple_Magazine {

	/**
	 * Register compatibility hooks before the theme is loaded.
	 */
	public function register(): void {
		add_filter( 'adsimple_magazine_schema_provider', array( $this, 'schema_provider' ) );
		add_action( 'after_setup_theme', array( $this, 'disable_fallback_metadata' ), 100 );
	}

	/**
	 * Claim the theme's structured-data provider slot.
	 *
	 * @param string|false $provider Provider detected by the theme.
	 */
	public function schema_provider( $provider ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Filter signature documents the value Ostheimer SEO replaces.
		return 'native-seo';
	}

	/**
	 * Remove only the theme metadata that duplicates Ostheimer SEO output.
	 */
	public function disable_fallback_metadata(): void {
		remove_action( 'wp_head', 'adsimple_magazine_print_fallback_document_meta', 4 );
		remove_action( 'wp_head', 'adsimple_magazine_social_image_fallback_meta', 5 );
	}
}

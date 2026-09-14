<?php
/**
 * The canonical link element.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Frontend;

use Native_SEO\Context;
use Native_SEO\Meta;
use Native_SEO\Term_Meta;

/**
 * Prints exactly one `<link rel="canonical">`, from the per-object override
 * or from {@see Context::current_url()}.
 *
 * Core's own `rel_canonical()` (wp-includes/link-template.php, hooked to
 * `wp_head` since WordPress 3.0) is removed so the two can never both print
 * one. Error responses, feeds, embeds and noindex requests omit the tag.
 * This is a plugin output policy, not a claim that canonical and noindex
 * directives are technically incompatible. See ADR 0012.
 */
final class Canonical {

	/**
	 * The robots resolution the noindex check is asked of.
	 *
	 * @var Robots
	 */
	private Robots $robots;

	/**
	 * Constructor.
	 *
	 * @param Robots $robots Shared robots resolver, so the two never disagree
	 *                       about whether the request is noindex.
	 */
	public function __construct( Robots $robots ) {
		$this->robots = $robots;
	}

	/**
	 * Hook into the front end.
	 */
	public function register(): void {
		remove_action( 'wp_head', 'rel_canonical' );
		add_action( 'wp_head', array( $this, 'print_canonical' ), 1 );
	}

	/**
	 * Print the tag, unless this request gets none.
	 */
	public function print_canonical(): void {
		if ( is_404() || is_feed() || is_embed() || is_robots() || is_trackback() ) {
			return;
		}

		/** Filters whether valid noindex pages retain a canonical; errors still omit it. */
		if ( $this->robots->is_noindex() && ! apply_filters( 'native_seo_canonical_on_noindex', false ) ) {
			return;
		}

		$url = $this->url();

		if ( '' === $url ) {
			return;
		}

		printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $url ) );
	}

	/**
	 * The canonical URL of the current request: the per-object override on a
	 * singular object, else the current URL.
	 */
	private function url(): string {
		$url = '';

		if ( is_singular() ) {
			$object_id = (int) get_queried_object_id();

			if ( Meta::has( $object_id, Meta::CANONICAL ) ) {
				$url = (string) Meta::get( $object_id, Meta::CANONICAL );
			}
		}

		$term = get_queried_object();
		if ( $term instanceof \WP_Term && ( is_category() || is_tag() || is_tax() ) ) {
			$url = Term_Meta::get( $term->term_id, Meta::CANONICAL );
		}

		if ( '' === $url ) {
			$url = Context::current_url();
		}

		/**
		 * Filters the canonical URL before it is printed.
		 *
		 * @since 0.1.0
		 *
		 * @param string $url The URL, or an empty string to print no tag at all.
		 */
		return (string) apply_filters( 'native_seo_canonical', $url );
	}
}

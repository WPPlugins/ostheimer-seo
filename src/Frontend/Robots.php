<?php
/**
 * The robots meta tag and the archive noindex rules.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Frontend;

use Native_SEO\Meta;
use Native_SEO\Term_Meta;
use Native_SEO\Options;

/**
 * Answers the core `wp_robots` filter and redirects attachment pages.
 *
 * Never prints a second `<meta name="robots">`: WordPress prints the one tag
 * from whatever `wp_robots` returns (`wp_robots()` in
 * wp-includes/robots-template.php), so this class only ever adds to or
 * removes from the array core hands it, the same way core's own
 * `wp_robots_no_robots()` does.
 */
final class Robots {

	/**
	 * The resolved directives of the current request, computed once.
	 *
	 * @var array<string, bool>|null
	 */
	private ?array $directives = null;

	/**
	 * Hook into the front end.
	 */
	public function register(): void {
		add_filter( 'wp_robots', array( $this, 'filter_wp_robots' ), 100 );
		add_action( 'template_redirect', array( $this, 'maybe_redirect_attachment' ), 0 );
	}

	/**
	 * Whether the current request is noindex, once every source is merged.
	 *
	 * {@see Canonical} asks this before deciding whether to print a tag: a
	 * noindex request omits its canonical under the policy in ADR 0012.
	 */
	public function is_noindex(): bool {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Resolve the existing core hook, including site privacy.
		$robots = (array) apply_filters( 'wp_robots', array() );

		return ! empty( $robots['noindex'] );
	}

	/**
	 * Merge this request's directives into whatever core (or another plugin)
	 * already put into the `wp_robots` array.
	 *
	 * Runs at priority 100 so it sees `max-image-preview:large`, which core
	 * adds unconditionally when the site is public
	 * (`wp_robots_max_image_preview_large()` does not look at `noindex` at
	 * all, see ADR 0012) and removes it again when `noimageindex` applies.
	 *
	 * @param array<string, bool|string> $robots Core's robots array.
	 * @return array<string, bool|string>
	 */
	public function filter_wp_robots( array $robots ): array {
		$directives = $this->directives();

		foreach ( $directives as $directive => $value ) {
			if ( $value ) {
				$robots[ $directive ] = true;
			}
		}

		if ( ! empty( $robots['nofollow'] ) ) {
			unset( $robots['follow'] );
		}

		if ( ! empty( $directives['noimageindex'] ) ) {
			unset( $robots['max-image-preview'] );
		}

		return $robots;
	}

	/**
	 * Redirect an attachment page to its parent, or to the file itself when it
	 * has none. Matches Yoast's default (`disable-attachment` defaults to
	 * `true`, see ADR 0012).
	 */
	public function maybe_redirect_attachment(): void {

		if ( ! is_attachment() ) {
			return;
		}

		$settings = (array) Options::get( 'robots' );

		if ( empty( $settings['redirect_attachment'] ) ) {
			return;
		}

		$attachment_id = (int) get_queried_object_id();
		$parent_id     = (int) wp_get_post_parent_id( $attachment_id );
		$target        = $parent_id > 0 ? get_permalink( $parent_id ) : wp_get_attachment_url( $attachment_id );

		if ( ! is_string( $target ) || '' === $target ) {
			return;
		}

		wp_safe_redirect( $target, 301 );
		exit;
	}

	/**
	 * The directives of the current request: the per-object override merged
	 * with the archive rules, filtered, computed once per request.
	 *
	 * @return array<string, bool>
	 */
	private function directives(): array {
		if ( null !== $this->directives ) {
			return $this->directives;
		}

		$meta_robots = '';

		if ( is_singular() ) {
			$object_id = (int) get_queried_object_id();

			if ( Meta::has( $object_id, Meta::ROBOTS ) ) {
				$meta_robots = (string) Meta::get( $object_id, Meta::ROBOTS );
			}
		}

		$term = get_queried_object();
		if ( $term instanceof \WP_Term && ( is_category() || is_tag() || is_tax() ) ) {
			$meta_robots = Term_Meta::get( $term->term_id, Meta::ROBOTS );
		}

		$directives = self::resolve_directives( $meta_robots, $this->archive_noindex() );

		/**
		 * Filters the resolved robots directives before they are handed back
		 * to the core `wp_robots` filter.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, bool> $directives Directive name => whether it applies.
		 */
		$directives = (array) apply_filters( 'native_seo_robots', $directives );

		$this->directives = $directives;

		return $this->directives;
	}

	/**
	 * Whether one of the archive rules noindexes the current request.
	 *
	 * Author, date and paged rules are independent switches that can add up
	 * (an author archive's page 2 is noindexed when either setting says so);
	 * 404, search and attachment are requests of their own kind and use their
	 * own switch only.
	 */
	private function archive_noindex(): bool {
		$settings = (array) Options::get( 'robots' );

		if ( is_404() ) {
			return ! empty( $settings['noindex_404'] );
		}

		if ( is_search() ) {
			return ! empty( $settings['noindex_search'] );
		}

		if ( is_attachment() ) {
			return ! empty( $settings['noindex_attachment'] );
		}

		if ( is_singular() && in_array( get_post_type( get_queried_object_id() ), (array) Options::get( 'noindex_post_types' ), true ) ) {
			return true;
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term && in_array( $term->taxonomy, (array) Options::get( 'noindex_taxonomies' ), true ) ) {
				return true;
			}
		}

		if ( is_author() && ! empty( $settings['noindex_author'] ) ) {
			return true;
		}

		if ( is_date() && ! empty( $settings['noindex_date'] ) ) {
			return true;
		}

		if ( ! is_singular() && is_paged() && ! empty( $settings['noindex_paged'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Merge a per-object robots override with an archive noindex rule.
	 *
	 * An explicit `index` in the object's own directives overrides an archive
	 * rule that would otherwise noindex the request: a post that a future
	 * "always index this" setting (WP-06) marks `index` stays indexed even on
	 * an archive the site noindexes by default. An explicit `noindex` always
	 * wins, from either source.
	 *
	 * Pure function: no WordPress call, so it is covered by the unit suite.
	 *
	 * @param string $meta_robots     Comma-separated directives from {@see Meta::ROBOTS}, already sanitized or empty.
	 * @param bool   $archive_noindex Whether an archive rule wants this request noindexed.
	 * @return array<string, bool> One boolean per {@see Meta::ROBOTS_DIRECTIVES} entry except `index`, which has no output token of its own.
	 */
	public static function resolve_directives( string $meta_robots, bool $archive_noindex ): array {
		$tokens = '' === trim( $meta_robots ) ? array() : array_map( 'trim', explode( ',', $meta_robots ) );

		$has_index   = in_array( 'index', $tokens, true );
		$has_noindex = in_array( 'noindex', $tokens, true );

		return array(
			'noindex'      => $has_noindex || ( $archive_noindex && ! $has_index ),
			'nofollow'     => in_array( 'nofollow', $tokens, true ),
			'noarchive'    => in_array( 'noarchive', $tokens, true ),
			'noimageindex' => in_array( 'noimageindex', $tokens, true ),
			'nosnippet'    => in_array( 'nosnippet', $tokens, true ),
		);
	}
}

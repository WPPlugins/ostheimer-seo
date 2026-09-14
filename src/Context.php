<?php
/**
 * Facts about the current front-end request.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

use Native_SEO\Templates\Renderer;
use Native_SEO\Templates\Templates;

/**
 * Resolves the URL, the SEO title and the meta description of whatever
 * WordPress is rendering.
 *
 * {@see Context::title()} and {@see Context::description()} are the single
 * source for the `<title>` element, the description meta tag and the JSON-LD
 * graph, so the three can never disagree. {@see Context::raw_title()} keeps
 * the untemplated title of the object for the breadcrumb trail and the
 * Article headline.
 */
final class Context {

	/**
	 * Canonical URL of the current request, without query noise.
	 */
	public static function current_url(): string {
		$url = '';

		if ( is_front_page() ) {
			$url = home_url( '/' );
		} elseif ( is_home() ) {
			$blog_page = (int) get_option( 'page_for_posts' );
			$url       = $blog_page > 0 ? (string) get_permalink( $blog_page ) : home_url( '/' );
		} elseif ( is_singular() ) {
			$canonical = wp_get_canonical_url();
			$url       = is_string( $canonical ) && '' !== $canonical ? $canonical : (string) get_permalink();
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$link = get_term_link( get_queried_object() );
			$url  = is_wp_error( $link ) ? '' : $link;
		} elseif ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;
			$url       = (string) get_post_type_archive_link( $post_type );
		} elseif ( is_author() ) {
			$url = get_author_posts_url( get_queried_object_id() );
		} elseif ( is_day() ) {
			$url = get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
		} elseif ( is_month() ) {
			$url = get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
		} elseif ( is_year() ) {
			$url = get_year_link( get_query_var( 'year' ) );
		} elseif ( is_search() ) {
			$url = get_search_link();
		}

		if ( '' === $url ) {
			$request = isset( $GLOBALS['wp']->request ) ? (string) $GLOBALS['wp']->request : '';
			$url     = '' !== $request ? home_url( user_trailingslashit( $request ) ) : home_url( '/' );
		}

		if ( ! is_singular() && is_paged() ) {
			$url = get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ), false );
		}

		/**
		 * Filters the canonical URL of the current request.
		 *
		 * @since 0.1.0
		 *
		 * @param string $url The URL.
		 */
		return (string) apply_filters( 'native_seo_current_url', $url );
	}

	/**
	 * Plain-text title of the object the request is about, untemplated.
	 *
	 * The post, page or term title as WordPress knows it. The breadcrumb trail
	 * and the Article `headline` use this, not the templated title: a crumb
	 * reading "Post title – Site name" would be wrong twice over.
	 */
	public static function raw_title(): string {
		if ( is_front_page() ) {
			$title = (string) get_bloginfo( 'name' );
		} elseif ( is_home() ) {
			$blog_page = (int) get_option( 'page_for_posts' );
			$title     = $blog_page > 0 ? get_the_title( $blog_page ) : (string) get_bloginfo( 'name' );
		} elseif ( is_singular() ) {
			$title = get_the_title( get_queried_object_id() );
		} elseif ( is_search() ) {
			/* translators: %s: the search query. */
			$title = sprintf( __( 'Search results for “%s”', 'ostheimer-seo' ), get_search_query( false ) );
		} elseif ( is_404() ) {
			$title = __( 'Page not found', 'ostheimer-seo' );
		} else {
			$title = get_the_archive_title();
		}

		return Text::plain( $title );
	}

	/**
	 * The SEO title of the current request: the per-object override if there
	 * is one, else the template of this context, rendered.
	 */
	public static function title(): string {
		return self::rendered( 'title', Meta::TITLE );
	}

	/**
	 * The meta description of the current request, or an empty string when
	 * this context has no description template and no override.
	 */
	public static function description(): string {
		return self::rendered( 'description', Meta::DESCRIPTION );
	}

	/**
	 * Render the title or the description of the current request.
	 *
	 * The layering, in order: the per-object postmeta override, then the
	 * template of the context. Both may contain placeholders — the Yoast
	 * importer stores its titles that way (ADR 0006) — so both go through the
	 * renderer.
	 *
	 * @param string $kind     `title` or `description`.
	 * @param string $meta_key The postmeta key that overrides the template.
	 */
	private static function rendered( string $kind, string $meta_key ): string {
		$context   = Templates::context();
		$object_id = self::object_id();
		$template  = '';

		if ( $object_id > 0 && Meta::has( $object_id, $meta_key ) ) {
			$template = (string) Meta::get( $object_id, $meta_key );
		}

		$term = get_queried_object();
		if ( $term instanceof \WP_Term && ( is_category() || is_tag() || is_tax() ) ) {
			$template = Term_Meta::get( $term->term_id, $meta_key );
		}

		if ( '' === $template ) {
			$template = Templates::get( $context, $kind );
		}

		/**
		 * Filters the title template before it is rendered.
		 *
		 * @since 0.1.0
		 *
		 * @param string $template  The template, placeholders included.
		 * @param string $context   Context key, e.g. `front` or `post_type.post`.
		 * @param int    $object_id ID of the post the template belongs to, 0 when there is none.
		 */

		/**
		 * Filters the description template before it is rendered.
		 *
		 * @since 0.1.0
		 *
		 * @param string $template  The template, placeholders included.
		 * @param string $context   Context key, e.g. `front` or `post_type.post`.
		 * @param int    $object_id ID of the post the template belongs to, 0 when there is none.
		 */
		$template = (string) apply_filters( "native_seo_{$kind}_template", $template, $context, $object_id );

		$rendered = Renderer::current()->render( $template );

		/**
		 * Filters the finished title.
		 *
		 * @since 0.1.0
		 *
		 * @param string $rendered The rendered title.
		 * @param string $context  Context key, e.g. `front` or `post_type.post`.
		 */

		/**
		 * Filters the finished meta description.
		 *
		 * @since 0.1.0
		 *
		 * @param string $rendered The rendered description.
		 * @param string $context  Context key, e.g. `front` or `post_type.post`.
		 */
		return (string) apply_filters( "native_seo_{$kind}", $rendered, $context );
	}

	/**
	 * The post whose override applies to this request, or 0.
	 *
	 * The blog index is a page, but `is_singular()` is false there; its own
	 * SEO title still belongs to that page.
	 */
	private static function object_id(): int {
		if ( is_singular() ) {
			return (int) get_queried_object_id();
		}

		if ( is_home() && ! is_front_page() ) {
			return (int) get_option( 'page_for_posts' );
		}

		if ( is_front_page() && 'page' === get_option( 'show_on_front' ) ) {
			return (int) get_option( 'page_on_front' );
		}

		return 0;
	}
}

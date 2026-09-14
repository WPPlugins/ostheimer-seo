<?php
/**
 * Breadcrumb trail.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/**
 * Builds the breadcrumb trail for the current request.
 *
 * The JSON-LD BreadcrumbList reads from here; the breadcrumbs block and
 * shortcode (later) will read from the same method so both always agree.
 */
final class Breadcrumbs {

	/**
	 * The trail, home first, current page last.
	 *
	 * @param \WP_Post|null $preview Editor preview post, supplied by the core block renderer.
	 * @return array<int, array{name: string, url: string}>
	 */
	public static function trail( ?\WP_Post $preview = null ): array {
		$items = array( self::item( __( 'Home', 'ostheimer-seo' ), home_url( '/' ) ) );

		if ( null !== $preview ) {
			if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $preview->ID ) {
				$items = array( self::item( Text::plain( (string) get_bloginfo( 'name' ) ), home_url( '/' ) ) );
			} else {
				array_push( $items, ...self::singular( $preview ) );
			}
		} elseif ( is_front_page() ) {
			$items = array( self::item( Text::plain( (string) get_bloginfo( 'name' ) ), home_url( '/' ) ) );
		} elseif ( is_home() ) {
			$items[] = self::item( Context::raw_title(), Context::current_url() );
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				array_push( $items, ...self::singular( $post ) );
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				array_push( $items, ...self::term_chain( $term ) );
			}
		} elseif ( is_post_type_archive() ) {
			$items[] = self::item( Context::raw_title(), Context::current_url() );
		} elseif ( is_author() ) {
			$items[] = self::item( Text::plain( get_the_author_meta( 'display_name', get_queried_object_id() ) ), Context::current_url() );
		} elseif ( is_date() ) {
			array_push( $items, ...self::date_chain() );
		} elseif ( is_search() || is_404() ) {
			$items[] = self::item( Context::raw_title(), Context::current_url() );
		}

		/**
		 * Filters the breadcrumb trail.
		 *
		 * @since 0.1.0
		 *
		 * @param array<int, array{name: string, url: string}> $items Trail, home first.
		 */
		return (array) apply_filters( 'native_seo_breadcrumbs', $items );
	}

	/**
	 * Trail items for a single post, page or attachment (without "Home").
	 *
	 * @param \WP_Post $post The post.
	 * @return array<int, array{name: string, url: string}>
	 */
	private static function singular( \WP_Post $post ): array {
		$items = array();

		if ( 'attachment' === $post->post_type && $post->post_parent > 0 ) {
			$parent = get_post( $post->post_parent );
			if ( $parent instanceof \WP_Post ) {
				array_push( $items, ...self::singular( $parent ) );
			}
		} elseif ( 'post' === $post->post_type ) {
			$blog_page = (int) get_option( 'page_for_posts' );
			if ( $blog_page > 0 && 'page' === get_option( 'show_on_front' ) ) {
				$items[] = self::item( Text::plain( get_the_title( $blog_page ) ), (string) get_permalink( $blog_page ) );
			}

			$primary    = Primary_Term::get( $post->ID, 'category' );
			$categories = $primary ? array( $primary ) : get_the_category( $post->ID );
			if ( ! empty( $categories ) ) {
				$category_items = self::term_chain( $categories[0] );

				if (
					! empty( $items )
					&& ! empty( $category_items )
					&& $items[ array_key_last( $items ) ]['name'] === $category_items[0]['name']
				) {
					array_shift( $category_items );
				}

				array_push( $items, ...$category_items );
			}
		} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
				$items[] = self::item( Text::plain( get_the_title( $ancestor_id ) ), (string) get_permalink( $ancestor_id ) );
			}
		} else {
			$archive = get_post_type_archive_link( $post->post_type );
			$type    = get_post_type_object( $post->post_type );
			if ( is_string( $archive ) && $type instanceof \WP_Post_Type ) {
				$items[] = self::item( Text::plain( (string) $type->labels->name ), $archive );
			}
		}

		$items[] = self::item( Text::plain( get_the_title( $post ) ), (string) get_permalink( $post ) );

		return $items;
	}

	/**
	 * A term and its ancestors, top-most first.
	 *
	 * @param \WP_Term $term The term.
	 * @return array<int, array{name: string, url: string}>
	 */
	private static function term_chain( \WP_Term $term ): array {
		$items = array();
		$chain = array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) );

		foreach ( $chain as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, $term->taxonomy );
			if ( $ancestor instanceof \WP_Term ) {
				$items[] = self::term_item( $ancestor );
			}
		}

		$items[] = self::term_item( $term );

		return $items;
	}

	/**
	 * Year / month / day items for date archives.
	 *
	 * @return array<int, array{name: string, url: string}>
	 */
	private static function date_chain(): array {
		$items = array();
		$year  = (int) get_query_var( 'year' );
		$month = (int) get_query_var( 'monthnum' );
		$day   = (int) get_query_var( 'day' );

		if ( $year > 0 ) {
			$items[] = self::item( (string) $year, get_year_link( $year ) );
		}
		if ( $month > 0 ) {
			$items[] = self::item( Text::plain( wp_date( 'F', gmmktime( 0, 0, 0, $month, 1, $year ) ) ), get_month_link( $year, $month ) );
		}
		if ( $day > 0 ) {
			$items[] = self::item( (string) $day, get_day_link( $year, $month, $day ) );
		}

		return $items;
	}

	/**
	 * Trail item for a term.
	 *
	 * @param \WP_Term $term The term.
	 * @return array{name: string, url: string}
	 */
	private static function term_item( \WP_Term $term ): array {
		$link = get_term_link( $term );

		return self::item( Text::plain( $term->name ), is_wp_error( $link ) ? '' : $link );
	}

	/**
	 * Build one trail item.
	 *
	 * @param string $name Plain-text label.
	 * @param string $url  Absolute URL.
	 * @return array{name: string, url: string}
	 */
	private static function item( string $name, string $url ): array {
		return array(
			'name' => $name,
			'url'  => $url,
		);
	}
}

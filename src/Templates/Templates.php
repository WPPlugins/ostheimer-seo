<?php
/**
 * Title and description templates: defaults, storage shape and lookup.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Templates;

use Native_SEO\Options;

/**
 * The template slots the plugin stores, what they default to, and which slot
 * describes the current request.
 *
 * The templates live under one key of the plugin's single option row
 * (`native_seo_settings['templates']`, ADR 0004), grouped so that a post type
 * called `search` cannot collide with the search-results slot:
 *
 *     templates
 *     ├── front       → title, description
 *     ├── blog        → title, description
 *     ├── author      → title, description
 *     ├── date        → title, description
 *     ├── search      → title, description
 *     ├── not_found   → title
 *     ├── post_type   → post, page, …  → title, description
 *     ├── post_type_archive → public types with an archive → title, description
 *     └── taxonomy    → category, post_tag, …  → title, description
 *
 * The defaults reproduce what `wp_get_document_title()` prints today, so
 * activating the plugin changes no `<title>` on the site (ADR 0011).
 */
final class Templates {

	/**
	 * Key of the templates array inside the option row.
	 */
	public const OPTION_KEY = 'templates';

	/**
	 * Groups that hold one slot per registered object.
	 */
	public const GROUP_POST_TYPE = 'post_type';

	/**
	 * Taxonomy group.
	 */
	public const GROUP_TAXONOMY = 'taxonomy';

	/**
	 * Storage group and context key for post type archive templates.
	 */
	public const CONTEXT_POST_TYPE_ARCHIVE = 'post_type_archive';

	/**
	 * Slot of the 404 page.
	 *
	 * Spelled out rather than `404`, because PHP turns a numeric string array
	 * key into an integer and the option row would then hold a key of a
	 * different type than every other slot.
	 */
	public const CONTEXT_NOT_FOUND = 'not_found';

	/**
	 * Separators the settings page offers, en dash first.
	 *
	 * @return string[]
	 */
	public static function separators(): array {
		return array( '–', '-', '—', '·', '•', '|', '~', '»', '«', '/' );
	}

	/**
	 * The separator a fresh install uses.
	 */
	public const DEFAULT_SEPARATOR = '–';

	/**
	 * The single-object slots, in the order the settings page shows them.
	 *
	 * @return array<string, string> Slot key → label.
	 */
	public static function special_slots(): array {
		return array(
			'front'                 => __( 'Front page', 'ostheimer-seo' ),
			'blog'                  => __( 'Blog index', 'ostheimer-seo' ),
			'author'                => __( 'Author archives', 'ostheimer-seo' ),
			'date'                  => __( 'Date archives', 'ostheimer-seo' ),
			'search'                => __( 'Search results', 'ostheimer-seo' ),
			self::CONTEXT_NOT_FOUND => __( 'Not found (404)', 'ostheimer-seo' ),
		);
	}

	/**
	 * Every template slot with the value a fresh install starts from.
	 *
	 * Built at run time, so post types and taxonomies that another plugin
	 * registers get their own slot without a migration.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		$defaults = array(
			'front'                 => array(
				'title'       => self::default_title( 'front' ),
				'description' => '',
			),
			'blog'                  => array(
				'title'       => self::default_title( 'blog' ),
				'description' => '',
			),
			'author'                => array(
				'title'       => self::default_title( 'author' ),
				'description' => '',
			),
			'date'                  => array(
				'title'       => self::default_title( 'date' ),
				'description' => '',
			),
			'search'                => array(
				'title'       => self::default_title( 'search' ),
				'description' => '',
			),
			self::CONTEXT_NOT_FOUND => array(
				'title' => self::default_title( self::CONTEXT_NOT_FOUND ),
			),
		);

		$defaults[ self::GROUP_POST_TYPE ] = array();
		foreach ( self::post_types() as $post_type ) {
			$defaults[ self::GROUP_POST_TYPE ][ $post_type ] = array(
				'title'       => self::default_title( 'singular' ),
				'description' => '{excerpt}',
			);
		}
		$defaults[ self::CONTEXT_POST_TYPE_ARCHIVE ] = array();
		foreach ( self::archive_types() as $post_type ) {
			$defaults[ self::CONTEXT_POST_TYPE_ARCHIVE ][ $post_type ] = array(
				'title'       => self::default_title( 'post_type_archive' ),
				'description' => '',
			);
		}

		$defaults[ self::GROUP_TAXONOMY ] = array();
		foreach ( self::taxonomies() as $taxonomy ) {
			$defaults[ self::GROUP_TAXONOMY ][ $taxonomy ] = array(
				'title'       => self::default_title( 'term' ),
				'description' => '',
			);
		}

		return $defaults;
	}

	/**
	 * The public post types that get a template slot.
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		return array_values( (array) get_post_types( array( 'public' => true ), 'names' ) );
	}

	/**
	 * Public post types with a real archive, including string-valued archive slugs.
	 *
	 * @return string[]
	 */
	public static function archive_types(): array {
		return array_values( array_filter( self::post_types(), static fn( string $type ): bool => ! empty( get_post_type_object( $type )->has_archive ) ) );
	}

	/**
	 * The public taxonomies that get a template slot.
	 *
	 * `show_ui` keeps `post_format` out: it is public, but it has no screen of
	 * its own and no user ever writes a title template for it. Its archives
	 * still get a title, from {@see Templates::fallback()}.
	 *
	 * @return string[]
	 */
	public static function taxonomies(): array {
		return array_values(
			(array) get_taxonomies(
				array(
					'public'  => true,
					'show_ui' => true,
				),
				'names'
			)
		);
	}

	/**
	 * Keep only known slots and sanitize every template in them.
	 *
	 * Slots for post types or taxonomies that do not exist on this site are
	 * dropped, so the option row never accumulates templates for a plugin that
	 * was uninstalled years ago.
	 *
	 * @param mixed $input Raw `templates` array from the form.
	 * @return array<string, mixed>
	 */
	public static function sanitize( mixed $input ): array {
		$input = is_array( $input ) ? $input : array();

		return self::walk(
			self::defaults(),
			$input,
			static fn( string $fallback, mixed $value ): string => is_scalar( $value )
				? sanitize_text_field( (string) $value )
				: $fallback
		);
	}

	/**
	 * Merge stored templates over the defaults, slot by slot.
	 *
	 * A stored empty string is a decision ("print no description here") and
	 * survives the merge; a missing slot falls back to its default.
	 *
	 * @param array<string, mixed> $defaults Defaults from {@see Templates::defaults()}.
	 * @param mixed                $stored   What the option row holds.
	 * @return array<string, mixed>
	 */
	public static function merge( array $defaults, mixed $stored ): array {
		$stored = is_array( $stored ) ? $stored : array();

		return self::walk(
			$defaults,
			$stored,
			static fn( string $fallback, mixed $value ): string => is_string( $value ) ? $value : $fallback
		);
	}

	/**
	 * The stored template of one slot.
	 *
	 * @param string $context Context key, e.g. `front` or `post_type.post`.
	 * @param string $kind    `title` or `description`.
	 */
	public static function get( string $context, string $kind ): string {
		$templates = Options::get( self::OPTION_KEY );
		$value     = is_array( $templates ) ? $templates : array();

		foreach ( array_merge( explode( '.', $context ), array( $kind ) ) as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return self::fallback( $context, $kind );
			}
			$value = $value[ $segment ];
		}

		return is_string( $value ) ? $value : '';
	}

	/**
	 * What a context without a stored slot renders.
	 *
	 * An archive or taxonomy without a stored slot —
	 * `post_format`, or one registered after the settings were saved — should
	 * still get the same title WordPress prints. Both come from here.
	 *
	 * @param string $context Context key.
	 * @param string $kind    `title` or `description`.
	 */
	public static function fallback( string $context, string $kind ): string {
		if ( 'title' !== $kind ) {
			return '';
		}

		$group = (string) strstr( $context . '.', '.', true );

		if ( self::CONTEXT_POST_TYPE_ARCHIVE === $group ) {
			return self::default_title( 'post_type_archive' );
		}

		if ( self::GROUP_TAXONOMY === $group ) {
			return self::default_title( 'term' );
		}

		if ( self::GROUP_POST_TYPE === $group ) {
			return self::default_title( 'singular' );
		}

		return '';
	}

	/**
	 * Which slot describes the request WordPress is answering.
	 *
	 * @return string Context key, or an empty string when no slot applies.
	 */
	public static function context(): string {
		if ( is_404() ) {
			return self::CONTEXT_NOT_FOUND;
		}
		if ( is_search() ) {
			return 'search';
		}
		if ( is_front_page() ) {
			return 'front';
		}
		if ( is_home() ) {
			return 'blog';
		}
		if ( is_singular() ) {
			return self::GROUP_POST_TYPE . '.' . (string) get_post_type();
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();

			return $term instanceof \WP_Term ? self::GROUP_TAXONOMY . '.' . $term->taxonomy : '';
		}
		if ( is_author() ) {
			return 'author';
		}
		if ( is_date() ) {
			return 'date';
		}
		if ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;

			return self::CONTEXT_POST_TYPE_ARCHIVE . '.' . $post_type;
		}

		return '';
	}

	/**
	 * The default template of one kind of context.
	 *
	 * Every string mirrors what `wp_get_document_title()` assembles for the
	 * same request: the object title, then the page number, then the site
	 * title — except on the front page, where core appends the tagline. The
	 * `{page}` placeholder is empty on an unpaged request and its separator
	 * disappears with it (ADR 0011).
	 *
	 * @param string $kind One of front, blog, singular, term, author, date,
	 *                     search, not_found, post_type_archive.
	 */
	private static function default_title( string $kind ): string {
		switch ( $kind ) {
			case 'front':
				return '{sitename} {sep} {page} {sep} {tagline}';
			case 'term':
				return '{term} {sep} {page} {sep} {sitename}';
			case 'author':
				return '{author} {sep} {page} {sep} {sitename}';
			case 'date':
				return '{date} {sep} {page} {sep} {sitename}';
			case 'post_type_archive':
				return '{post_type_plural} {sep} {page} {sep} {sitename}';
			case 'search':
				/* translators: Default title template of the search results page. Keep the {placeholders}: {search} is the search phrase, {sep} the separator, {page} the page number, {sitename} the site title. */
				return __( 'Search results for “{search}” {sep} {page} {sep} {sitename}', 'ostheimer-seo' );
			case self::CONTEXT_NOT_FOUND:
				/* translators: Default title template of the 404 page. Keep the {placeholders}: {sep} is the separator, {sitename} the site title. */
				return __( 'Page not found {sep} {sitename}', 'ostheimer-seo' );
			default:
				return '{title} {sep} {page} {sep} {sitename}';
		}
	}

	/**
	 * Walk the default structure and pull each leaf out of the input.
	 *
	 * The defaults are the schema: only slots that exist in them survive, so
	 * both the sanitizer and the merge drop unknown post types, unknown
	 * taxonomies and unknown keys without listing them twice.
	 *
	 * @param array<string, mixed> $defaults Default structure.
	 * @param array<string, mixed> $input    Values to take over.
	 * @param callable             $leaf     `fn( string $fallback, mixed $value ): string`.
	 * @return array<string, mixed>
	 */
	private static function walk( array $defaults, array $input, callable $leaf ): array {
		$result = array();

		foreach ( $defaults as $key => $default ) {
			$value = $input[ $key ] ?? null;

			if ( is_array( $default ) ) {
				$result[ $key ] = self::walk( $default, is_array( $value ) ? $value : array(), $leaf );

				continue;
			}

			$result[ $key ] = (string) call_user_func( $leaf, (string) $default, $value );
		}

		return $result;
	}
}

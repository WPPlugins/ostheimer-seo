<?php
/**
 * Renders `{placeholder}` templates into plain text.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Templates;

use Native_SEO\Options;
use Native_SEO\Text;

/**
 * Turns a template such as `{title} {sep} {sitename}` into the string that
 * goes into `<title>` or into a meta description.
 *
 * Three ways to get a renderer:
 *
 *     Renderer::current()            // whatever WordPress is answering now
 *     Renderer::for_post( $post )    // a post, without a main query
 *     Renderer::for_term( $term )    // a term, without a main query
 *
 * `for_post()` and `for_term()` exist because the editor preview and the
 * importers have to render a template for an object that is not the current
 * request.
 *
 * Rules (ADR 0007, ADR 0011):
 *
 * - Unknown placeholders render as nothing.
 * - `{sep}` never appears at the start or the end, two separators never touch,
 *   and a separator whose neighbour resolved to nothing disappears with it.
 * - Whitespace is collapsed; the result is plain text, never HTML.
 */
final class Renderer {

	/**
	 * Stand-in for `{sep}` while the template is being assembled.
	 *
	 * A control character (unit separator) that cannot occur in a title,
	 * because the values are run through {@see Text::plain()} first.
	 */
	private const SEPARATOR_MARK = "\x1F";

	/**
	 * The post the placeholders describe, if any.
	 *
	 * @var \WP_Post|null
	 */
	private ?\WP_Post $post = null;

	/**
	 * The term the placeholders describe, if any.
	 *
	 * @var \WP_Term|null
	 */
	private ?\WP_Term $term = null;

	/**
	 * Fixed values instead of resolvers, or null.
	 *
	 * @var array<string, string>|null
	 */
	private ?array $values = null;

	/**
	 * A fixed separator, or null to read the setting.
	 *
	 * @var string|null
	 */
	private ?string $separator = null;

	/**
	 * A renderer for the current request.
	 */
	public static function current(): self {
		return new self();
	}

	/**
	 * A renderer for one post, independent of the main query.
	 *
	 * @param \WP_Post $post The post.
	 */
	public static function for_post( \WP_Post $post ): self {
		$renderer       = new self();
		$renderer->post = $post;

		return $renderer;
	}

	/**
	 * A renderer for one term, independent of the main query.
	 *
	 * @param \WP_Term $term The term.
	 */
	public static function for_term( \WP_Term $term ): self {
		$renderer       = new self();
		$renderer->term = $term;

		return $renderer;
	}

	/**
	 * A renderer over values that are already known.
	 *
	 * Nothing is read from WordPress: every placeholder resolves to the value
	 * given here, and every other one to an empty string. Used by the unit
	 * suite, and by callers that have the facts already.
	 *
	 * @param array<string, string> $values    Placeholder name → value.
	 * @param string|null           $separator Separator, or null to read the setting.
	 */
	public static function for_values( array $values, ?string $separator = null ): self {
		$renderer            = new self();
		$renderer->values    = array_map( 'strval', $values );
		$renderer->separator = $separator;

		return $renderer;
	}

	/**
	 * The post this renderer describes, or the queried one.
	 */
	public function post(): ?\WP_Post {
		if ( $this->post instanceof \WP_Post ) {
			return $this->post;
		}

		if ( null !== $this->values ) {
			return null;
		}

		if ( is_singular() ) {
			$post = get_queried_object();

			return $post instanceof \WP_Post ? $post : null;
		}

		if ( is_home() ) {
			$post = get_post( (int) get_option( 'page_for_posts' ) );

			return $post instanceof \WP_Post ? $post : null;
		}

		return null;
	}

	/**
	 * The term this renderer describes, or the queried one.
	 */
	public function term(): ?\WP_Term {
		if ( $this->term instanceof \WP_Term ) {
			return $this->term;
		}

		if ( null !== $this->values ) {
			return null;
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();

			return $term instanceof \WP_Term ? $term : null;
		}

		return null;
	}

	/**
	 * The separator between the parts of a title.
	 */
	public function separator(): string {
		if ( null !== $this->separator ) {
			return $this->separator;
		}

		$separator = (string) Options::get( 'separator' );

		if ( ! in_array( $separator, Templates::separators(), true ) ) {
			$separator = Templates::DEFAULT_SEPARATOR;
		}

		/**
		 * Filters the separator used for `{sep}`.
		 *
		 * Ostheimer SEO also answers WordPress' own `document_title_separator`
		 * filter with this value, so a theme that reads the core separator
		 * gets the one configured here.
		 *
		 * @since 0.1.0
		 *
		 * @param string   $separator The separator.
		 * @param Renderer $renderer  The renderer asking.
		 */
		return (string) apply_filters( 'native_seo_separator', $separator, $this );
	}

	/**
	 * Render a template.
	 *
	 * @param string $template Template with `{placeholders}`.
	 * @return string Plain text, whitespace collapsed, no dangling separators.
	 */
	public function render( string $template ): string {
		if ( '' === trim( $template ) ) {
			return '';
		}

		$placeholders = $this->placeholders();

		$rendered = preg_replace_callback(
			'/\{([a-z][a-z0-9_]*)\}/i',
			function ( array $matched ) use ( $placeholders ): string {
				$name = strtolower( $matched[1] );

				if ( 'sep' === $name ) {
					return self::SEPARATOR_MARK;
				}

				if ( ! isset( $placeholders[ $name ] ) || ! is_callable( $placeholders[ $name ] ) ) {
					return '';
				}

				return Text::plain( (string) call_user_func( $placeholders[ $name ], $this ) );
			},
			$template
		);

		return $this->join( (string) $rendered );
	}

	/**
	 * Every placeholder this renderer knows, as `name => callable`.
	 *
	 * Each callable receives the renderer and returns a string; the result is
	 * run through {@see Text::plain()}, so a callable may return HTML.
	 *
	 * @return array<string, callable>
	 */
	public function placeholders(): array {
		$placeholders = null !== $this->values ? $this->fixed_placeholders() : $this->resolvers();

		/**
		 * Filters the placeholders a template may use.
		 *
		 * The array maps a placeholder name — without the braces — to a
		 * callable that receives the renderer and returns the value. Adding
		 * `{price}` to every template on the site:
		 *
		 *     add_filter(
		 *         'native_seo_template_placeholders',
		 *         function ( array $placeholders ): array {
		 *             $placeholders['price'] = function ( $renderer ): string {
		 *                 $post = $renderer->post();
		 *
		 *                 return null === $post ? '' : (string) get_post_meta( $post->ID, 'price', true );
		 *             };
		 *
		 *             return $placeholders;
		 *         }
		 *     );
		 *
		 * `{sep}` is not in the array: it is not a value but the joint between
		 * the parts of a title, and it disappears when a neighbour is empty.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, callable> $placeholders Placeholder name → callable.
		 * @param Renderer                $renderer     The renderer asking.
		 */
		$placeholders = (array) apply_filters( 'native_seo_template_placeholders', $placeholders, $this );

		return $placeholders;
	}

	/**
	 * The resolvers of ADR 0007, reading from WordPress.
	 *
	 * @return array<string, callable>
	 */
	private function resolvers(): array {
		return array(
			'title'            => array( $this, 'value_title' ),
			'sitename'         => static fn(): string => (string) get_bloginfo( 'name' ),
			'tagline'          => static fn(): string => (string) get_bloginfo( 'description' ),
			'excerpt'          => array( $this, 'value_excerpt' ),
			'page'             => array( $this, 'value_page' ),
			'date'             => array( $this, 'value_date' ),
			'modified'         => array( $this, 'value_modified' ),
			'author'           => array( $this, 'value_author' ),
			'category'         => array( $this, 'value_category' ),
			'term'             => array( $this, 'value_term' ),
			'search'           => static fn(): string => (string) get_search_query( false ),
			'year'             => static fn(): string => (string) wp_date( 'Y' ),
			'post_type'        => array( $this, 'value_post_type_singular' ),
			'post_type_plural' => array( $this, 'value_post_type_plural' ),
		);
	}

	/**
	 * The same names, answered from the fixed value map.
	 *
	 * @return array<string, callable>
	 */
	private function fixed_placeholders(): array {
		$values       = (array) $this->values;
		$placeholders = array();

		$names = array_unique(
			array_merge(
				array_keys( $this->empty_registry() ),
				array_map( 'strval', array_keys( $values ) )
			)
		);

		foreach ( $names as $name ) {
			$placeholders[ $name ] = static fn(): string => (string) ( $values[ $name ] ?? '' );
		}

		return $placeholders;
	}

	/**
	 * The placeholder names of ADR 0007, without their resolvers.
	 *
	 * @return array<string, string>
	 */
	private function empty_registry(): array {
		return array(
			'title'            => '',
			'sitename'         => '',
			'tagline'          => '',
			'excerpt'          => '',
			'page'             => '',
			'date'             => '',
			'modified'         => '',
			'author'           => '',
			'category'         => '',
			'term'             => '',
			'search'           => '',
			'year'             => '',
			'post_type'        => '',
			'post_type_plural' => '',
		);
	}

	/**
	 * `{title}`: the title of the object the request is about.
	 */
	public function value_title(): string {
		$post = $this->post();
		if ( null !== $post ) {
			return (string) get_the_title( $post );
		}

		$term = $this->term();
		if ( null !== $term ) {
			return $term->name;
		}

		if ( null !== $this->values ) {
			return '';
		}

		if ( is_author() ) {
			return $this->value_author();
		}

		if ( is_post_type_archive() ) {
			return $this->value_post_type_plural();
		}

		if ( is_search() ) {
			return (string) get_search_query( false );
		}

		return (string) get_bloginfo( 'name' );
	}

	/**
	 * `{excerpt}`: the manual excerpt, or the first words of the content.
	 */
	public function value_excerpt(): string {
		$post = $this->post();

		return null === $post ? '' : Text::excerpt( $post );
	}

	/**
	 * `{page}`: "Page 2" on a paged request, nothing otherwise.
	 *
	 * Mirrors `wp_get_document_title()`, which counts both the archive page
	 * (`$paged`) and the page of a post split with `<!--nextpage-->`
	 * (`$page`), and prints nothing on a 404.
	 */
	public function value_page(): string {
		if ( is_404() ) {
			return '';
		}

		$paged = max(
			(int) ( $GLOBALS['paged'] ?? 0 ),
			(int) ( $GLOBALS['page'] ?? 0 ),
			(int) get_query_var( 'paged' ),
			(int) get_query_var( 'page' )
		);

		if ( $paged < 2 ) {
			return '';
		}

		/* translators: %s: page number. */
		return sprintf( __( 'Page %s', 'ostheimer-seo' ), (string) $paged );
	}

	/**
	 * `{date}`: the publish date of a post, or the date a date archive covers.
	 *
	 * The archive formats are the ones `wp_get_document_title()` uses, so a
	 * date archive keeps the title WordPress printed before.
	 */
	public function value_date(): string {
		$post = $this->post();
		if ( null !== $post ) {
			return (string) get_the_date( '', $post );
		}

		if ( null !== $this->values ) {
			return '';
		}

		if ( is_year() ) {
			return (string) get_the_date( _x( 'Y', 'yearly archives date format', 'ostheimer-seo' ) );
		}
		if ( is_month() ) {
			return (string) get_the_date( _x( 'F Y', 'monthly archives date format', 'ostheimer-seo' ) );
		}
		if ( is_day() ) {
			return (string) get_the_date();
		}

		return '';
	}

	/**
	 * `{modified}`: the modification date of a post.
	 */
	public function value_modified(): string {
		$post = $this->post();

		return null === $post ? '' : (string) get_the_modified_date( '', $post );
	}

	/**
	 * `{author}`: the display name of the post's author, or of the archive's.
	 */
	public function value_author(): string {
		$post = $this->post();
		if ( null !== $post ) {
			return (string) get_the_author_meta( 'display_name', (int) $post->post_author );
		}

		if ( null !== $this->values ) {
			return '';
		}

		if ( is_author() ) {
			return (string) get_the_author_meta( 'display_name', get_queried_object_id() );
		}

		return '';
	}

	/**
	 * `{category}`: the first category of the post.
	 */
	public function value_category(): string {
		$post = $this->post();
		if ( null === $post ) {
			return '';
		}

		$primary = \Native_SEO\Primary_Term::get( $post->ID, 'category' );
		$terms   = $primary ? array( $primary ) : get_the_terms( $post, 'category' );

		if ( ! is_array( $terms ) || empty( $terms ) ) {
			return '';
		}

		$first = reset( $terms );

		return $first instanceof \WP_Term ? $first->name : '';
	}

	/**
	 * `{term}`: the name of the term whose archive is being rendered.
	 */
	public function value_term(): string {
		$term = $this->term();

		return null === $term ? '' : $term->name;
	}

	/**
	 * `{post_type}`: the singular label of the post type in context.
	 */
	public function value_post_type_singular(): string {
		$type = $this->post_type_object();

		return null === $type ? '' : (string) $type->labels->singular_name;
	}

	/**
	 * `{post_type_plural}`: the plural label of the post type in context.
	 */
	public function value_post_type_plural(): string {
		$type = $this->post_type_object();

		return null === $type ? '' : (string) $type->labels->name;
	}

	/**
	 * The post type the request is about: the post's, or the archive's.
	 */
	private function post_type_object(): ?\WP_Post_Type {
		$post = $this->post();

		if ( null !== $post ) {
			$type = get_post_type_object( $post->post_type );

			return $type instanceof \WP_Post_Type ? $type : null;
		}

		if ( null !== $this->values || ! is_post_type_archive() ) {
			return null;
		}

		$post_type = get_query_var( 'post_type' );
		$post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;
		$type      = get_post_type_object( $post_type );

		return $type instanceof \WP_Post_Type ? $type : null;
	}

	/**
	 * Join the parts around the separator marks and collapse the whitespace.
	 *
	 * Everything the dangling-separator rule promises happens here: a part
	 * that resolved to nothing takes its separator with it, so a separator
	 * can neither open nor close the result nor stand next to another one.
	 *
	 * @param string $rendered Template with values substituted and `{sep}` marked.
	 */
	private function join( string $rendered ): string {
		$rendered = (string) preg_replace( '/\s+/u', ' ', $rendered );

		$parts = array();
		foreach ( explode( self::SEPARATOR_MARK, $rendered ) as $part ) {
			$part = trim( $part );

			if ( '' !== $part ) {
				$parts[] = $part;
			}
		}

		return trim( implode( ' ' . $this->separator() . ' ', $parts ) );
	}
}

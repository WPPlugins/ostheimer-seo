<?php
/**
 * Open Graph and X (Twitter) card tags.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Frontend;

use Native_SEO\Context;
use Native_SEO\Images;
use Native_SEO\Meta;
use Native_SEO\Options;
use Native_SEO\Text;

/**
 * Prints `<meta property="og:…">` and `<meta name="twitter:card">` on
 * `wp_head`, right after the meta description (ADR 0013).
 *
 * {@see self::assemble()} is the pure part: given already-resolved facts
 * about the request, it decides which tags exist and in what order, with no
 * WordPress call of its own. {@see self::collect()} is the only place that
 * talks to WordPress; it exists so the ordering and omission rules can be
 * unit-tested with plain arrays.
 */
final class Open_Graph {

	/**
	 * Meta property names that are printed with `name=` instead of
	 * `property=`, because they are X Cards, not Open Graph.
	 */
	private const NAME_ATTRIBUTE = array( 'twitter:card' );

	/**
	 * Hook into the front end.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'print_tags' ), 1 );
	}

	/**
	 * Print the tags, unless the request is not a content page.
	 */
	public function print_tags(): void {
		if ( is_feed() || is_embed() || is_robots() || is_trackback() || is_404() ) {
			return;
		}

		$tags = self::assemble( $this->collect() );

		/**
		 * Filters the whole Open Graph / X card tag list before output.
		 *
		 * Keyed by property name; `article:tag` may be a list of strings.
		 * Returning an empty array suppresses all tags.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, string|string[]> $tags The tags, in print order.
		 */
		$tags = (array) apply_filters( 'native_seo_open_graph', $tags );

		if ( empty( $tags ) ) {
			return;
		}

		$this->render( $tags );
	}

	/**
	 * Gather the facts this request needs, from WordPress.
	 *
	 * @return array<string, mixed>
	 */
	private function collect(): array {
		$is_article_context = is_singular() && ! is_front_page();
		$post               = null;

		if ( $is_article_context ) {
			$queried = get_queried_object();
			$post    = $queried instanceof \WP_Post ? $queried : null;
		}

		$is_article = null !== $post && $this->is_article_post_type( $post );

		return array(
			'locale'      => get_locale(),
			'type'        => $is_article_context ? 'article' : 'website',
			'title'       => Context::title(),
			'description' => Context::description(),
			'url'         => Context::current_url(),
			'site_name'   => Text::plain( (string) get_bloginfo( 'name' ) ),
			'image'       => $this->resolve_image( $post ),
			'is_article'  => $is_article,
			'article'     => $is_article ? $this->article_data( $post ) : null,
		);
	}

	/**
	 * Published/modified dates, section and tags of an Article post.
	 *
	 * @param \WP_Post $post The post.
	 * @return array{published: string, modified: string, section: string, tags: string[]}
	 */
	private function article_data( \WP_Post $post ): array {
		$section = '';
		$terms   = get_the_terms( $post, 'category' );
		if ( is_array( $terms ) && ! empty( $terms ) ) {
			$section = Text::plain( (string) reset( $terms )->name );
		}

		$tags      = array();
		$post_tags = get_the_terms( $post, 'post_tag' );
		if ( is_array( $post_tags ) ) {
			foreach ( $post_tags as $term ) {
				$tags[] = Text::plain( (string) $term->name );
			}
		}

		return array(
			'published' => get_the_date( DATE_W3C, $post ),
			'modified'  => get_the_modified_date( DATE_W3C, $post ),
			'section'   => $section,
			'tags'      => $tags,
		);
	}

	/**
	 * Resolve the image for this request, following the precedence of ADR 0013.
	 *
	 * @param \WP_Post|null $post The queried post, when the request is singular content.
	 * @return array<string, mixed>|null
	 */
	private function resolve_image( ?\WP_Post $post ): ?array {
		$source = $this->resolve_image_source( $post );

		/**
		 * Filters the resolved Open Graph image before it is turned into tags.
		 *
		 * @since 0.1.0
		 *
		 * @param int|string|null $source Attachment ID, image URL, or null when nothing was found.
		 */
		$source = apply_filters( 'native_seo_og_image', $source );

		if ( is_int( $source ) && $source > 0 ) {
			return Images::attachment( $source );
		}

		if ( is_string( $source ) && '' !== $source ) {
			return Images::url( $source );
		}

		return null;
	}

	/**
	 * Attachment ID or URL that wins the precedence order, before filtering.
	 *
	 * Singular content: {@see Meta::OG_IMAGE_ID} → {@see Meta::OG_IMAGE_URL} →
	 * featured image → fallback image → site logo. Anything else: fallback
	 * image → site logo.
	 *
	 * @param \WP_Post|null $post The queried post, when the request is singular content.
	 */
	private function resolve_image_source( ?\WP_Post $post ): int|string|null {
		if ( null !== $post ) {
			$meta_id = (int) Meta::get( $post->ID, Meta::OG_IMAGE_ID );
			if ( $meta_id > 0 ) {
				return $meta_id;
			}

			$meta_url = (string) Meta::get( $post->ID, Meta::OG_IMAGE_URL );
			if ( '' !== $meta_url ) {
				return $meta_url;
			}

			$featured = (int) get_post_thumbnail_id( $post );
			if ( $featured > 0 ) {
				return $featured;
			}
		}

		$fallback = (int) Options::get( 'og_fallback_image' );
		if ( $fallback > 0 ) {
			return $fallback;
		}

		$logo = Images::site_logo_id();

		return $logo > 0 ? $logo : null;
	}

	/**
	 * Whether a post's type gets Article-only tags, same filter as the JSON-LD
	 * graph (ADR 0013) so the two never disagree on what an "article" is.
	 *
	 * @param \WP_Post $post The post.
	 */
	private function is_article_post_type( \WP_Post $post ): bool {
		/** This filter is documented in src/Schema/Builder.php. */
		$post_types = (array) apply_filters( 'native_seo_schema_article_post_types', array( 'post' ) );

		return in_array( $post->post_type, $post_types, true );
	}

	/**
	 * Build the ordered tag list from already-resolved facts. Pure: no
	 * WordPress function is called here, so this method is unit-tested with
	 * plain arrays.
	 *
	 * Expected keys of `$data`: `locale` (string), `type` (`website` or
	 * `article`), `title` (string), `description` (string, may be empty),
	 * `url` (string), `site_name` (string), `image` (an array with `url` and
	 * optionally `width`, `height`, `mime`, `alt`, or null), `is_article`
	 * (bool) and `article` (an array with `published`, `modified`, `section`
	 * and `tags`, or null).
	 *
	 * @param array<string, mixed> $data Already-resolved facts about the request.
	 * @return array<string, string|string[]>
	 */
	public static function assemble( array $data ): array {
		$tags = array();

		$tags['og:locale'] = (string) ( $data['locale'] ?? '' );
		$tags['og:type']   = (string) ( $data['type'] ?? 'website' );
		$tags['og:title']  = (string) ( $data['title'] ?? '' );

		$description = (string) ( $data['description'] ?? '' );
		if ( '' !== $description ) {
			$tags['og:description'] = $description;
		}

		$tags['og:url']       = (string) ( $data['url'] ?? '' );
		$tags['og:site_name'] = (string) ( $data['site_name'] ?? '' );

		$image     = is_array( $data['image'] ?? null ) ? $data['image'] : null;
		$has_image = null !== $image && '' !== (string) ( $image['url'] ?? '' );

		if ( $has_image ) {
			$tags['og:image'] = (string) $image['url'];

			if ( ! empty( $image['width'] ) && ! empty( $image['height'] ) ) {
				$tags['og:image:width']  = (string) (int) $image['width'];
				$tags['og:image:height'] = (string) (int) $image['height'];
			}

			if ( ! empty( $image['alt'] ) ) {
				$tags['og:image:alt'] = (string) $image['alt'];
			}

			if ( ! empty( $image['mime'] ) ) {
				$tags['og:image:type'] = (string) $image['mime'];
			}
		}

		if ( ! empty( $data['is_article'] ) && is_array( $data['article'] ?? null ) ) {
			$article = $data['article'];

			if ( ! empty( $article['published'] ) ) {
				$tags['article:published_time'] = (string) $article['published'];
			}

			if ( ! empty( $article['modified'] ) ) {
				$tags['article:modified_time'] = (string) $article['modified'];
			}

			if ( ! empty( $article['section'] ) ) {
				$tags['article:section'] = (string) $article['section'];
			}

			if ( ! empty( $article['tags'] ) && is_array( $article['tags'] ) ) {
				$tags['article:tag'] = array_values( array_map( 'strval', $article['tags'] ) );
			}
		}

		$tags['twitter:card'] = $has_image ? 'summary_large_image' : 'summary';

		return $tags;
	}

	/**
	 * Print the tag list as `<meta>` elements.
	 *
	 * @param array<string, string|string[]> $tags The tag list, already filtered.
	 */
	private function render( array $tags ): void {
		$output = '';

		foreach ( $tags as $property => $value ) {
			$attribute = in_array( $property, self::NAME_ATTRIBUTE, true ) ? 'name' : 'property';

			foreach ( (array) $value as $content ) {
				$content = (string) $content;

				if ( '' === $content ) {
					continue;
				}

				$output .= sprintf(
					'<meta %s="%s" content="%s" />' . "\n",
					esc_attr( $attribute ),
					esc_attr( (string) $property ),
					esc_attr( $content )
				);
			}
		}

		if ( '' === $output ) {
			return;
		}

		echo "\n" . $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value was esc_attr()'d above.
	}
}

<?php
/**
 * Plain-text helpers.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/**
 * Turns WordPress content into the plain strings that meta tags and JSON-LD need.
 */
final class Text {

	/**
	 * Block-level elements and line breaks. Stripping their tags without
	 * putting a space in their place would glue two sentences together.
	 */
	private const BLOCK_TAGS = 'address|article|aside|blockquote|br|dd|div|dl|dt|fieldset|figcaption|figure|footer|form|h[1-6]|header|hr|li|main|nav|ol|p|pre|section|table|tbody|td|tfoot|th|thead|tr|ul';

	/**
	 * Core's media shortcodes. What they enclose is an image, a fallback
	 * player or a caption, not page text, so they go with their content, as
	 * they always did.
	 */
	private const MEDIA_SHORTCODES = array( 'audio', 'caption', 'embed', 'gallery', 'playlist', 'video', 'wp_caption' );

	/**
	 * Strip tags, shortcodes and entities; collapse whitespace.
	 *
	 * @param string $html Any HTML fragment.
	 */
	public static function plain( string $html ): string {
		$text = self::unwrap_shortcodes( $html );
		$text = excerpt_remove_blocks( $text );
		$text = preg_replace( '#</?(?:' . self::BLOCK_TAGS . ')\b[^>]*>#i', ' ', $text ) ?? $text;
		$text = wp_strip_all_tags( $text, true );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '/\s+/u', ' ', $text ) ?? $text;

		return trim( $text );
	}

	/**
	 * Remove registered shortcodes but keep the text they enclose.
	 *
	 * Core's `strip_shortcodes()` drops an enclosing shortcode together with
	 * its content. Page builders such as Avada store a whole page as nested
	 * enclosing shortcodes, so such a page had no plain text at all: no
	 * `{excerpt}`, no word count, no AI draft. Like core, this only touches
	 * registered shortcodes, honours the `strip_shortcodes_tagnames` filter
	 * and turns the escaped `[[tag]]` into the text `[tag]`; core's media
	 * shortcodes still go with their content. A shortcode boundary becomes a
	 * space, because builders put one block after another.
	 *
	 * @param string $content Content with shortcodes.
	 */
	private static function unwrap_shortcodes( string $content ): string {
		global $shortcode_tags;

		if ( ! str_contains( $content, '[' ) || empty( $shortcode_tags ) || ! is_array( $shortcode_tags ) ) {
			return $content;
		}

		preg_match_all( '@\[([^<>&/\[\]\x00-\x20=]++)@', $content, $matches );

		/** This filter is documented in wp-includes/shortcodes.php */
		$tagnames = array_intersect( (array) apply_filters( 'strip_shortcodes_tagnames', array_keys( $shortcode_tags ), $content ), $matches[1] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's own filter with core's arguments, so a site that exempts a shortcode from strip_shortcodes() keeps that choice here.

		if ( empty( $tagnames ) ) {
			return $content;
		}

		/**
		 * Filters the shortcodes that are removed together with their content
		 * when Ostheimer SEO turns content into plain text.
		 *
		 * @param string[] $tags Shortcode names. Default: core's media shortcodes.
		 */
		$dropped = (array) apply_filters( 'native_seo_shortcodes_without_text', self::MEDIA_SHORTCODES );
		$pattern = '/' . get_shortcode_regex( $tagnames ) . '/';
		$unwrap  = static function ( array $tag ) use ( &$unwrap, $pattern, $dropped ): string {
			if ( '[' === $tag[1] && ']' === $tag[6] ) {
				return substr( $tag[0], 1, -1 );
			}

			// Group 5 is the enclosed content, which may hold further shortcodes.
			$text = in_array( $tag[2], $dropped, true ) ? '' : preg_replace_callback( $pattern, $unwrap, $tag[5] );

			return $tag[1] . ' ' . $text . ' ' . $tag[6];
		};

		return (string) preg_replace_callback( $pattern, $unwrap, $content );
	}

	/**
	 * A plain-text excerpt of a post: the manual excerpt if there is one,
	 * otherwise the first words of the content.
	 *
	 * @param \WP_Post $post  The post.
	 * @param int      $words Maximum number of words.
	 */
	public static function excerpt( \WP_Post $post, int $words = 30 ): string {
		if ( '' !== trim( $post->post_excerpt ) ) {
			return self::plain( $post->post_excerpt );
		}

		if ( post_password_required( $post ) ) {
			return '';
		}

		return wp_trim_words( self::plain( $post->post_content ), $words, '…' );
	}

	/**
	 * Count the words in a post's content, Unicode-aware.
	 *
	 * @param \WP_Post $post The post.
	 */
	public static function word_count( \WP_Post $post ): int {
		return (int) preg_match_all( '/\S+/u', self::plain( $post->post_content ) );
	}
}

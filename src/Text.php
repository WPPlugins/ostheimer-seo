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
	 * Strip tags, shortcodes and entities; collapse whitespace.
	 *
	 * @param string $html Any HTML fragment.
	 */
	public static function plain( string $html ): string {
		$text = strip_shortcodes( $html );
		$text = excerpt_remove_blocks( $text );
		$text = preg_replace( '#</?(?:' . self::BLOCK_TAGS . ')\b[^>]*>#i', ' ', $text ) ?? $text;
		$text = wp_strip_all_tags( $text, true );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '/\s+/u', ' ', $text ) ?? $text;

		return trim( $text );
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

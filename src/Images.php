<?php
/**
 * Attachment image resolution shared by the JSON-LD graph and Open Graph tags.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/**
 * Resolves an attachment ID (or a bare URL) into the URL, dimensions, MIME
 * type and alt text that both {@see Schema\Builder} and
 * {@see Frontend\Open_Graph} need, so neither calls `getimagesize()` on a
 * remote URL and neither duplicates the other's lookup.
 */
final class Images {

	/**
	 * URL, dimensions, MIME type and alt text of an attachment's full-size file.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array{id: int, url: string, width?: int, height?: int, mime?: string, alt?: string}|null
	 *         Null when the ID does not resolve to an image.
	 */
	public static function attachment( int $attachment_id ): ?array {
		if ( $attachment_id <= 0 ) {
			return null;
		}

		$src = wp_get_attachment_image_src( $attachment_id, 'full' );
		if ( ! is_array( $src ) || empty( $src[0] ) ) {
			return null;
		}

		$image = array(
			'id'  => $attachment_id,
			'url' => (string) $src[0],
		);

		if ( ! empty( $src[1] ) && ! empty( $src[2] ) ) {
			$image['width']  = (int) $src[1];
			$image['height'] = (int) $src[2];
		}

		$mime = get_post_mime_type( $attachment_id );
		if ( is_string( $mime ) && '' !== $mime ) {
			$image['mime'] = $mime;
		}

		$alt = Text::plain( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
		if ( '' !== $alt ) {
			$image['alt'] = $alt;
		}

		return $image;
	}

	/**
	 * Wrap a bare URL (not a media library attachment) in the same shape,
	 * without dimensions: `getimagesize()` on a remote URL is a request the
	 * plugin does not make.
	 *
	 * @param string $url Image URL.
	 * @return array{url: string}|null Null for an empty URL.
	 */
	public static function url( string $url ): ?array {
		$url = trim( $url );

		return '' !== $url ? array( 'url' => $url ) : null;
	}

	/**
	 * Attachment ID of the site logo: the theme's custom logo, else the site
	 * icon, in that order (the same order {@see Schema\Builder} has always
	 * used). Both come from Appearance → Customize → Site Identity.
	 */
	public static function site_logo_id(): int {
		foreach ( array( (int) get_theme_mod( 'custom_logo' ), (int) get_option( 'site_icon' ) ) as $candidate ) {
			if ( $candidate > 0 && null !== self::attachment( $candidate ) ) {
				return $candidate;
			}
		}

		return 0;
	}

	/**
	 * The site logo, resolved to the same shape as {@see self::attachment()}.
	 *
	 * @return array{id: int, url: string, width?: int, height?: int, mime?: string, alt?: string}|null
	 */
	public static function site_logo(): ?array {
		$id = self::site_logo_id();

		return $id > 0 ? self::attachment( $id ) : null;
	}

	/**
	 * The first non-null image produced by a list of lazy resolvers.
	 *
	 * Callables rather than pre-computed values, so a resolver further down
	 * the precedence order — a database lookup, an attachment fetch — never
	 * runs once an earlier one already won.
	 *
	 * @param array<int, callable(): (array<string, mixed>|null)> $resolvers Precedence order, first wins.
	 * @return array<string, mixed>|null
	 */
	public static function first( array $resolvers ): ?array {
		foreach ( $resolvers as $resolver ) {
			$image = $resolver();

			if ( null !== $image ) {
				return $image;
			}
		}

		return null;
	}
}

<?php
/**
 * Importing the one social image of a post.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

use Native_SEO\Meta;

/**
 * The social image is one value that Ostheimer SEO stores in two keys, an
 * attachment ID (`_native_seo_og_image_id`) or a URL (`_native_seo_og_image_url`),
 * and the front end prefers the ID. What every post import shares: an image
 * in either key counts as existing, and an imported image clears the other
 * key, so an old attachment ID can neither be displaced by an imported URL
 * nor shadow it (review finding on PR #105, issue #107).
 */
final class Social_Image {

	/**
	 * Whether the import has to leave the post's image alone.
	 *
	 * @param int  $post_id   Post ID.
	 * @param bool $overwrite Replace values Ostheimer SEO already has.
	 */
	public static function is_protected( int $post_id, bool $overwrite ): bool {
		return ! $overwrite && ( Meta::has( $post_id, Meta::OG_IMAGE_ID ) || Meta::has( $post_id, Meta::OG_IMAGE_URL ) );
	}

	/**
	 * Store one source image, if the source has a usable one.
	 *
	 * An image ID that is an attachment wins; a URL that belongs to an
	 * attachment of this site becomes that attachment's ID (also when the
	 * source ID is stale); any other URL the plugin can store is kept as a
	 * URL. The key that does not receive the image is cleared, and only once
	 * there is something to store, so an unusable source value never wipes
	 * the existing image.
	 *
	 * @param int    $post_id   Post ID.
	 * @param int    $image_id  Source attachment ID, or 0.
	 * @param string $image_url Source image URL, or ''.
	 * @return int|null 1 when the image was stored, 0 when it was not, null when the source has no usable image.
	 */
	public static function import( int $post_id, int $image_id, string $image_url ): ?int {
		if ( $image_id > 0 && 'attachment' !== get_post_type( $image_id ) ) {
			$image_id = 0;
		}
		if ( $image_id <= 0 && '' !== $image_url ) {
			$image_id = (int) attachment_url_to_postid( $image_url );
		}

		if ( $image_id > 0 ) {
			Meta::set( $post_id, Meta::OG_IMAGE_URL, '' );

			return Meta::set( $post_id, Meta::OG_IMAGE_ID, $image_id ) ? 1 : 0;
		}

		$url = Meta::sanitize_url( $image_url );
		if ( '' !== $url ) {
			Meta::set( $post_id, Meta::OG_IMAGE_ID, 0 );

			return Meta::set( $post_id, Meta::OG_IMAGE_URL, $url ) ? 1 : 0;
		}

		return null;
	}
}

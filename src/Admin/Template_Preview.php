<?php
/** Template previews using the frontend renderer.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Admin;

use Native_SEO\Templates\Renderer;
use Native_SEO\Templates\Templates;

/** Authenticated examples; never save or expose drafts. */
final class Template_Preview {
	/** Register the preview route. */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}
	/** Register endpoint. */
	public function routes(): void {
		register_rest_route(
			'native-seo/v1',
			'/template-preview',
			array(
				'methods'             => 'POST',
				'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ),
				'callback'            => static fn( \WP_REST_Request $request ): array => array( 'text' => self::render( $request['context'], $request['template'], $request['separator'] ) ),
				'args'                => array(
					'context'   => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'template'  => array(
						'type'              => 'string',
						'required'          => true,
						'maxLength'         => 2000,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'separator' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => Templates::separators(),
					),
				),
			)
		);
	}
	/**
	 * Render representative example values, clearly labelled as an example.
	 *
	 * @param string $context Template slot.
	 * @param string $template Unsaved template.
	 * @param string $separator Unsaved separator.
	 */
	public static function render( string $context, string $template, string $separator ): string {
		$values = array(
			'title'    => __( 'A useful article for your readers', 'ostheimer-seo' ),
			'sitename' => get_bloginfo( 'name' ),
			'tagline'  => get_bloginfo( 'description' ),
			'excerpt'  => __( 'A short summary of your content appears here. Individual posts use their own text.', 'ostheimer-seo' ),
			'author'   => __( 'Author name', 'ostheimer-seo' ),
			'category' => __( 'Example category', 'ostheimer-seo' ),
			'term'     => __( 'Example category', 'ostheimer-seo' ),
			'search'   => __( 'Example search', 'ostheimer-seo' ),
			'date'     => wp_date( get_option( 'date_format' ) ),
			'modified' => wp_date( get_option( 'date_format' ) ),
			'year'     => wp_date( 'Y' ),
		);
		if ( str_starts_with( $context, 'post_type.' ) || str_starts_with( $context, 'post_type_archive.' ) ) {
			$type = get_post_type_object( substr( $context, strpos( $context, '.' ) + 1 ) );
			if ( $type ) {
				$values['post_type']        = $type->labels->singular_name;
				$values['post_type_plural'] = $type->labels->name;
			}
		} elseif ( str_starts_with( $context, 'taxonomy.' ) ) {
			$values['title'] = $values['term'];
		} elseif ( in_array( $context, array( 'front', 'blog' ), true ) ) {
			$values['title'] = $values['sitename'];
		}
		return Renderer::for_values( $values, $separator )->render( $template );
	}
}

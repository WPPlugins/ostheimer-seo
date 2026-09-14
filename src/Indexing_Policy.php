<?php
/**
 * Site-wide content indexing policy.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/** Shared content-type restrictions for robots and core sitemaps. */
final class Indexing_Policy {
	/** Register the settings fields. */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'settings' ) );
	}

	/** Add fields to the existing indexing section. */
	public function settings(): void {
		add_settings_field( 'noindex_content', __( 'Content types and taxonomies', 'ostheimer-seo' ), array( $this, 'field' ), Admin\Settings_Page::SLUG, 'native_seo_indexing' );
	}

	/** Render checkboxes with labels from registered WordPress objects. */
	public function field(): void {
		echo '<p class="description">' . esc_html__( 'Selected content types and taxonomy archives are excluded from search results and XML sitemaps.', 'ostheimer-seo' ) . '</p>';
		foreach ( array(
			'noindex_post_types' => get_post_types( array( 'public' => true ), 'objects' ),
			'noindex_taxonomies' => get_taxonomies( array( 'public' => true ), 'objects' ),
		) as $key => $objects ) {
			foreach ( $objects as $name => $object ) {
				echo '<label><input type="checkbox" name="native_seo_settings[' . esc_attr( $key ) . '][]" value="' . esc_attr( $name ) . '" ' . checked( in_array( $name, (array) Options::get( $key ), true ), true, false ) . '> ' . esc_html( $object->labels->name ) . ' (' . esc_html( $name ) . ')</label><br>';
			}
		}
	}
}

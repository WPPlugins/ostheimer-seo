<?php
/**
 * Native taxonomy metadata and primary-term editing.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Admin;

use Native_SEO\Meta;
use Native_SEO\Primary_Term;
use Native_SEO\Term_Meta;

/** Uses the existing WordPress term form and post metaboxes. */
final class Taxonomy_Editor {

	/** Register editor hooks, leaving unrelated admin pages untouched. */
	public function register(): void {
		add_action( 'init', array( $this, 'term_hooks' ), 30 );
		add_action( 'edited_term', array( $this, 'save_term' ) );
		add_action( 'add_meta_boxes', array( $this, 'primary_boxes' ) );
		add_action( 'save_post', array( $this, 'save_primary' ), 20 );
	}

	/** Attach fields only to public, editable taxonomies. */
	public function term_hooks(): void {
		foreach ( get_taxonomies(
			array(
				'public'  => true,
				'show_ui' => true,
			)
		) as $taxonomy ) {
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'fields' ) );
		}
	}

	/**
	 * Fields using the same template and robots syntax as the post editor.
	 *
	 * @param \WP_Term $term Current term.
	 */
	public function fields( \WP_Term $term ): void {
		wp_nonce_field( 'native_seo_term', 'native_seo_term_nonce' );
		$labels = array(
			Meta::TITLE       => __( 'SEO title', 'ostheimer-seo' ),
			Meta::DESCRIPTION => __( 'Meta description', 'ostheimer-seo' ),
			Meta::CANONICAL   => __( 'Canonical URL', 'ostheimer-seo' ),
			Meta::ROBOTS      => __( 'Robots directives', 'ostheimer-seo' ),
		);
		foreach ( $labels as $key => $label ) {
			printf( '<tr class="form-field"><th><label for="%1$s">%2$s</label></th><td>', esc_attr( $key ), esc_html( $label ) );
			if ( Meta::DESCRIPTION === $key ) {
				printf( '<textarea class="large-text" rows="3" id="%1$s" name="native_seo_term[%1$s]">%2$s</textarea>', esc_attr( $key ), esc_textarea( Term_Meta::get( $term->term_id, $key ) ) );
			} else {
				printf( '<input type="%1$s" class="large-text" id="%2$s" name="native_seo_term[%2$s]" value="%3$s">', Meta::CANONICAL === $key ? 'url' : 'text', esc_attr( $key ), esc_attr( Term_Meta::get( $term->term_id, $key ) ) );
			}
			$help = __( 'Leave empty to inherit. Templates may use {term}, {sitename} and {sep}.', 'ostheimer-seo' );
			if ( Meta::CANONICAL === $key ) {
				$help = __( 'Leave empty to use this archive URL.', 'ostheimer-seo' );
			} elseif ( Meta::ROBOTS === $key ) {
				$help = __( 'Leave empty to inherit. Allowed: noindex, index, nofollow, noarchive, noimageindex, nosnippet.', 'ostheimer-seo' );
			}
			echo '<p class="description">' . esc_html( $help ) . '</p></td></tr>';
		}
	}

	/**
	 * Save only fields submitted by this editor with term-specific capability.
	 *
	 * @param int $id Term ID.
	 */
	public function save_term( int $id ): void {
		if ( ! isset( $_POST['native_seo_term_nonce'] ) || ! is_string( $_POST['native_seo_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['native_seo_term_nonce'] ) ), 'native_seo_term' ) || ! current_user_can( 'edit_term', $id ) ) {
			return;
		}
		$values = isset( $_POST['native_seo_term'] ) && is_array( $_POST['native_seo_term'] ) ? wp_unslash( $_POST['native_seo_term'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each registered field is sanitized by Term_Meta::set().
		foreach ( $values as $key => $value ) {
			if ( is_string( $key ) && is_scalar( $value ) ) {
				Term_Meta::set( $id, $key, $value );
			}
		}
	}

	/** Add one primary-term selector box to relevant post types. */
	public function primary_boxes(): void {
		foreach ( get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			)
		) as $type ) {
			foreach ( get_object_taxonomies( $type, 'objects' ) as $taxonomy ) {
				if ( $taxonomy->public && $taxonomy->hierarchical ) {
					add_meta_box( 'native-seo-primary', __( 'Primary terms', 'ostheimer-seo' ), array( $this, 'primary_fields' ), $type, 'side' );
					break;
				}
			}
		}
	}

	/**
	 * Show assigned terms only; the saved selection has its own ownership.
	 *
	 * @param \WP_Post $post Current post.
	 */
	public function primary_fields( \WP_Post $post ): void {
		wp_nonce_field( 'native_seo_primary', 'native_seo_primary_nonce' );
		echo '<p>' . esc_html__( 'Choose the main term used in SEO breadcrumbs and category templates. Save newly assigned terms before selecting them here.', 'ostheimer-seo' ) . '</p>';
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->public || ! $taxonomy->hierarchical ) {
				continue;
			}
			$terms = get_the_terms( $post->ID, $taxonomy->name );
			$key   = Primary_Term::key( $taxonomy->name );
			printf( '<p><label for="%1$s">%2$s</label><br><select id="%1$s" name="native_seo_primary[%3$s]" style="max-width:100%%">', esc_attr( $key ), esc_html( $taxonomy->labels->name ), esc_attr( $taxonomy->name ) );
			echo '<option value="0">' . esc_html__( 'Automatic', 'ostheimer-seo' ) . '</option>';
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				printf( '<option value="%1$d" %2$s>%3$s</option>', (int) $term->term_id, selected( (int) get_post_meta( $post->ID, $key, true ), $term->term_id, false ), esc_html( $term->name ) );
			}
			echo '</select></p>';
		}
	}

	/**
	 * Save validated assignments with a dedicated nonce, preserving absent fields.
	 *
	 * @param int $id Post ID.
	 */
	public function save_primary( int $id ): void {
		if ( ! isset( $_POST['native_seo_primary_nonce'] ) || ! is_string( $_POST['native_seo_primary_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['native_seo_primary_nonce'] ) ), 'native_seo_primary' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
			return;
		}
		$values = isset( $_POST['native_seo_primary'] ) && is_array( $_POST['native_seo_primary'] ) ? array_map( 'absint', wp_unslash( $_POST['native_seo_primary'] ) ) : array();
		foreach ( get_object_taxonomies( get_post_type( $id ), 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->public || ! $taxonomy->hierarchical || ! isset( $values[ $taxonomy->name ] ) ) {
				continue;
			}
			$value = $values[ $taxonomy->name ];
			if ( 0 === $value ) {
				delete_post_meta( $id, Primary_Term::key( $taxonomy->name ) );
			} elseif ( has_term( $value, $taxonomy->name, $id ) ) {
				update_post_meta( $id, Primary_Term::key( $taxonomy->name ), $value );
			}
		}
	}
}

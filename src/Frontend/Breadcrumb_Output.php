<?php
/**
 * Accessible breadcrumb output.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Frontend;

use Native_SEO\Breadcrumbs;
use Native_SEO\Options;

/** Shares the schema trail across block, shortcode and template output. */
final class Breadcrumb_Output {
	/** Register output entry points. */
	public function register(): void {
		add_action( 'init', array( $this, 'block' ) );
		add_shortcode( 'native_seo_breadcrumbs', array( self::class, 'render' ) );
	}

	/** Register a dynamic block backed by readable JavaScript. */
	public function block(): void {
		wp_register_script( 'native-seo-breadcrumbs', plugins_url( 'assets/js/breadcrumbs.js', NATIVE_SEO_FILE ), array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-server-side-render' ), NATIVE_SEO_VERSION, true );
		wp_set_script_translations( 'native-seo-breadcrumbs', 'ostheimer-seo' );
		register_block_type(
			'native-seo/breadcrumbs',
			array(
				'api_version'     => 3,
				'title'           => __( 'Breadcrumbs', 'ostheimer-seo' ),
				'category'        => 'widgets',
				'editor_script'   => 'native-seo-breadcrumbs',
				'render_callback' => array( self::class, 'render_block' ),
				'supports'        => array( 'html' => false ),
			)
		);
	}

	/** Core's authenticated block-renderer request sets the preview post. */
	public static function render_block(): string {
		$post = defined( 'REST_REQUEST' ) && REST_REQUEST ? get_post() : null;
		return self::markup( Breadcrumbs::trail( $post instanceof \WP_Post ? $post : null ) );
	}

	/** Render the same trail that JSON-LD uses. */
	public static function render(): string {
		return self::markup( Breadcrumbs::trail() );
	}

	/**
	 * Escape a shared trail into visible navigation.
	 *
	 * @param array $trail Breadcrumb items.
	 */
	private static function markup( array $trail ): string {
		$last = count( $trail ) - 1;
		$html = '<nav class="native-seo-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'ostheimer-seo' ) . '"><ol>';
		foreach ( $trail as $index => $item ) {
			$html .= '<li>';
			if ( 0 < $index ) {
				$html .= '<span aria-hidden="true">' . esc_html( (string) Options::get( 'separator' ) ) . '</span> ';
			}
			if ( $last === $index ) {
				$html .= '<span aria-current="page">' . esc_html( $item['name'] ) . '</span>';
			} else {
				$html .= '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
			}
			$html .= '</li>';
		}
		$html .= '</ol></nav>';
		/** Filters the escaped breadcrumb markup. */
		$html = (string) apply_filters( 'native_seo_breadcrumbs_markup', $html );

		return wp_kses_post( $html );
	}
}

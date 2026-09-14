<?php
/**
 * Prints the JSON-LD graph into the document head.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Schema;

use Native_SEO\Options;

/**
 * One `<script type="application/ld+json">` per page, containing one `@graph`.
 */
final class Json_Ld {

	/**
	 * Hook into `wp_head`.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'print_graph' ), 1 );
	}

	/**
	 * Print the graph, if the request qualifies.
	 */
	public function print_graph(): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$nodes = ( new Builder() )->build()->nodes();

		/**
		 * Filters the complete list of graph nodes before output.
		 *
		 * @since 0.1.0
		 *
		 * @param array<int, array<string, mixed>> $nodes The nodes.
		 */
		$nodes = (array) apply_filters( 'native_seo_schema_graph', $nodes );
		$nodes = array_values( array_filter( $nodes, 'is_array' ) );

		if ( empty( $nodes ) ) {
			return;
		}

		$data = array(
			'@context' => 'https://schema.org',
			'@graph'   => $nodes,
		);

		$flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$flags |= JSON_PRETTY_PRINT;
		}

		$json = wp_json_encode( $data, $flags );
		if ( ! is_string( $json ) ) {
			return;
		}

		// JSON_HEX_TAG encodes every "<" and ">" as \u003C and \u003E, so the payload cannot close the script element.
		echo "\n" . '<script type="application/ld+json" class="native-seo-schema">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG, see comment above.
	}

	/**
	 * Whether structured data should be printed for this request.
	 */
	private function is_enabled(): bool {
		$enabled = (bool) Options::get( 'schema_enabled' )
			&& ! is_feed()
			&& ! is_embed()
			&& ! is_robots()
			&& ! is_trackback()
			&& ! is_404();

		/**
		 * Filters whether the JSON-LD graph is printed for the current request.
		 *
		 * @since 0.1.0
		 *
		 * @param bool $enabled Whether to print.
		 */
		return (bool) apply_filters( 'native_seo_schema_enabled', $enabled );
	}
}

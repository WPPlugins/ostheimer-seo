<?php
/**
 * Optional IndexNow notifications.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/** Sends public URLs only after explicit administrator opt-in. */
final class IndexNow {
	/**
	 * Unique URLs queued during this request.
	 *
	 * @var array<string, int>
	 */
	private array $urls = array();

	/** Register hooks without doing network work. */
	public function register(): void {
		add_action( 'transition_post_status', array( $this, 'transition' ), 10, 3 );
		add_action( 'shutdown', array( $this, 'send' ) );
		add_action( 'parse_request', array( $this, 'key_file' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
	}

	/** Whether notifications are explicitly enabled on a public site. */
	private function enabled(): bool {
		return (bool) Options::get( 'indexnow_enabled' ) && (bool) get_option( 'blog_public' ) && (bool) apply_filters( 'native_seo_indexnow_enabled', true );
	}

	/** Add the opt-in to the existing settings page. */
	public function settings(): void {
		add_settings_field( 'indexnow_enabled', 'IndexNow', array( $this, 'field' ), Admin\Settings_Page::SLUG, 'native_seo_output' );
	}

	/** Render a clear disclosure beside the opt-in. */
	public function field(): void {
		echo '<label><input type="checkbox" name="native_seo_settings[indexnow_enabled]" value="1" ' . checked( (bool) Options::get( 'indexnow_enabled' ), true, false ) . '> ' . esc_html__( 'Notify search engines through IndexNow', 'ostheimer-seo' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'When enabled, published and updated public URLs, the site hostname and a verification key are sent to api.indexnow.org. No post content is sent. Disabled by default.', 'ostheimer-seo' ) . '</p>';
	}

	/**
	 * Queue a publish/update/removal once per request.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old Previous status.
	 * @param \WP_Post $post Post.
	 */
	public function transition( string $new_status, string $old, \WP_Post $post ): void {
		if ( ! $this->enabled() || ( 'publish' !== $new_status && 'publish' !== $old ) || ! is_post_type_viewable( $post->post_type ) || in_array( $post->post_type, (array) Options::get( 'noindex_post_types' ), true ) || '' !== $post->post_password || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}
		if ( in_array( 'noindex', explode( ',', (string) Meta::get( $post->ID, Meta::ROBOTS ) ), true ) ) {
			return;
		}
		$url = get_permalink( $post );
		if ( is_string( $url ) ) {
			$this->urls[ $url ] = $post->ID;
		}
	}

	/** Send one bounded batch, with an allowlisted fixed endpoint. */
	public function send(): void {
		if ( empty( $this->urls ) || ! $this->enabled() ) {
			return;
		}
		$urls = array();
		foreach ( $this->urls as $url => $post_id ) {
			$post = get_post( $post_id );
			if ( $post instanceof \WP_Post && '' === $post->post_password && ! in_array( 'noindex', explode( ',', (string) Meta::get( $post_id, Meta::ROBOTS ) ), true ) ) {
				$urls[] = $url;
			}
		}
		$this->urls = array();
		$host       = wp_parse_url( home_url(), PHP_URL_HOST );
		$key        = (string) Options::get( 'indexnow_key' );
		if ( ! preg_match( '/^[a-zA-Z0-9-]{8,128}$/', $key ) ) {
			return;
		}
		$urls = (array) apply_filters( 'native_seo_indexnow_urls', $urls );
		$urls = array_values( array_filter( array_unique( $urls ), static fn( $url ): bool => is_string( $url ) && wp_parse_url( $url, PHP_URL_HOST ) === $host && in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) );
		if ( empty( $urls ) ) {
			return;
		}
		wp_remote_post(
			'https://api.indexnow.org/indexnow',
			array(
				'blocking' => false,
				'timeout'  => 2,
				'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'     => wp_json_encode(
					array(
						'host'        => $host,
						'key'         => $key,
						'keyLocation' => home_url( '/' . $key . '.txt' ),
						'urlList'     => array_slice( $urls, 0, 10000 ),
					)
				),
			)
		);
	}

	/** Serve the verification key without writing a public file. */
	public function key_file(): void {
		global $wp;
		$key = (string) Options::get( 'indexnow_key' );
		if ( ! $this->enabled() || '' === $key || $wp->request !== $key . '.txt' ) {
			return;
		}
		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html( $key );
		exit;
	}
}

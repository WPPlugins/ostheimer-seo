<?php
/**
 * Explicit, non-generating OpenRouter key check.
 *
 * @package Native_SEO
 */

namespace Native_SEO\AI;

/** Check authentication without saving credentials or sending article content. */
final class Connection {

	/** Register the administrator-only endpoint. */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/** Cookie authentication includes the WordPress REST nonce check. */
	public function routes(): void {
		register_rest_route(
			'native-seo/v1',
			'/ai-key-test',
			array(
				'methods'             => 'POST',
				'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ),
				'callback'            => array( $this, 'test_key' ),
				'args'                => array(
					'consent' => array(
						'type'     => 'boolean',
						'required' => true,
					),
					'key'     => array(
						'type'              => 'string',
						'default'           => '',
						'maxLength'         => 512,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Verify a newly entered or configured key without performing generation.
	 *
	 * @param \WP_REST_Request $request Explicit administrator request.
	 * @return array|\WP_Error
	 */
	public function test_key( \WP_REST_Request $request ) {
		if ( true !== $request['consent'] ) {
			return new \WP_Error( 'native_seo_key_consent', __( 'Confirm testing the API key with OpenRouter.', 'ostheimer-seo' ), array( 'status' => 400 ) );
		}
		$key = trim( (string) $request['key'] );
		if ( defined( 'NATIVE_SEO_OPENROUTER_KEY' ) || '' === $key ) {
			$key = Generator::key();
		}
		if ( '' === $key ) {
			return new \WP_Error( 'native_seo_key_missing', __( 'Enter an API key before testing.', 'ostheimer-seo' ), array( 'status' => 400 ) );
		}
		$response = wp_remote_get(
			'https://openrouter.ai/api/v1/key',
			array(
				'timeout'             => 20,
				'redirection'         => 0,
				'limit_response_size' => 65536,
				'headers'             => array( 'Authorization' => 'Bearer ' . $key ),
			)
		);
		$code     = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );
		if ( 401 === $code || 403 === $code ) {
			return new \WP_Error( 'native_seo_key_rejected', __( 'OpenRouter rejected this API key. Check the key and try again. The saved key is unchanged.', 'ostheimer-seo' ), array( 'status' => 400 ) );
		}
		$body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body['data'] ?? null ) || ! is_bool( $body['data']['is_free_tier'] ?? null ) ) {
			return new \WP_Error( 'native_seo_key_unavailable', __( 'The key could not be checked right now. Try again. The saved key is unchanged.', 'ostheimer-seo' ), array( 'status' => 502 ) );
		}
		return array( 'valid' => true );
	}
}

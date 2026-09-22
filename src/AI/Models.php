<?php
/**
 * On-demand public OpenRouter model catalogue.
 *
 * @package Native_SEO
 */

namespace Native_SEO\AI;

/** Fetch only after an administrator explicitly requests the catalogue. */
final class Models {
	/** Register the authenticated catalogue endpoint. */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/** A POST with explicit consent prevents incidental page loads from calling out. */
	public function routes(): void {
		register_rest_route(
			'native-seo/v1',
			'/ai-models',
			array(
				'methods'             => 'POST',
				'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ),
				'callback'            => array( $this, 'fetch' ),
				'args'                => array(
					'consent' => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Return public catalogue data, without sending a key or article content.
	 *
	 * @param \WP_REST_Request $request Explicit administrator request.
	 * @return array|\WP_Error
	 */
	public function fetch( \WP_REST_Request $request ) {
		if ( true !== $request['consent'] ) {
			return new \WP_Error( 'native_seo_models_consent', __( 'Confirm loading the model list from OpenRouter.', 'ostheimer-seo' ), array( 'status' => 400 ) );
		}
		$response = wp_remote_get(
			'https://openrouter.ai/api/v1/models',
			array(
				'timeout'             => 20,
				'redirection'         => 0,
				'limit_response_size' => 4 * MB_IN_BYTES,
			)
		);
		$body     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) || ! is_array( $body ) || ! isset( $body['data'] ) || ! is_array( $body['data'] ) ) {
			return self::unavailable();
		}
		$models = self::normalize( $body['data'] );
		return $models ? array( 'models' => $models ) : self::unavailable();
	}

	/** Return a safe error without exposing provider response bodies. */
	private static function unavailable(): \WP_Error {
		return new \WP_Error( 'native_seo_models_unavailable', __( 'The model list could not be loaded. Your selected model is unchanged. Try again or enter a model ID from OpenRouter.', 'ostheimer-seo' ), array( 'status' => 502 ) );
	}

	/**
	 * Keep text models advertising the JSON response format used by generation.
	 *
	 * @param array $catalogue Public API entries, treated as untrusted input.
	 */
	public static function normalize( array $catalogue ): array {
		$models = array();
		foreach ( $catalogue as $model ) {
			if ( ! is_array( $model ) || ! is_string( $model['id'] ?? null ) || ! is_string( $model['name'] ?? null ) || ! self::valid_id( $model['id'] ) || str_ends_with( $model['id'], ':batch' ) ) {
				continue;
			}
			$architecture = $model['architecture'] ?? null;
			$parameters   = $model['supported_parameters'] ?? null;
			if ( ! is_array( $architecture ) || ! is_array( $parameters ) || ! in_array( 'response_format', $parameters, true ) || ! in_array( 'text', (array) ( $architecture['input_modalities'] ?? array() ), true ) || array( 'text' ) !== ( $architecture['output_modalities'] ?? null ) ) {
				continue;
			}
			$pricing                = is_array( $model['pricing'] ?? null ) ? $model['pricing'] : array();
			$models[ $model['id'] ] = array(
				'id'         => $model['id'],
				'name'       => mb_substr( sanitize_text_field( $model['name'] ), 0, 200 ),
				'created'    => is_numeric( $model['created'] ?? null ) ? (int) $model['created'] : 0,
				'prompt'     => self::price( $pricing['prompt'] ?? null ),
				'completion' => self::price( $pricing['completion'] ?? null ),
			);
		}
		$models = array_values( $models );
		usort(
			$models,
			static function ( array $a, array $b ): int {
				$order = $b['created'] <=> $a['created'];
				return 0 !== $order ? $order : strcmp( $a['name'], $b['name'] );
			}
		);
		return $models;
	}

	/**
	 * Accept catalogue IDs and manually entered IDs without guessing a provider.
	 *
	 * @param string $id Model ID.
	 */
	public static function valid_id( string $id ): bool {
		return strlen( $id ) <= 200 && 1 === preg_match( '/^[a-zA-Z0-9~][a-zA-Z0-9._:\/~@+\-]*$/D', $id );
	}

	/**
	 * Normalize per-token USD prices; missing or dynamic prices remain unknown.
	 *
	 * @param mixed $value Provider value.
	 */
	private static function price( $value ): ?float {
		return is_numeric( $value ) && is_finite( (float) $value ) && (float) $value >= 0 ? (float) $value : null;
	}
}

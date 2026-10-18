<?php
/**
 * Where AI drafts are generated: OpenRouter or the WordPress AI Client.
 *
 * @package Native_SEO
 */

namespace Native_SEO\AI;

/**
 * Backend selection and a network-free check of the WordPress AI Client.
 *
 * See ADR 0028. The choice is stored in the existing AI configuration row
 * (ADR 0016) under the key `backend`; configurations saved before it existed
 * have no such key and keep working unchanged.
 */
final class Backend {
	/** Drafts through OpenRouter with the site's own key and model. */
	public const OPENROUTER = 'openrouter';

	/** Drafts through wp_ai_client_prompt() and the provider set up under Settings → Connectors. */
	public const WORDPRESS = 'wordpress';

	/**
	 * Decide the effective backend. Pure: no WordPress state is read here.
	 *
	 * An explicit, stored choice always wins, even when the WordPress AI
	 * Client is gone again (an older WordPress, a removed provider): content
	 * must never silently go to a service the administrator did not choose.
	 * Without a stored choice, a site that already has an OpenRouter key or
	 * already enabled AI keeps OpenRouter, because its consent named
	 * OpenRouter. Only a site with neither starts on the WordPress AI Client,
	 * and only when one is available.
	 *
	 * @param mixed $stored              The stored `backend` value, if any.
	 * @param bool  $wordpress_available Whether the WordPress AI Client has a usable provider.
	 * @param bool  $has_openrouter_key  Whether an OpenRouter key is saved or configured.
	 * @param bool  $enabled             Whether AI suggestions are enabled.
	 */
	public static function resolve( mixed $stored, bool $wordpress_available, bool $has_openrouter_key, bool $enabled ): string {
		if ( self::OPENROUTER === $stored || self::WORDPRESS === $stored ) {
			return $stored;
		}
		if ( $has_openrouter_key || $enabled || ! $wordpress_available ) {
			return self::OPENROUTER;
		}
		return self::WORDPRESS;
	}

	/**
	 * Accept a submitted choice. The WordPress AI Client is accepted when it is
	 * available, or when it is already the stored choice: a provider that
	 * disappears must pause AI drafts, never move them to OpenRouter without an
	 * explicit choice (consent names the service). Everything else means
	 * OpenRouter. Pure.
	 *
	 * @param mixed $submitted           Submitted form value.
	 * @param bool  $wordpress_available Whether the WordPress AI Client has a usable provider.
	 * @param mixed $stored              The backend stored before this submission.
	 */
	public static function sanitize( mixed $submitted, bool $wordpress_available, mixed $stored = null ): string {
		return self::WORDPRESS === $submitted && ( $wordpress_available || self::WORDPRESS === $stored ) ? self::WORDPRESS : self::OPENROUTER;
	}

	/**
	 * Names of the AI providers WordPress can use right now, without a network request.
	 *
	 * Requires the WordPress AI Client (WordPress 7.0 or later), AI support
	 * not switched off (`wp_supports_ai()`), and at least one connector of
	 * type `ai_provider` whose provider is registered with the AI Client and
	 * has credentials, or needs none. Credentials come from Settings →
	 * Connectors, an environment variable or a constant; WordPress validates
	 * a key when it is saved there. Whether a provider's models can produce
	 * this particular prompt is checked at generation time.
	 *
	 * @return string[]
	 */
	public static function wordpress_providers(): array {
		if ( ! function_exists( 'wp_ai_client_prompt' ) || ! function_exists( 'wp_supports_ai' ) || ! function_exists( 'wp_get_connectors' ) || ! class_exists( '\WordPress\AiClient\AiClient' ) || ! wp_supports_ai() ) {
			return array();
		}
		$names = array();
		try {
			$registry = \WordPress\AiClient\AiClient::defaultRegistry();
			foreach ( wp_get_connectors() as $id => $connector ) {
				if ( 'ai_provider' !== ( $connector['type'] ?? '' ) || ! $registry->hasProvider( (string) $id ) ) {
					continue;
				}
				$provider = $registry->getProviderClassName( (string) $id );
				if ( null !== $provider::metadata()->getAuthenticationMethod() && null === $registry->getProviderRequestAuthentication( (string) $id ) ) {
					continue;
				}
				$names[] = sanitize_text_field( (string) $connector['name'] );
			}
		} catch ( \Throwable $e ) {
			return array();
		}
		return array_values( array_filter( $names ) );
	}

	/** Whether the WordPress AI Client has at least one usable provider. */
	public static function wordpress_available(): bool {
		return array() !== self::wordpress_providers();
	}
}

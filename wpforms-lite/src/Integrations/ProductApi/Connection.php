<?php

namespace WPForms\Integrations\ProductApi;

use Throwable;
use WPForms\Integrations\IntegrationInterface;
use WPForms\Vendor\ProductApi\ProductApi;

/**
 * Product API connection.
 *
 * Configures and boots the Product API client once per request, on Lite and on Pro
 * alike, for every feature that talks to Product API.
 *
 * @since 2.0.6
 */
class Connection implements IntegrationInterface {

	/**
	 * Production Product API base URL.
	 *
	 * @since 2.0.6
	 */
	public const API_URL = 'https://wpformsapi.com';

	/**
	 * Plugin slug passed to the client.
	 *
	 * Must be the literal `wpforms`. The Product API builds the site-ownership
	 * verification parameter from the slugified product name, which resolves to
	 * this value, and the client derives the option name, the AJAX action, the
	 * script handle and the JS global from it as well.
	 *
	 * @since 2.0.6
	 */
	public const PLUGIN_SLUG = 'wpforms';

	/**
	 * Whether this request configured and booted the client.
	 *
	 * @since 2.0.6
	 *
	 * @var bool
	 */
	private $is_ready = false;

	/**
	 * Indicate if the integration is allowed to load.
	 *
	 * @since 2.0.6
	 *
	 * @return bool
	 */
	public function allow_load(): bool {

		return class_exists( ProductApi::class );
	}

	/**
	 * Load the integration.
	 *
	 * @since 2.0.6
	 */
	public function load(): void {

		try {
			ProductApi::configure( $this->get_config() )
				->with_events( [ 'log_events_cap' => 'manage_options' ] )
				->boot();

			$this->is_ready = true;
		} catch ( Throwable $e ) {
			// ProductApi::configure() throws when something configured the client first. No
			// feature is worth taking the site down for, so the request continues without it.
			unset( $e );
		}
	}

	/**
	 * Whether the client is configured with this plugin's settings.
	 *
	 * False when the client was configured by something else first, since its
	 * configuration then carries another plugin's URL, slug and license.
	 *
	 * @since 2.0.6
	 *
	 * @return bool
	 */
	public function is_ready(): bool {

		return $this->is_ready;
	}

	/**
	 * Get the client configuration.
	 *
	 * @since 2.0.6
	 *
	 * @return array
	 */
	private function get_config(): array {

		return [
			'api_url'        => $this->get_api_url(),
			'site_url'       => home_url(),
			// Closures, not values: the client reads them when it sends, on shutdown. A
			// value taken here is the state at boot, and on the request where an admin
			// enters the key that state is "no key", so the client refused to send the
			// very event that reports the activation.
			'license_key'    => static function () {

				$key = trim( wpforms_get_license_key() );

				// The API answers a key it cannot use with a 422 instead of registering the site
				// as unlicensed, so a stale or malformed key would keep a Lite site from sending.
				return wpforms_is_license_valid() && preg_match( '/^[0-9a-f]{32}$/i', $key ) ? $key : '';
			},
			'license_valid'  => static function () {

				return wpforms_is_license_valid();
			},
			'is_pro'         => wpforms_is_pro(),
			'user_agent'     => wpforms_get_default_user_agent(),
			'environment'    => wp_get_environment_type(),
			'plugin_slug'    => self::PLUGIN_SLUG,
			'plugin_version' => WPFORMS_VERSION,
		];
	}

	/**
	 * Get the Product API base URL.
	 *
	 * Overridable with a constant so the same build can be pointed at the relay,
	 * at the Product API directly, or at a local stack without a release.
	 *
	 * @since 2.0.6
	 *
	 * @return string
	 */
	private function get_api_url(): string {

		if ( defined( 'WPFORMS_PRODUCT_API_BASE_URL' ) && WPFORMS_PRODUCT_API_BASE_URL ) {
			return untrailingslashit( WPFORMS_PRODUCT_API_BASE_URL );
		}

		return self::API_URL;
	}
}

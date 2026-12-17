<?php

namespace WPForms\Integrations\ProductApi;

use Throwable;
use WP_Error;
use WPForms\Vendor\ProductApi\Auth\HMACAuthStrategy;
use WPForms\Vendor\ProductApi\Auth\SiteRegistration;
use WPForms\Vendor\ProductApi\Http\Response;
use WPForms\Vendor\ProductApi\ProductApi;

/**
 * Base client for a feature's Auth V2 requests to Product API.
 *
 * @since 2.0.6
 */
abstract class Client {

	/**
	 * Site registration arguments.
	 *
	 * @since 2.0.6
	 */
	private const REGISTRATION_ARGS = [
		'include_contact' => false,
	];

	/**
	 * Error code when the Product API client is missing or not configured.
	 *
	 * @since 2.0.6
	 */
	private const UNAVAILABLE_CODE = 'product_api_unavailable';

	/**
	 * Longest error message written to the log, in characters.
	 *
	 * @since 2.0.6
	 */
	private const LOG_MESSAGE_MAX_LENGTH = 500;

	/**
	 * Error code of a site registration refused for its daily attempt limit.
	 *
	 * @since 2.0.6
	 */
	private const REGISTRATION_LIMIT_CODE = 'rate_limit_exceeded';

	/**
	 * Form the request in progress is for, 0 when its payload names none.
	 *
	 * @since 2.0.6
	 *
	 * @var int
	 */
	private $form_id = 0;

	/**
	 * Get the title failed requests are logged under.
	 *
	 * @since 2.0.6
	 *
	 * @return string
	 */
	abstract protected function get_log_title(): string;

	/**
	 * Send a request to Product API.
	 *
	 * @since 2.0.6
	 *
	 * @param string $method  HTTP method, `GET` or `POST`.
	 * @param string $path    Endpoint path.
	 * @param int    $timeout Timeout, in seconds.
	 * @param array  $payload Request body.
	 *
	 * @return array|WP_Error
	 */
	protected function request( string $method, string $path, int $timeout, array $payload = [] ) {

		// Lets a failure be filtered by form in Tools > Logs. A turn names the form at the top, a plan in its `form` object.
		$this->form_id = absint( $payload['form_id'] ?? $payload['form']['id'] ?? 0 );

		if ( ! in_array( $method, [ 'GET', 'POST' ], true ) ) {
			return $this->error( $path, new WP_Error( 'unsupported_method', "Unsupported HTTP method: $method." ) );
		}

		if ( ! $this->is_available() ) {
			return $this->error( $path, new WP_Error( self::UNAVAILABLE_CODE, 'The Product API client is not loaded.' ) );
		}

		try {
			$registered = $this->maybe_register();

			// Not logged: past its daily attempts the vendor refuses without a request, once per visitor call.
			if ( is_wp_error( $registered ) && $registered->get_error_code() === self::REGISTRATION_LIMIT_CODE ) {
				return new WP_Error( self::REGISTRATION_LIMIT_CODE, $registered->get_error_message(), [ 'status' => 0 ] );
			}

			if ( is_wp_error( $registered ) ) {
				return $this->error( $path, $registered );
			}

			$client  = ProductApi::client();
			$request = $method === 'POST' ? $client->post( $path )->json( $payload ) : $client->get( $path );

			foreach ( $this->get_headers() as $name => $value ) {
				$request->header( $name, $value );
			}

			$response = $request
				->auth_strategy( ProductApi::get( HMACAuthStrategy::class ) )
				->timeout( $timeout )
				->send();
		} catch ( Throwable $e ) {
			return $this->error( $path, new WP_Error( self::UNAVAILABLE_CODE, $e->getMessage() ) );
		}

		return $this->parse_response( $path, $response );
	}

	/**
	 * Get the extra headers a request carries.
	 *
	 * @since 2.0.6
	 *
	 * @return array
	 */
	protected function get_headers(): array {

		return [];
	}

	/**
	 * Get the extra site registration arguments.
	 *
	 * @since 2.0.6
	 *
	 * @return array
	 */
	protected function get_registration_args(): array {

		/**
		 * Filters the extra arguments the site sends when it registers with Product API.
		 *
		 * Product API proves a site's ownership by calling it back. A site it cannot reach, such as
		 * a local development site, can send `lite_connect` credentials as the proof instead.
		 *
		 * @since 2.0.6
		 *
		 * @param array $args Extra registration arguments.
		 */
		return (array) apply_filters( 'wpforms_integrations_product_api_client_get_registration_args', [] );
	}

	/**
	 * Get the HTTP statuses of an expected outcome, logged apart from failures.
	 *
	 * @since 2.0.6
	 *
	 * @return array
	 */
	protected function get_expected_statuses(): array {

		return [];
	}

	/**
	 * Get the error codes of an expected outcome whatever the status, logged apart from failures.
	 *
	 * @since 2.0.6
	 *
	 * @return array
	 */
	protected function get_expected_codes(): array {

		return [];
	}

	/**
	 * Get the error data of a failed response.
	 *
	 * @since 2.0.6
	 *
	 * @param Response $response Response.
	 * @param WP_Error $errors   Errors the package read from the response.
	 *
	 * @return array
	 */
	protected function get_failure_data( Response $response, WP_Error $errors ): array {

		return $this->get_data_array( $errors );
	}

	/**
	 * Determine whether the Product API client is loaded and configured by this plugin.
	 *
	 * @since 2.0.6
	 *
	 * @return bool
	 */
	private function is_available(): bool {

		$connection = wpforms()->obj( 'ProductApi\Connection' );

		return class_exists( ProductApi::class ) && $connection instanceof Connection && $connection->is_ready();
	}

	/**
	 * Register the site with Product API unless it already is.
	 *
	 * @since 2.0.6
	 *
	 * @return true|WP_Error
	 */
	private function maybe_register() {

		$registration = ProductApi::get( SiteRegistration::class );

		if ( $registration->is_registered() ) {
			return true;
		}

		$result = $registration->register( array_merge( self::REGISTRATION_ARGS, $this->get_registration_args() ) );

		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Get the response body, or an error for a failed response.
	 *
	 * @since 2.0.6
	 *
	 * @param string            $path     Endpoint path.
	 * @param Response|WP_Error $response Response.
	 *
	 * @return array|WP_Error
	 */
	private function parse_response( string $path, $response ) {

		if ( is_wp_error( $response ) ) {
			return $this->error( $path, $response );
		}

		if ( $response->is_successful() ) {
			$body = $response->get_body();

			return is_array( $body )
				? $body
				: $this->error( $path, new WP_Error( 'invalid_response', 'The response body is not JSON.' ), (int) $response->get_status_code() );
		}

		$status = (int) $response->get_status_code();
		$errors = $response->get_errors();
		$code   = $errors->get_error_code();

		// A response without an error code, such as the throttle's 429, is named by its status.
		if ( $code === 'unknown' || $code === '' ) {
			$code = "http_$status";
		}

		return $this->error(
			$path,
			new WP_Error( $code, $errors->get_error_message(), $this->get_failure_data( $response, $errors ) ),
			$status
		);
	}

	/**
	 * Get the error data as an array, empty when it is anything else.
	 *
	 * @since 2.0.6
	 *
	 * @param WP_Error $error Error.
	 *
	 * @return array
	 */
	private function get_data_array( WP_Error $error ): array {

		$data = $error->get_error_data();

		return is_array( $data ) ? $data : [];
	}

	/**
	 * Log an error and return it with the HTTP status in its data.
	 *
	 * @since 2.0.6
	 *
	 * @param string   $path   Endpoint path.
	 * @param WP_Error $error  Error.
	 * @param int      $status HTTP status, 0 without a response.
	 *
	 * @return WP_Error
	 */
	private function error( string $path, WP_Error $error, int $status = 0 ): WP_Error {

		$code        = (string) $error->get_error_code();
		$data        = $this->get_data_array( $error );
		$is_expected = in_array( $status, $this->get_expected_statuses(), true ) || in_array( $code, $this->get_expected_codes(), true );

		// No request body: it may carry what a visitor typed.
		wpforms_log(
			$this->get_log_title(),
			[
				'path'    => $path,
				'code'    => $code,
				'status'  => $status,
				'message' => mb_substr( $error->get_error_message(), 0, self::LOG_MESSAGE_MAX_LENGTH ),
			],
			[
				'type'    => [ $is_expected ? 'log' : 'error' ],
				'form_id' => $this->form_id,
			]
		);

		return new WP_Error( $code, $error->get_error_message(), array_merge( $data, [ 'status' => $status ] ) );
	}
}

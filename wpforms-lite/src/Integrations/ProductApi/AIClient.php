<?php

namespace WPForms\Integrations\ProductApi;

use WP_Error;
use WPForms\Vendor\ProductApi\Http\Response;

/**
 * Base client for a feature's requests to the Product API AI endpoints.
 *
 * @since 2.0.6
 */
abstract class AIClient extends Client {

	/**
	 * Balance request timeout, in seconds.
	 *
	 * @since 2.0.6
	 */
	private const BALANCE_TIMEOUT = 5;

	/**
	 * HTTP statuses of an expected outcome, spent credits and the throttle.
	 *
	 * @since 2.0.6
	 */
	private const EXPECTED_STATUSES = [ 402, 429 ];

	/**
	 * Request the credit balance.
	 *
	 * @since 2.0.6
	 *
	 * @return array|WP_Error
	 */
	public function balance() {

		return $this->send( 'GET', 'credits', self::BALANCE_TIMEOUT );
	}

	/**
	 * Start the license's starter credits, answering the balance as `balance()` does.
	 *
	 * @since 2.0.6
	 *
	 * @return array|WP_Error
	 */
	public function start() {

		return $this->send( 'POST', 'credits/start', self::BALANCE_TIMEOUT );
	}

	/**
	 * Send a request to a Product API AI endpoint.
	 *
	 * @since 2.0.6
	 *
	 * @param string $method  HTTP method.
	 * @param string $action  Endpoint path after the license type.
	 * @param int    $timeout Timeout, in seconds.
	 * @param array  $payload Request body.
	 *
	 * @return array|WP_Error
	 */
	protected function send( string $method, string $action, int $timeout, array $payload = [] ) {

		return $this->request( $method, $this->get_endpoint( $action ), $timeout, $payload );
	}

	/**
	 * Get the HTTP statuses of an expected outcome.
	 *
	 * @since 2.0.6
	 *
	 * @return array
	 */
	protected function get_expected_statuses(): array {

		return self::EXPECTED_STATUSES;
	}

	/**
	 * Get the error data, with the balance a failed response carries.
	 *
	 * @since 2.0.6
	 *
	 * @param Response $response Response.
	 * @param WP_Error $errors   Errors the package read from the response.
	 *
	 * @return array
	 */
	protected function get_failure_data( Response $response, WP_Error $errors ): array {

		$data = parent::get_failure_data( $response, $errors );
		$body = $response->get_body();

		// A 402 sends `credits` beside `errors`, and the package reads only `errors`.
		if ( is_array( $body ) && isset( $body['credits'] ) && is_array( $body['credits'] ) ) {
			$data['credits'] = $body['credits'];
		}

		return $data;
	}

	/**
	 * Get the endpoint path.
	 *
	 * @since 2.0.6
	 *
	 * @param string $action Endpoint path after the license type.
	 *
	 * @return string
	 */
	private function get_endpoint( string $action ): string {

		return sprintf( '/ai/v1/pro/%s', $action );
	}
}

<?php

namespace WPForms\Emails;

use WP_Error;

/**
 * Logs a notification email that wp_mail() failed to send.
 *
 * @since 2.0.6
 */
class NotificationFailureLogger {

	/**
	 * Notification context: form ID, entry ID, notification ID and name.
	 *
	 * @since 2.0.6
	 *
	 * @var array
	 */
	private $context;

	/**
	 * Error reported by wp_mail() during the send.
	 *
	 * @since 2.0.6
	 *
	 * @var WP_Error|null
	 */
	private $error;

	/**
	 * Constructor.
	 *
	 * @since 2.0.6
	 *
	 * @param array $context Notification context, see get_context().
	 */
	public function __construct( array $context ) {

		$this->context = $context;
	}

	/**
	 * Get the notification context to log a failure with.
	 *
	 * @since 2.0.6
	 *
	 * @param array      $form_data       Form data and settings.
	 * @param int|string $entry_id        Entry ID.
	 * @param int|string $notification_id Notification ID.
	 *
	 * @return array
	 */
	public static function get_context( array $form_data, $entry_id, $notification_id ): array {

		return [
			'form_id'           => (int) ( $form_data['id'] ?? 0 ),
			'entry_id'          => (int) $entry_id,
			'notification_id'   => (string) $notification_id,
			'notification_name' => (string) ( $form_data['settings']['notifications'][ $notification_id ]['notification_name'] ?? '' ),
		];
	}

	/**
	 * Run the given send and log the error wp_mail() reports for it.
	 *
	 * @since 2.0.6
	 *
	 * @param callable $send Callback that sends the email and returns whether it was sent.
	 *
	 * @return bool
	 */
	public function send( callable $send ): bool { // phpcs:ignore WPForms.PHP.HooksMethod.InvalidPlaceForAddingHooks

		$this->error = null;

		add_action( 'wp_mail_failed', [ $this, 'capture_error' ] );

		try {
			$sent = (bool) $send();
		} finally {
			remove_action( 'wp_mail_failed', [ $this, 'capture_error' ] );
		}

		// An email sent from a hook during the send can fail while the notification itself was sent.
		if ( ! $sent && $this->error !== null ) {
			$this->log( $this->error );
		}

		return $sent;
	}

	/**
	 * Keep the first error wp_mail() reports during the send.
	 *
	 * @since 2.0.6
	 *
	 * @param WP_Error|mixed $error Error passed to the wp_mail_failed action.
	 */
	public function capture_error( $error ): void {

		if ( $this->error === null && $error instanceof WP_Error ) {
			$this->error = $error;
		}
	}

	/**
	 * Write the forced log record, without the message body the error data also carries.
	 *
	 * @since 2.0.6
	 *
	 * @param WP_Error $error Error reported by wp_mail().
	 */
	private function log( WP_Error $error ): void {

		$notification_id = $this->context['notification_id'] ?? '';

		// Tasks queued before this context existed, and emails sent outside notifications, carry no ID.
		if ( $notification_id === '' ) {
			return;
		}

		$notification_name = ! empty( $this->context['notification_name'] ) ? $this->context['notification_name'] : __( 'Default Notification', 'wpforms-lite' );
		$error_data        = (array) $error->get_error_data();

		wpforms_log(
			sprintf( /* translators: %1$s - notification ID, %2$s - notification name. */
				__( 'Notification #%1$s ("%2$s") was not sent: the mailer returned an error.', 'wpforms-lite' ),
				$notification_id,
				$notification_name
			),
			[
				'error' => $error->get_error_message(),
				'to'    => $error_data['to'] ?? [],
			],
			[
				'type'    => [ 'entry', 'error' ],
				'parent'  => $this->context['entry_id'] ?? 0,
				'form_id' => $this->context['form_id'] ?? 0,
				'force'   => true,
			]
		);
	}
}

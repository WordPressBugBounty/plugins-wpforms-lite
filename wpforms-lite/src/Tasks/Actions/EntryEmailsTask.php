<?php

namespace WPForms\Tasks\Actions;

use ActionScheduler_Action;
use WPForms\Emails\NotificationFailureLogger;
use WPForms\Tasks\Task;
use WPForms\Tasks\Meta;

/**
 * Class EntryEmailsTask is responsible for defining how to send emails,
 * when the form was submitted.
 *
 * @since 1.5.9
 */
class EntryEmailsTask extends Task {

	/**
	 * Action name for this task.
	 *
	 * @since 1.5.9
	 */
	const ACTION = 'wpforms_process_entry_emails';

	/**
	 * Action Scheduler argument that carries the notification context.
	 *
	 * @since 2.0.6
	 */
	private const CONTEXT_ARG = 'notification';

	/**
	 * Notification context of the task being executed.
	 *
	 * @since 2.0.6
	 *
	 * @var array
	 */
	private static $executing_context = [];

	/**
	 * Notification context to register the task with.
	 *
	 * @since 2.0.6
	 *
	 * @var array
	 */
	private $notification_context = [];

	/**
	 * Class constructor.
	 *
	 * @since 1.5.9
	 */
	public function __construct() {

		parent::__construct( self::ACTION );

		$this->async();
	}

	/**
	 * Set the notification context a failed send is logged with.
	 *
	 * @since 2.0.6
	 *
	 * @param array $context Notification context, see NotificationFailureLogger::get_context().
	 *
	 * @return EntryEmailsTask
	 */
	public function notification_context( array $context ): EntryEmailsTask {

		$this->notification_context = $context;

		return $this;
	}

	/**
	 * Register the action with the notification context in its Action Scheduler arguments.
	 *
	 * The tasks meta row keeps the five values released versions expect, so they still send a task queued by this one.
	 *
	 * @since 2.0.6
	 *
	 * @return null|string Action ID.
	 */
	public function register() { // phpcs:ignore WPForms.PHP.HooksMethod.InvalidPlaceForAddingHooks

		if ( empty( $this->notification_context ) ) {
			return parent::register();
		}

		$add_context = function ( $args ): array {

			$args = (array) $args;

			$args[ self::CONTEXT_ARG ] = $this->notification_context;

			return $args;
		};

		add_filter( 'wpforms_tasks_task_register_async_args', $add_context );

		try {
			return parent::register();
		} finally {
			remove_filter( 'wpforms_tasks_task_register_async_args', $add_context );
		}
	}

	/**
	 * Keep the notification context of the task that starts executing.
	 *
	 * @since 2.0.6
	 *
	 * @param int|mixed                    $action_id Action ID.
	 * @param ActionScheduler_Action|mixed $action    Action Scheduler action object.
	 *
	 * @noinspection PhpUnusedParameterInspection
	 */
	public static function set_executing_context( $action_id, $action ): void {

		self::$executing_context = [];

		if ( ! is_object( $action ) || ! method_exists( $action, 'get_hook' ) || $action->get_hook() !== self::ACTION ) {
			return;
		}

		self::$executing_context = (array) ( $action->get_args()[ self::CONTEXT_ARG ] ?? [] );
	}

	/**
	 * Forget the notification context once the task is executed.
	 *
	 * @since 2.0.6
	 */
	public static function clear_executing_context(): void {

		self::$executing_context = [];
	}

	/**
	 * Get the data from Tasks meta table, check/unpack it and
	 * send the email straight away.
	 *
	 * @since 1.5.9
	 * @since 1.5.9.3 Send immediately instead of calling \WPForms_Process::entry_email() method.
	 *
	 * @param int $meta_id ID for meta information for a task.
	 */
	public static function process( $meta_id ) {

		$task_meta = new Meta();
		$meta      = $task_meta->get( (int) $meta_id );

		// We should actually receive something.
		if ( empty( $meta ) || empty( $meta->data ) ) {
			return;
		}

		// We expect a certain number of params.
		if ( count( $meta->data ) !== 5 ) {
			return;
		}

		// We expect a certain meta data structure for this task.
		list( $to, $subject, $message, $headers, $attachments ) = $meta->data;

		// Let's do this NOW, finally.
		( new NotificationFailureLogger( self::$executing_context ) )->send(
			static function () use ( $to, $subject, $message, $headers, $attachments ) {

				return wp_mail( $to, $subject, $message, $headers, $attachments );
			}
		);
	}
}

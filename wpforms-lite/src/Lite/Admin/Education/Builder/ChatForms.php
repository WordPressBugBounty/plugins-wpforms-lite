<?php

namespace WPForms\Lite\Admin\Education\Builder;

use WPForms\Admin\Education\EducationInterface;
use WPForms\Admin\Education\Helpers as EducationHelpers;

/**
 * Chat Forms education: the Pro default screen with an upgrade modal behind its button.
 *
 * @since 2.0.6
 */
class ChatForms implements EducationInterface {

	/**
	 * Default screen style handle, shared with the Pro builder.
	 *
	 * @since 2.0.6
	 */
	private const HANDLE = 'wpforms-chat-forms-default-screen';

	/**
	 * Indicate if the education feature is allowed to load.
	 *
	 * @since 2.0.6
	 *
	 * @return bool
	 */
	public function allow_load() {

		return wpforms_is_admin_page( 'builder' );
	}

	/**
	 * Init.
	 *
	 * @since 2.0.6
	 */
	public function init() {

		if ( ! $this->allow_load() ) {
			return;
		}

		$this->hooks();
	}

	/**
	 * Register hooks.
	 *
	 * @since 2.0.6
	 */
	private function hooks(): void {

		add_action( 'wpforms_builder_enqueues', [ $this, 'enqueue_assets' ] );
		add_filter( 'wpforms_builder_settings_sections', [ $this, 'register_settings' ], 20 );
		add_action( 'wpforms_form_settings_panel_content', [ $this, 'settings_content' ] );
	}

	/**
	 * Enqueue the default screen styles.
	 *
	 * @since 2.0.6
	 */
	public function enqueue_assets(): void {

		$min = wpforms_get_min_suffix();

		wp_enqueue_style(
			self::HANDLE,
			WPFORMS_PLUGIN_URL . "assets/css/integrations/chat-forms/default-screen$min.css",
			[],
			WPFORMS_VERSION
		);
	}

	/**
	 * Register the Chat Forms settings section.
	 *
	 * @since 2.0.6
	 *
	 * @param array $sections Settings sections.
	 *
	 * @return array
	 */
	public function register_settings( $sections ): array {

		$sections               = (array) $sections;
		$sections['chat_forms'] = esc_html__( 'Chat Forms', 'wpforms-lite' );

		return $sections;
	}

	/**
	 * Output the Chat Forms settings section: the default screen, its button opening the upgrade modal.
	 *
	 * @since 2.0.6
	 */
	public function settings_content(): void {

		echo '<div class="wpforms-panel-content-section wpforms-panel-content-section-chat_forms">';

		printf(
			'<div class="wpforms-panel-content-section-title">%1$s %2$s</div>',
			esc_html__( 'Chat Forms', 'wpforms-lite' ),
			EducationHelpers::get_badge( 'Pro' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo wpforms_render(
			'integrations/chat-forms/builder/default-screen',
			[
				'classes' => [ 'wpforms-btn', 'wpforms-btn-blue', 'wpforms-chat-forms-enable', 'education-modal' ],
				'data'    => [
					'name'        => esc_html__( 'Chat Forms', 'wpforms-lite' ),
					'utm-content' => 'Chat Forms',
				],
			],
			true
		);

		echo '</div>';
	}
}

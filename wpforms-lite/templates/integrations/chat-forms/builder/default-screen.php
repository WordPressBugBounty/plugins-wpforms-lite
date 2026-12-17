<?php
/**
 * Default screen shown on forms that never enabled Chat Mode, and as the Lite education.
 *
 * @since 2.0.6
 *
 * @var array $classes Enable button classes.
 * @var array $data    Enable button data attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wpforms-chat-forms-default-screen">
	<img
		src="<?php echo esc_url( WPFORMS_PLUGIN_URL . 'assets/images/integrations/chat-forms/default-screen.png' ); ?>"
		srcset="<?php echo esc_url( WPFORMS_PLUGIN_URL . 'assets/images/integrations/chat-forms/default-screen@2x.png' ); ?> 2x"
		alt=""
		class="wpforms-chat-forms-default-screen-image"
	>

	<h3 class="wpforms-chat-forms-default-screen-title">
		<?php esc_html_e( 'Present Your Form as an AI-Powered Chat Conversation', 'wpforms-lite' ); ?>
	</h3>

	<div class="wpforms-chat-forms-default-screen-description">
		<?php echo wpforms_render( 'integrations/chat-forms/builder/description', [ 'utm_content' => 'Chat Forms Default Screen Documentation' ], true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>

	<a href="#" <?php echo wpforms_html_attributes( '', $classes, $data ); ?>><?php esc_html_e( 'Enable Chat Mode', 'wpforms-lite' ); ?></a>

	<p class="wpforms-chat-forms-default-screen-note">
		<?php esc_html_e( 'Chat Mode uses AI to read your visitors\' answers, which are sent to our AI provider to be processed. Visitors are told they\'re chatting with an AI assistant, but you\'ll want to mention this in your privacy policy too.', 'wpforms-lite' ); ?>
	</p>
</div>

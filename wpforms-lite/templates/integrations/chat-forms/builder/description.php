<?php
/**
 * Chat Mode description the Settings panel and the default screen share.
 *
 * @since 2.0.6
 *
 * @var string $utm_content UTM content of the Learn More link, which tells the two places apart.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

printf(
	wp_kses( /* translators: %s - link to the WPForms.com documentation article. */
		__( 'Visitors are asked one question at a time in a familiar chat thread, and their answers are mapped back to your existing fields, so entries, notifications, and integrations keep working exactly as they do today. Each field a visitor answers uses one credit. <a href="%s" target="_blank" rel="noopener noreferrer">Learn More</a>', 'wpforms-lite' ),
		[
			'a' => [
				'href'   => [],
				'target' => [],
				'rel'    => [],
			],
		]
	),
	esc_url( wpforms_utm_link( 'https://wpforms.com/docs/using-chat-forms/', 'Builder Settings', $utm_content ) )
);

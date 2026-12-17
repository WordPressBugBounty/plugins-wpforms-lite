<?php

namespace WPForms\Emails;

use WPForms\Vendor\TijsVerkoyen\CssToInlineStyles\CssToInlineStyles;
use WPForms\Helpers\Templates;

/**
 * Styler class inline style email templates.
 *
 * @since 1.5.4
 */
class Styler {

	/**
	 * Longest line RFC 5322 allows, PHPMailer switches the body to quoted-printable above it.
	 *
	 * @since 2.0.6
	 */
	private const MAX_LINE_LENGTH = 998;

	/**
	 * Email message with no styles.
	 *
	 * @since 1.5.4
	 *
	 * @var string
	 */
	protected $email;

	/**
	 * Email style templates names.
	 *
	 * @since 1.5.4
	 *
	 * @var array
	 */
	protected $style_templates;

	/**
	 * Email style overrides.
	 *
	 * @since 1.5.4
	 *
	 * @var array
	 */
	protected $style_overrides;

	/**
	 * Email message with inline styles.
	 *
	 * @since 1.5.4
	 *
	 * @var string
	 */
	protected $styled_email;

	/**
	 * Constructor.
	 *
	 * @since 1.5.4
	 *
	 * @param string $email           Email with no styles.
	 * @param array  $style_templates Email style templates.
	 * @param array  $style_overrides Email style overrides.
	 */
	public function __construct( $email, $style_templates, $style_overrides ) {

		$this->email = $email;

		$this->style_templates = is_array( $style_templates ) ? $style_templates : [];
		$this->style_overrides = is_array( $style_overrides ) ? $style_overrides : [];
	}

	/**
	 * Template style overrides.
	 *
	 * @since 1.5.4
	 *
	 * @return array
	 */
	protected function get_style_overrides() {

		$defaults = Helpers::get_current_template_style_overrides();

		$overrides = \wp_parse_args( $this->style_overrides, $defaults );

		return \apply_filters( 'wpforms_emails_mailer_get_style_overrides', $overrides, $this );
	}

	/**
	 * Locate template name matching styles.
	 *
	 * @since 1.5.4
	 *
	 * @param string $name Template file name part.
	 *
	 * @return string
	 */
	protected function get_styles( $name = 'style' ) {

		if ( ! \array_key_exists( $name, $this->style_templates ) ) {
			return '';
		}

		return Templates::get_html(
			$this->style_templates[ $name ],
			$this->get_style_overrides(),
			true
		);
	}

	/**
	 * Final processing of the template markup.
	 *
	 * @since 1.5.4
	 */
	public function process_markup() {

		$this->styled_email = $this->break_long_lines( ( new CssToInlineStyles() )->convert( $this->email, $this->get_styles() ) );

		// Minified CSS is one line, and a line over 998 characters makes PHPMailer switch the body to quoted-printable.
		$queries = '<style type="text/css">' . str_replace( '}', "}\n", $this->get_styles( 'queries' ) ) . "</style>\n</head>";

		// Inject media queries, CssToInlineStyles strips them.
		$this->styled_email = \str_replace( '</head>', $queries, $this->styled_email );
	}

	/**
	 * Break the lines over the RFC 5322 limit inside start tags: around inline style attributes and in line breaks.
	 *
	 * A field value shares one line with the inline styles of its cell, and with those of a link in it.
	 *
	 * @since 2.0.6
	 *
	 * @param string $html Email markup with inline styles.
	 *
	 * @return string
	 */
	private function break_long_lines( string $html ): string {

		$lines = explode( "\n", $html );

		foreach ( $lines as $index => $line ) {
			if ( strlen( $line ) <= self::MAX_LINE_LENGTH ) {
				continue;
			}

			// A line break inside a start tag is whitespace HTML never renders, in <pre> too.
			$broken = preg_replace( '/(<[a-z][^<>]*?)\s+style="/i', "\$1\nstyle=\"", $line ) ?? $line;
			$broken = preg_replace( '/(style="[^"]*")>/i', "\$1\n>", $broken ) ?? $broken;

			$lines[ $index ] = str_replace( '<br>', "<br\n>", $broken );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Get an email with inline styles.
	 *
	 * @since 1.5.4
	 *
	 * @return string
	 */
	public function get() {

		if ( empty( $this->styled_email ) ) {
			$this->process_markup();
		}

		return $this->styled_email;
	}
}

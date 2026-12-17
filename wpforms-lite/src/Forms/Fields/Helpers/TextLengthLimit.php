<?php

namespace WPForms\Forms\Fields\Helpers;

/**
 * Limit Length resolution of the Single Line Text and Paragraph Text fields, shared with code outside the fields.
 *
 * @since 2.0.6
 */
class TextLengthLimit {

	/**
	 * Get the minimum and the maximum length, 0 for a bound that is not set.
	 *
	 * @since 2.0.6
	 *
	 * @param array $field Field settings.
	 *
	 * @return array Minimum and maximum.
	 */
	public static function get_length_limits( array $field ): array {

		// Bounds saved while the option is off are leftovers, such as the builder's former default Max of 1.
		if ( empty( $field['limit_enabled'] ) ) {
			return [ 0, 0 ];
		}

		$min = ! empty( $field['limit_min'] ) ? absint( $field['limit_min'] ) : 0;
		$max = ! empty( $field['limit_count'] ) ? absint( $field['limit_count'] ) : 0;

		// The builder keeps Min <= Max only for its own edits, so an imported form can still hold a Min above its Max.
		return [ $max > 0 ? min( $min, $max ) : $min, $max ];
	}

	/**
	 * Get the minimum and the maximum length a visitor's value is checked against.
	 *
	 * @since 2.0.6
	 *
	 * @param array $field Field settings.
	 *
	 * @return array Minimum and maximum.
	 */
	public static function get_enforced_length_limits( array $field ): array {

		[ $min, $max ] = self::get_length_limits( $field );

		// The visitor cannot edit a Read-Only or calculated value, and the Address Autocomplete shows no limit,
		// so a minimum there would only block the form.
		if ( ! empty( $field['read_only'] ) || ! empty( $field['calculation_is_enabled'] ) || ! empty( $field['enable_address_autocomplete'] ) ) {
			$min = 0;
		}

		return [ $min, $max ];
	}

	/**
	 * Get the length limit mode.
	 *
	 * @since 2.0.6
	 *
	 * @param array $field Field settings.
	 *
	 * @return string Limit mode, `characters` or `words`.
	 */
	public static function get_length_limit_mode( array $field ): string {

		return ! empty( $field['limit_mode'] ) && sanitize_key( $field['limit_mode'] ) !== 'characters' ? 'words' : 'characters';
	}
}

<?php

namespace WPForms\Forms\Fields\Traits;

/**
 * File methods trait.
 *
 * @since 1.9.8
 */
trait FileMethodsTrait {

	/**
	 * File extensions that are not allowed.
	 *
	 * @since 1.9.8
	 *
	 * @var array
	 */
	private $denylist = [
		'ade',
		'adp',
		'app',
		'asp',
		'bas',
		'bat',
		'cer',
		'cgi',
		'chm',
		'cmd',
		'com',
		'cpl',
		'crt',
		'csh',
		'csr',
		'dll',
		'drv',
		'exe',
		'fxp',
		'flv',
		'hlp',
		'hta',
		'htaccess',
		'htm',
		'html',
		'htpasswd',
		'inf',
		'ins',
		'isp',
		'jar',
		'js',
		'jse',
		'jsp',
		'ksh',
		'lnk',
		'mdb',
		'mde',
		'mdt',
		'mdw',
		'msc',
		'msi',
		'msp',
		'mst',
		'ops',
		'pcd',
		'php',
		'pif',
		'pl',
		'prg',
		'ps1',
		'ps2',
		'py',
		'rb',
		'reg',
		'scr',
		'sct',
		'sh',
		'shb',
		'shs',
		'sys',
		'swf',
		'tmp',
		'torrent',
		'url',
		'vb',
		'vbe',
		'vbs',
		'vbscript',
		'wsc',
		'wsf',
		'wsf',
		'wsh',
		'dfxp',
		'onetmp',
	];

	/**
	 * Get all allowed extensions.
	 * Check against user-entered extensions.
	 *
	 * @since 1.9.8
	 *
	 * @return array
	 */
	protected function get_extensions(): array {

		// Allowed file extensions by default.
		$default_extensions = $this->get_default_extensions();

		// Allowed file extensions.
		$extensions = ! empty( $this->field_data['extensions'] ) ? explode( ',', $this->field_data['extensions'] ) : $default_extensions;

		return wpforms_chain( $extensions )
			->map(
				static function ( $ext ) {

					return strtolower( preg_replace( '/[^A-Za-z0-9_-]/', '', $ext ) );
				}
			)
			->array_filter()
			->array_intersect( $default_extensions )
			->value();
	}

	/**
	 * Determine the max-allowed file size in bytes as per field options.
	 *
	 * @since 1.9.8
	 *
	 * @return int Number of bytes allowed.
	 */
	public function max_file_size(): int {

		if ( ! empty( $this->field_data['max_size'] ) ) {

			// Strip any suffix provided (e.g., M, MB, etc.), which leaves us with the raw MB value.
			$max_size = preg_replace( '/[^0-9.]/', '', $this->field_data['max_size'] );

			// A fraction of a megabyte is rarely a whole number of bytes.
			return (int) round( wpforms_size_to_bytes( $max_size . 'M' ) );
		}

		return (int) wpforms_max_upload( true );
	}

	/**
	 * Determine the min-allowed file size in bytes as per field options.
	 *
	 * @since 2.0.6
	 *
	 * @return int Number of bytes required, 0 when no minimum is set.
	 */
	public function min_file_size(): int {

		if ( empty( $this->field_data['min_size'] ) ) {
			return 0;
		}

		// The builder shows a negative value without its sign, the same way the maximum is read.
		$min_bytes = round( abs( (float) $this->field_data['min_size'] ) * wpforms_size_to_bytes( '1M' ) );

		// A minimum above the maximum would reject every file, so it does not apply.
		if ( $min_bytes <= 0 || $min_bytes > min( wp_max_upload_size(), $this->max_file_size() ) ) {
			return 0;
		}

		return (int) $min_bytes;
	}

	/**
	 * Get the min-allowed file size as shown to the visitor.
	 *
	 * @since 2.0.6
	 *
	 * @return string Size with its unit, e.g. `512 KB`, `1 MB`, `1.5 MB` or `0.99 MB`.
	 */
	public function get_min_file_size_label(): string {

		$bytes = $this->min_file_size();

		// The unit size_format() picks: gigabytes, megabytes, kilobytes or bytes.
		foreach ( [ 3, 2, 1, 0 ] as $power ) {
			$unit = 1024 ** $power;

			if ( $bytes >= $unit ) {
				break;
			}
		}

		if ( $bytes % $unit === 0 ) {
			return size_format( $bytes );
		}

		$megabyte  = wpforms_size_to_bytes( '1M' );
		$megabytes = round( $bytes / $megabyte, 2 );

		// A fraction of every unit reads in megabytes, the unit of the builder option, without a trailing zero.
		return str_replace(
			number_format_i18n( 1 ),
			number_format_i18n( $megabytes, round( $megabytes, 1 ) === $megabytes ? 1 : 2 ),
			size_format( $megabyte )
		);
	}

	/**
	 * Get default extensions supported by WordPress
	 * without those that we manually denylist.
	 *
	 * @since 1.9.8
	 *
	 * @return array
	 */
	protected function get_default_extensions(): array {

		return wpforms_chain( get_allowed_mime_types() )
			->array_keys()
			->implode( '|' )
			->explode( '|' )
			->array_diff( $this->denylist )
			->value();
	}
}

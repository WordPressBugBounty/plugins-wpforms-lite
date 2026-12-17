<?php

namespace WPForms\Migrations;

use WPForms\Integrations\PayPalCommerce\Helpers;

/**
 * Class upgrade for 2.0.6 release.
 *
 * @since 2.0.6
 *
 * @noinspection PhpUnused
 */
class Upgrade2_0_6 extends UpgradeBase {

	/**
	 * Option that earlier releases used as the PayPal Commerce connect lock, suffixed by the mode.
	 *
	 * @since 2.0.6
	 */
	private const PAYPAL_COMMERCE_LOCK_OPTION_NAME = 'wpforms_paypal_commerce_lock_connect_';

	/**
	 * Run upgrade.
	 *
	 * @since 2.0.6
	 *
	 * @return bool Always true: there is nothing to retry when the options are already gone.
	 */
	public function run(): bool {

		$this->delete_paypal_commerce_connect_locks();

		return true;
	}

	/**
	 * Delete the PayPal Commerce connect lock options earlier releases used.
	 *
	 * @since 2.0.6
	 */
	private function delete_paypal_commerce_connect_locks(): void {

		// The connect lock moved to a MySQL named lock; a dead attempt could leave this option behind.
		foreach ( [ Helpers::PRODUCTION, Helpers::SANDBOX ] as $mode ) {
			delete_option( self::PAYPAL_COMMERCE_LOCK_OPTION_NAME . $mode );
		}
	}
}

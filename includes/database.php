<?php

namespace Sublium_WCS\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\database as DB;
use Sublium_WCS\Includes\Controller\Email;

class Database {
	use Traits\Instance;

	private $version     = '1.0.0'; // Updated version
	private $option_name = 'sublium_wcs_db_version';

	private $version_array = array();

	/**
	 *
	 */
	private function __construct() {
		$this->version_array = array();
	}

	public function check_and_update_database() {
		$installed_version = get_option( $this->option_name, false );
		if ( ! $installed_version ) {
			// Option not set, create tables
			$this->create_tables();
		} elseif ( version_compare( $installed_version, $this->version, '<' ) ) {
			// Installed version is lower, run update
			$this->update_database();
		}
	}

	/**
	 * Create the database tables
	 *
	 * @return void
	 */
	private function create_tables() {
		$tables = array(
			new DB\Groupplans(),
			new DB\Plan(),
			new DB\PlanRelations(),
			new DB\Subscriptions(),
			new DB\SubscriptionMeta(),
			new DB\SubscriptionItems(),
			new DB\SubscriptionActivity(),
			new DB\SubscriptionItemsLookup(),
			new DB\SubscriptionDailySummary(),
			new DB\SubscriptionProductReport(),
			new DB\SubscriptionCumulativeSummary(),
			new DB\Subscribers(),
		);

		foreach ( $tables as $table ) {
			$table->create_table();
		}
		// Set mail data on activation
		Email::load_all_available_mails( true );
		update_option( 'sublium_wcs_activation_date', gmdate( 'Y-m-d' ) );
		update_option( $this->option_name, $this->version );
	}

	/**
	 * Update the database tables to the new version
	 *
	 * @param string $old_version
	 *
	 * @return void
	 */
	private function update_database() {
		$db_version = get_option( $this->option_name, '0' );

		foreach ( $this->version_array as $version_number ) {
			if ( version_compare( $db_version, $version_number, '<' ) ) {
				$function_name = 'update_to_' . str_replace( '.', '_', $version_number );
				if ( method_exists( $this, $function_name ) ) {
					$this->$function_name();
				}
			}

			/** Update the option with version */
			update_option( $this->option_name, $this->version );
		}
	}
}

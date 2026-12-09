<?php
/**
 * The file that defines the data migration plugin class
 *
 * @package    Wcsdm
 * @subpackage Legacy/Migrations
 * @since      2.1.10
 * @author     Sofyan Sitorus <sofyansitorus@gmail.com>
 * @link       https://github.com/sofyansitorus/WooCommerce-Shipping-Distance-Matrix
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The data migration plugin class.
 *
 * @since 2.1.10
 */
class Wcsdm_Legacy_Migration_2_0_0 extends Wcsdm_Legacy_Migration {

	/**
	 * Plugin migration data version
	 *
	 * @since 2.1.10
	 *
	 * @return string
	 */
	public static function get_version() {
		return '2.0.0';
	}

	/**
	 * Get options pair data
	 *
	 * @since 2.1.10
	 *
	 * @return array
	 */
	protected function get_options_pair() {
		return array(
			'api_key_browser'    => 'gmaps_api_key',
			'api_key_server'     => 'gmaps_api_key',
			'travel_mode'        => 'gmaps_api_mode',
			'route_restrictions' => 'gmaps_api_avoid',
			'distance_unit'      => 'gmaps_api_units',
			'round_up_distance'  => 'ceil_distance',
		);
	}

	/**
	 * Get migration options keys data to delete
	 *
	 * The 1.x "calc_type" (Progressive Total Cost) option has no 2.x
	 * counterpart, so it is dropped without being mapped to a new option.
	 *
	 * @return array
	 */
	public function get_delete_options() {
		$delete_options = parent::get_delete_options();

		if ( $delete_options ) {
			$delete_options[] = 'calc_type';
		}

		return $delete_options;
	}
}

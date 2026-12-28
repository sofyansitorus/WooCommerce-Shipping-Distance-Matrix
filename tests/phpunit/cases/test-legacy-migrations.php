<?php
/**
 * Legacy shipping settings upgrades.
 *
 * @group legacy-migrations
 */
class Test_Wcsdm_Legacy_Migrations extends Wcsdm_Unit_Test_Case {

	private $instance_id;
	private $settings_key;
	private $version_key;

	private function seed( array $settings, string $version = '2.0.0' ):void {
		$method             = $this->create_method();
		$this->instance_id  = $method->get_instance_id();
		$this->settings_key = $method->get_instance_option_key();
		$this->version_key  = 'wcsdm_data_version_' . $this->instance_id;
		update_option( $this->settings_key, $settings );
		update_option( $this->version_key, $version );
	}

	private function migrate():void {
		new Wcsdm_Legacy_Shipping_Method( $this->instance_id );
	}

	public function test_split_credentials_keep_their_roles_and_second_run_does_not_write():void {
		$rates = array( array( 'max_distance' => '10', 'rate_class_0' => '2' ) );
		$this->seed(
			array(
				'api_key_browser' => 'picker',
				'api_key_server'  => 'calculator',
				'prefered_route'  => 'shortest',
				'table_rates'     => $rates,
			)
		);
		$this->migrate();

		$settings = get_option( $this->settings_key );
		$this->assertSame( 'calculator', $settings['api_key'] );
		$this->assertSame( 'picker', $settings['api_key_picker'] );
		$this->assertSame( 'shortest', $settings['preferred_route'] );
		$this->assertSame( $rates, $settings['table_rates'] );
		$this->assertCount( 4, $settings );
		$this->assertSame( '2.1.0', get_option( $this->version_key ) );

		$fail = function () {
			$this->fail( 'The second run must not attempt to save settings or version.' );
		};
		add_filter( 'pre_update_option_' . $this->settings_key, $fail );
		add_filter( 'pre_update_option_' . $this->version_key, $fail );
		$this->migrate();
		$this->assertSame( $settings, get_option( $this->settings_key ) );
	}

	public function test_conflicting_and_falsey_settings_survive():void {
		$settings = array(
			'api_key_server'  => 'older',
			'api_key'         => 'configured',
			'api_key_picker'  => '',
			'api_key_browser' => 'browser',
			'preferred_route' => '0',
			'prefered_route'  => 'shortest',
		);
		$this->seed( $settings );
		$this->migrate();
		$this->assertSame( $settings, get_option( $this->settings_key ) );
		$this->assertSame( '2.1.0', get_option( $this->version_key ) );
	}

	public function test_deletion_only_removes_redundant_source():void {
		$this->seed( array( 'api_key' => 'same', 'api_key_server' => 'same' ) );
		$this->migrate();
		$this->assertSame( array( 'api_key' => 'same' ), get_option( $this->settings_key ) );
	}

	public function test_chained_migrations_preserve_rounding_cost_and_shared_key_conflicts():void {
		$this->seed(
			array(
				'gmaps_api_key'  => 'shared',
				'api_key_server' => 'dedicated',
				'ceil_distance'  => 'no',
				'calc_type'      => 'per_item',
			),
			'1.4.7'
		);
		$this->migrate();
		$settings = get_option( $this->settings_key );
		$this->assertSame( 'shared', $settings['gmaps_api_key'] );
		$this->assertSame( 'shared', $settings['api_key_picker'] );
		$this->assertSame( 'dedicated', $settings['api_key'] );
		$this->assertSame( 'no', $settings['round_up_distance'] );
		$this->assertSame( 'progressive__per_item', $settings['total_cost_type'] );
		$this->assertSame( '2.1.0', get_option( $this->version_key ) );
	}

	public function test_failed_settings_write_stops_upgrade_and_allows_retry():void {
		$settings = array( 'gmaps_api_key' => 'shared', 'calc_type' => 'custom' );
		$this->seed( $settings, '1.4.7' );
		$reject = static function ( $value, $old ) {
			return $old;
		};
		add_filter( 'pre_update_option_' . $this->settings_key, $reject, 10, 2 );
		$this->migrate();
		remove_filter( 'pre_update_option_' . $this->settings_key, $reject );
		$this->assertSame( '1.4.7', get_option( $this->version_key ) );
		$this->assertSame( $settings, get_option( $this->settings_key ) );

		$this->migrate();
		$this->assertSame( '2.1.0', get_option( $this->version_key ) );
		$stored = get_option( $this->settings_key );
		$this->assertSame( 'shared', $stored['api_key'] );
		$this->assertSame( 'shared', $stored['api_key_picker'] );
		$this->assertSame( 'custom', $stored['calc_type'] );
		$this->assertArrayNotHasKey( 'gmaps_api_key', $stored );
	}

	public function test_failed_version_write_does_not_run_next_step():void {
		$this->seed( array( 'gmaps_api_key' => 'shared' ), '1.4.7' );
		$reject = static function ( $value, $old ) {
			return $old;
		};
		add_filter( 'pre_update_option_' . $this->version_key, $reject, 10, 2 );
		$this->migrate();
		remove_filter( 'pre_update_option_' . $this->version_key, $reject );
		$this->assertSame( '1.4.7', get_option( $this->version_key ) );
		$this->assertSame( 'shared', get_option( $this->settings_key )['api_key_server'] );

		$this->migrate();
		$this->assertSame( 'shared', get_option( $this->settings_key )['api_key'] );
		$this->assertSame( '2.1.0', get_option( $this->version_key ) );
	}

	public function test_missing_settings_do_not_advance_version_or_create_defaults():void {
		$this->seed( array() );
		delete_option( $this->settings_key );
		$this->migrate();
		$this->assertFalse( get_option( $this->settings_key ) );
		$this->assertSame( '2.0.0', get_option( $this->version_key ) );
	}

	public function test_current_instance_with_stale_legacy_marker_is_untouched():void {
		$settings = array(
			'data_version'   => WCSDM_DATA_VERSION,
			'api_key_server' => 'old',
		);
		$this->seed( $settings );
		$this->migrate();
		$this->assertSame( $settings, get_option( $this->settings_key ) );
		$this->assertSame( '2.0.0', get_option( $this->version_key ) );
	}

	/**
	 * @dataProvider calculation_modes
	 */
	public function test_calculation_mode_is_independent_of_rounding( string $mode, string $expected ):void {
		$this->seed( array( 'calc_type' => $mode, 'ceil_distance' => 'yes' ), '1.4.7' );
		$this->migrate();
		$settings = get_option( $this->settings_key );
		$this->assertSame( 'yes', $settings['round_up_distance'] );
		$this->assertSame( $expected, $settings['total_cost_type'] );
		$this->assertArrayNotHasKey( 'calc_type', $settings );
		$this->assertArrayNotHasKey( 'ceil_distance', $settings );
	}

	public static function calculation_modes():array {
		return array(
			array( 'per_order', 'flat__highest' ),
			array( 'per_shipping_class', 'progressive__per_shipping_class' ),
			array( 'per_product', 'progressive__per_product' ),
			array( 'per_item', 'progressive__per_item' ),
		);
	}
}

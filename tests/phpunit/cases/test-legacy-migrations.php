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

		$this->assert_migration_is_idle();
	}

	private function assert_migration_is_idle():void {
		$settings = get_option( $this->settings_key );
		$fail = function () {
			$this->fail( 'The second run must not attempt to save settings or version.' );
		};
		add_filter( 'pre_update_option_' . $this->settings_key, $fail );
		add_filter( 'pre_update_option_' . $this->version_key, $fail );
		$this->migrate();
		remove_filter( 'pre_update_option_' . $this->settings_key, $fail );
		remove_filter( 'pre_update_option_' . $this->version_key, $fail );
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

	public function test_partial_write_cannot_remove_the_only_copy_of_a_key():void {
		$settings = array( 'api_key_server' => 'sample', 'title' => 'A' );
		$this->seed( $settings );
		$strip = static function ( $value ) {
			unset( $value['api_key'] );
			return $value;
		};
		add_filter( 'pre_update_option_' . $this->settings_key, $strip );
		$this->migrate();
		remove_filter( 'pre_update_option_' . $this->settings_key, $strip );
		$this->assertSame( $settings, get_option( $this->settings_key ) );
		$this->assertSame( '2.0.0', get_option( $this->version_key ) );

		$this->migrate();
		$this->assertSame( 'sample', get_option( $this->settings_key )['api_key'] );
		$this->assertSame( '2.1.0', get_option( $this->version_key ) );
		$this->assert_migration_is_idle();
	}

	public function test_intervening_save_stops_the_chain_and_retry_preserves_edits():void {
		$this->seed( array( 'gmaps_api_key' => 'shared', 'title' => 'A' ), '1.4.7' );
		$edit = function ( $old, $version ) {
			if ( '2.0.0' === $version ) {
				$settings            = get_option( $this->settings_key );
				$settings['title']   = 'B';
				$settings['api_key'] = 'merchant';
				update_option( $this->settings_key, $settings );
			}
		};
		add_action( 'update_option_' . $this->version_key, $edit, 10, 2 );
		$this->migrate();
		remove_action( 'update_option_' . $this->version_key, $edit );
		$this->assertSame( 'B', get_option( $this->settings_key )['title'] );
		$this->assertSame( '2.0.0', get_option( $this->version_key ) );

		$this->migrate();
		$stored = get_option( $this->settings_key );
		$this->assertSame( 'merchant', $stored['api_key'] );
		$this->assertSame( 'shared', $stored['api_key_server'] );
		$this->assertSame( 'shared', $stored['api_key_picker'] );
		$this->assertSame( 'B', $stored['title'] );
		$this->assertSame( '2.1.0', get_option( $this->version_key ) );
		$this->assert_migration_is_idle();
	}

	public function test_edit_during_settings_write_is_preserved():void {
		$this->seed( array( 'api_key_server' => 'server', 'title' => 'A' ) );
		$edit = function ( $option ) use ( &$edit ) {
			if ( $option === $this->settings_key ) {
				remove_action( 'update_option', $edit );
				update_option( $option, array( 'api_key_server' => 'server', 'title' => 'B' ) );
			}
		};
		add_action( 'update_option', $edit );
		$this->migrate();
		remove_action( 'update_option', $edit );
		$this->assertSame( 'B', get_option( $this->settings_key )['title'] );
		$this->assertSame( '2.0.0', get_option( $this->version_key ) );
		$this->migrate();
		$this->assertSame( 'B', get_option( $this->settings_key )['title'] );
		$this->assertSame( 'server', get_option( $this->settings_key )['api_key'] );
		$this->assert_migration_is_idle();
	}

	/**
	 * @dataProvider historical_instances
	 */
	public function test_unversioned_checkout_migrates_and_quotes( array $legacy, float $expected ):void {
		$package = $this->fill_cart( array( array( $this->create_product(), 2 ) ) );
		$this->assert_historical_quote( $legacy, $package, $expected );
	}

	/**
	 * @dataProvider legacy_cart_lines
	 */
	public function test_legacy_cart_lines( string $mode, array $quantities, float $expected ):void {
		$product = $this->create_product();
		foreach ( $quantities as $index => $quantity ) {
			// Different engravings keep the same product on separate WooCommerce cart lines.
			WC()->cart->add_to_cart( $product->get_id(), $quantity, 0, array(), array( 'engraving' => 'Name ' . $index ) );
		}

		$package = WC()->cart->get_shipping_packages()[0];
		$this->assertCount( count( $quantities ), $package['contents'] );
		$package['destination'] = array(
			'country'   => 'US',
			'state'     => 'CA',
			'city'      => 'Palo Alto',
			'postcode'  => '94301',
			'address_1' => '100 University Ave',
			'address_2' => '',
		);

		$legacy              = self::historical_instances()['1.4.7'][0];
		$legacy['calc_type'] = $mode;
		$this->assert_historical_quote( $legacy, $package, $expected );
	}

	public static function legacy_cart_lines():array {
		// The fixture rounds to 13 km at 2 per km, plus a single base fee of 3.
		return array(
			'one line'       => array( 'per_item', array( 2 ), 55 ),
			'split evenly'   => array( 'per_item', array( 1, 1 ), 55 ),
			'larger first'   => array( 'per_item', array( 2, 1 ), 81 ),
			'larger last'    => array( 'per_item', array( 1, 2 ), 81 ),
			'per product'    => array( 'per_product', array( 1, 1 ), 29 ),
			'per class'      => array( 'per_shipping_class', array( 1, 1 ), 29 ),
			'per order'      => array( 'per_order', array( 1, 1 ), 29 ),
		);
	}

	private function assert_historical_quote( array $legacy, array $package, float $expected ):void {
		$legacy += array(
			'origin_lat' => '37.42',
			'origin_lng' => '-122.08',
			'title'      => 'Delivery',
		);
		$this->seed( $legacy );
		delete_option( $this->version_key );
		$this->assertFalse( get_option( $this->version_key ) );
		$this->mock_fixture( 'maps.googleapis.com', 'distancematrix/matrix-ok.json' );
		$method = new Wcsdm_Shipping_Method( $this->instance_id );
		$method->calculate_shipping( $package );

		$this->assertSame( '2.1.0', get_option( $this->version_key ) );
		$stored = get_option( $this->settings_key );
		$this->assertSame( 'server', $stored['api_key'] );
		$this->assertSame( $legacy['table_rates'], $stored['table_rates'] );
		$this->assertCount( 1, $method->rates );
		$this->assertEqualsWithDelta( $expected, (float) reset( $method->rates )->get_cost(), 0.01 );
		$this->assertStringContainsString( 'key=server', $this->http_requests[0]['url'] );

		$again = new Wcsdm_Shipping_Method( $this->instance_id );
		$again->calculate_shipping( $package );
		$this->assertSame( $stored, get_option( $this->settings_key ) );
		$this->assertCount( 1, $again->rates );
		$this->assertEqualsWithDelta( $expected, (float) reset( $again->rates )->get_cost(), 0.01 );
	}

	public static function historical_instances():array {
		$instances = array(
			'2.0.8' => array(
				array(
					'api_key_server'    => 'server',
					'api_key_browser'   => 'picker',
					'origin_type'       => 'coordinate',
					'distance_unit'     => 'metric',
					'round_up_distance' => 'yes',
					'table_rates'       => array( array( 'max_distance' => '20', 'rate_class_0' => '2' ) ),
				),
				26.0,
			),
			'1.4.7' => array(
				array(
					'gmaps_api_key'   => 'server',
					'gmaps_api_units' => 'metric',
					'calc_type'       => 'per_item',
					'ceil_distance'   => 'yes',
					'table_rates'     => array(
						20 => array(
							'distance'  => 20,
							'class_0'   => '2',
							'cost_type' => 'per_unit',
							'free'      => 'no',
							'base'      => '3',
						),
					),
				),
				55.0,
			),
		);
		$current = $instances['2.0.8'][0];
		unset( $current['api_key_server'], $current['api_key_browser'] );
		$current['api_key']        = 'server';
		$current['api_key_picker'] = 'picker';
		$instances['2.1 before markers'] = array( $current, 26.0 );

		$flat = $instances['1.4.7'][0];
		$flat['table_rates'][20]['cost_type'] = 'flat';
		$instances['1.x flat with base fee'] = array( $flat, 7.0 );
		$flat['table_rates'][20]['free'] = 'yes_alt';
		$flat['table_rates'][20]['free_min_qty'] = '2';
		$instances['1.x free by quantity'] = array( $flat, 0.0 );

		return $instances;
	}

	public function test_unversioned_incomplete_settings_are_untouched():void {
		$settings = array( 'api_key_server' => 'partial', 'table_rates' => array() );
		$this->seed( $settings );
		delete_option( $this->version_key );
		$method = new Wcsdm_Shipping_Method( $this->instance_id );
		$method->calculate_shipping( $this->fill_cart( array( array( $this->create_product(), 1 ) ) ) );
		$this->assertFalse( get_option( $this->version_key ) );
		$this->assertSame( $settings, get_option( $this->settings_key ) );
		$this->assertEmpty( $method->rates );
	}

	public function test_cleanup_filter_cannot_strip_a_verified_destination():void {
		$this->seed( array( 'api_key_server' => 'server', 'title' => 'A' ) );
		$strip = static function ( $value ) {
			if ( ! isset( $value['api_key_server'] ) ) {
				unset( $value['api_key'] );
			}
			return $value;
		};
		add_filter( 'pre_update_option_' . $this->settings_key, $strip );
		$this->migrate();
		remove_filter( 'pre_update_option_' . $this->settings_key, $strip );
		$stored = get_option( $this->settings_key );
		$this->assertSame( 'server', $stored['api_key_server'] );
		$this->assertSame( 'server', $stored['api_key'] );
		$this->assertSame( '2.0.0', get_option( $this->version_key ) );
		$this->migrate();
		$this->assertArrayNotHasKey( 'api_key_server', get_option( $this->settings_key ) );
		$this->assertSame( 'server', get_option( $this->settings_key )['api_key'] );
		$this->assert_migration_is_idle();
	}

	public function test_checkout_retries_when_first_marker_cannot_be_created():void {
		$settings = self::historical_instances()['1.4.7'][0];
		$settings['origin_lat'] = '37.42';
		$settings['origin_lng'] = '-122.08';
		$package = $this->fill_cart( array( array( $this->create_product(), 1 ) ) );
		$this->seed( $settings );
		delete_option( $this->version_key );
		$this->assertFalse( get_option( $this->version_key ) );
		add_filter( 'pre_update_option_' . $this->version_key, '__return_false' );
		$method = new Wcsdm_Shipping_Method( $this->instance_id );
		$method->calculate_shipping( $package );
		remove_filter( 'pre_update_option_' . $this->version_key, '__return_false' );
		$this->assertFalse( get_option( $this->version_key ) );
		$this->assertSame( 'server', get_option( $this->settings_key )['api_key_server'] );
		$this->mock_fixture( 'maps.googleapis.com', 'distancematrix/matrix-ok.json' );
		$retry = new Wcsdm_Shipping_Method( $this->instance_id );
		$retry->calculate_shipping( $package );
		$this->assertCount( 1, $retry->rates );
		$this->assertSame( '2.1.0', get_option( $this->version_key ) );
		$this->assertSame( 'server', get_option( $this->settings_key )['api_key'] );
		$this->assert_migration_is_idle();
	}
}

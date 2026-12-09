<?php
/**
 * End-to-end tests for Wcsdm_Shipping_Method::calculate_shipping().
 *
 * @group rates
 * @group calculate-shipping
 */
class Test_Wcsdm_Calculate_Shipping extends Wcsdm_Unit_Test_Case {

	/**
	 * Distance (km) the wcsdm_calculate_distance_pre filter will return, or null to let the provider run.
	 *
	 * @var string|null
	 */
	private $fake_km = null;

	public function set_up() {
		parent::set_up();

		$this->fake_km = null;

		add_filter( 'wcsdm_calculate_distance_pre', array( $this, 'fake_distance' ) );
	}

	public function tear_down() {
		remove_filter( 'wcsdm_calculate_distance_pre', array( $this, 'fake_distance' ) );

		parent::tear_down();
	}

	/**
	 * Filter callback that short-circuits the API call.
	 *
	 * @param mixed $pre Pre value.
	 *
	 * @return mixed
	 */
	public function fake_distance( $pre ) {
		if ( null === $this->fake_km ) {
			return $pre;
		}

		return Wcsdm_Calculate_Distance_Result::distance(
			Wcsdm_Distance::from_km( $this->fake_km ),
			Wcsdm_Request_Dispatcher::from_array(
				array(
					'request'  => array(
						'method'  => 'GET',
						'url'     => 'https://example.test/fake-distance',
						'params'  => array(),
						'headers' => array(),
					),
					'response' => array(
						'code'      => 200,
						'headers'   => array(),
						'body'      => '',
						'body_json' => null,
					),
				)
			)
		);
	}

	/**
	 * Run calculate_shipping and return the single rate, or null.
	 *
	 * @param Wcsdm_Shipping_Method $method  Method.
	 * @param array                 $package Package.
	 *
	 * @return WC_Shipping_Rate|null
	 */
	private function rate( Wcsdm_Shipping_Method $method, array $package ):?WC_Shipping_Rate {
		$method->rates = array();
		$method->calculate_shipping( $package );

		$this->assertLessThanOrEqual( 1, count( $method->rates ) );

		return $method->rates ? array_values( $method->rates )[0] : null;
	}

	public function test_min_order_quantity_end_to_end():void {
		$this->fake_km = '4';

		$method = $this->create_method(
			array(
				'table_rates' => array(
					$this->rate_row( 10, 1, array( 'min_order_quantity' => '5', 'title' => 'Bulk' ) ),
					$this->rate_row( 10, 2, array( 'title' => 'Standard' ) ),
				),
			)
		);

		$product = $this->create_product();

		$rate = $this->rate( $method, $this->fill_cart( array( array( $product, 2 ) ) ) );
		$this->assertSame( 'Standard', $rate->get_label() );
		$this->assertEquals( 8, (float) $rate->get_cost() );

		$rate = $this->rate( $method, $this->fill_cart( array( array( $product, 5 ) ) ) );
		$this->assertSame( 'Bulk', $rate->get_label() );
		$this->assertEquals( 4, (float) $rate->get_cost() );
	}

	public function test_no_rate_when_no_row_matches():void {
		$this->fake_km = '50';

		$method = $this->create_method( array( 'table_rates' => array( $this->rate_row( 10, 1 ) ) ) );

		$this->assertNull( $this->rate( $method, $this->fill_cart( array( array( $this->create_product(), 1 ) ) ) ) );
	}

	public function test_round_up_distance_applies_before_matching_and_cost():void {
		$this->fake_km = '5.2';

		$method = $this->create_method(
			array(
				'round_up_distance' => 'yes',
				'table_rates'       => array(
					$this->rate_row( 5, 1, array( 'title' => 'Up to 5' ) ),
					$this->rate_row( 10, 1, array( 'title' => 'Up to 10' ) ),
				),
			)
		);

		$rate = $this->rate( $method, $this->fill_cart( array( array( $this->create_product(), 1 ) ) ) );

		// 5.2 rounds up to 6: skips the 5 km row and costs 6 x 1.
		$this->assertSame( 'Up to 10', $rate->get_label() );
		$this->assertEquals( 6, (float) $rate->get_cost() );
	}

	public function test_no_rate_without_data_version():void {
		$this->fake_km = '1';

		$method = $this->create_method(
			array(
				'data_version' => '',
				'table_rates'  => array( $this->rate_row( 10, 1 ) ),
			)
		);

		$this->assertNull( $this->rate( $method, $this->fill_cart( array( array( $this->create_product(), 1 ) ) ) ) );
	}

	public function test_no_rate_when_destination_only_has_country_and_state():void {
		$this->fake_km = '1';

		$method  = $this->create_method( array( 'table_rates' => array( $this->rate_row( 10, 1 ) ) ) );
		$package = $this->fill_cart( array( array( $this->create_product(), 1 ) ) );

		$package['destination'] = array(
			'country'   => 'US',
			'state'     => 'CA',
			'postcode'  => '',
			'city'      => '',
			'address_1' => '',
			'address_2' => '',
		);

		$this->assertNull( $this->rate( $method, $package ) );
	}

	public function test_no_rate_with_invalid_origin():void {
		$this->fake_km = '1';

		$method = $this->create_method(
			array(
				'origin_lat'  => '',
				'table_rates' => array( $this->rate_row( 10, 1 ) ),
			)
		);

		$this->assertNull( $this->rate( $method, $this->fill_cart( array( array( $this->create_product(), 1 ) ) ) ) );
	}

	public function test_google_fixture_end_to_end():void {
		$this->mock_fixture( 'routes.googleapis.com', 'google/route-ok.json' );

		$method = $this->create_method(
			array(
				'api_provider' => 'google',
				'table_rates'  => array( $this->rate_row( 20, 1 ) ),
			)
		);

		$rate = $this->rate( $method, $this->fill_cart( array( array( $this->create_product(), 1 ) ) ) );

		// 12345 m = 12.345 km x 1 per km.
		$this->assertNotNull( $rate );
		$this->assertEqualsWithDelta( 12.345, (float) $rate->get_cost(), 0.01 );
	}

	public function test_provider_error_gives_no_rate():void {
		$this->mock_fixture( 'routes.googleapis.com', 'google/error-invalid-key.json', 400 );

		$method = $this->create_method( array( 'table_rates' => array( $this->rate_row( 20, 1 ) ) ) );

		$this->assertNull( $this->rate( $method, $this->fill_cart( array( array( $this->create_product(), 1 ) ) ) ) );
	}
}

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

	public function test_shipping_tax_status_respects_instance_setting():void {
		$this->fake_km = '10';
		$package       = $this->fill_cart( array( array( $this->create_product(), 1 ) ) );
		$settings      = array( 'table_rates' => array( $this->rate_row( 100, 2 ) ) );

		// Supply a 10% shipping tax without depending on the store's tax tables.
		add_filter( 'pre_option_woocommerce_calc_taxes', static function () {
			return 'yes';
		} );
		add_filter( 'woocommerce_calc_shipping_tax', static function ( $taxes, $price ) {
			return array( 1 => $price * 0.1 );
		}, 10, 2 );

		foreach ( array( 'default' => 2, 'none' => 0, 'taxable' => 2 ) as $status => $expected_tax ) {
			if ( 'default' !== $status ) {
				$settings['tax_status'] = $status;
			}

			$rate = $this->rate( $this->create_method( $settings ), $package );
			$this->assertNotNull( $rate );
			$this->assertEqualsWithDelta( $expected_tax, array_sum( $rate->get_taxes() ), 0.0001, $status );
			if ( method_exists( $rate, 'get_tax_status' ) ) {
				$this->assertSame( 'default' === $status ? 'taxable' : $status, $rate->get_tax_status() );
			}
		}
	}

	/**
	 * @group blocks
	 * @dataProvider store_api_requests
	 */
	public function test_store_api_streetless_rates( string $route ):void {
		$this->fake_km = '4';
		$method        = $this->create_method(
			array(
				'checkout_fields_required_address_1' => 'yes',
				'checkout_fields_required_address_2' => 'yes',
				'table_rates'                        => array( $this->rate_row( 10, 2 ) ),
			)
		);
		$package = $this->fill_cart( array( array( $this->create_product(), 1 ) ), array( 'address_1' => '' ) );
		$body    = array( 'shipping_address' => $package['destination'] );
		$server  = new WP_REST_Server();
		$path    = 'checkout' === $route ? '/wc/store/v99/checkout' : '/wc/store/v99/cart/update-customer';

		// Use the real REST dispatcher with a rate calculation in place of customer updates.
		$server->register_route(
			'wc/store/v99',
			$path,
			array(
				'methods'     => 'POST',
				'allow_batch' => array( 'v1' => true ),
				'callback'    => function ( $request ) use ( $method, $package ) {
					$package['destination'] = $request['shipping_address'];
					$rate                   = $this->rate( $method, $package );
					return $rate ? (float) $rate->get_cost() : false;
				},
			)
		);

		$full_update = $body + array( 'billing_address' => $package['destination'] );
		if ( 'batch' === $route ) {
			$server->register_route(
				'wc/store/v99',
				'/wc/store/v99/batch',
				array(
					'methods'  => 'POST',
					'callback' => array( $server, 'serve_batch_request_v1' ),
				)
			);
			$request = new WP_REST_Request( 'POST', '/wc/store/v99/batch' );
			$request->set_body_params(
				array(
					'requests' => array(
						array( 'path' => $path, 'body' => $full_update ),
						array( 'path' => $path, 'body' => $body ),
						array( 'path' => $path, 'body' => $full_update ),
					),
				)
			);
			$responses = $server->dispatch( $request )->get_data()['responses'];
			$this->assertSame( array( false, 8.0, false ), array_column( $responses, 'body' ) );
		} elseif ( 'checkout' === $route ) {
			$request = new WP_REST_Request( 'POST', $path );
			$request->set_body_params( $body );
			$this->assertFalse( $server->dispatch( $request )->get_data() );
		} else {
			$request = new WP_REST_Request( 'POST', $path );
			$request->set_body_params( $body );
			$this->assertSame( 8.0, $server->dispatch( $request )->get_data() );
			$body['shipping_address']['city'] = '';
			$request->set_body_params( $body );
			$this->assertFalse( $server->dispatch( $request )->get_data() );
		}

		$this->assertNull( $this->rate( $method, $package ) );
	}

	public static function store_api_requests():array {
		return array(
			array( 'cart/update-customer' ),
			array( 'batch' ),
			array( 'checkout' ),
		);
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

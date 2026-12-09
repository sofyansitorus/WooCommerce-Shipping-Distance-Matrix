<?php
/**
 * Shared helpers for WooReer tests.
 *
 * @package Wcsdm\Tests
 */

/**
 * Base test case with helpers for shipping method instances, carts and mocked HTTP.
 */
abstract class Wcsdm_Unit_Test_Case extends WP_UnitTestCase {

	/**
	 * Requests captured by the HTTP mock, in order.
	 *
	 * @var array[]
	 */
	protected $http_requests = array();

	/**
	 * Queued HTTP responses, matched by URL substring.
	 *
	 * @var array[]
	 */
	protected $http_responses = array();

	/**
	 * Set up each test.
	 */
	public function set_up() {
		parent::set_up();

		$this->http_requests  = array();
		$this->http_responses = array();

		add_filter( 'pre_http_request', array( $this, 'mock_http_request' ), 10, 3 );

		// Rule callbacks read the global cart, so make sure it exists and is empty.
		if ( ! WC()->cart ) {
			wc_load_cart();
		}

		WC()->cart->empty_cart();
	}

	/**
	 * Tear down each test.
	 */
	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http_request' ), 10 );

		WC()->cart->empty_cart();

		parent::tear_down();
	}

	/**
	 * Create a shipping zone with a WooReer method and return the configured method.
	 *
	 * @param array $settings Instance settings, merged over sensible defaults.
	 *
	 * @return Wcsdm_Shipping_Method
	 */
	protected function create_method( array $settings = array() ):Wcsdm_Shipping_Method {
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'Test zone ' . wp_generate_password( 6, false ) );
		$zone->save();

		$instance_id = $zone->add_shipping_method( WCSDM_METHOD_ID );

		$defaults = array(
			'data_version'    => WCSDM_DATA_VERSION,
			'title'           => 'WooReer',
			'distance_unit'   => 'km',
			'total_cost_type' => 'flat__highest',
			'origin_lat'      => (string) WCSDM_TEST_ORIGIN_LAT,
			'origin_lng'      => (string) WCSDM_TEST_ORIGIN_LNG,
			'api_provider'    => 'google',
			'google_api_key'  => 'test-google-key',
			'table_rates'     => array(),
		);

		update_option( 'woocommerce_' . WCSDM_METHOD_ID . '_' . $instance_id . '_settings', array_merge( $defaults, $settings ) );

		return new Wcsdm_Shipping_Method( $instance_id );
	}

	/**
	 * Build a table rate row. Unset keys fall back to the rate field defaults.
	 *
	 * @param float|int $max_distance Max distance rule.
	 * @param float|int $rate         Cost per distance unit (rate_class_0).
	 * @param array     $extra        Extra row values (rules, class rates, overrides).
	 *
	 * @return array
	 */
	protected function rate_row( $max_distance, $rate, array $extra = array() ):array {
		return array_merge(
			array(
				'max_distance' => (string) $max_distance,
				'rate_class_0' => (string) $rate,
			),
			$extra
		);
	}

	/**
	 * Create a saved simple product that needs shipping.
	 *
	 * @param float|int $price             Regular price.
	 * @param int       $shipping_class_id Shipping class term ID, 0 for none.
	 *
	 * @return WC_Product_Simple
	 */
	protected function create_product( $price = 10, int $shipping_class_id = 0 ):WC_Product_Simple {
		$product = new WC_Product_Simple();
		$product->set_name( 'Test product ' . wp_generate_password( 6, false ) );
		$product->set_regular_price( (string) $price );
		$product->set_virtual( false );

		if ( $shipping_class_id ) {
			$product->set_shipping_class_id( $shipping_class_id );
		}

		$product->save();

		return $product;
	}

	/**
	 * Create a product shipping class and return its term ID.
	 *
	 * @param string $slug Shipping class slug.
	 *
	 * @return int
	 */
	protected function create_shipping_class( string $slug ):int {
		$term = wp_insert_term( ucfirst( $slug ), 'product_shipping_class', array( 'slug' => $slug ) );

		// WC caches the class list; per-class rate fields are built from it when a method is constructed.
		WC()->shipping()->shipping_classes = array();

		return (int) $term['term_id'];
	}

	/**
	 * Add products to the global cart and return the shipping package for it.
	 *
	 * @param array $items List of array( WC_Product, quantity ).
	 * @param array $destination Package destination address.
	 *
	 * @return array
	 */
	protected function fill_cart( array $items, array $destination = array() ):array {
		WC()->cart->empty_cart();

		foreach ( $items as $item ) {
			list( $product, $quantity ) = $item;
			WC()->cart->add_to_cart( $product->get_id(), $quantity );
		}

		WC()->cart->calculate_totals();

		$contents = array();

		foreach ( WC()->cart->get_cart() as $key => $cart_item ) {
			$contents[ $key ] = $cart_item;
		}

		return array(
			'contents'      => $contents,
			'contents_cost' => (float) WC()->cart->get_subtotal(),
			'destination'   => array_merge(
				array(
					'country'   => 'US',
					'state'     => 'CA',
					'postcode'  => '94301',
					'city'      => 'Palo Alto',
					'address_1' => '100 University Ave',
					'address_2' => '',
				),
				$destination
			),
		);
	}

	/**
	 * Call a private or protected method.
	 *
	 * @param object $object Object.
	 * @param string $method Method name.
	 * @param array  $args   Arguments.
	 *
	 * @return mixed
	 */
	protected function call_private( $object, string $method, array $args = array() ) {
		$reflection = new ReflectionMethod( $object, $method );
		$reflection->setAccessible( true );

		return $reflection->invokeArgs( $object, $args );
	}

	/**
	 * Queue a mocked HTTP response for requests whose URL contains $url_part.
	 *
	 * @param string $url_part Substring of the request URL.
	 * @param string $body     Response body.
	 * @param int    $code     HTTP status code.
	 */
	protected function mock_response( string $url_part, string $body, int $code = 200 ):void {
		$this->http_responses[] = array(
			'url_part' => $url_part,
			'body'     => $body,
			'code'     => $code,
		);
	}

	/**
	 * Queue a mocked HTTP response from a fixture file under tests/phpunit/fixtures.
	 *
	 * @param string $url_part Substring of the request URL.
	 * @param string $fixture  Fixture path relative to the fixtures folder.
	 * @param int    $code     HTTP status code.
	 */
	protected function mock_fixture( string $url_part, string $fixture, int $code = 200 ):void {
		$path = WCSDM_TESTS_DIR . '/fixtures/' . $fixture;

		$this->assertFileExists( $path );

		$this->mock_response( $url_part, file_get_contents( $path ), $code ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	/**
	 * Filter callback for pre_http_request. Never lets a request reach the network.
	 *
	 * @param false|array $pre  Preempted response.
	 * @param array       $args Request args.
	 * @param string      $url  Request URL.
	 *
	 * @return array|WP_Error
	 */
	public function mock_http_request( $pre, $args, $url ) {
		$this->http_requests[] = array(
			'url'  => $url,
			'args' => $args,
		);

		foreach ( $this->http_responses as $response ) {
			if ( false !== strpos( $url, $response['url_part'] ) ) {
				return array(
					'headers'  => array( 'content-type' => 'application/json' ),
					'body'     => $response['body'],
					'response' => array(
						'code'    => $response['code'],
						'message' => get_status_header_desc( $response['code'] ),
					),
					'cookies'  => array(),
					'filename' => null,
				);
			}
		}

		return new WP_Error( 'wcsdm_test_unmocked_request', 'Unmocked HTTP request: ' . $url );
	}
}

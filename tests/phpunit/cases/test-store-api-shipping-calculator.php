<?php
/**
 * Tests for Store API (Cart and Checkout blocks) shipping calculator detection.
 *
 * @group blocks
 */
class Test_Wcsdm_Store_API_Shipping_Calculator extends WP_UnitTestCase {

	/**
	 * Shipping address as the block shipping calculator sends it.
	 *
	 * @return array
	 */
	private function shipping_address():array {
		return array(
			'country'  => 'US',
			'state'    => 'CA',
			'city'     => 'Mountain View',
			'postcode' => '94043',
		);
	}

	/**
	 * Build a Store API batch request.
	 *
	 * @param array  $requests Batch items.
	 * @param string $route    Batch route.
	 *
	 * @return WP_REST_Request
	 */
	private function batch_request( array $requests, string $route = '/wc/store/v1/batch' ):WP_REST_Request {
		$request = new WP_REST_Request( 'POST', $route );
		$request->set_body_params( array( 'requests' => $requests ) );

		return $request;
	}

	/**
	 * Batch payloads and whether each is a shipping calculator request.
	 *
	 * @return array
	 */
	public function data_batch_requests():array {
		$address = array(
			'country'  => 'US',
			'city'     => 'Mountain View',
			'postcode' => '94043',
		);

		return array(
			'update-customer, shipping only'           => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/update-customer',
						'body'   => array( 'shipping_address' => $address ),
					),
				),
				true,
			),
			'update-customer, shipping and billing'    => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/update-customer',
						'body'   => array(
							'shipping_address' => $address,
							'billing_address'  => $address,
						),
					),
				),
				false,
			),
			'update-customer, billing only'            => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/update-customer',
						'body'   => array( 'billing_address' => $address ),
					),
				),
				false,
			),
			'update-customer, empty shipping address'  => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/update-customer',
						'body'   => array( 'shipping_address' => array() ),
					),
				),
				false,
			),
			'update-customer, no body'                 => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/update-customer',
					),
				),
				false,
			),
			'select-shipping-rate'                     => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/select-shipping-rate',
						'body'   => array(
							'package_id' => 0,
							'rate_id'    => 'wcsdm:1',
						),
					),
				),
				true,
			),
			'select-shipping-rate, query string'       => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/select-shipping-rate?_locale=user',
					),
				),
				true,
			),
			'unversioned route'                        => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/cart/update-customer',
						'body'   => array( 'shipping_address' => $address ),
					),
				),
				true,
			),
			'calculator item after another item'       => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/add-item',
						'body'   => array( 'id' => 1 ),
					),
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/update-customer',
						'body'   => array( 'shipping_address' => $address ),
					),
				),
				true,
			),
			'other cart route'                         => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/wc/store/v1/cart/add-item',
						'body'   => array( 'shipping_address' => $address ),
					),
				),
				false,
			),
			'lookalike route suffix'                   => array(
				array(
					array(
						'method' => 'POST',
						'path'   => '/my-plugin/v1/wc/store/v1/cart/update-customer',
						'body'   => array( 'shipping_address' => $address ),
					),
				),
				false,
			),
			'item without path'                        => array(
				array(
					array(
						'method' => 'POST',
						'body'   => array( 'shipping_address' => $address ),
					),
				),
				false,
			),
			'non-string path and non-array items'      => array(
				array(
					'not-an-array',
					null,
					array( 'path' => array( '/wc/store/v1/cart/select-shipping-rate' ) ),
					array(
						'path' => '/wc/store/v1/cart/update-customer',
						'body' => 'shipping_address',
					),
				),
				false,
			),
			'non-array shipping address'               => array(
				array(
					array(
						'path' => '/wc/store/v1/cart/update-customer',
						'body' => array( 'shipping_address' => 'Mountain View' ),
					),
				),
				false,
			),
			'empty batch'                              => array( array(), false ),
		);
	}

	/**
	 * The calculator is detected from the batch body, whichever page sent it.
	 *
	 * @dataProvider data_batch_requests
	 *
	 * @param array $requests Batch items.
	 * @param bool  $expected Expected result.
	 */
	public function test_batch_request_detection( array $requests, bool $expected ):void {
		$this->assertSame( $expected, Wcsdm::is_store_api_shipping_calculator_request( $this->batch_request( $requests ) ) );
	}

	/**
	 * The unversioned batch route is recognised too.
	 */
	public function test_unversioned_batch_route():void {
		$request = $this->batch_request(
			array(
				array( 'path' => '/wc/store/v1/cart/select-shipping-rate' ),
			),
			'/wc/store/batch/'
		);

		$this->assertTrue( Wcsdm::is_store_api_shipping_calculator_request( $request ) );
	}

	/**
	 * A batch request whose "requests" param is not an array is ignored.
	 */
	public function test_batch_with_malformed_requests_param():void {
		$request = new WP_REST_Request( 'POST', '/wc/store/v1/batch' );
		$request->set_body_params( array( 'requests' => 'cart/select-shipping-rate' ) );

		$this->assertFalse( Wcsdm::is_store_api_shipping_calculator_request( $request ) );

		$request = new WP_REST_Request( 'POST', '/wc/store/v1/batch' );

		$this->assertFalse( Wcsdm::is_store_api_shipping_calculator_request( $request ) );
	}

	/**
	 * Store API sub-requests (or direct calls) are detected from their own params.
	 */
	public function test_direct_request_detection():void {
		$request = new WP_REST_Request( 'POST', '/wc/store/v1/cart/update-customer' );
		$request->set_body_params( array( 'shipping_address' => $this->shipping_address() ) );
		$this->assertTrue( Wcsdm::is_store_api_shipping_calculator_request( $request ) );

		$request->set_param( 'billing_address', $this->shipping_address() );
		$this->assertFalse( Wcsdm::is_store_api_shipping_calculator_request( $request ) );

		$request = new WP_REST_Request( 'POST', '/wc/store/v1/cart/select-shipping-rate' );
		$this->assertTrue( Wcsdm::is_store_api_shipping_calculator_request( $request ) );

		$request = new WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
		$request->set_body_params( array( 'shipping_address' => $this->shipping_address() ) );
		$this->assertFalse( Wcsdm::is_store_api_shipping_calculator_request( $request ) );

		$request = new WP_REST_Request( 'GET', '/wp/v2/posts' );
		$this->assertFalse( Wcsdm::is_store_api_shipping_calculator_request( $request ) );
	}

	/**
	 * The Referer header plays no part: a cart Referer alone does not relax validation,
	 * and a calculator request from the Checkout page (or with no Referer) does.
	 */
	public function test_referer_is_ignored():void {
		$request = $this->batch_request(
			array(
				array(
					'path' => '/wc/store/v1/cart/update-customer',
					'body' => array(
						'shipping_address' => $this->shipping_address(),
						'billing_address'  => $this->shipping_address(),
					),
				),
			)
		);
		$request->set_header( 'referer', wc_get_cart_url() );
		$this->assertFalse( Wcsdm::is_store_api_shipping_calculator_request( $request ) );

		$request = $this->batch_request(
			array(
				array(
					'path' => '/wc/store/v1/cart/update-customer',
					'body' => array( 'shipping_address' => $this->shipping_address() ),
				),
			)
		);
		$request->set_header( 'referer', wc_get_checkout_url() );
		$this->assertTrue( Wcsdm::is_store_api_shipping_calculator_request( $request ) );

		$request->remove_header( 'referer' );
		$this->assertTrue( Wcsdm::is_store_api_shipping_calculator_request( $request ) );
	}

	/**
	 * The result can be overridden with a filter.
	 */
	public function test_detection_filter():void {
		$request = new WP_REST_Request( 'POST', '/wc/store/v1/cart/select-shipping-rate' );

		add_filter( 'wcsdm_is_store_api_shipping_calculator_request', '__return_false' );

		$this->assertFalse( Wcsdm::is_store_api_shipping_calculator_request( $request ) );
	}

	/**
	 * The rest_pre_dispatch handler relaxes address line validation only for the calculator.
	 */
	public function test_rest_pre_dispatch_relaxes_address_lines_for_calculator():void {
		$this->assertNotFalse( has_filter( 'rest_pre_dispatch', array( Wcsdm::get_instance(), 'maybe_skip_address_fields_validation' ) ) );

		$server = rest_get_server();

		$request = $this->batch_request(
			array(
				array(
					'path' => '/wc/store/v1/cart/update-customer',
					'body' => array(
						'shipping_address' => $this->shipping_address(),
						'billing_address'  => $this->shipping_address(),
					),
				),
			)
		);

		$this->assertNull( Wcsdm::get_instance()->maybe_skip_address_fields_validation( null, $server, $request ) );
		$this->assertFalse( has_filter( 'wcsdm_validate_address_field_address_1', '__return_false' ) );
		$this->assertFalse( has_filter( 'wcsdm_validate_address_field_address_2', '__return_false' ) );

		$request = $this->batch_request(
			array(
				array(
					'path' => '/wc/store/v1/cart/update-customer',
					'body' => array( 'shipping_address' => $this->shipping_address() ),
				),
			)
		);

		$result = new WP_REST_Response( array( 'ok' => true ) );

		$this->assertSame( $result, Wcsdm::get_instance()->maybe_skip_address_fields_validation( $result, $server, $request ) );
		$this->assertNotFalse( has_filter( 'wcsdm_validate_address_field_address_1', '__return_false' ) );
		$this->assertNotFalse( has_filter( 'wcsdm_validate_address_field_address_2', '__return_false' ) );
	}

	/**
	 * Cart and Checkout blocks compatibility is declared on before_woocommerce_init.
	 */
	public function test_blocks_compatibility_hook_registered():void {
		$this->assertNotFalse( has_action( 'before_woocommerce_init', array( Wcsdm::get_instance(), 'declare_compatibility_custom_order_tables' ) ) );
	}
}

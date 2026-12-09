<?php
/**
 * Fixture-based tests for how each API provider parses its HTTP responses.
 *
 * No request leaves the test run: every call goes through the pre_http_request mock
 * in Wcsdm_Unit_Test_Case, and fixtures live in tests/phpunit/fixtures/{provider}/.
 *
 * @group providers
 */
class Test_Wcsdm_API_Provider_Responses extends Wcsdm_Unit_Test_Case {

	/**
	 * Provider settings for each slug.
	 *
	 * @var array
	 */
	private $provider_settings = array(
		'google'         => array( 'google_api_key' => 'test-google-key' ),
		'mapbox'         => array( 'mapbox_access_token' => 'test-mapbox-token' ),
		'distancematrix' => array( 'distancematrix_api_key' => 'test-dm-key' ),
		'geoapify'       => array( 'geoapify_api_key' => 'test-geoapify-key' ),
		'here'           => array( 'here_api_key' => 'test-here-key' ),
	);

	/**
	 * Run a provider's calculate_distance with coordinates for both ends.
	 *
	 * @param string              $slug        Provider slug.
	 * @param Wcsdm_Location|null $destination Destination, defaults to test coordinates.
	 * @param array               $settings    Extra instance settings.
	 *
	 * @return Wcsdm_Calculate_Distance_Result
	 */
	private function calculate( string $slug, ?Wcsdm_Location $destination = null, array $settings = array() ):Wcsdm_Calculate_Distance_Result {
		$method = $this->create_method(
			array_merge(
				array( 'api_provider' => $slug ),
				$this->provider_settings[ $slug ],
				$settings
			)
		);

		$provider = Wcsdm_API_Providers::init()->get_provider( $slug );

		$this->assertInstanceOf( Wcsdm_API_Provider_Base::class, $provider );

		return $provider->calculate_distance(
			$destination ?? Wcsdm_Location::from_coordinates( WCSDM_TEST_DESTINATION_LAT, WCSDM_TEST_DESTINATION_LNG ),
			Wcsdm_Location::from_coordinates( WCSDM_TEST_ORIGIN_LAT, WCSDM_TEST_ORIGIN_LNG ),
			$method
		);
	}

	/**
	 * A checkout-style address destination.
	 *
	 * @return Wcsdm_Location
	 */
	private function address_destination():Wcsdm_Location {
		return Wcsdm_Location::from_address_array(
			array(
				'country'   => 'US',
				'state'     => 'CA',
				'postcode'  => '94301',
				'city'      => 'Palo Alto',
				'address_1' => '100 University Ave',
				'address_2' => '',
			)
		);
	}

	/**
	 * Assert a successful result with the given distance in meters.
	 *
	 * @param string                          $meters Expected meters.
	 * @param Wcsdm_Calculate_Distance_Result $result Result.
	 */
	private function assertDistance( string $meters, Wcsdm_Calculate_Distance_Result $result ):void {
		$this->assertFalse( $result->is_error(), $result->is_error() ? 'Unexpected error: ' . $result->get_error() : '' );
		$this->assertEquals( $meters, $result->get_distance()->to_array()['number'] );
		$this->assertSame( 'm', $result->get_distance()->to_array()['unit'] );
	}

	/**
	 * Assert an error result with the given message.
	 *
	 * @param string                          $message Expected message.
	 * @param Wcsdm_Calculate_Distance_Result $result  Result.
	 */
	private function assertErrorMessage( string $message, Wcsdm_Calculate_Distance_Result $result ):void {
		$this->assertTrue( $result->is_error(), 'Expected an error result.' );
		$this->assertSame( $message, $result->get_error() );
	}

	/**
	 * URL of the nth captured request.
	 *
	 * @param int $index Index.
	 *
	 * @return string
	 */
	private function request_url( int $index = 0 ):string {
		$this->assertArrayHasKey( $index, $this->http_requests, 'Expected an HTTP request at index ' . $index );

		return $this->http_requests[ $index ]['url'];
	}

	// ---------------------------------------------------------------------
	// Google Routes API.
	// ---------------------------------------------------------------------

	public function test_google_parses_distance():void {
		$this->mock_fixture( 'routes.googleapis.com', 'google/route-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'google' ) );

		$request = $this->http_requests[0];
		$this->assertSame( 'POST', $request['args']['method'] );
		$this->assertSame( 'test-google-key', $request['args']['headers']['X-Goog-Api-Key'] );
		$this->assertSame( 'routes.duration,routes.distanceMeters', $request['args']['headers']['X-Goog-FieldMask'] );

		$body = json_decode( $request['args']['body'], true );
		$this->assertEqualsWithDelta( WCSDM_TEST_ORIGIN_LAT, $body['origin']['location']['latLng']['latitude'], 0.000001 );
		$this->assertEqualsWithDelta( WCSDM_TEST_DESTINATION_LNG, $body['destination']['location']['latLng']['longitude'], 0.000001 );
	}

	public function test_google_sends_address_without_geocoding():void {
		$this->mock_fixture( 'routes.googleapis.com', 'google/route-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'google', $this->address_destination() ) );
		$this->assertCount( 1, $this->http_requests );

		$body = json_decode( $this->http_requests[0]['args']['body'], true );
		$this->assertStringContainsString( 'Palo Alto', $body['destination']['address'] );
	}

	public function test_google_api_error_message():void {
		$this->mock_fixture( 'routes.googleapis.com', 'google/error-invalid-key.json', 400 );

		$this->assertErrorMessage( 'API key not valid. Please pass a valid API key.', $this->calculate( 'google' ) );
	}

	public function test_google_empty_response_is_generic_error():void {
		$this->mock_fixture( 'routes.googleapis.com', 'google/no-route.json' );

		$this->assertErrorMessage( 'API request failed.', $this->calculate( 'google' ) );
	}

	public function test_google_transport_error():void {
		// Nothing mocked: the HTTP mock returns a WP_Error.
		$result = $this->calculate( 'google' );

		$this->assertTrue( $result->is_error() );
		$this->assertStringContainsString( 'Unmocked HTTP request', $result->get_error() );
	}

	// ---------------------------------------------------------------------
	// Mapbox Matrix API.
	// ---------------------------------------------------------------------

	public function test_mapbox_parses_origin_to_destination_cell():void {
		$this->mock_fixture( 'directions-matrix', 'mapbox/matrix-ok.json' );

		// distances[0][1] is origin -> destination, 12345.6 m truncated to int.
		$this->assertDistance( '12345', $this->calculate( 'mapbox' ) );

		$url = $this->request_url();
		$this->assertStringContainsString( '/directions-matrix/v1/mapbox/driving/', $url );
		$this->assertStringContainsString( 'annotations=distance', $url );
		$this->assertStringContainsString( 'access_token=test-mapbox-token', $url );
	}

	public function test_mapbox_geocodes_address_then_routes():void {
		$this->mock_fixture( 'search/geocode/v6/forward', 'mapbox/geocode-ok.json' );
		$this->mock_fixture( 'directions-matrix', 'mapbox/matrix-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'mapbox', $this->address_destination() ) );

		$this->assertStringContainsString( 'search/geocode/v6/forward', $this->request_url( 0 ) );
		// Matrix coordinates are lng,lat.
		$this->assertStringContainsString( '-122.1611,37.4443', $this->request_url( 1 ) );
	}

	public function test_mapbox_geocode_falls_back_to_geometry():void {
		$this->mock_fixture( 'search/geocode/v6/forward', 'mapbox/geocode-geometry-only.json' );
		$this->mock_fixture( 'directions-matrix', 'mapbox/matrix-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'mapbox', $this->address_destination() ) );
		$this->assertStringContainsString( '-122.1611,37.4443', $this->request_url( 1 ) );
	}

	public function test_mapbox_no_route_is_error():void {
		$this->mock_fixture( 'directions-matrix', 'mapbox/matrix-no-route.json' );

		$this->assertErrorMessage( 'API request failed.', $this->calculate( 'mapbox' ) );
	}

	public function test_mapbox_api_error_message():void {
		$this->mock_fixture( 'directions-matrix', 'mapbox/error-invalid-token.json', 401 );

		$this->assertErrorMessage( 'Not Authorized - Invalid Token', $this->calculate( 'mapbox' ) );
	}

	/**
	 * When geocoding finds nothing the provider throws instead of returning an error result.
	 * calculate_shipping() catches it and logs, so checkout shows no rate.
	 */
	public function test_mapbox_geocode_miss_throws():void {
		$this->mock_fixture( 'search/geocode/v6/forward', 'mapbox/geocode-empty.json' );
		$this->mock_fixture( 'directions-matrix', 'mapbox/matrix-ok.json' );

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Location type mismatch!' );

		$this->calculate( 'mapbox', $this->address_destination() );
	}

	// ---------------------------------------------------------------------
	// DistanceMatrix.ai.
	// ---------------------------------------------------------------------

	public function test_distancematrix_parses_distance():void {
		$this->mock_fixture( 'distancematrix.ai', 'distancematrix/matrix-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'distancematrix' ) );

		$url = $this->request_url();
		$this->assertStringContainsString( 'key=test-dm-key', $url );
		$this->assertStringContainsString( 'origins=', $url );
		$this->assertStringContainsString( 'destinations=', $url );
	}

	/**
	 * Data for application type endpoints.
	 *
	 * @return array
	 */
	public function data_distancematrix_application_type():array {
		return array(
			'accurate' => array( 'accurate', 'https://api.distancematrix.ai/' ),
			'fast'     => array( 'fast', 'https://api-v2.distancematrix.ai/' ),
		);
	}

	/**
	 * @dataProvider data_distancematrix_application_type
	 *
	 * @param string $type     Application type.
	 * @param string $endpoint Expected endpoint prefix.
	 */
	public function test_distancematrix_application_type_picks_endpoint( string $type, string $endpoint ):void {
		$this->mock_fixture( 'distancematrix.ai', 'distancematrix/matrix-ok.json' );

		$this->calculate( 'distancematrix', null, array( 'distancematrix_application_type' => $type ) );

		$this->assertStringStartsWith( $endpoint, $this->request_url() );
	}

	public function test_distancematrix_element_not_found_is_error():void {
		$this->mock_fixture( 'distancematrix.ai', 'distancematrix/element-not-found.json' );

		$this->assertErrorMessage( 'API request failed.', $this->calculate( 'distancematrix' ) );
	}

	public function test_distancematrix_api_error_message():void {
		$this->mock_fixture( 'distancematrix.ai', 'distancematrix/error-request-denied.json' );

		$this->assertErrorMessage( 'The provided API key is invalid or token limit exceeded.', $this->calculate( 'distancematrix' ) );
	}

	// ---------------------------------------------------------------------
	// Geoapify Routing API.
	// ---------------------------------------------------------------------

	public function test_geoapify_parses_distance():void {
		$this->mock_fixture( 'api.geoapify.com/v1/routing', 'geoapify/route-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'geoapify' ) );

		$url = $this->request_url();
		$this->assertStringContainsString( 'apiKey=test-geoapify-key', $url );
		$this->assertStringContainsString( 'waypoints=', $url );
	}

	public function test_geoapify_geocodes_address_then_routes():void {
		$this->mock_fixture( 'api.geoapify.com/v1/geocode/search', 'geoapify/geocode-ok.json' );
		$this->mock_fixture( 'api.geoapify.com/v1/routing', 'geoapify/route-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'geoapify', $this->address_destination() ) );

		$this->assertStringContainsString( '/v1/geocode/search', $this->request_url( 0 ) );
		$this->assertStringContainsString( '37.4443', urldecode( $this->request_url( 1 ) ) );
	}

	public function test_geoapify_api_error_message():void {
		$this->mock_fixture( 'api.geoapify.com/v1/routing', 'geoapify/error-invalid-key.json', 401 );

		$this->assertErrorMessage( 'Invalid apiKey', $this->calculate( 'geoapify' ) );
	}

	public function test_geoapify_no_route_message():void {
		$this->mock_fixture( 'api.geoapify.com/v1/routing', 'geoapify/error-no-route.json', 400 );

		$this->assertErrorMessage( 'Could not find a route between waypoints', $this->calculate( 'geoapify' ) );
	}

	/**
	 * When geocoding finds nothing the provider throws instead of returning an error result.
	 * calculate_shipping() catches it and logs, so checkout shows no rate.
	 */
	public function test_geoapify_geocode_miss_throws():void {
		$this->mock_fixture( 'api.geoapify.com/v1/geocode/search', 'geoapify/geocode-empty.json' );
		$this->mock_fixture( 'api.geoapify.com/v1/routing', 'geoapify/route-ok.json' );

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Location type mismatch!' );

		$this->calculate( 'geoapify', $this->address_destination() );
	}

	// ---------------------------------------------------------------------
	// HERE Routing API v8.
	// ---------------------------------------------------------------------

	public function test_here_parses_distance():void {
		$this->mock_fixture( 'router.hereapi.com', 'here/route-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'here' ) );

		$url = urldecode( $this->request_url() );
		$this->assertStringContainsString( 'apikey=test-here-key', $url );
		$this->assertStringContainsString( 'return=summary', $url );
		$this->assertStringContainsString( 'origin=' . WCSDM_TEST_ORIGIN_LAT . ',' . WCSDM_TEST_ORIGIN_LNG, $url );
	}

	/**
	 * HERE splits a route into sections whenever the transport mode changes (for example
	 * a car ferry). The parser used to read only sections[0], which returned 5000 here.
	 *
	 * @group here-sections-bug
	 */
	public function test_here_sums_all_route_sections():void {
		$this->mock_fixture( 'router.hereapi.com', 'here/route-with-ferry.json' );

		$this->assertDistance( '15000', $this->calculate( 'here' ) );
	}

	public function test_here_geocodes_address_then_routes():void {
		$this->mock_fixture( 'geocode.search.hereapi.com', 'here/geocode-ok.json' );
		$this->mock_fixture( 'router.hereapi.com', 'here/route-ok.json' );

		$this->assertDistance( '12345', $this->calculate( 'here', $this->address_destination() ) );

		$this->assertStringContainsString( 'geocode.search.hereapi.com', $this->request_url( 0 ) );
		$this->assertStringContainsString( 'destination=37.4443,-122.1611', urldecode( $this->request_url( 1 ) ) );
	}

	public function test_here_no_route_is_generic_error():void {
		$this->mock_fixture( 'router.hereapi.com', 'here/no-route.json' );

		$this->assertErrorMessage( 'API request failed.', $this->calculate( 'here' ) );
	}

	public function test_here_unauthorized_uses_error_description():void {
		$this->mock_fixture( 'router.hereapi.com', 'here/error-unauthorized.json', 401 );

		$this->assertErrorMessage( 'apiKey invalid. apiKey not found.', $this->calculate( 'here' ) );
	}

	public function test_here_malformed_uses_title():void {
		$this->mock_fixture( 'router.hereapi.com', 'here/error-malformed.json', 400 );

		$this->assertErrorMessage( 'Malformed request', $this->calculate( 'here' ) );
	}

	/**
	 * When geocoding finds nothing the provider throws instead of returning an error result.
	 * calculate_shipping() catches it and logs, so checkout shows no rate.
	 */
	public function test_here_geocode_miss_throws():void {
		$this->mock_fixture( 'geocode.search.hereapi.com', 'here/geocode-empty.json' );
		$this->mock_fixture( 'router.hereapi.com', 'here/route-ok.json' );

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Location type mismatch!' );

		$this->calculate( 'here', $this->address_destination() );
	}
}

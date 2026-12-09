<?php
/**
 * Tests for helper functions.
 *
 * @group helpers
 */
class Test_Wcsdm_Helpers extends WP_UnitTestCase {

	/**
	 * Data for coordinate validation.
	 *
	 * @return array
	 */
	public function data_coordinates():array {
		return array(
			'empty string'   => array( '', false, false ),
			'non numeric'    => array( 'abc', false, false ),
			'zero'           => array( '0', true, true ),
			'decimal'        => array( '37.423021', true, true ),
			'negative edge'  => array( '-90', true, true ),
			'latitude over'  => array( '90.1', false, true ),
			'longitude edge' => array( '180', false, true ),
			'longitude over' => array( '-180.5', false, false ),
		);
	}

	/**
	 * Empty and non-numeric values must be rejected on every PHP version. On PHP 7.4,
	 * '' >= -90 is true, so an empty store location used to pass validation.
	 *
	 * @dataProvider data_coordinates
	 *
	 * @param string $value     Value.
	 * @param bool   $latitude  Expected latitude validity.
	 * @param bool   $longitude Expected longitude validity.
	 */
	public function test_coordinate_validation( string $value, bool $latitude, bool $longitude ):void {
		$this->assertSame( $latitude, wcsdm_validate_latitude( $value ) );
		$this->assertSame( $longitude, wcsdm_validate_longitude( $value ) );
	}
}

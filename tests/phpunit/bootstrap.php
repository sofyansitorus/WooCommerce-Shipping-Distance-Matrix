<?php
/**
 * PHPUnit bootstrap file for WooReer plugin.
 *
 * Environment variables:
 * - WP_TESTS_DIR      Path to the WordPress PHPUnit test library (from bin/install-wp-tests.sh).
 *                     Falls back to WP_PHPUNIT__DIR (wp-phpunit/wp-phpunit Composer package),
 *                     then to {sys_get_temp_dir()}/wordpress-tests-lib.
 * - WC_PLUGIN_DIR     Path to an unpacked WooCommerce plugin folder. Falls back to
 *                     {WP_CORE_DIR}/wp-content/plugins/woocommerce, then to a woocommerce
 *                     folder next to this plugin.
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
	$_tests_dir = getenv( 'WP_PHPUNIT__DIR' );
}

if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php. Please run bin/install-wp-tests.sh." . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

$_plugin_dir = dirname( __DIR__, 2 );

$_wc_candidates = array_filter(
	array(
		getenv( 'WC_PLUGIN_DIR' ),
		getenv( 'WP_CORE_DIR' ) ? rtrim( getenv( 'WP_CORE_DIR' ), '/\\' ) . '/wp-content/plugins/woocommerce' : '',
		rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress/wp-content/plugins/woocommerce',
		dirname( $_plugin_dir ) . '/woocommerce',
	)
);

$_wc_dir = null;

foreach ( $_wc_candidates as $_wc_candidate ) {
	if ( file_exists( rtrim( $_wc_candidate, '/\\' ) . '/woocommerce.php' ) ) {
		$_wc_dir = rtrim( $_wc_candidate, '/\\' );
		break;
	}
}

if ( ! $_wc_dir ) {
	echo 'Could not find WooCommerce. Set WC_PLUGIN_DIR to an unpacked WooCommerce plugin folder. Looked in: ' . implode( ', ', $_wc_candidates ) . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

define( 'WCSDM_TESTS_DIR', __DIR__ );

require_once $_tests_dir . '/includes/functions.php';

// WooReer only boots when WooCommerce is in the active plugins list.
tests_add_filter(
	'pre_option_active_plugins',
	static function () {
		return array( 'woocommerce/woocommerce.php', 'wcsdm/wcsdm.php' );
	}
);

/**
 * Manually load WooCommerce and the plugin being tested.
 */
tests_add_filter(
	'muplugins_loaded',
	static function () use ( $_wc_dir, $_plugin_dir ) {
		require $_wc_dir . '/woocommerce.php';
		require $_plugin_dir . '/wcsdm.php';
	}
);

// Create the WooCommerce tables and options once WordPress is ready.
tests_add_filter(
	'setup_theme',
	static function () {
		WC_Install::install();

		$GLOBALS['wp_roles'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		wp_roles();
	}
);

require $_tests_dir . '/includes/bootstrap.php';

require_once __DIR__ . '/includes/class-wcsdm-unit-test-case.php';

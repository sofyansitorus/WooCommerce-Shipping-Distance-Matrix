# WooReer tests

## JavaScript

Run `yarn install --frozen-lockfile` and `yarn test:unit --runInBand`. The Order column tests use jsdom to check distance groups, priority changes, keyboard focus and submitted rate order.

## PHPUnit

### What is covered

| File | What it tests |
| --- | --- |
| `cases/test-shipping-rules.php` | Table rate rule engine: max distance (km and mi), min/max order quantity (incl. the 3.1.5 Min Order Quantity fix), min/max order amount, rules combined, first-match ordering, `wcsdm_rate_row_match_rules(_pre)` filters. |
| `cases/test-rate-cost.php` | Cost for a matched row: all six total cost types, per-class rates and fallback, virtual items, distance unit, surcharge/discount (row vs instance), min/max cost, label and "show distance". |
| `cases/test-calculate-shipping.php` | `calculate_shipping()` end to end, with the distance faked through `wcsdm_calculate_distance_pre` or served from a Google fixture. |
| `cases/test-api-provider-responses.php` | Each provider (Google, Mapbox, DistanceMatrix.ai, Geoapify, HERE) parsing fixture responses: success, API errors, no route, geocoding, request shape. |
| `cases/test-legacy-migrations.php` | Legacy settings preservation, API key roles, cost modes, filtered writes, intervening edits, retries, idempotency and checkout quotes from unversioned 1.x and 2.x tables. Run with `--group legacy-migrations`. |
| `cases/test-distance.php` | `Wcsdm_Distance` (existing). |

No test touches the network: `Wcsdm_Unit_Test_Case` answers every HTTP request through `pre_http_request`,
from JSON files in `phpunit/fixtures/{provider}/`. Unmocked requests get a `WP_Error`.
The fixtures are hand-written from each provider's documented response format, not recorded from live calls.

### Regression groups

- `percentage-bug`: the settings screen saves `percentage` as the surcharge/discount type, but the cost
  code compared against `percent`, so percentage surcharges and discounts were never applied (current and legacy method).
- `here-sections-bug`: HERE splits a route into sections when the transport mode changes (e.g. a car ferry);
  only `sections[0]` was read, so the distance came out too short.

Both were fixed alongside these tests.

### Running

You need MySQL/MariaDB, the WordPress test library and an unpacked WooCommerce.

1. `composer install`
2. `bin/install-wp-tests.sh <db-name> <db-user> <db-pass> [db-host]`
   (installs WordPress to `/tmp/wordpress` and the test library to `/tmp/wordpress-tests-lib`).
3. Put WooCommerce where the bootstrap can find it, for example:

       curl -L -o /tmp/woocommerce.zip https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip
       unzip -q /tmp/woocommerce.zip -d /tmp/wordpress/wp-content/plugins/

   Or set `WC_PLUGIN_DIR` to any unpacked WooCommerce folder. The bootstrap also checks
   `$WP_CORE_DIR/wp-content/plugins/woocommerce` and a `woocommerce` folder next to this plugin.
4. `vendor/bin/phpunit` (or `--group rules`, `--group cost`, `--group providers`, `--group calculate-shipping`).

The bootstrap also accepts `WP_PHPUNIT__DIR` (the `wp-phpunit/wp-phpunit` Composer package) in place of `WP_TESTS_DIR`.

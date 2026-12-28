=== WooReer – Distance Based Shipping for WooCommerce ===
Contributors: sofyansitorus
Tags: woocommerce,distance-based-shipping,shipping-calculator,local-delivery,google-maps
Donate link: https://www.buymeacoffee.com/sofyansitorus?utm_source=wooreer_plugin_page&utm_medium=referral
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.2.1
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.txt

Set up distance-based shipping for WooCommerce. Charge per mile or kilometer, offer free delivery nearby and limit how far you deliver.

== Description ==

**WooReer is a free distance-based shipping calculator for WooCommerce.** It uses the route from your store to the customer's shipping address to calculate delivery fees.

Charge per mile or kilometer, offer free local delivery and set a maximum delivery distance. Choose from Google Maps, Mapbox, DistanceMatrix.ai, Geoapify or HERE.

For example, a florist can offer free delivery within 5 km, charge $2 per kilometer for longer trips and stop offering delivery beyond 20 km.

**[Try the live demo](https://demo.wooreer.com/?utm_source=wooreer_plugin_page)** — Add a product to your cart and enter a delivery address at checkout to see how WooReer calculates shipping.

WooReer was formerly called WooCommerce Shipping Distance Matrix.

= Key features =

* **Five mapping providers.** Choose a service that covers your delivery area and fits your budget. You can use any of the four alternatives without a Google Maps API key.
* **Free plugin.** Your chosen provider may charge separately for API requests.
* **Flexible delivery pricing.** Set a price per mile or kilometer for each WooCommerce shipping zone and override it for specific shipping classes.
* **Delivery limits.** Set a maximum route distance and restrict rates by order amount or item quantity.
* **Fees and discounts.** Apply fixed or percentage surcharges and discounts, then set a minimum or maximum delivery fee.
* **Distance display.** Round distances up to whole units and optionally show the distance alongside the shipping rate.
* **Checkout compatibility.** Use WooCommerce Cart and Checkout blocks or classic shortcode pages.

= How rates work =

Your selected provider calculates the route distance. The rate editor sorts the table by Max Distance, smallest first, and WooReer uses the first row that meets all the conditions. If no row matches, this shipping method offers no rate.

For example, add two rows with no other conditions or fees:

1. Set Max Distance to 5 and Distance Rate to 0.
2. Set Max Distance to 20 and Distance Rate to 2.

With kilometers selected, a 5 km delivery is free. An 8 km delivery costs $16 because the rate applies to the full route. A 21 km delivery falls outside both rows.

= Shipping cost examples =

For one item at $2 per km, each example below applies separately, before tax:

* Standard delivery at 10 km costs $20.
* With a $10 minimum, 3 km costs $10 instead of $6.
* With a $30 maximum, 20 km costs $30 instead of $40.
* With a 10% surcharge, 10 km costs $22.

= Choosing a distance provider =

Choose one provider with coverage in your delivery area. Check its pricing and request limits. Available travel modes and route preferences vary by provider.

* **Google Maps** lets you request routes that avoid tolls, highways or ferries where supported.
* **Mapbox** offers driving, traffic-aware driving, cycling and walking profiles.
* **DistanceMatrix.ai** lets you select the Accurate or Fast API.
* **Geoapify** offers route preferences such as shorter routes or fewer maneuvers.
* **HERE** supports transport modes including car and truck.

= External services =

WooReer can send test coordinates to the selected provider when validating credentials. To calculate a shipping estimate or checkout rate, it sends the store coordinates, the available destination address, routing options and your API key or access token. The address can include both street lines, city, state, postcode and country.

Google Maps and DistanceMatrix.ai accept the address in the route request. For Mapbox, Geoapify and HERE, WooReer first asks the same provider to convert the address to coordinates, then requests a route using those coordinates.

* **Google Maps** requires an API key for the [Routes API](https://developers.google.com/maps/documentation/routes). [Terms](https://cloud.google.com/maps-platform/terms) | [Privacy](https://policies.google.com/privacy)
* **Mapbox** requires an access token for the [Matrix API](https://docs.mapbox.com/api/navigation/matrix/) and [Geocoding API](https://docs.mapbox.com/api/search/geocoding/). [Terms](https://www.mapbox.com/legal/tos) | [Privacy](https://www.mapbox.com/legal/privacy)
* **DistanceMatrix.ai** requires an API key for the [Distance Matrix API](https://distancematrix.ai/distance-matrix-api). [Terms](https://distancematrix.ai/terms-of-use) | [Privacy](https://distancematrix.ai/privacy)
* **Geoapify** requires an API key for the [Routing API](https://apidocs.geoapify.com/docs/routing/) and [Forward Geocoding API](https://apidocs.geoapify.com/docs/geocoding/forward-geocoding/). [Terms](https://www.geoapify.com/terms-and-conditions/) | [Privacy](https://www.geoapify.com/privacy-policy/)
* **HERE** requires an API key for [Routing API v8](https://docs.here.com/routing/docs/routing-v8-car-routing) and [Geocoding and Search](https://docs.here.com/geocoding-and-search/reference/get_geocode). [Terms](https://www.here.com/en-us/terms) | [Privacy](https://www.here.com/en-us/privacy)

= Support development =

If WooReer helps your store, [buy me a coffee](https://www.buymeacoffee.com/sofyansitorus?utm_source=wooreer_plugin_page&utm_medium=referral) to support maintenance and new features.

== Installation ==

= Minimum requirements =

* WordPress 6.4 or later
* WooCommerce 8.8 or later, installed and active
* PHP 7.4 or later
* An API key or access token for one of the providers listed under External services

= Automatic installation =

Go to Plugins > Add New Plugin, search for WooReer, click Install Now and then Activate.

= Manual installation =

Go to Plugins > Add New Plugin > Upload Plugin, select the WooReer ZIP file, click Install Now and then Activate Plugin.

= Quick start =

1. Open WooCommerce > Settings > Shipping > Shipping zones. Edit the zone that covers your delivery area or create one.
2. Click Add shipping method, select WooReer and open its settings.
3. Under General, choose Kilometer for this example. Enable Show Distance Info if you want customers to see the distance.
4. Under Distance Calculator API Settings, select your provider, enter its credentials and choose a travel mode or routing profile.
5. Under Store Location Settings, enter the latitude and longitude of your dispatch point.
6. Under Total Cost, keep Flat: Maximum for this example.
7. Under Table Rates Settings, add a row with Max Distance set to 20 and Distance Rate set to 2. Save the row and the shipping method.
8. Add a physical product to the cart. Test checkout with an address inside the limit and another beyond it. In a store using dollars, a 10 km route should cost $20 before tax or adjustments.

== Frequently Asked Questions ==

= Is WooReer free? =

Yes. Your mapping provider may charge for API requests.

= Do I need a Google Maps API key? =

Only if you choose Google Maps. You can use Mapbox, DistanceMatrix.ai, Geoapify or HERE instead.

= Which provider should I choose? =

Compare the routing options above, then test a few familiar deliveries. Check whether the provider recognizes local addresses and returns routes your drivers would use. Include geocoding requests when estimating costs.

= Does WooReer use driving distance or straight-line distance? =

WooReer uses the route distance returned by your provider. Choose driving for road deliveries. Depending on the provider, you can also select walking, cycling or other travel modes.

= Can I use WooReer for food, flower or furniture delivery? =

Yes. For example, a restaurant can limit deliveries to nearby addresses, a florist can offer free delivery on larger orders and a furniture store can charge a higher rate for bulky items using shipping classes.

= Can I charge per mile instead of per kilometer? =

Yes. Choose Mile under Distance Units. Review Max Distance and Distance Rate in every row when changing units.

= How do I offer free delivery nearby? =

Set Distance Rate to 0 for the shortest distance range. Check for shipping class overrides, minimum fees and surcharges that could still add a charge.

= How do I limit my delivery area? =

Set Max Distance on every row to your delivery limit or less. The limit includes the exact distance you enter. Other WooCommerce shipping methods can still offer rates.

= Can I charge different rates for different shipping classes? =

Yes. Edit a row and enter a rate under Per Shipping Class Rates. Leave a class rate blank to use the row's Distance Rate.

= What is the difference between flat and progressive totals? =

Flat uses the highest, lowest or average item shipping cost. Progressive adds costs per shipping class, per product or per piece. For example, if three identical items each cost $4 to deliver, Flat: Maximum gives $4 and Progressive: Per Piece gives $12.

= Does WooReer work with Cart and Checkout blocks? =

Yes. Cart estimates can use a partial address. If the Cart block says shipping will be calculated at checkout, enter the full address at checkout. Checkout still checks the required address fields.

= Why is WooReer missing at checkout? =

Check that WooReer is enabled in the matching shipping zone and that the address meets the Checkout Fields requirements. Confirm that a row covers the distance, order amount and quantity. If the rate is still missing, turn on Enable Log, retry checkout and check WooCommerce > Status > Logs for API errors.

= Why does the distance look wrong? =

Check the store latitude and longitude, distance units, travel mode and route preferences. Compare the same route using the full delivery address. If Round Up Distance is enabled, a 3.1 km route becomes 4 km.

= Does WooReer share customer addresses? =

Yes. WooReer sends the available delivery address to your chosen provider to calculate shipping. See External services for the data sent and each provider's privacy policy.

= Where can I get help or report a bug? =

Visit the [support forum](https://wordpress.org/support/plugin/wcsdm/). Include your provider, plugin version and steps to reproduce the issue. Remove credentials and customer information from any logs or screenshots.

= How can I contribute? =

Visit the [WooReer GitHub repository](https://github.com/sofyansitorus/WooCommerce-Shipping-Distance-Matrix) to review the code or propose changes.

== Screenshots ==

1. Choose miles or kilometers and show the distance to customers.
2. Select a distance provider and configure its routing options.
3. Enter the coordinates of your store or dispatch point.
4. Choose how to combine shipping costs and apply fees or discounts.
5. Review the distance limits and prices in your rate table.
6. Edit an existing rate's conditions and shipping class prices.
7. Add a new rate for another delivery range.

== Changelog ==

= 3.2.1 =

* Fix - Setting Tax Status to None now prevents WooCommerce from charging tax on this shipping method.
* Fix - Per Piece now counts every unit when the same product appears on multiple cart lines, such as items with different customizations.
* Fix - Entering 0.00 now disables Maximum Charge and Max Cart Subtotal just like entering 0. Previously, 0.00 could make shipping free or hide a matching rate.
* Enhancement - Clarified setting names, descriptions and tooltips, including how individual rates inherit shipping costs. API provider options now use readable labels.
* Enhancement - Table Rates and the rate editor now show the selected distance unit (km or mi) next to distance limits and rates.
* Enhancement - Selecting None for Surcharge Type or Discount Type hides the corresponding amount in Shipping Cost settings and the rate editor. Switching back restores the entered amount.
* Enhancement - Table Rates now shows an Order column only when rates share the same maximum distance. Use the stacked arrows to change which matching rate takes priority.
* Enhancement - Improved keyboard navigation, tooltips and the Table Rates layout on small screens.
* Enhancement - Updated the plugin title to highlight distance-based shipping for WooCommerce.
* Documentation - Added a quick start guide, pricing examples, a provider comparison and privacy information to the README. Expanded the FAQs and clarified screenshot captions.

= 3.2.0 =

* Fix - Percentage surcharges and discounts now apply to shipping costs.
* Fix - HERE distances now include every route section, including ferry crossings.
* Fix - Store coordinates can no longer be empty or non-numeric on PHP 7.4.
* Enhancement - Declared compatibility with the WooCommerce Cart and Checkout blocks.
* Fix - Store API shipping estimates now work without a street address. Checkout keeps its own address requirements.
* Enhancement - Settings validation now explains when changes were not saved and prompts you to add a shipping rate if the table is empty.
* Fix - Legacy upgrades preserve existing settings and API keys and can resume after an interrupted save.
* Fix - Restored shipping calculations for older stores with no recorded settings version.
* Fix - Legacy per-item shipping now counts every cart line when the same product has different customizations.
* Compatibility - Tested with WordPress 7.2 and WooCommerce 11.4.
* Dev - Added automated tests for shipping rules, rate calculations, provider responses, Store API estimates and legacy upgrades.

= 3.1.5 =

* Fix - Resolved an issue where the "Min Order Quantity" rule was not working properly.

= 3.1.4 =

* Enhancement - Add new API provider: HERE Routing API v8 with built-in geocoding via HERE Geocoding & Search API.
* Documentation - Updated README to include HERE as a supported API provider.
* Compatibility - Confirmed compatibility with WooCommerce 10.6.

= 3.1.3 =

* Enhancement - Improved reliability of empty value detection to correctly handle null and whitespace-only inputs in shipping calculations.

= 3.1.2 =

* Enhancement - Enhance address field validation in distance calculation to handle incomplete addresses gracefully, with improved error logging.

= 3.1.1 =

* Enhancement - Add configuration option to specify which fields are required for distance calculation during checkout.

= 3.1.0 =

* Enhancement - Add new API provider: Geoapify.

= 3.0.4 =

* Fix - Fix legacy shipping calculation not working after update to version 3.

= 3.0.3 =

* Fix - Fix distance retrieval in Mapbox API response parsing.

= 3.0.2 =

* Fix - Restored missing Distance Unit setting.

= 3.0.1 =

* Fix - Fixed distance display not respecting WooCommerce decimal formatting settings during checkout.
* Fix - Fixed custom shipping labels defined per table rate row not appearing on checkout form.

= 3.0.0 =

* Major - Complete codebase refactoring with improved architecture.
* Enhancement - Migrated frontend JavaScript to TypeScript for better type safety and maintainability.
* Enhancement - Refactored SCSS architecture for better organization and maintainability.
* Enhancement - Added new API provider architecture with support for multiple distance calculation services.
* Enhancement - Introduced utility classes for better code organization and reusability.
* Enhancement - Improved build process with support for both minified and unminified assets.
* Enhancement - Reorganized legacy code into dedicated legacy directory for better code structure.
* Enhancement - Added comprehensive PHPDoc blocks throughout the codebase.
* Enhancement - Added automated testing infrastructure.
* Enhancement - Improved deployment scripts and configuration.

= 2.2.4 =

* Fix - Fix incorrect plugin file when declaring incompatibility with the Cart and Checkout Blocks.

= 2.2.3 =

* Fix - Declare incompatibility with the Cart and Checkout Blocks.

= 2.2.2 =

* Fix - Fixed compatibility issue with PHP 8.

= 2.2.1 =

* Fix - Fixed issue with empty validation error message.


= 2.2.0 =

* Fix - Fixed the broken settings panel in WooCommerce version 8.4.0 and newer.


= 2.1.16 =

* Fix - Fixed compatibility with High-Performance Order Storage.

= 2.1.15 =

* Fix - Fixed error `Loading the Google Maps JavaScript API without a callback is not supported`.

= 2.1.14 =

* Fix - Fixed outdated usage of "ship_to_different_address" POST data.

= 2.1.13 =

* Fix - Fixed incorrect distance conversion always to miles.

= 2.1.12 =

* Enhancement - Added log functionality.
* Fix - Fixed table rates auto sort not works for max distance with decimal value.

= 2.1.11 =

* Enhancement - Improved UI/UX admin settings panel.
* Enhancement - Updated version compatibility.

= 2.1.9 =

* Fix - Fixed surcharge type rate setting as none is calculated as a percentage.
* Fix - Fixed discount type rate setting as none is calculated as a percentage.
* Enhancement - Added new column to table rate settings: Row Number.
* Enhancement - Improved validation of the table rate rows data.

= 2.1.8 =

* Enhancement - Added maximum cost settings.
* Enhancement - Improved admin settings form UI/UX.

= 2.1.7 =

* Enhancement - Added shipping discount options.
* Enhancement - Added shipping discount type options.
* Enhancement - Added shipping surcharge type options.
* Fix - Fixed sort link still visible and interacting while deleting rate rows.
* Fix - Fixed incorrect table rate row fields description for the select field type.

= 2.1.6 =

* Fix - Fixed table rates row not filtered properly when having same max distance value.

= 2.1.5 =

* Fix - Fixed compatibility issue with Checkout Fields Editor plugin.
* Enhancement - Enabled manual sorting for table rates data.
* Enhancement - Enabled client site table rates data validation.

= 2.1.4 =

* Fix - Fixed action buttons not displayed propely after deleting rate items.

= 2.1.3 =
* Fix - Fixed conflict with other shipping plugins in the cart calculate shipping form.

= 2.1.2 =
* Fix - Fixed incorrect settings fields placeholder
* Fix - Added missing minified JS & CSS files

= 2.1.1 =
* Fix - Fixed bulk delete table rates checkbox still checked after delete did
* Fix - Fixed settings fields added by third-party not visible
* Fix - Added missing title attribute fro edit API Key button

= 2.1.0 =
* Enhancement - Added new shipping rule: Minimum Order Quantity
* Enhancement - Added new shipping rule: Maximum Order Quantity
* Enhancement - Added new shipping rule: Minimum Order Amount
* Enhancement - Added new shipping rule: Maximum Order Amount
* Fix - Fixed issue fail to calculate distance when there is pound character in the address data
* Fix - Fixed JS Error in cart page when certain fields is disabled

= 2.0.8 =
* Enhancement - Fixed Unable to Calculate distance in some cases
* Enhancement - Improved UI/UX backend area

= 2.0.7 =
* Enhancement - Added minimum cost option in favor removed distance cost type option.
* Enhancement - Improved backend area

= 2.0.6 =
* Fix - Fixed Wrong Shipping Address Format for US Based Address.

= 2.0.5 =
* Fix - Fixed address 1 & 2 fields not displayed when no shipping zone defined.

= 2.0.4 =
* Fix - Fixed the frontend script not loaded.
* Fix - Fixed the annoying scroll to the current editing rate row in the admin panel.
* Enhancement - Added Options to Select Origin Type.
* Enhancement - Added filters to enable/disable address 1 and address 2 fields in the shipping calculator form.

= 2.0.3 =
* Fix - Fixed Wrong Adders 1 & 2 Field Value in the Shipping Calculator Form.

= 2.0.2 =
* Fix - Fixed JS Error in the console that causing shipping calculator form crash when there is no state selected on page load.

= 2.0.1 =
* Fix - Fixed JS Error in the console that causing shipping calculator form crash.
* Fix - Fixed typo for "Total Cost Type" settings field description
* Fix - Disabled enqueue frontend scripts when the instance is disabled

= 2.0 =
* Improvements - Renamed the plugin name from WooCommerce Shipping Distance Matrix to WooReer.
* Improvements - Added server-side API Key setting field in the settings form.
* Improvements - Added server-side API Key setting field in the settings form.
* Improvements - Added browser-side API Key setting field in the settings form.
* Improvements - Added address 1 field into the shipping calculator form.
* Improvements - Added address 2 fields into the shipping calculator form.
* Improvements - Improved the admin setting form UI/UX. Especially the address picker.
* Fix - Postcode validation not for several countries such as Latvia.
* Fix - Postcode validation only works in uppercase.
* Fix - Failed populating shipping destination info for the address field.
* Fix - Failed to calculate for a short distance such as 100m.
* Fix - Data cache issue for multiple instances within the same shipping zone.

= 1.4.7 =
* Feature - Added new field to set the shipping title dynamically for each distance ranges.
* Fix - Added destination address validation.
* Improvements - Improved table rates setting sorted automatically by distance.

= 1.4.6 =
* Fix - Rate row not visible when switching free shipping option.
* Fix - Flickering Map address picker when changing API Key.

= 1.4.5 =
* Fix - In rare cases, settings panel broke for the site using UTF-8 characters language.

= 1.4.4 =
* Improvements - Added new option: Preferred Route
* Improvements - Improve inputs in cart shipping calculator form.

= 1.4.3 =
* Fix - Update minified styles and scripts.
* Improvements - Enable real time API key validation.

= 1.4.3 =
* Fix - Update minified styles and scripts.
* Improvements - Enable real time API key validation.

= 1.4.2 =
* Improvements - Settings Panel
* Improvements - Data cache handler
* Improvements - Free shipping Options

= 1.4.1 =
* Fix - Error in Google Map address picker.

= 1.4 =

* Improvements - Enable Free Shipping Option.

= 1.3.8 =

* Improvements - Added free shipping option.
* Improvements - Added option dynamic cost calculation type for each distance range.
* Fix - Plugin is undetected in WordPress multisite installation when the WooCommerce plugin is network activated.

= 1.3.8 =

* Improvements - Add new option for the base fee.
* Improvements - Add new option for round-up distance.

= 1.3.7 =

* Improvements - Enhance store location map picker.
* Improvements - Enhance table rates setting field.
* Improvements - Update cache_key on shipping rates settings updated.

= 1.3.6 =

* Improvements - Add new calculation type option: Per product - Charge shipping grouped by product ID.
* Improvements - Add new calculation type option: Per shipping class - Charge shipping grouped by product shipping class.
* Fix - Fix table rates input value issue.

= 1.3.5 =

* Improvements - Add new option: Enable Fallback Request.

= 1.3.4 =

* Improvements - Add new option: Enable Fallback Request.

= 1.3.3 =

* Fix - Change route restriction to single select.
* Improvements - Added fallback to input store location manually on google map error.

= 1.3.2 =

* Fix - Fix issue with localization decimal delimiter.
* Improvements - Added language parameter for Maps API request.

= 1.3.1 =

* Fix - Fix API request URL.
* Improvements - Switched from WP-Cache Object to Transient.

= 1.3.0 =

* Improvements - Add Google Maps Picker.

= 1.2.9 =

* Fix - Fix issue when comma as decimal separator.

= 1.2.8 =

* Improvements - More info in debugging mode.
* Fix - Table rates input fields styling.

= 1.2.7 =

* Fix - Remove Maps Place Picker.

= 1.2.6 =

* Fix - Maps picker.

= 1.2.5 =

* Improvements - Add option to charge shipping per distance unit.

= 1.2.4 =

* Improvements - Add "Map Location Picker" for store location setting.
* Improvements - Setting panel UI/UX improved more user friendly.

= 1.2.3 =

* Improvements - Add new filter hooks: woocommerce_wcsdm_shipping_destination_info.
* Improvements - Add new filter hooks: woocommerce_wcsdm_shipping_origin_info.
* Improvements - Tweak settings panel UI and default value.
* Improvements - Add validation for settings field: gmaps_api_key, origin_lat, origin_lng, table_rates.

= 1.2.2 =

* Fix - woocommerce_shipping_wcsdm_is_available filter.

= 1.2.1 =

* Improvements - Add filter to enable the city field in the shipping calculator form.
* Fix - Filter destination address, address_2, city, postcode fields for shipping calculator request.
* Fix - Change wrong API request param from mode to avoid.

= 1.2.0 =

* Feature - Set visibility distance info to the customer.

= 1.1.1 =

* Improvement - Enable WP Object Cache for API HTTP request to improve the speed and reduce request count to API server.
* Fix - Remove unused js code.

= 1.1.0 =

* Feature - Set cost calculation type per order or per item.
* Localization - Update POT file.

= 1.0.0 =

* Feature - Set shipping cost by-product shipping class.
* Feature - Set unlimited distances ranges.
* Feature - Set origin info by coordinates.
* Feature - Set distances unit: Mile, Kilometer.
* Feature - Set travel mode: Driving, Walking, Bicycling.
* Feature - Set route restrictions: Avoid Tolls, Avoid Highways, Avoid Ferries, Avoid Indoor.

== Upgrade Notice ==

= 3.2.0 =
Percentage surcharges and discounts now apply. Review your shipping rates after upgrading, as customers may see different shipping costs.

= 2.1.0 =
WARNING: Upgrading to version 2.1.0 has some breaking changes. Some settings data will be lost and re-setup the plugin after the upgrade is required. Please upgrade wisely and carefully.

= 2.0.0 =
WARNING: Upgrading from version 1.x to version 2.x is a major update and has breaking changes. Some settings data will be lost and re-setup the plugin after the upgrade is required. Please upgrade wisely and carefully.

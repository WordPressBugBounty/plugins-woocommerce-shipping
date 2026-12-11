=== WooCommerce Shipping ===
Contributors: woocommerce, automattic, harriswong, waclawjacek, samnajian, kloon, ferdev, kallehauge, samirthemerchant, dustinparkerwebdev
Tags: woocommerce, shipping, usps, dhl, labels
Requires Plugins: woocommerce
Requires PHP: 7.4
Requires at least: 7.1
Tested up to: 7.2
WC requires at least: 11.2
WC tested up to: 11.4
Stable tag: 2.5.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A free shipping plugin for US merchants to print discounted shipping labels and compare live label rates directly from your WooCommerce dashboard.

== Description ==

Save time and money with WooCommerce Shipping. This dedicated shipping plugin allows you to print discounted shipping labels and compare live label rates with just a few clicks. There is no need to spend time setting up individual carrier accounts as everything is done directly from your WooCommerce dashboard.

With WooCommerce Shipping, critical services are hosted on Automattic’s best-in-class infrastructure, rather than relying on your store’s hosting. That means your store will be more stable and faster.

To start shipping, simply install this free plugin, create a WooCommerce account, and start saving time and money on your packages.

= Print USPS, UPS, FedEx, and DHL Express shipping labels =
Ship domestically and internationally right from your WooCommerce dashboard. Print USPS, UPS, FedEx, and DHL Express labels at deeply discounted rates. All shipments are 100% carbon-neutral. More carriers are coming soon.

= Compare live shipping label rates =
Compare live rates across carriers to make sure you get the best price without guesswork or complex math.

= Split shipments =
Send orders in multiple shipments as products become ready.

= Optimized tracking =
Our built-in Shipment Tracking feature makes it easier for you and your customers to manage tracking numbers by automatically adding tracking IDs to “Order Complete” emails.

= Address verification at checkout =
Say goodbye to undeliverable packages and the hassle of managing incorrect addresses by enabling address verification at checkout. Including your customers in the shipping process will reduce failed deliveries, costly returns, and guesswork.

= Supported store countries and currencies =
WooCommerce Shipping currently only supports stores shipping from the following countries and using the following currencies. Please note you can still ship internationally, this is only applicable to your store's location.

**Store countries**
- United States (US)
- American Samoa (AS)
- Puerto Rico (PR)
- United States Virgin Islands (VI)
- Guam (GU)
- Northern Mariana Islands (MP)
- United States Minor Outlying Islands (UM)
- Federated States of Micronesia (FM)
- Marshall Islands (MH)

**Store currencies**
- United States Dollar (USD)

== Installation ==

This section describes how to install the plugin and get it working.

1. Install and activate WooCommerce if you haven't already done so
1. Upload the plugin files to the `/wp-content/plugins/woocommerce-shipping` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress
1. Connect to your WordPress.com account if you haven't already done so
1. Want to buy shipping labels? First, add your credit card to https://wordpress.com/me/purchases/billing and then print labels for orders right from the Edit Order page

== Frequently Asked Questions ==

= What external services does this plugin rely on? =

This plugin relies on the following external services:

1. WordPress.com connection:
	- Description: The plugin makes requests to our own endpoints at WordPress.com (proxied via https://api.woocommerce.com) to fetch shipping rates, verify addresses, and purchase shipping labels.
	- Website: https://wordpress.com/
	- Terms of Service: https://wordpress.com/tos/
	- Privacy Policy: https://automattic.com/privacy/
2. WooCommerce Usage Tracking:
	- Description: The plugin will send usage statistics, provided the user has opted into WooCommerce Usage Tracking.
	- Script: https://pixel.wp.com/t.gif
	- Terms of Service: https://wordpress.com/tos/
	- Privacy Policy: https://automattic.com/privacy/
3. Sentry.io:
	- Description: The plugin catches critical errors in the user interface and sends a summary of the technical issue to Sentry for debugging purposes.
	- Website: https://sentry.io/
	- Terms of Service: https://sentry.io/terms/
	- Privacy Policy: https://sentry.io/privacy/
4. Sift.com:
	- Description: The plugin utilizes Sift (a fraud prevention and risk management platform) to calculate fraud scores for shipping label purchases made through the WordPress admin interface.
	- Website: https://sift.com/
	- Script: https://cdn.sift.com/s.js
	- Terms of Service: https://sift.com/legal-and-compliance/tos/
	- Privacy Policy: https://sift.com/legal-and-compliance/service-privacy-notice

= Do I need to use WooCommerce Tax or Jetpack? =

There’s no need to have Jetpack or WooCommerce Tax installed on your site — the new experience connects directly through your WordPress.com account for speed and simplicity.

= Why is a WordPress.com account connection required? =

We connect to your WordPress.com account to authenticate your site and user account so we can securely charge the payment method on file for any labels purchased.

= What shipping carriers are currently supported? =

* USPS
* UPS
* FedEx
* DHL Express

With more carrier support in the works.

= Can I buy and print shipping labels for US domestic and international packages? =

Yes! You can buy and print USPS, UPS, and FedEx shipping labels for domestic destinations, and USPS, UPS, FedEx, and DHL Express shipping labels for international destinations. Shipments need to originate from the U.S.

= This works with WooCommerce, right? =

Yep! We follow the L-2 policy, meaning if the latest version of WooCommerce is 8.7, we support back to WooCommerce version 8.5.

= Are there Terms of Service? =

Absolutely! You can read our Terms of Service [here](https://wordpress.com/tos).

== Screenshots ==
1. WooCommerce Shipping label purchase screen.
2. WooCommerce Shipping now supports select UPS services.
3. WooCommerce Shipping split shipment screen.
4. WooCommerce Shipping multiple origin address selection.
5. WooCommerce Shipping print label screen.
6. WooCommerce Shipping address validation at checkout suggestion.

== Changelog ==

= 2.5.3 - 2026-12-10 =
* Tweak - Replace bundled components with WordPress core components.
* Fix   - Show why a SCAN Form could not be created when none of the selected labels can be added, instead of a generic message.
* Fix   - Bound shared shipping package metadata so oversized values cannot exhaust memory when labels are read.
* Fix   - Allow page caches to cache non-shipping pages when another plugin makes an internal REST API request.
* Fix   - Keep dismissed server notices hidden on the HPOS orders page.
* Tweak - Show WooCommerce Shipping admin notices only on shipping, order, and plugin screens, and only to administrators and shop managers.
* Fix   - Name the WordPress.com account a card must be added to when the label purchase screen still can't find one, instead of spinning forever.
* Tweak - WordPress 7.2 Compatibility.
* Fix   - Give the savings notice in the label purchase screen even padding and space below the total, keep the order details aligned below the shipment tabs, and stop shipment tab checkmarks overlapping their labels.
* Fix   - Flag a SKU or GTIN/EAN longer than 50 characters on EU customs items in the label purchase screen, instead of failing when rates are fetched.
* Fix   - Flag EU product identifiers containing [ ] ; = or line breaks in the label purchase screen, instead of failing when the label is bought.
* Fix   - Show the invalid EU product ID error as it is when buying a label, instead of a generic server error.
* Dev   - Update the number formatting library used for prices, and development dependencies, to patched versions.
* Fix   - Try to connect to WordPress.com again each time the Connect button is clicked, instead of repeating the error from an earlier failed attempt.
* Tweak - Update the Jetpack Connection package to 9.19.0.
* Fix   - Safely decode legacy shipping package metadata.
* Fix   - Warn about city/postcode mismatches and unverified addresses before label purchase.
* Fix   - Refresh rates when an envelope's size or weight changes.
* Fix   - Stop a SCAN Form batch that mixes labels from different USPS label services before it is submitted, and list the labels in each group.
* Fix   - Stop offering return labels when creating a USPS SCAN Form.
* Fix   - Erase the shipping label address and tracking number from an order's fulfillments when its personal data is erased.
* Fix   - Stop counting and listing refunded items on the shipping label screens.
* Fix   - Stop a very long customer street address from freezing the label purchase screen.
* Tweak - WooCommerce 11.4 Compatibility.
* Fix   - Show why a label purchase failed when the label purchase screen is opened again, instead of an empty form with no error.

= 2.5.2 - 2026-11-18 =
* Fix   - Only let site administrators connect the store to WordPress.com; only its WordPress.com connection owner can accept the Terms of Service.
* Fix   - Improve permission checks for address verification.
* Fix   - Tell merchants why a shipping label refund failed: whether the carrier could not process it and the label can still be refunded later, or declined it.
* Fix   - Export every label in the selected range from Analytics > Shipping Labels, not just the first 100.
* Fix   - Show each shipping rate's full description in the label purchase screen instead of cutting off text that wraps onto a second line.
* Fix   - Resolved a fatal error on sites running Roots/Acorn or other software bundling PSR-3 Log 2.x or 3.x, caused by the bundled box packing library.
* Fix   - Open the sender address form when getting shipping rates with an unverified sender address, and get the rates once it is verified.
* Tweak - Package suggestions are much faster for orders with large quantities. An order too large to pack in a few seconds (by default over 3,000 units; for one product, over 30,000 units on PHP 8) gets no package suggestion, and you pick the package yourself.
* Fix   - Keep label purchase text readable at 200% zoom and with wider text spacing, and darken low-contrast gray text.
* Tweak - Show the label purchase screen's two columns one above the other when there isn't room for both, such as at 200% zoom or in a window about 960 to 1000px wide, so no text is cut off.

= 2.5.1 - 2026-11-11 =
* Fix   - Show the missing EU product ID error as it is when buying a label, instead of a generic server error.
* Add   - Send the store state to the WooCommerce Shipping server.
* Fix   - Open carrier tracking and USPS Media Mail links in a new browser tab each time.
* Fix   - Make shipping rates selectable with the keyboard and show focus indicators in the label purchase screen.
* Fix   - Name the label purchase dialog and its expand buttons for screen readers, and flag invalid package and customs fields.
* Fix   - Keep the apartment or suite number once in the order's shipping address when the label screen verifies it, so labels no longer print it twice or drop it.
* Add   - Add an optional "Apartment, suite, etc." line to the destination address form in the label purchase screen, and send it to the carrier as its own address line.
* Tweak - WooCommerce 11.3 Compatibility.

= 2.5.0 - 2026-10-30 =
* Add   - Ask for the SKU, manufacturer part number and GTIN/EAN of each customs item on shipments into the EU, prefilled from the product.

= 2.4.4 - 2026-10-26 =
* Fix   - Keep each shipment's customs form separate on orders with several shipments.


[View the complete changelog](https://github.com/woocommerce/woocommerce-shipping/blob/trunk/changelog.txt).

== Upgrade Notice ==

= 1.1.0 =
This release includes an automated migration routine for all your existing WooCommerce Shipping & Tax labels and settings.

=== Max Discount Wheel ===
Contributors: mobilesina
Tags: woocommerce, discount, coupon, spin wheel, gamification
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
WC requires at least: 7.0
WC tested up to: 11.3.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A spin-to-win discount wheel for WooCommerce that collects an email address and issues a real WooCommerce coupon for winners.

== Description ==

Max Discount Wheel adds a configurable "spin the wheel" popup to a WooCommerce store. Visitors enter their email address, spin the wheel and receive an instant coupon code. Every result is decided on the server, and winning spins create a real WooCommerce coupon with usage limit, expiry date, minimum cart total and optional email restriction.

The plugin interface, coupon email and front-end wheel are written in Persian. Every string uses the WordPress translation functions, so the plugin can be translated to other languages with the included `.pot` file.

= What store owners get =

* Up to 12 wheel segments with label, type (percentage, fixed amount or blank/no prize), amount, colour and weight.
* A global win probability, so you decide how many visitors actually win.
* Real WooCommerce coupons created through the `WC_Coupon` API: prefix, code length, validity in days, minimum spend, single use and email restriction.
* Three display modes: automatic after a delay, exit intent, or a floating button.
* Full text, colour, logo and overlay customisation without any coding.
* Coupon email with `{coupon}`, `{amount}`, `{expiry_days}`, `{expiry_date}`, `{store_name}` and `{site_url}` placeholders, plus a test email button.
* Statistics for spins, collected emails, created coupons and used coupons.
* A participants list with search, coupon email resend and CSV export (UTF-8 with BOM, Excel friendly).

= Front-end =

* Canvas wheel with smooth animation, no jQuery dependency.
* The result comes from the server over AJAX; the browser never decides the prize.
* Copy-to-clipboard coupon button.
* Responsive, RTL and LTR friendly.
* Accessible dialog: Escape closes it, focus is trapped, `aria-modal`, live region for the result and `prefers-reduced-motion` support.

= Privacy and security =

* Nonce-protected AJAX requests, sanitized email addresses, a honeypot field and IP based rate limiting.
* Only a salted hash of the visitor IP is stored.
* All admin screens require the `manage_woocommerce` capability.
* Uninstalling only removes data when the store owner explicitly opts in.
* Suggested privacy policy text is registered with the WordPress privacy policy guide.
* Wheel entries can be exported and erased with the WordPress personal data tools.

= What data is stored? =

When a visitor submits the spin form, the plugin stores the email address, the chosen wheel segment, the result, the coupon code and discount, the coupon usage status, the date in UTC, a salted one-way hash of the IP address and the browser user agent in the site database. The plugin does not send this data to external servers. Coupon emails are sent through the WordPress mail settings of the site.

Entries stay in the database until the store owner deletes them, a visitor asks for erasure, or the plugin is uninstalled with "Delete all plugin data" enabled. Coupons already created in WooCommerce are store records and are kept.

If "Show only once per visitor" is enabled, the browser stores a cookie named `mdwheel_seen` for the configured number of days. The cookie only remembers that the wheel was shown and contains no personal data.

== Installation ==

1. Upload the `max-discount-wheel` folder to `/wp-content/plugins/`, or install the ZIP from Plugins → Add New → Upload Plugin.
2. Activate the plugin through the Plugins screen.
3. Make sure WooCommerce is installed and active.
4. Go to WooCommerce → Discount Wheel and configure the wheel, coupons, display and email settings.

== Frequently Asked Questions ==

= Does the plugin work without WooCommerce? =

No. WooCommerce is required because winners receive a real WooCommerce coupon. An admin notice is shown when WooCommerce is not active and the wheel is not rendered.

= Is the prize decided in the browser? =

No. The browser only plays the animation. The server decides the result, creates the coupon and returns the winning segment index.

= Are the coupons real WooCommerce coupons? =

Yes. Coupons are created with the `WC_Coupon` class and appear under Marketing → Coupons.

= Can a visitor spin more than once? =

The "once per visitor" cookie option limits the popup to one display. The AJAX endpoint also limits spins per IP address and per email address.

= What happens on a losing spin? =

The wheel lands on a blank segment and no coupon is created. If you delete every blank segment, all spins become winning spins.

= Is the plugin compatible with HPOS? =

Yes. Compatibility with WooCommerce High-Performance Order Storage (custom order tables) is declared.

= Can I translate the plugin? =

Yes. The plugin ships with a complete Persian interface, written with the WordPress translation functions. Use the included `.pot` file in the `languages` folder to translate it to other languages. The text domain is `max-discount-wheel`.

== Screenshots ==

1. Wheel segments settings with live colour preview.
2. Coupon settings.
3. Display and colour settings.
4. Coupon email editor with placeholders.
5. Statistics with spins, collected emails, coupons and the latest participants.

== Changelog ==

= 1.0.0 =
* Initial release.
* Server-side spin result, real WooCommerce coupons, email delivery, statistics, participants list and CSV export.
* Persian interface included.

== Upgrade Notice ==

= 1.0.0 =
First public release.

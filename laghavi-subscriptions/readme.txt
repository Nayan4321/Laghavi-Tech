=== Laghavi Subscriptions for WooCommerce ===
Contributors: nayan4321
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
WC requires at least: 8.0
Stable tag: 1.0.4
License: GPLv2 or later

Subscription products with automatic Stripe renewals, reminder emails, a better My Account, checkout without a cart page, and "Ask for price" products. No other subscription plugin needed.

== Description ==

**Subscription products**

* Tick "Subscription" on any simple product or on each variation (for example Monthly / Yearly).
* Bill every N days, weeks, months or years, with an optional sign-up fee, free trial and number of payments (or until cancelled).
* Prices show as "AED 99.00 / month · 7-day free trial · AED 20.00 sign-up fee". The button says "Subscribe".
* One subscription per order (adding another replaces it); other products can be bought together with it.
* Guests are asked to create an account so they can manage their subscription.

**Payments: WooCommerce > Settings > Payments**

* **Stripe** is added as a payment method there. Customers pay on Stripe's secure checkout page (cards, Apple Pay, Google Pay, 3D Secure). Subscriptions become Stripe Billing subscriptions, so Stripe charges each renewal automatically and retries failed cards. Refunds work from the WooCommerce order screen.
* The Stripe webhook is created automatically when you save your secret key.
* **Any other payment method** (bank transfer, cheque, a future gateway): on each renewal date the customer gets an invoice email with a "Pay now" link and can pay with any method you have enabled. Unpaid invoices put the subscription on hold after 7 days and cancel it after 30 (both adjustable).

**Reminders and emails** (in your WooCommerce email design)

* Upcoming renewal / trial ending reminder (3 days before, adjustable).
* Payment failed, with an "Update card" button (customer) and a note to you.
* Renewal invoice with "Pay now" (non-Stripe methods) and an overdue notice.
* Cancellation confirmation (customer and you).
* Every renewal is a normal WooCommerce order, so customers also get the usual order emails/receipts.

**My Account**

* New overview dashboard: active subscriptions, next payment, order count, recent orders and quick links.
* Subscriptions tab: status, amount, next payment, trial end, payments made, payment history, and buttons to Pay now, Update card, Cancel (at the end of the paid period) and Resume.

**Checkout without a cart page**

* "Buy now" / "Subscribe" goes straight to checkout; any link to the cart opens the checkout.
* Shoppers change quantities (− / +) or remove items right in the checkout's order summary; coupons work there as usual.
* The checkout shows the sign-up fee and a "Recurring total … Next payment on …" line.

**Ask for price**

* Tick "Ask for price" on a product: the price becomes "Price on request" (also hidden from Google's product data), it cannot be bought online, and it shows "Ask for price" (your contact or booking page) and/or "Chat on WhatsApp" with a ready-written message naming the product.

**Currency switcher**

* Your store currency (set in WooCommerce > Settings > General, e.g. US dollar) stays the default; add any others (AED, EUR, GBP…) with an exchange rate in WooCommerce > Settings > Subscriptions > Currencies.
* "Update rates now" (or daily, optional) fetches rates from the free open.er-api.com service, or type your own.
* Per currency: decimals and price rounding (exact, up to whole, ending .99, up to 5), and countries that get it automatically on their first visit (with Cloudflare or WooCommerce's MaxMind geolocation).
* Switcher: floating in a corner, "Pay in USD · AED · EUR" on checkout, and the `[lsub_currency_switcher]` shortcode for your menu or header.
* Prices, sign-up fees, fixed coupons and shipping convert. The order, its Stripe payment and every renewal stay in the currency the customer chose; renewal invoices for other payment methods are priced in that currency too. Admin screens and reports stay in your store currency, and monthly recurring revenue is converted back to it.

**Reviews and download counts**

* Only buyers can review: only logged-in customers who bought a product (or one of its variations) can leave a review for it. Everyone else sees a short note instead of the form, and reviews sent anyway are refused (WooCommerce > Settings > Subscriptions > Reviews).
* Each review shows when the reviewer bought the product, as month and year only: "Purchased in March 2026".
* Download or license count: tick "Show count" in a product's General tab and pick "Number of downloads" (paid orders; renewals and refunded or cancelled orders don't count) or "Number of active licenses" (license keys from Laghavi License Manager that are active now). Use "Add to the count" for numbers from elsewhere, e.g. WordPress.org. `[lsub_downloads]` or `[lsub_downloads id="123" show="licenses"]` shows it anywhere.

**Admin**

* WooCommerce > Subscriptions: counts, monthly recurring revenue, search and filter, and each subscription's details, orders and actions (cancel now / at period end, resume, send renewal invoice now, open in Stripe).
* WooCommerce > Settings > Subscriptions: all options above.

== Setup ==

1. Upload and activate the plugin (WooCommerce must be active). Go to Settings > Permalinks and click Save once.
2. **Stripe:** in Stripe go to Developers > API keys and copy the Secret key. In WooCommerce > Settings > Payments open "Stripe", tick Enable, paste the key and Save. The webhook line should turn green ("Connected"). Use Test mode with a test key first (card 4242 4242 4242 4242).
3. **Products:** edit a product, tick "Subscription" in the General tab (or on each variation) and set the billing period. For dashboards you sell after a meeting, tick "Ask for price".
4. **Settings:** WooCommerce > Settings > Subscriptions: WhatsApp number (e.g. 971501234567), contact or booking page, reminder days, cart options.
5. **Checkout page:** the editable order summary works on the classic checkout. If your Checkout page uses the Checkout block, Stripe and subscriptions still work, but to edit quantities on checkout replace the block with the shortcode `[woocommerce_checkout]`.
6. Do a test purchase in Stripe test mode, then switch Test mode off.

== Notes ==

* Customers are charged in the currency they chose (your store currency by default). Stripe accepts cards from the UAE, UK, US, Germany and most other countries. Cards issued in Russia generally cannot be charged through Stripe; offer those customers bank transfer, which uses invoice renewals.
* Changing a product's price later does not change existing Stripe subscriptions (they keep the price they started with). New subscribers get the new price.
* Coupons apply to the first payment only.
* Deleting the plugin keeps subscription records (financial history). Existing Stripe subscriptions keep charging until cancelled in Stripe.

* With the currency switcher, page-caching plugins must not cache shop, product, checkout or account pages for visitors with the `lsub_currency` cookie (or cache per cookie), otherwise one visitor's currency can show to another. Most caching plugins already skip WooCommerce cart/checkout/account pages.
* WooCommerce's built-in Analytics adds up orders without converting currencies; use WooCommerce > Subscriptions for recurring revenue in your store currency.

== Changelog ==

= 1.0.4 =
* New: products can show the number of active licenses (from Laghavi License Manager) instead of the number of downloads. [lsub_downloads show="licenses"] shows it anywhere.
* Fix: the count now also shows on block themes (under the price block).
* Requires WordPress 6.2 or later.

= 1.0.3 =
* LiteSpeed Cache keeps a separate copy of each page per chosen currency, so cached pages show the visitor's currency.
* Works with Vacanam Language Switcher Pro: the language can choose the currency.

= 1.0.2 =
* Stripe payments can no longer be recorded twice when the webhook and the customer's return from Stripe (or two deliveries of the same webhook) arrive at the same moment: atomic locks for checkout, renewal invoices and the hourly renewal run.

= 1.0.0 =
* First release.

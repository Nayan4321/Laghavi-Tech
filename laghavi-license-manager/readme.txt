=== Laghavi License Manager ===
Contributors: nayan4321
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later

Sell your plugins with WooCommerce on laghavi.site: license keys, site activations and automatic updates.

== Description ==

Install this on your shop (laghavi.site), next to WooCommerce. It is a normal WordPress plugin: no separate server is needed. Your shop's own address is what the Pro plugin talks to for activations and updates.

* **License keys on purchase.** When an order for a licensed product is paid (Processing or Completed), one key is created per item bought. Keys appear on the thank-you page, in the order emails and in My Account.
* **Sites per license.** Set how many sites one key works on (0 = unlimited). Customers move a key by deactivating it in the plugin, or by removing a site in My Account > Licenses. A license is bought one at a time (no quantity box).
* **Plans by number of sites.** Make the product Variable with an attribute such as Sites (1 site / 5 sites / Unlimited sites), give each variation its own price, and set "License: sites per key" on each variation (0 = unlimited, empty = the License tab's number). The License tab (slug, zip, version) stays on the main product.
* **Updates for a period.** Set how long a key gets updates (365 days by default, 0 = lifetime). After that the plugin keeps working but updates stop until renewed.
* **Automatic updates.** Upload the plugin zip on the product. It is stored in a private folder and only sites with an active key can download it. Licensed sites see the new version under Dashboard > Updates like any other plugin.
* **Download in My Account.** As soon as the payment succeeds, My Account > Licenses shows the key (with a Copy button), a Download button for the plugin zip, install steps, and the sites it is used on. The thank-you page and the order email link there too. Downloads only work for the logged-in owner of an active key.
* **Works with Laghavi Subscriptions.** A key bought with a subscription follows it: renewals keep the same key (no new key each month), the key stays active while the subscription is paid, and customers can cancel right on the Licenses page. After cancelling, nothing is charged again and the key keeps working until the end of the paid period; then it expires (the plugin keeps working, updates stop). "Keep my subscription" undoes a cancellation.
* **Refunds.** Refunded or cancelled orders revoke their keys; the plugin switches its Pro features off at its next daily check.
* **Admin screen.** WooCommerce > Licenses: search by key, email or order, revoke or restore, add a year, change the number of sites, remove a site, or create a key by hand.
* **Brute-force protection.** More than 30 wrong keys from one IP in an hour are refused.

== Setting up Sarala Login Page Pro for sale ==

1. Install and activate this plugin on laghavi.site (WooCommerce must be active). Visit Settings > Permalinks once and click Save so the My Account > Licenses page works.
2. Create a WooCommerce product "Sarala Login Page Pro" (Simple product, Virtual + Downloadable not needed).
3. In the product's **License** tab: tick "Sell a license", set Plugin slug to `sarala-login-page-pro`, choose Sites per license and Updates for (days), set Latest version to `1.0.0`, and upload `sarala-login-page-pro.zip`. To sell it as a subscription, also tick "Subscription" in the General tab (Laghavi Subscriptions); "Updates for (days)" is then ignored, because the subscription decides.
4. Publish the product. Buy it once yourself with a 100% coupon to test the key, the email and the activation.

To release an update: build the new zip with a higher `Version:` in the plugin header, upload it on the product, and change "Latest version" to match. Licensed sites see it within 12 hours (or right away from Dashboard > Updates > Check again).

== API ==

Namespace `laghavi-licenses/v1`, all with `license_key`, `site_url` and `slug`:

* `POST /activate`, `POST /deactivate`, `POST /check`
* `GET /update` – latest version info, with a download link for sites allowed to update
* `GET /download` – the zip, for sites allowed to update

== Changelog ==

= 1.4.0 =
* Guides use Lekhana Blog Manager's layouts when it is active: each guide is printed with Lekhana's article layout (reading time, sticky table of contents, reading progress, breadcrumbs and the Lekhana design), and /guides/ is printed inside Lekhana's page. Guides built in Elementor keep their own layout.
* New guides list: search, filters (Free, Pro, Open for me and one per plugin), cards with the plugin, access status and reading time.
* Guide pages show Free / Pro badges, the product, and whether the reader can open it; a guide switcher above the guide and a "keep going" box after it.
* New log-in box on locked guides. "Create a free account" now opens the WordPress sign-up screen (designed by Sarala Login Page) when "Anyone can register" is on, and WooCommerce My Account otherwise.
* A locked guide's page and the list show its intro as a teaser.

= 1.3.0 =
* Multilingual stores (Vacanam, Polylang, WPML): a translated product uses the original product's License tab. Keys bought on any language's page belong to the original product, so plugin slug, file, version, sites, days, updates and guides are set once. Product names in the account, emails and guides show in the visitor's language.
* Licenses saved earlier with a translated product are moved to the original product once, automatically.
* The Licenses screen lists each product once (no translations).

= 1.2.3 =
* Guides list (/guides/) uses the theme's boxed width, without the title banner.
* Guide categories: "Free guides" for guides of free plugins: anyone with a free account can read them, with a "Create a free account" button for visitors.
* Lock labels use an icon instead of an emoji image.

= 1.2.3 =
* Guides list (/guides/) uses the theme's boxed width, without the title banner.
* Guide categories: "Free guides" for guides of free plugins: anyone with a free account can read them, with a "Create a free account" button for visitors.
* Lock labels use an icon instead of an emoji image.

= 1.2.2 =
* Every guide needs a log-in (Guides › Settings, on by default). Guides in a category connected to products also need an active license for one of them.
* Guide pages are never page-cached (LiteSpeed Cache, WP Rocket, W3TC and others are told, and their caches are emptied after the update and when guide rules change).
* Guides › Settings lists every guide category and who can read it; guide screens warn about categories with no product connected.
* Product slugs on guide categories (from an import file) are connected on every admin page load.
* domain.com/guides/ has its own full-width page (no theme title banner, no widget needed): a header and every guide as a card with its status (Open, Your license, Log in to read, License needed) and a button to read it, log in or get a license. Guide categories (domain.com/guides/topic/…) use the same page.

= 1.2.1 =
* Guide pages get their own layout on the site: a guide switcher (grouped by guide category, locked guides marked), a sticky list of the guide's sections built from its headings (click to jump, current section highlighted) and styles for tables. Write guides in the normal editor; the plugin adds the rest. Guides designed with Elementor keep their own layout, are shown full width without the theme title banner (Nioland and similar themes), and "Edit with Elementor" is available on guides.
* Guide categories can name their products by slug (_llm_guide_product_slugs, e.g. in an import file); they are connected to the products automatically.
* Guides made as llm_guide in the first 1.2.0 build are moved to the guide post type.

= 1.2.0 =
* Guides: a Guides post type where a guide category is connected to licensed products. Its posts are shown only to logged-in customers with an active license; others see an access-denied box with log-in and buy links. Protected posts are left out of archives, search, feeds, the REST API and sitemaps, marked noindex and not cached.
* Guides are their own post type at domain.com/guides/page-name/; domain.com/guides/ lists every guide (locked ones by title only, marked "License needed"). Blog posts and categories are not touched.
* [llm_guides] shortcode: the list of guides anywhere.
* Optional download package per product (for example a plugin zip plus a companion plugin zip) for My Account downloads; automatic updates keep using the plugin zip.

= 1.1.2 =
* Invoices: payment details come from the order (payment method, date, transaction ID, and for subscriptions the billing period, automatic renewal and next payment date); the manual "Payment information" field is gone.
* Invoices: a Preview button for each template on WooCommerce > Invoices shows a sample PDF with the values on the page, before saving.
* Checkout: the legal details fields say "(for a tax invoice)" instead of "(optional)".

= 1.1.1 =
* Fix: My Account > Invoices showed "Page not found" after updating until permalinks were saved.
* Fix: "Choose image" for the invoice logo did nothing.

= 1.1.0 =
* Invoices: a PDF invoice (or tax invoice) for every paid order and renewal, three templates, the company's legal name, address and TRN, the customer's legal details (optional, required or off), My Account > Invoices with PDF downloads, the PDF attached to customer order emails, and an Invoice box on each order. Settings: WooCommerce > Invoices.

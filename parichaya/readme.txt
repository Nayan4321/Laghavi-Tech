=== Parichaya Visitor Consent ===
Contributors: nayan4321
Tags: visitor details, consent, gdpr, google one tap, lead capture
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ask visitors with a clear Allow / Deny popup to share name, email, company and phone. Adds IP and city, region, country. No form, consent logged.

== Description ==

Parichaya ("introduction") helps you get to know your visitors, with their permission.

A small popup asks each visitor whether they will share their name and email address with you. **Nothing is read or collected before the visitor clicks Allow.** After Allow, Parichaya gets the details without any form:

1. **Visitors your site already knows.** Their account if they are logged in, the billing details a WooCommerce guest already entered, or the name and email WordPress saved when they left a comment and ticked "Save my name and email".
2. **Readers coming from your newsletter.** Links in your emails can carry the reader's email (for example `?email=*|EMAIL|*` in Mailchimp). It is taken out of the address bar straight away and only used after Allow.
3. **Google.** For everyone else, Google shows its own small "Use this site with Google" window with the account the visitor is signed in to. One tap shares their name and confirmed email. No account is created on your website (unless you switch that on).

= What is saved =

* First name and last name, separately.
* Email address.
* Company website, from a work email (name@acme.com gives acme.com) or Google Workspace. Gmail, Yahoo, Outlook and other free email providers are skipped.
* Phone number, when the visitor already gave it to your site (account, WooCommerce billing details) or it is in your newsletter link.
* IP address.
* Approximate location as "City, Region, Country", worked out on your own server.
* Never passwords, and never card or payment details.

Each of phone, company, IP address and location can be switched off.

= Location without sending IP addresses away =

Parichaya looks the location up on your own server, from:

1. Cloudflare's visitor location headers, when your site is behind Cloudflare (recognised from Cloudflare's own addresses, so visitors cannot fake them).
2. The free MaxMind GeoLite2 City database: add your free MaxMind account ID and licence key and Parichaya downloads it and refreshes it weekly. You can also place a GeoLite2 or GeoIP2 City file yourself (filter `parichaya_mmdb_path`).
3. WooCommerce's geolocation, when WooCommerce is active.

= Built for honest consent =

* Allow and Deny are the same size: refusing is as easy as agreeing.
* Clear default wording that says what you collect, where it comes from and that no account is created. You can change every text.
* After Deny the visitor is not asked again for 30 days (you choose).
* Visitors whose browser sends Global Privacy Control are not asked.
* A consent log records every answer with the version of the wording the visitor saw. Denials hold no personal data.
* The `[parichaya_privacy]` shortcode lets visitors see what you hold, remove it, or be asked again.
* WordPress's Export and Erase Personal Data tools include Parichaya, and suggested privacy policy text is added under Settings › Privacy.
* Optional automatic deletion of visitors not seen for a number of days.

= For you =

* Visitors list with first and last name, email, phone, company, location and IP, search, source filter, confirmed / not confirmed badges, visit counts and CSV download.
* Popup in four positions (bottom left, bottom right, centre, bottom bar), with your colours and corners, and a live preview.
* Works with page caching: the page is the same for every visitor and the popup decides in the browser.
* Fast and light: no jQuery, and Google's script is only loaded after a visitor clicks Allow.

== Installation ==

1. Install and activate Parichaya.
2. Check the texts and design under **Parichaya › Settings**.
3. Optional but recommended: follow **Parichaya › Google setup** (free, about 5 minutes) so visitors your site does not know yet can share their details through Google.
4. Optional: add your free MaxMind account ID and licence key under **Parichaya › Settings › Location and IP address** for city-level locations.
5. Add `[parichaya_privacy]` to your privacy policy page.

== Frequently Asked Questions ==

= Can it read a visitor's name and email from their browser cookies? =

Only from your own website's cookies, and only after the visitor clicks Allow: WordPress's saved comment details and WooCommerce's session. Browsers never let a website read other websites' cookies, so Parichaya cannot see details stored by Google, Facebook or any other site. For visitors you do not know yet, it asks Google to share them, with the visitor's choice.

= Does it collect passwords or card details? =

No, never. Parichaya does not read them from anywhere and has nowhere to store them.

= How exact is the location? =

It is approximate: usually the right country, often the right region and city. Visitors on mobile networks or VPNs may show the network's location.

= Does it create accounts? =

No. It only saves the visitor's details. You can switch on account creation for visitors who share through Google if you want them logged in (for example for WooCommerce checkout).

= Is it GDPR and DPDP friendly? =

It is built for clear, freely given consent: nothing happens before Allow, Deny is as easy as Allow, every answer is logged, and visitors can withdraw at any time. You remain responsible for your own privacy policy and for how you use the details.

= Why does Google's window say "Use [site] with Google"? =

That is Google's own wording for sharing name and email with a website. It is the lightest wording Google offers; Parichaya asks Google not to use "Sign in" or "Sign up".

== External services ==

**Google Identity Services** (only if you add a Google Client ID, and only after a visitor clicks Allow on a page where your site does not know them yet). The visitor's browser loads Google's script from https://accounts.google.com/gsi/client and Google shows its window. If the visitor picks an account, Google gives the browser a signed token with their name, email and Google account ID, which Parichaya checks with Google's public keys from https://www.googleapis.com/oauth2/v3/certs (your server fetches these keys; no visitor data is sent). Google's terms: https://policies.google.com/terms, privacy policy: https://policies.google.com/privacy.

**MaxMind GeoLite2** (only if you add a MaxMind account ID and licence key). Your server downloads the GeoLite2 City database from https://download.maxmind.com once a week, using your account ID and key. No visitor data is sent: locations are looked up in the downloaded file on your server. MaxMind's GeoLite2 end user licence: https://www.maxmind.com/en/geolite2/eula, privacy policy: https://www.maxmind.com/en/privacy-policy. This product includes GeoLite2 data created by MaxMind, available from https://www.maxmind.com.

**Cloudflare** is not contacted by Parichaya. If your site already runs behind Cloudflare, Parichaya reads the visitor location headers Cloudflare adds to each request.

No other outside services are used.

== Screenshots ==

1. The popup with Allow and Deny.
2. Visitors list with sources and CSV download.
3. Settings with live preview.
4. Google setup guide.
5. Location and IP settings.

== Changelog ==

= 1.1.0 =
* First and last name saved separately.
* Company website from work email addresses and Google Workspace accounts.
* Phone number from the visitor's account, WooCommerce billing details or the newsletter link.
* IP address (Cloudflare and other proxies supported).
* Approximate location as City, Region, Country, from Cloudflare headers, a MaxMind GeoLite2 City database (downloaded weekly with your free key) or WooCommerce.
* New columns in the visitors list, CSV download, privacy box and personal data export.

= 1.0.0 =
* First release.

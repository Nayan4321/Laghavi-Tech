=== Parichaya Visitor Consent ===
Contributors: nayan4321
Tags: visitor details, consent, gdpr, google one tap, sign in with apple
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ask visitors with a clear Allow / Deny popup to share name, email, company and phone. Adds IP and city, region, country. No form, consent logged.

== Description ==

Parichaya ("introduction") helps you get to know your visitors, with their permission.

A small popup asks each visitor whether they will share their name and email address with you. **Nothing is read or collected before the visitor clicks Allow.** After Allow, Parichaya gets the details without any form:

1. **Visitors your site already knows.** Their account if they are logged in, the billing details a WooCommerce guest already entered, or the name and email WordPress saved when they left a comment and ticked "Save my name and email".
2. **Readers coming from your newsletter.** Links in your emails can carry the reader's email (for example `?email=*|EMAIL|*` in Mailchimp). It is taken out of the address bar straight away and only used after Allow.
3. **Google.** For everyone else, Google shows its own small "Use this site with Google" window with the account the visitor is signed in to. One tap shares their name and confirmed email. No account is created on your website (unless you switch that on).
4. **Microsoft, Apple, Yahoo.** If Google finds no account, the popup offers "Continue with Microsoft", "Continue with Apple" and "Continue with Yahoo" (the ones you set up, in that order) and a Skip button. Each opens the company's own window where the visitor agrees to share their name and email.

If the visitor shares nothing, or ignores the buttons, the popup closes by itself and their consent is saved. On later visits Parichaya quietly tries again, at most every 3 days: details your site has learned since (an order, an account, a comment, a newsletter link), then Google's small window. No popup is shown again.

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
* After Deny the visitor is not asked again for 30 days (you choose). The Deny answer is logged with the IP address it came from (when "IP address" is on), so you have a record of every answer.
* Visitors whose browser sends Global Privacy Control are not asked.
* A consent log records every answer with the version of the wording the visitor saw. Denials hold no personal data.
* The `[parichaya_privacy]` shortcode lets visitors see what you hold, remove it, or be asked again.
* WordPress's Export and Erase Personal Data tools include Parichaya, and suggested privacy policy text is added under Settings › Privacy.
* Optional automatic deletion of visitors not seen for a number of days.
* For visitors who allowed, the last page they viewed is kept, so you see where they left the site.

= For you =

* Visitors list with first and last name, email, phone, company, location and IP, search, source filter, confirmed / not confirmed badges, visit counts and CSV download.
* Popup in four positions (bottom left, bottom right, centre, bottom bar), with your colours and corners, and a live preview.
* Works with page caching: the page is the same for every visitor and the popup decides in the browser.
* Fast and light: no jQuery, and Google's script is only loaded after a visitor clicks Allow.

== Installation ==

1. Install and activate Parichaya.
2. Check the texts and design under **Parichaya › Settings**.
3. Optional: follow **Parichaya › Microsoft, Apple, Yahoo** to add those accounts. Microsoft and Yahoo are free; Apple needs an Apple Developer membership. Your site must use HTTPS and pretty permalinks.
4. Optional but recommended: follow **Parichaya › Google setup** (free, about 5 minutes) so visitors your site does not know yet can share their details through Google.
5. Optional: add your free MaxMind account ID and licence key under **Parichaya › Settings › Location and IP address** for city-level locations.
6. Add `[parichaya_privacy]` to your privacy policy page.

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

= Why do the Microsoft, Apple and Yahoo buttons say "Continue with"? =

Those companies only share a visitor's details after the visitor clicks and agrees in their own window, and their rules ask websites to label the button "Continue with …" or "Sign in with …". "Continue with" is the lightest wording they allow. No account is created on your website.

= Can Parichaya check Microsoft, Apple or Yahoo without a click? =

No. Unlike Google, these companies have no way for a website to quietly check whether a new visitor is signed in. That is why they are offered as buttons after Google.

= What if the visitor chooses Apple's "Hide my email"? =

You get a private address ending in @privaterelay.appleid.com that forwards to the visitor. To send email to it, register your sending domain in your Apple Developer account.

= Why does Google's window say "Use [site] with Google"? =

That is Google's own wording for sharing name and email with a website. It is the lightest wording Google offers; Parichaya asks Google not to use "Sign in" or "Sign up".

== External services ==

**Google Identity Services** (only if you add a Google Client ID, and only after a visitor clicks Allow on a page where your site does not know them yet). The visitor's browser loads Google's script from https://accounts.google.com/gsi/client and Google shows its window. If the visitor picks an account, Google gives the browser a signed token with their name, email and Google account ID, which Parichaya checks with Google's public keys from https://www.googleapis.com/oauth2/v3/certs (your server fetches these keys; no visitor data is sent). Google's terms: https://policies.google.com/terms, privacy policy: https://policies.google.com/privacy.

**Microsoft identity platform** (only if you add a Microsoft client ID, and only when a visitor clicks "Continue with Microsoft"). The visitor's window goes to https://login.microsoftonline.com, where they choose to share. Your server then sends the one-time code it got back, with your client ID and secret, to https://login.microsoftonline.com to receive the visitor's name and email, and, only if the email is missing, asks https://graph.microsoft.com/oidc/userinfo. Microsoft's terms: https://www.microsoft.com/servicesagreement, privacy statement: https://privacy.microsoft.com/privacystatement.

**Sign in with Apple** (only if you add your Apple Services ID and key, and only when a visitor clicks "Continue with Apple"). The visitor's window goes to https://appleid.apple.com, where they choose to share. Your server then sends the one-time code it got back, with a short-lived secret signed with your key, to https://appleid.apple.com to receive the visitor's name and email (Apple may give a private relay address). Apple's terms: https://www.apple.com/legal/internet-services/terms/site.html, privacy policy: https://www.apple.com/legal/privacy/.

**Yahoo** (only if you add a Yahoo client ID, and only when a visitor clicks "Continue with Yahoo"). The visitor's window goes to https://api.login.yahoo.com, where they choose to share. Your server then sends the one-time code it got back, with your client ID and secret, to https://api.login.yahoo.com to receive the visitor's name and email. Yahoo's terms: https://legal.yahoo.com/us/en/yahoo/terms/otos/index.html, privacy policy: https://legal.yahoo.com/us/en/yahoo/privacy/index.html.

**MaxMind GeoLite2** (only if you add a MaxMind account ID and licence key). Your server downloads the GeoLite2 City database from https://download.maxmind.com once a week, using your account ID and key. No visitor data is sent: locations are looked up in the downloaded file on your server. MaxMind's GeoLite2 end user licence: https://www.maxmind.com/en/geolite2/eula, privacy policy: https://www.maxmind.com/en/privacy-policy. This product includes GeoLite2 data created by MaxMind, available from https://www.maxmind.com.

**Cloudflare** is not contacted by Parichaya. If your site already runs behind Cloudflare, Parichaya reads the visitor location headers Cloudflare adds to each request.

No other outside services are used.

== Screenshots ==

1. The popup with Allow and Deny.
2. Visitors list with sources and CSV download.
3. Settings with live preview.
4. Google setup guide.
5. Location and IP settings.
6. The Microsoft, Apple and Yahoo step after Google.
7. Microsoft, Apple and Yahoo setup.

== Changelog ==

= 1.3.7 =
* The popup closes as soon as the visitor clicks Allow or Deny. No more messages after that (no "thank you", "taking you to…" or "nothing found"): details are shared in the background. Google's own account window may still appear, and Microsoft, Apple or Yahoo open their sign-in page when no Google account is found.
* If saving the answer fails, the popup simply comes back on the next page.

= 1.3.6 =
* Visitors are never told that no account or no details were found. When nothing can be shared they simply see "Thank you! Your choice is saved."
* Every account that is set up is tried in turn: Google first, then Microsoft, Apple and Yahoo, until one shares the visitor's name and email.

= 1.3.5 =
* Visitors are asked only once. After they click Allow and no Google account is found, Parichaya goes straight on to Microsoft (or Apple or Yahoo, whichever is set up first) instead of showing a second question with "Continue with …" and "Skip" buttons. Developers can bring the buttons back with the parichaya_auto_others filter.

= 1.3.4 =
* New: for visitors who clicked Allow, the last page they viewed (address, title and time) and the number of pages they viewed are kept. Shown in the Visitors list, the CSV download and the personal data export.
* New: Visitors list filters: country, confirmed or not, with or without a company, last page contains, and a date range on the last visit or the date they allowed. The CSV download uses the same filters (the button shows how many visitors it will contain).

= 1.3.3 =
* The popup no longer has a × close button and does not close with the Escape key. It stays until the visitor clicks Allow or Deny.
* The Deny button is always shown (the setting to hide it was removed), so visitors can always refuse.
* Insights: "closed it" is no longer counted; the popup card shows answered and left without answering.

= 1.3.2 =
* The Consent log now saves the IP address with every answer, Deny included (when the "IP address" setting is on), and shows it in a new column.
* IP addresses in the Consent log are cleared when the visitor's details are erased, and after the retention period you set.

= 1.3.1 =
* New setting: show or hide the Deny button (Settings › Popup). When hidden, the popup shows Allow and the × close button.

= 1.3.0 =
* Google sign-in uses FedCM only: the popup no longer relies on Google's retired display checks, so "no Google account" is detected straight away.
* Insights: how many times the popup was shown, answered, closed, or left without an answer (only a daily number is kept, no visitor data).
* "Allowed but shared nothing" entries now record the page.
* Fixed the popup button font so themes cannot enlarge the buttons.

= 1.2.0 =
* Microsoft, Apple and Yahoo accounts, offered in that order when Google finds no account, with a Skip button.
* If the visitor shares nothing, the popup closes by itself and the consent is saved.
* Return visits: visitors who allowed but shared nothing are matched quietly later (new site details, then Google), at most every 3 days, with no popup.
* Pop-ups blocked: the provider page opens in the same window and comes back.
* New setup screen with step-by-step guides; secrets are never shown again after saving.

= 1.1.0 =
* First and last name saved separately.
* Company website from work email addresses and Google Workspace accounts.
* Phone number from the visitor's account, WooCommerce billing details or the newsletter link.
* IP address (Cloudflare and other proxies supported).
* Approximate location as City, Region, Country, from Cloudflare headers, a MaxMind GeoLite2 City database (downloaded weekly with your free key) or WooCommerce.
* New columns in the visitors list, CSV download, privacy box and personal data export.

= 1.0.0 =
* First release.

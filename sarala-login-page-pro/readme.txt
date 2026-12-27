=== Sarala Login Page Pro ===
Contributors: nayan4321
Tags: super admin, activity log, password policy, session management, login security
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Pro add-on for Sarala Login Page: password policy, active sessions, suspicious login alerts, super admin, activity log and more.

== Description ==

Requires the free **Sarala Login Page** plugin. Buy a license at [laghavi.site](https://laghavi.site/).

**Strong passwords**

* Choose the roles that need strong passwords (default: administrators, editors, shop managers and authors) and a minimum length (default 12).
* Refuses the 1,000 most common passwords (also with numbers or symbols around them) and passwords that contain the username, display name or email name.
* Checked on the server wherever a password is set: the profile screen, Users > Add New, the reset password screen, sign-up, and WooCommerce's account details, sign-up, checkout and reset password forms. The "Confirm use of weak password" box is hidden for these roles.

**Password expiry (off by default)**

* Passwords of chosen roles expire after a number of days (default 90). When you turn it on, everyone's clock starts that day, so nobody is locked out at once.
* Logging in with an expired password leads straight to the "choose a new password" screen, with a clear message. The dashboard stays closed until a new password is chosen.
* The last passwords (default 5) cannot be used again. They are kept only as WordPress password hashes.
* A reminder email 7 days before a password expires.

**Password reset protection**

* At most 3 reset requests per hour per IP address and per account (you choose the number).
* The "Lost your password?" form (WordPress and WooCommerce) gives the same answer whether or not the account exists, so it can't be used to find out who has an account.
* Optionally turn off password reset by email for chosen roles, such as administrators. The site's only administrator can always reset their password.
* Optionally make reset links expire sooner (default 2 hours when on, instead of WordPress's 24).
* Users get an email when their password was reset; administrators optionally when a user changes their password. Resets, refused requests and changes appear in the activity log.

**Active sessions and session limits**

* Sarala Login > Active sessions lists everyone who is logged in: role, number of sessions, and for each session the IP address, browser and device, country, login time, last seen and expiry.
* Log out a single session, all sessions of a user, or everyone except you.
* Users see their own sessions on their profile and in WooCommerce My Account, with "Log out other devices".
* Per role (all off by default): devices at the same time (log out the oldest session, or refuse the new login), log out after a number of idle minutes, and a fixed session length in hours.
* Administrators are never refused: they get their oldest session logged out instead.

**Suspicious login alerts**

* Each user's last 20 login places (country, network and device) are remembered.
* A login is suspicious when it comes from a new country, from a new network on a new device, from another country than a login less than 2 hours earlier, after many failed attempts, or from an IP address on Transara Pro's malicious list.
* The chosen administrators (default: all) and the user get an email with the time, IP address, country and device. The user's email has a single-use "This wasn't me" link that logs out all their sessions, makes them choose a new password and alerts the administrators.
* Optional (off by default): hold a suspicious administrator login until a 6-digit code sent by email is entered.
* With Transara installed, alerts also go to its webhooks (Slack, Discord, Teams).
* Sarala Login > Suspicious logins shows the last 100.
* The country comes from Transara Pro's country database or Cloudflare's CF-IPCountry header (only on requests that really come from Cloudflare). An outside lookup is available but off by default; without a country, the network and device are compared.

**Emergency switch**

* `define( 'SLPP_DISABLE_SECURITY', true );` in wp-config.php switches off the password, session and suspicious login rules at once (for example if email stops working while login codes are on). Your settings are kept.

**More login providers**

* Slack, TikTok, Twitch, VK (VKontakte), Patreon, Amazon and Disqus, set up in Sarala Login Page > Settings next to the free providers.
* Slack and Twitch ID tokens are checked against their public keys. TikTok shares no email, so TikTok is used to log in to accounts that connected it.

**Button style**

* Icon tiles, outline boxes or brand pills, besides the standard buttons.
* Rounded, pill, square or circle corners.
* Each provider's own colours, or your brand colours (background, text, border, hover) for every button, with a live preview.

**Registration fields**

* Ask for more details when people sign up: text, paragraph, number (with lowest and highest), phone, date, dropdown, radio buttons, multiple select, checkboxes and a single yes/no checkbox.
* Shown on the WordPress and WooCommerce registration forms and when an account is created at checkout; required fields, half or full width, help text and placeholders.
* Saved on the customer's account. Customers change their answers later in My Account > Account details and in their profile; or show a field read-only, or hide it from customers.
* Use billing_phone, billing_company and other WooCommerce keys to fill WooCommerce's own fields.
* Columns in the Users list, every answer on the user's profile, and included in WordPress's personal data export.
* People who sign up with a social log-in are asked to complete required details in My Account.

**CAPTCHA with a backup**

* Cloudflare Turnstile, Google reCAPTCHA v2 or hCaptcha on the login and registration forms (WordPress and WooCommerce).
* If the CAPTCHA can't load or its service can't be reached, the security question appears instead, so a broken CAPTCHA never locks anyone out, the site owner included.

**Encrypted provider keys**

* Client secrets, the Apple private key and the CAPTCHA secret are stored encrypted (AES-256-GCM) with your site's own security keys from wp-config.php. When Pro is deactivated they are stored in plain form again, so the free plugin keeps working.

**Blocked redirects**

* Addresses nobody is ever sent to after logging in or out (paths with *, full addresses or whole domains), whatever a link or another plugin asks for.

**Login redirects**

* Choose the page each role goes to after logging in and after logging out (for example admins to the dashboard, customers to My Account), with a fallback for everyone else.
* Full addresses or paths, with {user_login} and {user_id} placeholders.
* Optionally keep a page the visitor was on their way to.
* Works with password logins, Sarala's social logins, WooCommerce and the login widget.

**Login widget**

* A login box for any sidebar (Appearance > Widgets) or anywhere with `[sarala_login_widget]`.
* AJAX login: no page reload, errors shown in the box. Respects login limits, password expiry and the security question.
* Social login buttons, "Remember me", lost password and register links, each optional.
* Your own HTML for logged-in users with placeholders such as {avatar}, {display_name} and {logout_url}, and your own CSS.

**Profile pictures**

* Users upload their own picture on Users > Profile and WooCommerce My Account > Account details. It replaces Gravatar everywhere WordPress shows an avatar.

**Disconnecting social accounts**

* Choose who may disconnect a connected social account: users and admins, admins only, or the site owner only.
* Stops users from disconnecting their only social login when they never set a password.
* Bulk action on the Users screen to disconnect social accounts, with each disconnection in the activity log.

**Super admin**

* The admin who activates Pro becomes the super admin (you can hand it over later).
* Only the super admin can add or promote administrators. Add one from the Super admin screen by email.
* Other administrators cannot edit, delete or demote the super admin or each other, and cannot deactivate Sarala Login Page.
* Optionally, only the super admin can install/update/delete plugins and themes, switch themes, edit files and update WordPress.
* Optionally hide the super admin from other administrators' Users list.
* Recovery: `define( 'SLPP_OWNER', 1 );` in wp-config.php makes user 1 the super admin.

**User activity**

* "Last activity" for every user on the Users screen, for example "5 mins ago · Edited “About us”".
* A full log: logins and logouts, sign-ups, profile and role changes, posts and pages created, edited, published, trashed and deleted, media uploads, comments, menus, plugins and themes activated, deactivated, installed, updated or deleted, settings changes, and WooCommerce orders, order status changes, account details and addresses.
* Optionally every page each logged-in user opens, on the site and in the admin.
* Filter by user, type and date, see IP address and device, and export to CSV.
* Only the super admin sees it, unless they allow other administrators.

**Hide & restrict, per role or per user**

* Admin menus and submenus (hidden screens cannot be opened by typing the address either).
* Admin bar tools.
* Dashboard widgets.
* Meta boxes and custom fields on the editing screens, including plugin boxes, and Advanced Custom Fields fields.
* Editor blocks (removed from the inserter).
* Editor sidebar panels: Summary, Permalink, Template, Categories, Tags, Featured image, Excerpt, Discussion, Page attributes.
* Editor features: code editor, block locking, block patterns, block directory, Openverse, template editing.

**Login page design**

* Five templates: Glass (frosted card over a background), Split screen (brand panel + form), Wave card (curved brand panel with centred logo), Image card (form + your picture) and Gradient (colourful panel, rounded inputs with icons).
* Your logo (with width), a page background image, a panel image, and a "darken images" slider so text stays readable.
* Colours (button, second colour, page, panel, panel text), font (system or Poppins, Inter, Montserrat, DM Sans from Google Fonts) and corners (square, rounded, pill).
* Your own text: panel headline, panel text, footer ({year} and {site} placeholders), and a title and subtitle for each screen: login, register, forgot password and reset password.
* Hide what you don't want: logo, headline, panel text, footer, titles, subtitles, "Remember me", "Lost your password?", "Register", "Go to site", privacy link, language switcher, the "or" divider, or the whole brand panel on phones.
* Forgot-password, reset-password and registration screens use the same template automatically, also on a custom login URL.
* Fully responsive: on phones the brand panel becomes a header (or hides), and nothing scrolls sideways.
* Desktop and phone previews on the settings screen, including a real reset-password preview.

**Front-end visibility per user tier**

* Every block gets a "Who can see this block" setting: everyone, only chosen roles (and/or logged-out visitors), or everyone except them.
* Classic sidebar widgets get the same setting.

== Installation ==

1. Install and activate the free Sarala Login Page plugin.
2. Upload `sarala-login-page-pro.zip` in Plugins > Add New > Upload Plugin and activate it.
3. Go to Sarala Login > Pro license and enter your key.

== Frequently Asked Questions ==

= What happens when my license expires? =

Everything keeps working. You stop getting updates until you renew. If a license is refunded or revoked, the Pro features switch off.

= Can I move my license to another site? =

Yes. Click "Deactivate on this site" on the Pro license screen, then activate it on the new site. You can also remove sites from My Account > Licenses on laghavi.site.

= Do cached pages respect block visibility? =

Page caching plugins usually serve the same page to every logged-out visitor and skip the cache for logged-in users, so "logged-out visitors" rules and role rules both work. If your cache also serves logged-in users, exclude pages that use role-based blocks.

= Does Pro send data to outside services? =

Only if you turn on "Look up unknown countries with a free outside service" under Sarala Login > Login security (off by default). See External services below.

== External services ==

**Country lookup for suspicious logins (optional, off by default).** When turned on, and the country of a login's IP address is not known from Transara Pro or Cloudflare, the IP address is sent to the service you choose, once per address (the answer is kept for 30 days):

* ipapi.co: `https://ipapi.co/{ip}/country/` – [terms](https://ipapi.co/terms/), [privacy policy](https://ipapi.co/privacy/).
* ip-api.com: `http://ip-api.com/line/{ip}?fields=countryCode` (the free plan has no HTTPS) – [terms](https://ip-api.com/docs/legal), [privacy policy](https://ip-api.com/docs/legal).

Only the IP address is sent, nothing else about the user. Mention it in your privacy policy if you turn it on.

**License server.** The license key, the site address and the plugin version are sent to laghavi.site to activate the license and check for updates.

== Privacy ==

For the new security features Pro stores, on your own site: each user's last 20 login places (IP address, country, network and device), the time of their last password change, hashes of their last passwords (when password expiry is on), and a list of the last 100 suspicious logins. Sessions keep a "last seen" time and country next to WordPress's own session data. Everything is removed when Pro is deleted.

== Changelog ==

= 1.4.1 =
* New: "Use this login page everywhere" (Login design, on by default). Logged-out visitors who open WooCommerce My Account, or a theme link to it, log in, sign up and reset their password on the Sarala login page and then return to where they were. Password reset links that WooCommerce sent earlier keep working.

= 1.4.0 =
* New: strong passwords per role: minimum length, the 1,000 most common passwords refused, no username, name or email in the password. Checked on WordPress and WooCommerce forms.
* New: password expiry per role (off by default) with a "choose a new password" screen at login, no reuse of the last passwords, and reminder emails.
* New: password reset protection: rate limits per IP and per account, the same answer for unknown accounts, reset by email off for chosen roles, shorter reset links, and emails when a password was reset or changed.
* New: Active sessions screen, sessions on the profile and My Account, and per-role limits for devices at the same time, idle time and session length.
* New: suspicious login alerts (new country, new network and device, impossible travel, many failed attempts, malicious IP) by email, with a "This wasn't me" link, optional email codes for administrators, Transara webhooks and a Suspicious logins screen.
* New: security events in the activity log, and the SLPP_DISABLE_SECURITY emergency switch.

= 1.3.1 =
* The daily license check is scheduled once WordPress is ready, so other plugins (such as WooCommerce) no longer load their translations too early.

= 1.3.0 =
* New: registration fields (Sarala Login Page > Registration fields): number, dropdown, radio buttons, multiple select, checkboxes and more on the WordPress and WooCommerce sign-up forms and checkout, editable later in My Account and the profile.
* Fix: the login designer no longer loads translations before WordPress is ready.

= 1.2.0 =
* New: Slack, TikTok, Twitch, VK, Patreon, Amazon and Disqus login (needs Sarala Login Page 1.2.0).
* New: button styles (icon tiles, outline boxes, brand pills), corners and your own colours.
* New: Cloudflare Turnstile, reCAPTCHA or hCaptcha with the security question as automatic backup.
* New: provider keys and the CAPTCHA secret are stored encrypted.
* New: blocked redirects.

= 1.1.0 =
* New: login redirects per role, after login and after logout.
* New: Sarala Login widget and [sarala_login_widget] shortcode with AJAX login, custom HTML and CSS.
* New: custom profile pictures (avatars) on the profile and WooCommerce account pages.
* New: rules for disconnecting social accounts, a Users bulk action, and activity log entries.
* Needs Sarala Login Page 1.1.0 or later.

= 1.0.2 =
* The activity log and other Pro features no longer stop when the daily license check cannot match this site: Pro activates the site again by itself and shows a notice if that fails.
* The license uses the site address from Settings > General, so language plugins that change the address (for example /ar/) no longer confuse it.

= 1.0.1 =
* Works with Sarala Login Page 1.0.1 and later (its new code prefix). Update both plugins together.

= 1.0.0 =
* First release: super admin, activity log, hide & restrict, front-end visibility, login page designer.

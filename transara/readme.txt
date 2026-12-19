=== Laghavi Transara – Speed, Uptime & Security ===
Contributors: nayan4321
Tags: cache, performance, uptime monitor, security, optimization
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Page cache and speed optimisation, uptime and SSL monitoring with alerts, a status page, and a security scan, in one plugin.

== Description ==

Transara makes your site fast, tells you when something breaks, and keeps an eye on its security. Everything is in plain words, with safe defaults.

= Speed =

* **Page cache**: pages are saved as ready HTML files (with a compressed copy) and sent without running WordPress again. Cached pages update by themselves when you edit content, comments or menus. Options for phones, logged-in users, pages, cookies and browsers that are never cached, and query strings that get their own copy. WooCommerce cart, checkout and account pages are never cached.
* **Preload**: pages from your sitemap are cached in the background, so the first visitor gets a fast page too. Links can be loaded early when a visitor is about to click them.
* **Remove unused CSS and critical CSS**: each page gets only the CSS it uses at first, and the rest loads after the page is shown, so the first screen draws at once.
* **CSS and JavaScript**: minify CSS and JavaScript files, load scripts deferred, or delay scripts until the visitor interacts (chat widgets, trackers and ads), with lists of files to leave alone. Minify HTML and remove the emoji script.
* **Images and videos**: lazy load images, load the first images and the main image at once, add missing image sizes, and show a YouTube preview image until the visitor clicks play.
* **Fonts**: host Google Fonts on your own site, show text while fonts load, connect early to other domains and preload font files.
* **Database**: remove old revisions, automatic drafts older than a week, trashed posts, spam and trashed comments and expired temporary data, optimise tables, and do it on a schedule when you turn it on.
* **Heartbeat**: slow down or stop WordPress's background requests in the dashboard, the editor and the website.
* **CDN, Cloudflare and Varnish**: serve files from a CDN, and clear Cloudflare and Varnish together with Transara's cache.
* **Browser caching and compression** rules for Apache and LiteSpeed, and rules to copy for Nginx.
* **Development mode** turns caching and optimisation off for a few hours while you work.
* Export and import your settings.

= Monitoring =

* **Monitors** you add yourself (one by one, or with "Add suggested monitors" for your own site and its SSL certificate): website status, a word on a page (or a word that must not be there), ports (server, database, mail), SSL certificates, and heartbeats for your own cron jobs.
* Checked every minute to every day, with retries before an alert. Nothing is checked until you add a monitor.
* **Uptime** for 24 hours, 7, 30 and 90 days, response time charts and incidents.
* **Alerts** by email and to Slack, Discord, Microsoft Teams or any webhook, when a monitor goes down and when it is back. Pause alerts during maintenance.
* **Health checks** every hour: late background tasks, PHP errors, disk space, updates, the REST API, HTTPS, errors shown to visitors and the PHP version.
* **Status page**: a public page with the monitors you choose, as a block or the [transara_status] shortcode.
* **Speed reports** from Google PageSpeed Insights, on demand or on a schedule you turn on, with history.

= Security =

* **Hardening**: hide the WordPress version, turn off the file editor, hide the user list from the REST API, stop username discovery, one login error message, block PHP files in uploads, block sensitive files and folder listings.
* **Security headers**, and HSTS when you turn it on.
* **Security scan**: WordPress, plugin and theme files compared with the originals from WordPress.org, extra PHP files added inside plugins and themes, files changed since the last scan that no update explains, known malware patterns, PHP files in uploads, and (when you turn it on) known vulnerabilities in your plugins, themes and WordPress.
* **Activity log**: logins, failed logins, new users and role changes, plugin, theme and core changes, settings and content changes, with an alert when someone becomes an administrator.
* A security score with what to fix.
* Works alongside the Sarala Login Page plugin for login security (two-step login, login limits, a custom login address).

= Multilingual =

Transara is translation-ready. Cached pages are kept apart per address, so language folders and language subdomains get their own copy.

== Installation ==

1. Install and activate Transara from Plugins › Add New.
2. Open **Transara**. The page cache and safe speed settings are on; check your site, then turn on more options in Transara › Speed.
3. To monitor uptime, add monitors in **Transara › Monitoring** (or click "Add suggested monitors") and enter where alerts go.
4. Review **Transara › Security** and run the first scan.

== Frequently Asked Questions ==

= Does it work with other caching plugins? =

Use one page cache at a time. Transara tells you when another plugin already uses the page cache file (advanced-cache.php).

= Does it work with Nginx? =

Yes. The page cache works on every server. Browser caching and compression rules are written for Apache and LiteSpeed; for Nginx, Transara › Tools shows the rules to add.

= Something looks wrong after turning on an option =

Turn the option off, or add the file to its "not to minify / defer / delay" list. Development mode turns everything off for a few hours while you look.

= What happens when I deactivate or delete it? =

Deactivating removes the page cache file, the WP_CACHE line and the server rules Transara added (also in the uploads folder), and stops its background tasks. On a multisite network, the shared page cache file stays while Transara is still active on another site. Deleting it also removes its settings, monitoring history, activity log, cached pages and copied fonts.

== External services ==

Transara only contacts the services below, and only when the feature that needs them is used.

* **Google PageSpeed Insights** (googleapis.com): when you run a speed test, or on the schedule you turn on in Transara › Monitoring › Speed reports. Sent: the addresses of the pages to test, and your Google API key if you entered one. [Terms](https://developers.google.com/terms), [Privacy Policy](https://policies.google.com/privacy).
* **Google Fonts** (fonts.googleapis.com, fonts.gstatic.com): only when "Host Google Fonts on your site" is on. Transara downloads the font files your theme already uses once, so visitors no longer contact Google. Sent: a normal download request for those files. [Privacy Policy](https://policies.google.com/privacy).
* **YouTube** (i.ytimg.com): only when "Show a YouTube preview image" is on. Visitors' browsers load the preview image of each embedded video from YouTube; the video itself loads only when they click play. [Terms](https://www.youtube.com/t/terms), [Privacy Policy](https://policies.google.com/privacy).
* **WordPress.org** (api.wordpress.org, downloads.wordpress.org): only when you start a security scan, or turn on "Scan automatically" (off by default), to get the checksums of WordPress and plugin files and the original theme files. Sent: your WordPress version and locale, and the names and versions of plugins and themes from WordPress.org. [Privacy Policy](https://wordpress.org/about/privacy/).
* **WPVulnerability** (wpvulnerability.net): only when "Check for known vulnerabilities" is on. Sent: the names and versions of WordPress, your plugins and themes. [Terms and privacy](https://www.wpvulnerability.com/).
* **Cloudflare** (api.cloudflare.com): only when you enter a Cloudflare API token and zone ID, to clear Cloudflare's cache when Transara's cache is cleared. Sent: your token, zone ID and the addresses to clear. [Terms](https://www.cloudflare.com/website-terms/), [Privacy Policy](https://www.cloudflare.com/privacypolicy/).
* **Your webhook** (Slack, Discord, Microsoft Teams or another address you enter): only when you enter one, for alerts. Sent: the alert text (which monitor, what happened, when).
* **Addresses you monitor**: only monitors you add yourself. While at least one active monitor exists, Transara sends an HTTP request (website and keyword monitors), opens a connection (port monitors) or reads the certificate (SSL monitors) from your server to each address you enter, at the interval you choose. Sent: a normal request with the User-Agent "Transara-Monitor/<version>" and no data about your site. Website checks use the WordPress HTTP API, so private-network addresses and unusual ports are refused.
* **Your own website**: preload and monitors of your own site make requests to it; Varnish clearing sends requests to your own server.

== Privacy ==

* The activity log stores the user name and IP address of each logged event in your database. It is kept for the number of days you choose and can be turned off.
* Transara adds no cookies and no tracking.

== Screenshots ==

1. Dashboard: the page cache, preload, monitoring and security at a glance.
2. Speed settings: page cache, CSS and JavaScript, images, fonts, database, CDN and more.
3. Monitoring: uptime monitors with 24-hour, 7-day and 30-day uptime, WordPress health and speed reports.
4. Security: security score, login protection, file scan and activity log.
5. Tools: development mode, settings export and import, and rules for Nginx.

== Changelog ==

= 1.2.4 =
* Security: cached pages for logged-in users are only sent after WordPress has checked the log-in, so an expired, logged-out or revoked session never gets one. The page cache file (advanced-cache.php) never sends or saves a page for a visitor with a log-in cookie or Transara's cookie; a user's copy is named from their user ID as well as Transara's cookie.
* Fix: no PHP warning on a fresh activation (the cache folder's .htaccess is only read when it exists).
* The cache is cleared once after the update, because logged-in users' copies are named differently.

= 1.2.3 =
* Change: cache for logged-in users now uses Transara's own random cookie, made when a user logs in. WordPress's log-in cookies are never read or hashed.
* Change: cached pages and minified files are now kept in the uploads folder (uploads/transara-cache). The old wp-content/cache/transara folder is removed after the update.
* Change: folders and files are now found with WordPress functions (wp_upload_dir(), plugin_dir_path() and the files WordPress loaded), not with ABSPATH.
* Change: the health check reads PHP's error log setting, which WordPress points at debug.log.

= 1.2.2 =
* Fix: on activation, every part of Transara is now loaded before the page cache file is written, so cached pages send the security headers from the start.
* "Hide the WordPress version" now replaces the version in file addresses with a code that still changes on every update, so browsers always get new files.
* When the vulnerability or WordPress.org checks fail, nothing is cached and the scan says which checks could not be done, instead of "nothing found".
* The page cache no longer shortens the address before making its key. Very long addresses, addresses with many parameters, other host names and responses marked no-store or private are not cached. Addresses with tracking parameters (utm_ and similar) are served from the cache but never saved.
* Cached page files can no longer be opened directly from the web. Headers from other plugins (X-Robots-Tag, Content-Security-Policy, Link, Content-Language) are sent with cached pages too.
* Multisite: only network administrators change the shared page cache file and server rules; each site clears only its own cache.
* wp-config.php and the page cache file are written safely (a temporary file, then renamed).
* Clearing the cache keeps minified files that cached pages may still use.
* Cache lifespan is limited to 1–12 hours, because pages contain security codes (nonces) that expire.
* Only approved comments clear a page's cache. Custom log-in cookie names are supported. Phone copies send Vary: User-Agent.
* Speculative loading follows WordPress (off for logged-in users and plain permalinks).
* Sitemaps for the preload are fetched safely and only from your own site.
* Monitors are no longer added automatically, and the one-minute background task only runs while an active monitor exists.
* Monitors use the WordPress HTTP API and each records its own response time. Heartbeat alerts arrive on time, and switching a monitor to heartbeat works.
* Pausing or editing a monitor closes its open incident. "Check all now" runs in the background.
* The status page is never cached, and shows a neutral message when it has no monitors.
* Speed tests run one at a time in the background and save each result.
* The test alert reports email and webhook separately.
* Webhook and page addresses keep encoded characters.
* The PHP check follows PHP's end-of-support dates.
* Security scan: the vulnerability step can resume, a stuck scan is restarted, unreadable folders are skipped, two scans cannot run at once, and the fix version text is correct.
* The Permissions-Policy header allows camera, microphone and location for your own site.
* The user list is hidden from the REST API only for visitors who are not logged in, so the block editor keeps working for editors and authors.
* The front-end heartbeat is no longer removed by default, nor for logged-in users.
* Database cleanup is off until you turn it on, and removes automatic drafts only when older than a week.
* The activity log records plugin and theme installs, keeps non-English text and limits failed-login rows per IP.
* The settings export leaves out the webhook address.
* Fix: "Show text while Google Fonts load" kept only the last font family when a theme loads several in one link.
* Google Fonts are copied to your site in the background, only from fonts.googleapis.com.
* Scripts with inline code that runs right after them (and the scripts they need) are no longer deferred.
* "Add missing image width and height" keeps a size the author set and only adds the missing one.
* Delayed scripts: page load handlers run once, scripts added later in the page are not missed, and document.write no longer wipes the page.
* Minify HTML keeps comments inside scripts, templates, text areas and pre blocks.
* Minified files are written safely (a temporary file, then renamed).
* Remove unused CSS: 404 and search pages are skipped, each site and address has its own map, used CSS is kept while cached pages use it, and stylesheets with large embedded images are read correctly.
* A CDN address without https:// gets it automatically.
* The YouTube preview files load only on pages with a video.

= 1.2.1 =
* Used CSS is now added with wp_enqueue_style(): it is made on a page's first visit and WordPress loads it from the next visit on.
* Used CSS keeps the same file when a theme adds changing numbers to ids (no new file on every visit).
* Font preloads are printed by WordPress (wp_preload_resources).
* Addresses such as "/wp-content/..." are resolved against the site's origin, so sites installed in a subfolder are optimised correctly.
* Files are found from WordPress's own functions (uploads, themes, plugins); the security scan works when wp-content is outside the WordPress folder.
* Monitors use WordPress's certificate bundle through the Requests library.
* Cached page names: "/a+b" and "/a_b" now get different files.
* "One login error message" uses WordPress's error codes, so it works in every language.
* Reading the sitemaps for the preload runs as a background task, not while the admin screen that cleared the cache is loading.
* Fix: pages were not cached or optimised when Elementor was active (it turns WordPress's template buffer off).

= 1.2.0 =
* New name: Laghavi Transara – Speed, Uptime & Security.
* Security scans no longer run on a schedule until you turn "Scan automatically" on, because a scan contacts WordPress.org.
* Each logged-in user's cache copy is now named with a random key of Transara's own, not with a WordPress key or salt.
* The page cache no longer trusts the X-Forwarded-Proto header sent by visitors (as WordPress's own is_ssl()).
* Pages are optimised and cached through WordPress's template output buffer (WordPress 6.9 or newer).
* Used CSS is served as a stylesheet file from the cache folder.
* Fix: the Security screen and dashboard no longer stop with an error when another login protection plugin is active without Sarala.
* Transara's messages only show on its own screens and the Plugins screen.

= 1.1.1 =
* The security score no longer counts login protection as off when another plugin already protects the log-in page (Wordfence, Limit Login Attempts Reloaded, Loginizer, Solid Security and others).
* The settings form is sanitized as soon as it is read, before each value is checked against its field.
* The page cache cleans the request (address, cookies, browser) as soon as it reads it.
* Tested with WordPress 7.2.

= 1.1.0 =
* New: remove unused CSS and critical CSS.
* New: theme files are compared with the WordPress.org originals in the security scan.
* New: extra PHP files inside plugins and themes are reported.
* New: modified file detection: files changed since the last scan that no update explains.
* Fix: page builders (Elementor, Beaver Builder, Divi, Bricks, Oxygen and others) are never optimised or cached while you edit.
* Fix: the "one login error message" option no longer changes messages on the password reset screen.

= 1.0.0 =
* First release.

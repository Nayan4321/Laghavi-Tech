=== Transara Pro ===
Contributors: laghavidigital
Tags: firewall, malware, backups, monitoring, performance
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Pro add-on for Transara: firewall, malware clean-up, backups, hardening, outside uptime checks, real visitor speed and more.

== Description ==

Transara Pro needs the free Transara plugin. Enter your license key under Transara › Pro license, then open Transara › Pro and click "Connect to the Transara service". No other account is needed.

= Checks from outside your server =

* Your Transara monitors are also checked by the Transara service, from servers in other regions, so you are alerted even when your whole server is down.
* Extra checks only the service runs: other websites and APIs, a value in an API answer (JSON), slow pages, DNS records and domain name expiry.
* Results per region, uptime for 24 hours, 7 and 30 days, response times and incidents in Transara › Pro.

= Alerts =

* Email, SMS, WhatsApp, Telegram, Slack, Discord, Microsoft Teams and any webhook.
* "Also tell me when it works again".
* Escalation: when nobody acknowledges an incident within the time you set, other people are alerted.
* Acknowledge an incident ("I'm on it") from WordPress or from the link in the alert.
* Quiet hours for SMS and WhatsApp (emails are still sent).
* A test alert button.

= Hosted status page =

* A status page on transara.laghavi.site that stays online when your site is down, or on your own address (status.yourdomain.com).
* Your title, logo, colour and a notice, notes on incidents, and an optional password.
* Visitors can subscribe to updates by email.

= Monthly reports =

* Uptime, downtime, incidents and average response per monitor, emailed on the 1st of each month to you or your client, and shown in Transara › Pro.

= Firewall (Transara › Firewall) =

* Blocks SQL injection, script injection, PHP code and path traversal in addresses.
* Blocks known attack tools (sqlmap, Nikto, WPScan, Acunetix…) and PHP files in the uploads folder.
* Limits requests a minute per visitor, and blocks visitors who scan for pages (many "not found" pages).
* Always-block and never-block lists of IP addresses and ranges, a log of blocked requests, and one-click unblocking.
* Your own address is never blocked by the lists. Logged-in users are never rate-limited.

= WebP images (Transara › Speed) =

* A WebP copy of every JPEG and PNG upload and each of its sizes, kept only when it is smaller.
* Pages offer WebP with <picture>, so every browser gets an image it can show and cached pages work for everyone.
* The main image preload asks for the WebP too, so it is never downloaded twice.
* Convert existing images in the background (Transara › Tools). Originals are never changed.

= WooCommerce checks =

Added to Transara's hourly health checks and alerted like them:

* Shop, cart, checkout and account pages published.
* At least one payment method on.
* Many failed payments.
* Orders stopped: no orders in 24 hours on a shop that normally gets several a day.
* WooCommerce background tasks running late.

= More speed (Transara › Speed and Transara › Performance) =

* **Script manager**: turn off a plugin's CSS and JavaScript on pages that don't need it (everywhere, only on, everywhere except, or by post type), with a test mode that applies only to administrators first.
* **Real visitor speed**: Core Web Vitals (LCP, INP, CLS, FCP, TTFB) measured in real visitors' browsers, for phones and computers, the slowest pages and a 30-day trend, with an alert when a value turns poor. No cookies, IP addresses or personal data are stored, and the data is kept 30 days.
* **Slow plugin finder**: one click loads a few of your pages and ranks plugins, the theme and WordPress by load time, hook time, database queries and memory.
* **AVIF images**: an AVIF copy next to the WebP copy when your server can make one, offered first in the same <picture>.
* **Image compression**: re-save JPEGs at the quality you choose, pack PNGs without loss, scale down oversized uploads, compress existing images in the background, and restore the originals at any time.
* **Object cache**: Redis or Memcached, with a connection test, turn on and off, empty, and hit ratio. If the server can't be reached, the site keeps working without it.
* **Host tracking scripts locally**: Google Analytics, Google Tag Manager, Meta Pixel and Microsoft Clarity scripts served from your own site and refreshed daily.
* **Lazy load iframes and videos**: YouTube, Vimeo (with a preview image), maps and self-hosted videos load only when they come into view.

= Firewall (Transara › Firewall) =

* **Web application firewall**: SQL injection, script injection (XSS), file inclusion, path traversal and code injection are checked in addresses, form posts, JSON and cookies, after common hiding tricks are undone. Each rule group can block or only log.
* Requests for sensitive files (.env, .git, backups of wp-config.php, web shells) and known scanner tools are refused.
* **Custom rules** on the address, a parameter, user agent, referer, IP or range, method, cookie, header or country: block, allow, log or rate-limit. Export and import.
* **Known malicious addresses**: public block lists (FireHOL, Spamhaus DROP, and optionally IPsum and Emerging Threats), updated daily.
* **Country blocking and bad bots**: block or allow countries for the whole site, the login and dashboard, or forms only; block AI scrapers and aggressive crawlers, and fake search engine bots.
* **Flood and DDoS limits**: limits a minute for page views, form posts, logins, searches and "not found" pages, network limits, and an "under attack" mode with a browser check that can turn on by itself.
* **XML-RPC**: turn it off, or keep it on safely (no multicall, limited logins, no pingbacks, Jetpack only).
* **REST API access control**: logged-in users only, block chosen routes, hide the route list, rate limits.
* **Comment spam**: a hidden trap field, a time check that works on cached pages, link limits, banned words and bad addresses. Trackbacks and pingbacks can be turned off.
* **Event log** with filters, CSV download, top addresses, countries and rules, and one-click block or allow.
* **Turn off author pages**, so usernames can't be found from them.
* Administrators are never blocked.

= Hardening (Transara › Hardening) =

* A score with pass, warning and fail checks, and a one-click fix for most of them: WordPress version information, file editing, PHP in uploads, wp-config.php and .htaccess protection and permissions, sensitive files, folder listings, unneeded HTTP methods, security headers one by one (X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, HSTS), a Content Security Policy builder with a report-only mode, HTTPS, mixed content, secure cookies, the database table prefix, salts and keys (with new ones in one click), features you don't use, and server information in headers.
* Every file is backed up before it is changed, and wp-config.php is put back by itself if the site stops answering.

= Malware and file changes (Transara › Security and Transara › Repair) =

* **File change alerts**: a record of every code file, alerts for added, changed and deleted files with the differences, accept changes, and a new record after updates.
* **Malware clean-up**: repair WordPress, plugin and theme files from the WordPress.org originals, quarantine and restore files, remove injected code, and scan the database for injected scripts, spam links and unknown administrators.
* **Suspicious uploads**: PHP hidden in images, double extensions and scripts in SVG files.
* **Backdoors and malicious code**: a larger signature set for PHP and JavaScript (skimmers, redirects, web shells).
* **Scan schedule**: hourly, twice a day, daily or weekly, quick or full.
* **Vulnerability auto-fix**: update automatically when a fix exists, optionally turn off high-risk plugins with no fix, and block direct access to the vulnerable plugin's files until it is fixed.

= Backups (Transara › Backups) =

* Database and files, by hand or daily, weekly or monthly, keeping the number you choose.
* Stored on this server, or off-site in Amazon S3, Backblaze B2, Wasabi, Cloudflare R2, DigitalOcean Spaces, Dropbox, Google Drive or FTP.
* One-click restore, with a safety copy of the database first and a short "back soon" page for visitors while files are restored.

= More checks (Transara › Checks, Changes and Links) =

* **Email checks**: a log of every email sent and failed, alerts on failures, SPF, DKIM, DMARC and MX checks with advice, and a test email.
* **Form checks**: daily test sends of Contact Form 7 and Elementor forms (no real emails and no fake leads), and a "no leads lately" alert with Aarye Marketing Addon for Forms.
* **Step-by-step checks**: log in, WooCommerce shop to product to cart to checkout, and search, every hour, with an alert naming the step that failed.
* **Defacement and visual change alerts**: chosen pages compared with an approved copy: blank pages, big text changes, new outside scripts and iframes, spam words, redirects and title changes.
* **Broken links and 404 monitor**: a log of "not found" pages, a redirect manager (301, 302, 410) with suggestions and CSV import and export, and a background broken-link check.


== External services ==

* **Laghavi Digital license server (laghavi.site)**: checks the license key when you activate it and once a day, and offers updates. Sent: the license key, this site's address and the plugin name.
* **Transara service (transara.laghavi.site)**: only after you click "Connect". Sent: the license key and this site's address (to connect), then your monitors (names, addresses and check settings) and your alert and status page settings, whenever they change and at most hourly. The service checks the addresses you monitor and sends alerts to the email addresses, phone numbers, Telegram chat and webhooks you entered. Disconnecting deletes this site's checks, history and status page on the service.
* SMS and WhatsApp alerts are sent by the service through Twilio, Telegram alerts through Telegram, and webhooks to the addresses you enter.
* **WordPress.org** (downloads.wordpress.org, plugins.svn.wordpress.org, themes.svn.wordpress.org, core.svn.wordpress.org): when you repair files or a plugin is updated automatically. Sent: the names and versions of the files to fetch.
* **DB-IP** (download.db-ip.com): once a month, only when country blocking or country lookups are on, to download the free DB-IP Lite country database. Nothing about your site or visitors is sent. IP geolocation by [DB-IP](https://db-ip.com), licensed under CC BY 4.0.
* **Block lists** (iplists.firehol.org, www.spamhaus.org, api.github.com for IPsum, rules.emergingthreats.net): once a day, only for the lists you turn on. Nothing about your site or visitors is sent.
* **Tracking scripts** (www.googletagmanager.com, www.google-analytics.com, connect.facebook.net, www.clarity.ms): once a day, only when "Host tracking scripts locally" is on, to download the scripts your site already uses. Visitors then load them from your site.
* **Vimeo previews** (vumbnail.com): only when lazy loading of Vimeo videos is on; visitors' browsers load the preview image of each video.
* **Backup storage**: only the destination you choose (your S3-compatible storage, Dropbox, Google Drive or FTP server). Sent: the backup files and the keys you entered for that service.
* **Broken-link check**: when on, it requests the addresses your pages link to, to see whether they still work.
* Real visitor speed, the slow plugin finder and the object cache send nothing outside your own server.

== Changelog ==

= 1.1.2 =
* Works with the free plugin from WordPress.org, now named Laghavi Transara (folder laghavi-transara). WordPress no longer asks for the old "transara" plugin before Pro can be activated.
* Backups skip the laghavi-transara folder as well.

= 1.1.1 =
* Lazy loading of iframes and turning off XML-RPC now run fully inside Transara Pro (needs Transara 1.1.1 or later; update both).

= 1.1.0 =
* New: script manager, real visitor speed, slow plugin finder, AVIF images and compression, Redis and Memcached object cache, tracking scripts hosted locally, lazy loading of iframes and videos.
* New: web application firewall with custom rules, malicious IP lists, country blocking and bad bots, flood limits, XML-RPC and REST API control, comment spam protection and an event log.
* New: hardening suite with one-click fixes, file change alerts, malware clean-up, backdoor and upload checks, scan schedule and vulnerability auto-fix.
* New: off-site backups with one-click restore.
* New: email checks, form checks, step-by-step checks, defacement alerts, broken links and 404 monitor.
* New: turn off XML-RPC and author pages.
= 1.0.0 =
* First release.

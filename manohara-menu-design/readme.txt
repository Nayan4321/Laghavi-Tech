=== Manohara Menu Design ===
Contributors: nayan4321
Tags: mobile menu, menu design, responsive menu, elementor menu, hamburger menu
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Animated menu designs for any theme and page builder. Give desktop, tablet and mobile their own menu and design, with your colours and fonts.

== Description ==

Manohara Menu Design gives your site's menu a modern look without touching your theme. Choose a ready-made template, set your colours and font, and decide what each device shows.

**A different design on every device**

* Keep your theme's desktop menu and only change the mobile menu – or the other way round.
* Each device (desktop, tablet, mobile) is set on its own: keep the theme's design, or choose a Manohara template.
* Each device can even show a different menu: a short menu on phones, the full one on desktop.
* "Copy settings from" copies one device's setup to another in one click.
* Devices are told apart by screen width in CSS, so it works with every page cache.

**7 free templates**

* **Slide-down panel** – the menu slides down under the header, with buttons on top, round arrows for submenus and a row of extra links below.
* **Full-screen overlay** – the menu fills the screen with a smooth fade; submenus slide in with a back button.
* **Dropdown list** – a centred list drops down under the header, with dividers and a highlighted last item.
* **Side drawer** – a panel slides in from the side over a dimmed page.
* **Classic** – items side by side with an animated underline and smooth dropdowns.
* **Pills** – rounded buttons with the current page highlighted.
* **Vertical list** – a stacked menu for sidebars and footers.

**Make it yours**

* 12 colours: header bar, menu background, text, hover, accent, submenu arrows, lines, extra links, dimmed page.
* Font (your theme's font, a font your site already loads, or a built-in font stack – nothing is loaded from outside), text size, weight, letter spacing, upper case, spacing and roundness.
* Animation speed and movement (smooth, springy, ease, even).
* Use different colours and fonts on one device only.
* Call-to-action buttons in the menu with your own text and link ("Contact us", "Call now", "WhatsApp us"), above or below the menu. Links can be web addresses, phone numbers, e-mail addresses or WhatsApp numbers.
* Social icons (Facebook, Instagram, X, LinkedIn, YouTube, TikTok, Pinterest, WhatsApp, Telegram, e-mail, phone) right after the menu items or at the bottom of the menu.
* A header bar with your logo (or another image), an optional button such as "Contact" or "Call", an optional search button, stays at the top when scrolling.
* **Sticky header**: keep your theme's or page builder's header at the top while scrolling, on desktop, tablet and phone separately.
* Live preview of desktop, tablet and mobile while you design.

**Works everywhere**

* **Theme menu location** – the design replaces your theme's menu where you choose, on the devices you choose.
* **Elementor** – the "Manohara menu" widget.
* **Block editor and site editor** – the "Manohara menu" block.
* **Divi, Beaver Builder, Bricks, Oxygen, WPBakery and others** – the `[manohara_menu id="1"]` shortcode.
* **PHP** – `<?php manohara_menu( 1 ); ?>` in a theme template.

**Light and fast**

* No jQuery and no libraries: one small script (about 7 KB) and only the styles of the templates you use.
* Nothing is loaded on pages where no design shows (the sticky header, when switched on, adds one small script).
* Smooth animations use CSS transforms; visitors who ask their device for less motion get instant menus.
* Keyboard friendly: Esc closes, focus stays inside full-screen menus, ARIA labels on every button.
* Works in right-to-left languages.

**Multilingual sites**

* Works with Vacanam Language Switcher, Polylang and WPML: a menu chosen in a design is replaced by its copy in the visitor's language.
* Button text, button links and logo images are registered with your translation plugin, so you translate them in its string list.
* The logo leads to the home page of the current language.
* Right-to-left languages (Arabic, Hebrew, Persian, Urdu) mirror arrows, drawers and submenus.
* TranslatePress translates the menu text directly on the page.

== Installation ==

1. Install and activate the plugin.
2. Go to **Appearance > Manohara Menu** and click **Add a menu design**.
3. In **General**, choose the theme menu location the design applies to (or leave it empty to place it with the widget, block or shortcode).
4. Open **Desktop**, **Tablet** and **Mobile**: keep the theme design or choose a template for each.
5. Set colours, typography and animation, and click **Save changes**.

== Frequently Asked Questions ==

= Can I change only the mobile menu? =

Yes. Leave Desktop and Tablet on "Theme design" and choose a template for Mobile. Your theme's menu stays as it is on the larger screens.

= Can each device show a different menu? =

Yes. Each device has its own "Menu on this device" setting. Make the menus in Appearance > Menus.

= My theme's header still shows next to the new header bar. =

When a device uses its own header bar, the plugin hides the theme's header on that device. The common themes are covered; for others, add your theme's header selector (for example `.site-header`) in Appearance > Manohara Menu > Your theme's header. Or choose "In the theme's header, where its menu is" for the menu button.

= Does it work with page caching? =

Yes. All devices are in the page and CSS shows the right one by screen width, so cached pages are the same for everyone.

= Can I add a "Contact us" or "Call now" button and social icons? =

Yes. In a device's section, Buttons takes two buttons with your own text and link (a page, a phone number, an e-mail address or a WhatsApp link), above or below the menu, and Header bar takes one more button next to the menu button. Social links are set once in General and show on every mobile menu, right after the menu items or at the bottom.

= Where do I set the screen sizes of tablet and mobile? =

In Appearance > Manohara Menu > Screen sizes. By default mobile is up to 767 px and tablet up to 1024 px.

= Does it load fonts or anything from other websites? =

No. The plugin does not connect to any external service and does not load fonts from outside your site.

== Screenshots ==

1. Slide-down panel on mobile with buttons, round arrows and extra links.
2. Full-screen overlay menu.
3. Dropdown list with a highlighted last item.
4. The editor: sections on the left, templates and options in the middle, live preview on the right.
5. The list of designs, each with its design per device.

== Changelog ==

= 1.4.1 =
* New: Appearance › Manohara: more plugins lists the other free Laghavi plugins, with Install, Activate and Details buttons that use WordPress's own installer.
* The box on the Manohara screen now links to that page.
* Tested with WordPress 7.2.

= 1.4.0 =
* New: Appearance › Manohara Pro shows what Manohara Menu Design Pro adds, with a "Get Pro" link on the Plugins screen. Both are hidden when Pro is active.
* New: a "More free plugins from Laghavi" box on the list of menu designs; each suggestion can be hidden.
* New: after 3 days, a small card asks for a review on WordPress.org. "Maybe later" brings it back after 7 days; "I already did" hides it for good.

= 1.3.0 =
* New: Sticky header. Keep your theme's or page builder's header (or the Manohara header bar) at the top of the screen while visitors scroll, separately for desktop, tablet and phone (Appearance > Manohara Menu > Sticky header). Boxed and transparent headers stay in place, get a background while stuck and an optional soft shadow; headers your theme already keeps at the top are left alone.
* Fixed: the main menu's text size was ignored on themes that set a size for every link (sub-menus already worked).
* Fixed: the Manohara header bar did not stay at the top on sites whose CSS sets "overflow-x: hidden" on the page (common in themes and custom CSS).

= 1.2.1 =
* New: with Vacanam Language Switcher, the header bar can show a different logo for each language (for example an Arabic logo on Arabic pages).
* New: `manohara_logo_id` filter for the header bar's site logo.

= 1.2.0 =
* New: a design also replaces its menu where the theme or a page builder header prints it without a menu location (for example header menu widgets of themes such as Nioland). Can be turned off per design.
* New: dropdown arrow style per design: arrow, in a circle, in a rounded square, or hidden in the bar; size, colour and background. Theme button borders no longer show around it.
* New: for menu-button designs, "Only the menu button, in your header where the menu is" is the first choice and the default for new designs: no extra bar, your header keeps its own logo.
* Fixed: the menu panel opening inside headers that use a transform (sticky Elementor headers); it now always covers the screen.
* Fixed: theme button borders around the menu button.

= 1.1.0 =
* Multilingual: menus follow the visitor's language with Vacanam Language Switcher, Polylang and WPML; button text, button links and logo images can be translated; the logo leads to the home page of the current language.
* Block themes: Appearance › Menus stays available, so the menus a design shows can be created and edited.
* Add-ons can add mega menus, icons and badges to menu items.
* Device styles are added the WordPress way (no inline style tag).

= 1.0.0 =
* First release: 7 templates, a design per device, a menu per device, call-to-action buttons, social icons, colours, typography, animation, live preview, theme location, Elementor widget, block and shortcode.

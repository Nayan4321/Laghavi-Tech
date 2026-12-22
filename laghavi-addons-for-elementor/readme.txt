=== Laghavi Addons for Elementor ===
Contributors: laghavidigital
Tags: elementor, elementor addons, elementor widgets, header footer builder, team members
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

79 Elementor widgets, 18 extensions, a header and footer builder, 29 ready sections and 3 full page templates you can insert in one click. Turn on only what you use.

== Description ==

Laghavi Addons for Elementor adds widgets, extensions and ready-made sections to the free Elementor page builder. Every widget and extension can be switched off on its own, and each one loads its CSS and JavaScript only on pages that use it.

= Widgets =

* **Text and content (13):** Team Members (circle photos with an outer ring, photo cards with a colour fade, classic cards), Dual Colour Heading, Animated Text, Highlighted Heading, Creative Button, Dual Button, Info Box, Feature List, Styled List, Call to Action, Image Banner, Flip Box, Divider.
* **Interactive (12):** Tabs, Accordion and FAQ (with FAQ schema), Image Accordion, Popup Box, Tooltip, Countdown, Counter, Progress Bar, Pricing Table, Testimonials, Interactive Circle, Section Scroll Dots.
* **Images, video and maps (11):** Media Carousel, Filterable Gallery with lightbox, Image Scroll, Before and After, Lottie Animation, SVG Line Drawing, Video Box, Sticky Video, Map, World Clock, Weather.
* **Posts and listings (9):** Post Grid (filters, load more), Post Timeline, Post Ticker, Data Table, CSV Table, Code Snippet, Event Calendar, Tag Cloud, Login / Register Form.
* **Header, footer and site (11):** Navigation Menu, Search Form, Breadcrumbs, Site Logo, Site Title, Site Tagline, Copyright, Page Title, Post Info, Retina Image, Cart Icon.
* **WooCommerce (16):** Product Grid (quick view, load more), Product Carousel, Product List, Add to Cart Button, Cart Page, Checkout Page, Product Compare, and single product parts: Title, Price, Rating, Short Description, Description, Tabs, Images, Meta, Stock.
* **Forms (7):** a built-in Contact Form (no other form plugin needed; sends by email, with spam protection), and stylers for Contact Form 7, WPForms, Fluent Forms, Gravity Forms, Ninja Forms and weForms.

WooCommerce and form widgets appear only when that plugin is active.

= Extensions =

Display Conditions, Wrapper Link, Floating Effects, Equal Height, More Shape Dividers, Background Shapes, Liquid Glass, Tooltips, Hover Effects, Image Masking, Vertical Text, Custom JavaScript (administrators only), Reading Progress Bar, Scroll to Top, Table of Contents, Duplicate Posts, and the Header & Footer builder.

= Header and footer builder =

Build your header, footer or a block before the footer with Elementor and choose where it shows: the whole site, the front page, posts, pages, archives, search, 404 or chosen pages, with exclusions and user roles.

= Templates =

Open a page in Elementor and click the pink Laghavi button next to the + and folder icons. The Laghavi Templates library opens with a preview picture of every section, categories and a search box. Click Insert and the section is added to your page right where you clicked, ready to edit. There are 29 sections: team, hero, features, call to action, pricing, FAQ, stats, testimonials, gallery, logos, video, blog, timeline, headers, footers, page header, shop grid and more. Under Pages there are 3 full page bodies (Property Rental, Asset Management, Real Estate). They are built only from Elementor and Laghavi widgets, so every heading, button, number and photo can be edited in the panel. The photos are free stock photos meant to be replaced with your own.

All images in the templates are made for this plugin and can be used freely.

== Installation ==

1. Install and activate Elementor.
2. Upload the plugin folder to /wp-content/plugins/ or install it from Plugins → Add New, then activate it.
3. Open Laghavi Addons → Widgets to turn widgets and extensions on or off.
4. In the Elementor editor, find the widgets in the "Laghavi Addons" panel.

== Frequently Asked Questions ==

= Do I need Elementor Pro? =

No. Everything works with the free Elementor.

= Is this plugin made by Elementor? =

No. Laghavi Addons for Elementor is made by Laghavi Digital and is not made, endorsed or supported by Elementor Ltd.

= Will it slow down my site? =

Each widget loads its own small CSS and JavaScript file only on pages where it is used, and no jQuery plugins or icon fonts are added. Turn off what you do not need on the Widgets screen.

= Where do I find the templates? =

In the Elementor editor. Click the pink Laghavi button in any "add section" area (at the bottom of the page, or the + between sections). The section you pick is inserted at that spot.

= Load more or the login form does not work =

These use the "Load more, filters and front-end login" extension, which is always on. If you use full-page caching, exclude the login page from the cache so the form gets a fresh security token.

= What happens when I delete the plugin? =

Its settings are removed. Header and footer layouts you built are your content and are kept.

== External services ==

Some widgets connect to outside services, but only when you add them to a page and set them up.

**Open-Meteo (Weather widget).** The visitor's browser asks geocoding-api.open-meteo.com for the coordinates of the city you entered (only when you enter a city name) and api.open-meteo.com for the forecast. It sends the city name or coordinates, the units and the site language; like any web request it also reveals the visitor's IP address. Answers are kept in the visitor's browser (weather for 30 minutes, the place for 7 days). Free use is for non-commercial sites; commercial sites need an Open-Meteo plan. Terms: https://open-meteo.com/en/terms – Data is CC BY 4.0 and the widget shows a credit link by default.

**Google Maps (Map widget).** Shows a Google Maps embed for the address you enter. By default the map loads only after the visitor clicks "Load map". Terms: https://policies.google.com/terms – Privacy: https://policies.google.com/privacy

**YouTube (Video Box and Sticky Video).** Videos play from youtube-nocookie.com and load only after the visitor clicks play. If you choose YouTube's own thumbnail as the cover, the image loads from i.ytimg.com with the page. Terms: https://www.youtube.com/t/terms – Privacy: https://policies.google.com/privacy

**Vimeo (Video Box and Sticky Video).** Videos play from player.vimeo.com with "do not track" on and load only after the visitor clicks play. Terms: https://vimeo.com/terms – Privacy: https://vimeo.com/privacy

**Lottie Animation.** If you enter a link to a Lottie file on another site, the visitor's browser loads it from that site.

== Third-party code ==

* lottie-web 5.13.0 (light player), MIT licence, by Airbnb – https://github.com/airbnb/lottie-web – the full source is in that repository; the licence is in assets/vendor/lottie-LICENSE.txt.
* Sample photos in assets/img/pages/ (used by the 3 page templates) are from Unsplash, under the Unsplash License – https://unsplash.com/license. Replace them with your own photos.

To upload Lottie JSON files to the media library, turn on Elementor → Settings → Advanced → "Enable unfiltered file uploads", or link to the file instead.

== Changelog ==

= 1.0.3 =
* New: Contact Form widget. Add fields (text, email, phone, number, link, message, dropdown), set the width of each, choose who gets the email, and style labels, fields, button and messages. It sends with WordPress email, checks fields on the server, and has spam protection (hidden trap field, time check and a limit per visitor).
* New: 3 full page templates in the library under Pages: Property Rental, Asset Management and Real Estate. Only the page body; your header and footer stay as they are.
* New: Counter can show the text after the number small and raised (like 20⁺ or 1.2ᵇⁿ).
* Fix: templates did not insert on sites where Elementor's Container feature is off (sites first set up with Elementor older than 3.16). The library now says so and lets an administrator turn on Container and Nested Elements with one click.
* Fix: a template did not insert at all if it held a widget the site does not have (for example the header's Cart Icon without WooCommerce, or a Laghavi widget that is turned off). Such widgets are now left out, the rest is inserted, and a note says what was left out.

= 1.0.2 =
* New: Laghavi Templates library inside the Elementor editor. Browse every section with preview pictures, filter by category, search, and insert with one click where you want it. The old import screen under Laghavi Addons is removed.
* Fix: a hang when opening a page in Elementor for the first time with some features turned on.

= 1.0.1 =
* Ready for Laghavi Addons Pro: add-ons can add widget groups, and Pro items are marked "Pro".

= 1.0.0 =
* First release: 78 widgets, 18 extensions, header and footer builder, 29 importable sections.

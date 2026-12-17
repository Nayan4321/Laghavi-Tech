=== Sabdah Contact Form ===
Contributors: nayan4321
Tags: contact form, form builder, forms, custom form design, multi-page form
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build any form with drag and drop, stop spam messages field by field, keep every entry, and design the form to match your site.

== Description ==

Sabdah Contact Form is a complete form builder for WordPress. Drag fields onto the form, set up the emails and the thank-you message, and change colours, fonts and sizes on a live preview. Every entry is saved in WordPress, so you never lose a message.

= Stop spam messages =

**Stop spam messages: set the maximum number of characters for each field and choose whether links are allowed (allow, block with an error, or quietly mark as spam).**

* **Maximum and minimum characters** for each text and message field. Visitors see a live counter ("120 / 1000") under the field.
* **Links in this field**: allow them, block them with a clear error, or accept the message but quietly mark it as spam and send no email. Links like `http://`, `www.`, `[url=` and bare domains such as `example.ru` are found.
* Message fields in the ready-made templates already have a 1000-character limit and block links.
* The server always checks again, so bots that skip the browser are stopped too.
* A hidden honeypot field, a "sent too fast" check and Akismet (optional) catch the rest. Spam entries are kept in a Spam folder and never emailed to you.

= Drag-and-drop form builder =

* Drag fields onto the form, move them up and down, and put two or three fields side by side in one row.
* Field settings in a sidebar: label, description, placeholder, default value, required, error message, size, CSS class and more, with short help text for each.
* **Standard fields**: Single Line Text, Paragraph Text, Drop Down, Multi Select, Number, Checkboxes, Radio Buttons, Hidden, HTML, Section and Page.
* **Advanced fields**: Name, Email (with confirmation), Phone, Address, Website, Date, Time, File Upload (one or many files), List, Consent and Image Choice.
* Number fields with ranges, number formats and simple calculations. Input masks for phone numbers and codes.
* Choices with values, "Select all", "Other" and ready lists (countries, days, months, satisfaction and more).
* Fill fields from the page address (dynamic population).

= Multi-page forms and conditional logic =

* Split a long form into pages with a progress bar or steps.
* Show or hide fields, page buttons and the submit button based on the visitor's answers.
* Conditional logic for emails, email routing and confirmations too.

= Custom form design =

* A **Design** screen for each form with a live preview: colours, fonts, sizes, spacing, borders and corners for the title, labels, fields, buttons and messages.
* Ready-made design presets, a site-wide default design, and your own CSS if you need it.
* Clean, accessible markup that works with right-to-left languages.

= Entries =

* Every entry is saved, with read and unread, stars, notes, Spam and Trash.
* Search and filter entries, choose the columns, edit an entry, print it, or send its emails again.
* Export entries to CSV. Export and import forms as JSON.
* A dashboard widget with new entries, and a count of unread entries in the menu.

= Emails and confirmations =

* Any number of email notifications for each form, with merge tags like `{all_fields}` and `{Name:1.3}`, CC, BCC, Reply-To and file attachments.
* Send a copy to the visitor, or route the email to a different address based on the answers.
* After sending: show a message, go to a page, or go to any address, with conditions.

= More features =

* 15 form templates: contact, quote request, callback, support ticket, job application, event registration, RSVP, appointment, customer feedback, newsletter, volunteer, testimonial, order enquiry and more.
* AJAX sending without a page reload, and the form still works without JavaScript.
* Save and continue later, limit the number of entries, open and close the form on a schedule, and require log-in.
* Form views and conversion rate on the forms list.
* Personal data tools: do not save IP addresses, delete old entries automatically, and use the WordPress personal data export and erase tools.
* Shortcode, block for the block editor, and an Elementor widget.
* A "Sabdah" menu in the admin bar with your recent forms.

= Lead sources, spam questions and CRM connections =

Sabdah builds forms and keeps entries. For marketing tools, add the free **Aarye Marketing Addon** from the same makers:

* See which ad, campaign and keyword brought each entry (Google, Meta, TikTok and many more), and the pages the visitor opened first.
* A security question above the submit button, IP blocking, and Google Sheets.

**Aarye Marketing Addon Pro** sends entries to HubSpot, Zoho CRM, Airtable, Notion and webhooks (Zapier, Make, n8n), and adds CAPTCHA and form analytics. See [Aarye Marketing Addon Pro](https://laghavi.site/aarye-marketing-addon/). You can find both under **Sabdah > Add-Ons**.

== Installation ==

1. In WordPress go to **Plugins > Add New**, search for "Sabdah Contact Form", then click **Install** and **Activate**.
2. Open **Sabdah > New Form** and pick a template or start with a blank form.
3. Add or change fields, then click **Save Form**.
4. Copy the shortcode from the forms list (Shortcode column) or the editor top bar, or click **Embed / Shortcode** to add the form to a page. Form settings > **Embed** has every other way: PHP for themes, HTML code, iframe and a direct link. You can also use the Sabdah block or the Elementor widget.

== Frequently Asked Questions ==

= How do I add a form to a page? =

Use the shortcode `[sabdah_form id="1"]` (the form ID is on the forms list), the "Sabdah Form" block in the block editor, or the Sabdah widget in Elementor. The **Embed** button in the form editor can also add the form to a new or existing page for you.

= Which shortcode options are there? =

`[sabdah_form id="1" title="false" description="false" ajax="true" field_values="name=Ana&city=Pune"]`

* `id`: the form ID (required). It is on the forms list.
* `title`: `false` hides the form title. Default `true`.
* `description`: `false` hides the form description. Default `true`.
* `ajax`: `true` sends the form without reloading the page, `false` with a reload. Default: the form's own setting.
* `field_values`: fills fields that allow it, by their parameter name.

Form settings > **Embed** has the same "Show title" and "Show description" options for every kind of code.

= How do I show a form where the editor doesn't work? =

Open the form, then Settings > **Embed**. There you can copy:

* The shortcode, for Text and Custom HTML widgets and page builders that run shortcodes.
* PHP for theme files: `<?php sabdah_form( 1 ); ?>` (or `sabdah_form( 1, array( 'title' => false, 'description' => false ) )`), or `<?php echo do_shortcode( '[sabdah_form id="1"]' ); ?>`.
* HTML code that works anywhere HTML is allowed, also on other websites and static HTML pages. It shows the form in an iframe that grows with the form. Use `data-title="false"` or `data-description="false"` on the div to hide them.
* A plain iframe, if scripts are not allowed.
* A direct link to a page with only the form, for emails and QR codes. Add `&title=0` or `&description=0` to hide the title or description.

Sabdah Settings > **Embedding on Other Websites** turns embedding on other sites off, or allows it only on the websites you list.

= Does it work with Elementor? =

Yes. Search for "Sabdah" in the Elementor widget panel, drop the widget on your page and choose the form.

= How do I stop spam messages? =

Open the form, click a message field, and set **Maximum characters** and **Links in this field**. Choose "Block" to show an error when someone adds a link, or "Mark as spam" to accept the message quietly but keep it out of your inbox. The honeypot is on for every form. You can also turn on the speed check and Akismet in **Settings > Spam Detection** of each form.

= How do I make a multi-page form? =

Add a **Page** field where the new page should start. Click "Start paging" at the top of the form to choose a progress bar or steps and name the pages.

= How does conditional logic work? =

Open a field's **Conditional Logic** panel, turn it on, and choose rules such as "Show this field if Topic is Sales". The same works for page buttons, the submit button, emails and confirmations.

= Can visitors upload files? =

Yes. Use the File Upload field and choose the allowed file types, the largest file size and the number of files. Files are saved in `wp-content/uploads/sabdah/` and can be attached to emails.

= Is it GDPR friendly? =

Sabdah adds no tracking and loads nothing from other websites. You can add a Consent field, stop saving IP addresses, delete old entries automatically, and use the WordPress personal data export and erase tools. Entries stay in your own database.

= How does Akismet work with Sabdah? =

If the Akismet plugin is active and set up, turn on Akismet in **Sabdah > Settings** and in the form's spam settings. Entries that Akismet calls spam are saved as spam and not emailed.

= My emails do not arrive. What can I do? =

Sabdah uses WordPress's own email function. Many hosts do not send these emails reliably. Install an SMTP plugin and connect it to your email provider, and use an address on your own domain as the "From" address. You can resend any entry's email from the entry page, and every entry is saved even when an email fails.

= Can I see which ad or campaign brought an entry? =

Install the free Aarye Marketing Addon (see **Sabdah > Add-Ons**). It shows the ad network, campaign, ad and keyword of each lead.

= Will my forms and entries be deleted if I delete the plugin? =

No, not unless you turn on "Delete all data when the plugin is deleted" in **Sabdah > Settings** first.

== Screenshots ==

1. The forms list with active switches, entries, views and conversion.
2. The template library in the New Form window.
3. The drag-and-drop editor with the field settings sidebar.
4. Maximum characters and link rules for a message field.
5. The Design screen with live preview of colours, fonts and sizes.
6. Email notifications with merge tags and conditional logic.
7. The entries list and an entry with notes.
8. A multi-page form with a progress bar on the front end.

== External services ==

Sabdah does not connect to any outside service by default.

**Akismet** (only when you turn it on): when the Akismet plugin is active and you turn on Akismet in Sabdah's settings, each new entry is checked for spam through the Akismet plugin's own functions. The entry's text, the visitor's IP address, browser user agent and the page address are sent to Akismet by that plugin. Akismet is a service by Automattic: [terms of service](https://akismet.com/tos/), [privacy policy](https://automattic.com/privacy/).

== Changelog ==

= 1.0.1 =
* New: Embed tab in each form's settings with the shortcode, PHP for theme templates (new `sabdah_form()` template tag), HTML code for any page or website, a plain iframe and a direct link. "Show title" and "Show description" options change all codes at once.
* New: public form page (`/?sabdah_embed=ID`) that resizes its iframe automatically. A confirmation redirect leaves the iframe.
* New: setting to allow or limit embedding on other websites.
* New: click-to-copy shortcode in the forms list and the editor top bar, and a note with the shortcode after a new form is created.
* New: the Custom HTML widget runs the `[sabdah_form]` shortcode.
* New: title and description options in the Embed window.

= 1.0.0 =
* First release: drag-and-drop editor, 22 field types, multi-page forms, conditional logic, per-field spam rules (maximum characters and link rules), entries, emails, confirmations, design screen with presets, 15 templates, import and export, block and Elementor widget.

# KAIZEN Saudi Arabia: homepage design concepts

Three homepage layouts for an English KAIZEN site aimed at a Saudi audience. Each uses
the same brand as kaizenams.com (logo, colours, fonts), with a different layout and template.

Open **`index.html`** in a browser to compare them, or open each concept directly.
Everything works offline: fonts and images are bundled in `assets/`.
Static previews are in `previews/` (desktop and mobile, full page).

| Concept | File | Mood | Best for |
|---|---|---|---|
| A · Majlis | `concept-a-majlis.html` | Warm, editorial, heritage (arched frames, Najdi divider) | OA management, residents, family offices |
| B · Vision | `concept-b-vision.html` | Modern corporate, data-led (bento grid, K-One dashboard) | Developers, institutions, tenders |
| C · Sadu | `concept-c-sadu.html` | Dark, premium, cinematic (Al Sadu pattern, full-screen hero) | Premium developments, family offices |
| C · Sadu Light (client's pick) | `concept-c-sadu-light.html` · PDF: `KAIZEN-Saudi-Concept-C-Sadu-Light.pdf` | Same Sadu layout on cream/white/sand; red accents, maroon footer only | Chosen direction |

## Brand (unchanged from kaizenams.com)

- Colours: maroon `#3D0F0F`, secondary `#6E1F1F`, KAIZEN red `#8C1D24`, cream `#FBF3EA`, sand `#FFF0DF`, grey `#707070`
- Fonts: **Forum** (headings), **DM Sans** (body), **Nothing You Could Do** (script accents)
- Logos: `assets/img/logo-dark.png` (light backgrounds), `assets/img/logo-light.png` (dark backgrounds), `assets/img/kz.jpg` monogram

All tokens are in `assets/brand.css`. In Elementor, set them once under **Site Settings → Global Colors / Global Fonts**.

## Building in Elementor Pro

Every section is plain Flexbox/Grid containers and standard widgets. No extra plugins are needed.

| Design element | Elementor build |
|---|---|
| Arched photos (A) | Image widget, Advanced → Border radius `999px 999px 0 0` |
| Najdi divider (A) and Sadu band (C) | Container with a background image (the CSS gradient or SVG in the HTML), or Shape Divider → custom SVG |
| Numbered service list (A, C) | Container per row (grid), Heading + Text + Icon; hover styles in Custom CSS |
| Service photo reveal on hover (C) | Pro Custom CSS + a short HTML widget script (copy the script at the end of the file) |
| Bento grid (B) | Grid container, 4 columns; set column/row span per child item |
| Dashboard card (B) | HTML widget (markup is self-contained), or an image of the real K-One dashboard |
| Process timeline (B) | Grid container with 4 Icon Box widgets |
| City tabs (B) | Nested Tabs widget |
| FAQ (B) | Nested Accordion widget (adds FAQ schema) |
| Asset-type slider (C) | Loop Carousel or Nested Carousel |
| Forms | Elementor Form widget, styled to match |
| Sticky / transparent header | Theme Builder → Header, Motion Effects → Sticky |

Mobile layouts are included. Each design was checked at 1440px and 390px with no horizontal scrolling.

## Placeholders to confirm with KAIZEN before build

- **Photos:** stand-ins taken from the current site, including Dubai skylines. Each is labelled on the page with what Saudi photo should replace it (Riyadh / KAFD, Jeddah, Saudi team).
- **Contact details:** the Saudi phone number (`+966 XX XXX XXXX`) and Riyadh office address.
- **Coverage:** the cities served (Riyadh, Jeddah, Eastern Province).
- **Regulatory claims:** the REGA (owners association) and Ejar (leasing) statements in Concept A and the FAQ in Concept B. These are claims about KAIZEN's Saudi operations.
- **Logos:** partner/developer logos (shown as empty boxes in Concept B).
- **Figures:** "SAR 60bn" is the current site's $16bn converted at 3.75. The other stats (20+ years, 300+ projects, 100K+ residents, NPS 68) are copied from the current site; confirm they apply to the Saudi business. The dashboard numbers in Concept B are illustrative.
- **Testimonials:** the current site's reviews are about Dubai buildings, so they were left out. Add Saudi client quotes when available.

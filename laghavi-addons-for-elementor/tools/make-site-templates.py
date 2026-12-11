"""Writes the header, footer and page header templates (templates/site-*.json). Run from the plugin folder: python3 tools/make-site-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'ls%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pct(v): return {"unit": "%", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def gap(v): return {"unit": "px", "size": v, "column": str(v), "row": str(v)}
def w(kind, settings): return {"id": i(), "elType": "widget", "widgetType": kind, "settings": settings, "elements": []}
def heading(text, tag, color, size, weight, extra=None):
    s = {"title": text, "header_size": tag, "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight)}
    if extra: s.update(extra)
    return w("heading", s)
def text(t, color, size=15):
    return w("text-editor", {"editor": "<p>" + t + "</p>", "text_color": color, "typography_typography": "custom", "typography_font_size": px(size), "typography_line_height": {"unit": "em", "size": 1.7}})
def links(items, color, hover, inline=False):
    s = {"icon_list": [{"_id": i(), "text": t, "selected_icon": {"value": icon, "library": lib}, "link": {"url": "#", "is_external": "", "nofollow": ""}} for t, icon, lib in items],
         "icon_color": hover, "text_color": color, "text_color_hover": hover, "icon_size": px(14), "space_between": px(10),
         "icon_typography_typography": "custom", "icon_typography_font_size": px(15)}
    if inline: s.update({"view": "inline", "space_between": px(22)})
    return w("icon-list", s)
def row(children, bg, width, p, extra=None, inner=False):
    s = {"content_width": "boxed", "boxed_width": px(width), "flex_direction": "row", "flex_align_items": "center", "flex_justify_content": "space-between",
         "flex_gap": gap(20), "padding": pad(*p)}
    if bg: s.update({"background_background": "classic", "background_color": bg})
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": inner, "settings": s, "elements": children}
def col(children, width, extra=None):
    s = {"content_width": "full", "width": pct(width), "width_tablet": pct(48), "width_mobile": pct(100), "flex_direction": "column", "flex_gap": gap(14), "padding": pad(0, 0, 0, 0)}
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": True, "settings": s, "elements": children}
def logo(width, light=False, mwidth=None):
    # Light logo for dark backgrounds: a sample image to replace (dark ones use the site logo from the Customizer).
    s = {"source": "custom", "image": {"url": "{{LGAE_URL}}/assets/img/site-logo-light.svg", "id": "", "alt": "", "source": "library"}, "width": px(width)} if light else {"source": "site", "width": px(width)}
    if mwidth: s["width_mobile"] = px(mwidth)
    return w("lgae-site-logo", s)

def save(slug, title, cat, widgets, content):
    json.dump({"title": title, "category": cat, "widgets": widgets, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

INK, ACCENT, MUTED = "#1F2937", "#E2156B", "#6B7280"

# 1. Classic header: logo left, menu, search icon and cart on the right.
save("site-header-classic", "Header – logo, menu, search and cart", "Header", ["site-logo", "nav-menu", "search-form", "cart-icon"], [row([
    logo(150, mwidth=120),
    w("lgae-nav-menu", {"_flex_size": "grow", "align": "flex-end", "pointer": "underline", "pointer_anim": "grow", "open_on": "hover", "breakpoint": "tablet",
                        "mobile_style": "dropdown", "full_width": "yes", "toggle_align": "flex-end", "item_color": INK, "item_color_hover": ACCENT, "pointer_color": ACCENT,
                        "item_type_typography": "custom", "item_type_font_size": px(15), "item_type_font_weight": "500"}),
    w("lgae-search-form", {"layout": "dropdown", "placeholder": "Search…", "button": "icon", "live": "yes", "live_count": 5, "icon_size": px(20), "icon_color": INK, "icon_color_hover": ACCENT,
                           "width": px(340)}),
    w("lgae-cart-icon", {"icon_style": "bag", "action": "dropdown", "show_count": "yes", "show_total": "", "icon_size": px(22), "icon_color": INK, "icon_hover": ACCENT, "badge_bg": ACCENT}),
], "#FFFFFF", 1200, (14, 20, 14, 20), {"flex_gap": gap(18), "flex_wrap": "nowrap",
    "border_border": "solid", "border_width": {"unit": "px", "top": "0", "right": "0", "bottom": "1", "left": "0", "isLinked": False}, "border_color": "#EEF0F3"})])

# 2. Dark header: top bar with tagline and phone, then logo + menu with a background hover and an off-canvas mobile menu.
save("site-header-dark", "Header – dark with top bar and side panel menu", "Header", ["site-logo", "site-tagline", "nav-menu", "search-form"], [
    row([
        w("lgae-site-tagline", {"fallback": "Friendly people, useful work.", "color": "#C7CBE0", "typo_typography": "custom", "typo_font_size": px(13)}),
        links([("hello@example.com", "fas fa-envelope", "fa-solid"), ("+1 555 0100", "fas fa-phone", "fa-solid")], "#C7CBE0", "#FFFFFF", inline=True),
    ], "#12103A", 1200, (8, 20, 8, 20), {"flex_wrap": "wrap", "flex_justify_content_mobile": "center", "hide_mobile": "hidden-mobile"}),
    row([
        logo(150, light=True, mwidth=120),
        w("lgae-nav-menu", {"_flex_size": "grow", "align": "center", "pointer": "background", "pointer_color": ACCENT, "item_color": "#FFFFFF", "item_color_hover": "#FFFFFF",
                            "item_radius": px(30), "item_pad_x": px(16), "item_pad_y": px(9), "breakpoint": "tablet", "mobile_style": "offcanvas", "offcanvas_side": "right",
                            "toggle_color": "#FFFFFF", "sub_bg": "#FFFFFF", "sub_color": INK, "sub_color_hover": ACCENT, "panel_bg": "#1B1449", "panel_color": "#FFFFFF",
                            "panel_color_hover": "#FF8DBF", "panel_divider": "rgba(255,255,255,0.12)",
                            "item_type_typography": "custom", "item_type_font_size": px(15), "item_type_font_weight": "600"}),
        w("lgae-search-form", {"layout": "fullscreen", "button": "icon", "live": "yes", "icon_color": "#FFFFFF", "icon_color_hover": "#FF8DBF", "overlay_bg": "rgba(18,16,58,0.97)"}),
    ], "#1B1449", 1200, (14, 20, 14, 20), {"flex_wrap": "nowrap", "flex_gap": gap(16)}),
])

# 3. Footer with four columns and a bottom bar.
FOOT, FOOT_TEXT = "#111827", "#9CA3AF"
save("site-footer-columns", "Footer – four columns with copyright bar", "Footer", ["site-logo", "site-title", "nav-menu", "copyright"], [
    row([
        col([
            logo(150, light=True),
            text("We design and build friendly websites for small teams. Simple to use, quick to load and easy to grow.", FOOT_TEXT, 14),
            w("social-icons", {"social_icon_list": [
                {"_id": i(), "social_icon": {"value": "fab fa-facebook-f", "library": "fa-brands"}, "link": {"url": "https://facebook.com/", "is_external": "on", "nofollow": ""}},
                {"_id": i(), "social_icon": {"value": "fab fa-instagram", "library": "fa-brands"}, "link": {"url": "https://instagram.com/", "is_external": "on", "nofollow": ""}},
                {"_id": i(), "social_icon": {"value": "fab fa-linkedin-in", "library": "fa-brands"}, "link": {"url": "https://linkedin.com/", "is_external": "on", "nofollow": ""}}],
                "align": "left", "shape": "circle", "icon_color": "custom", "icon_primary_color": "#1F2937", "icon_secondary_color": "#FFFFFF", "icon_size": px(14), "icon_padding": {"unit": "em", "size": 0.7}}),
        ], 30),
        col([
            heading("Quick links", "h4", "#FFFFFF", 16, 700),
            w("lgae-nav-menu", {"layout": "vertical", "pointer": "text", "breakpoint": "none", "open_on": "click", "item_color": FOOT_TEXT, "item_color_hover": "#FFFFFF",
                                "item_pad_x": px(0), "item_pad_y": px(5), "sub_color": FOOT_TEXT, "sub_color_hover": "#FFFFFF",
                                "item_type_typography": "custom", "item_type_font_size": px(15), "item_type_font_weight": "400"}),
        ], 18),
        col([
            heading("Help", "h4", "#FFFFFF", 16, 700),
            links([("Contact us", "fas fa-angle-right", "fa-solid"), ("Delivery", "fas fa-angle-right", "fa-solid"), ("Returns", "fas fa-angle-right", "fa-solid"), ("FAQ", "fas fa-angle-right", "fa-solid")], FOOT_TEXT, "#FFFFFF"),
        ], 18),
        col([
            heading("Visit us", "h4", "#FFFFFF", 16, 700),
            links([("12 Market Street, Leeds", "fas fa-map-marker-alt", "fa-solid"), ("+44 113 000 0000", "fas fa-phone", "fa-solid"), ("hello@example.com", "fas fa-envelope", "fa-solid")], FOOT_TEXT, "#FFFFFF"),
        ], 22),
    ], FOOT, 1200, (64, 20, 40, 20), {"flex_align_items": "flex-start", "flex_wrap": "wrap", "flex_gap": gap(28), "flex_gap_mobile": gap(32)}),
    row([
        w("lgae-copyright", {"text": "© [year] [site_title]. All rights reserved.", "color": FOOT_TEXT, "link_color": "#FFFFFF", "typo_typography": "custom", "typo_font_size": px(14)}),
        links([("Privacy", "", ""), ("Terms", "", ""), ("Cookies", "", "")], FOOT_TEXT, "#FFFFFF", inline=True),
    ], FOOT, 1200, (20, 20, 20, 20), {"flex_wrap": "wrap", "flex_justify_content_mobile": "center",
        "border_border": "solid", "border_width": {"unit": "px", "top": "1", "right": "0", "bottom": "0", "left": "0", "isLinked": False}, "border_color": "#1F2937"}),
])

# 4. Page header band: breadcrumbs, the page title and post facts.
save("site-page-header", "Page header – breadcrumbs, title and post info", "Header", ["breadcrumbs", "page-title", "post-info"], [{
    "id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(960), "flex_direction": "column", "flex_align_items": "center", "flex_gap": gap(14),
        "padding": pad(64, 20, 64, 20), "padding_mobile": pad(40, 16, 40, 16), "background_background": "gradient", "background_color": "#FDF2F7", "background_color_b": "#EEF0FB",
        "background_gradient_angle": {"unit": "deg", "size": 135}},
    "elements": [
        w("lgae-breadcrumbs", {"align": "center", "separator": "chevron", "show_home": "yes", "home_icon": "yes", "show_current": "yes", "max_chars": 40, "current_color": ACCENT}),
        w("lgae-page-title", {"tag": "h1", "align": "center", "color": "#12103A", "typo_typography": "custom", "typo_font_size": px(44), "typo_font_size_mobile": px(30), "typo_font_weight": "800",
                              "typo_line_height": {"unit": "em", "size": 1.15}}),
        w("lgae-post-info", {"align": "center", "layout": "inline", "divider": "dot", "items": [
            {"_id": i(), "type": "author", "avatar": "yes", "linked": "yes"}, {"_id": i(), "type": "date", "linked": ""}, {"_id": i(), "type": "reading", "words_per_minute": 200}],
            "color": "#4B5563", "icon_color": ACCENT}),
    ]}])
print("ok")

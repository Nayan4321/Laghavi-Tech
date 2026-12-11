"""Writes the WooCommerce Pro templates (templates/woo-pro-*.json). Run from the Pro plugin folder: python3 tools/make-woo-pro-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'wp%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pct(v): return {"unit": "%", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def gap(v): return {"unit": "px", "size": v, "column": str(v), "row": str(v)}
def el(kind, settings): return {"id": i(), "elType": "widget", "widgetType": kind, "settings": settings, "elements": []}
def lgae(key, settings): return el("lgae-" + key, settings)
def heading(text, tag, color, size, msize, align="center"):
    return el("heading", {"title": text, "header_size": tag, "align": align, "title_color": color, "typography_typography": "custom",
                          "typography_font_size": px(size), "typography_font_size_mobile": px(msize), "typography_font_weight": "800"})
def text(t, color, align="center"):
    return el("text-editor", {"editor": "<p>" + t + "</p>", "text_color": color, "align": align})
def box(children, bg, width, p, extra=None):
    s = {"content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": gap(18),
         "padding": pad(*p), "padding_mobile": pad(max(p[0] // 2, 32), 16, max(p[2] // 2, 32), 16)}
    if bg: s.update({"background_background": "classic", "background_color": bg})
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}
def col(children, width, extra=None):
    s = {"content_width": "full", "width": pct(width), "width_mobile": pct(100), "flex_direction": "column", "flex_gap": gap(18),
         "padding": pad(0, 0, 0, 0)}
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": True, "settings": s, "elements": children}

def save(slug, title, keys, content):
    json.dump({"title": title, "category": "WooCommerce", "widgets": keys, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

INK, MUTED, ACCENT, SOFT = "#1B1449", "#5B6275", "#E2156B", "#F6F5FB"

# 1. Category band: title and the shop's top categories as photo tiles with the name on the image.
save("woo-pro-categories-band", "Shop by category – category tiles", ["product-categories"], [
    box([
        heading("Shop by category", "h2", INK, 44, 30),
        text("Find what you are looking for, faster.", MUTED),
        lgae("product-categories", {"source": "top", "number": 4, "design": "overlay", "columns": 4, "columns_tablet": 2, "columns_mobile": 1,
                                    "ratio": "1 / 1", "gap": px(20), "radius": px(18), "_margin": pad(12, 0, 0, 0)}),
    ], "", 1180, (96, 20, 96, 20)),
])

# 2. Account page: a short welcome band and the account area with side navigation (login form for visitors).
save("woo-pro-account", "My account – side navigation", ["my-account", "woo-notices"], [
    box([
        heading("My account", "h1", "#FFFFFF", 44, 30),
        text("Orders, addresses and details – all in one place.", "#C7D2FE"),
    ], INK, 1140, (72, 20, 72, 20)),
    box([
        lgae("woo-notices", {}),
        lgae("my-account", {"layout": "side", "nav_active_bg": INK, "accent": ACCENT}),
    ], "", 1140, (56, 20, 96, 20)),
])

# 3. Shop with filters: a filter sidebar beside a product grid; a menu cart opens the side panel when products are added.
save("woo-pro-shop-filters", "Shop – product filters and grid", ["product-filter", "product-grid", "menu-cart", "woo-notices"], [
    box([
        heading("Shop", "h1", INK, 44, 30, "left"),
        lgae("menu-cart", {"show_subtotal": "yes", "align": "right"}),
    ], SOFT, 1240, (40, 20, 40, 20), {"flex_direction": "row", "justify_content": "space-between", "align_items": "center"}),
    box([
        lgae("woo-notices", {}),
        {"id": i(), "elType": "container", "isInner": True, "settings": {
            "content_width": "full", "flex_direction": "row", "flex_direction_mobile": "column", "flex_wrap": "nowrap", "flex_gap": gap(32),
            "padding": pad(0, 0, 0, 0)}, "elements": [
            col([lgae("product-filter", {"layout": "stack", "accent": INK})], 26),
            col([lgae("product-grid", {"per_page": 9, "columns": 3, "columns_tablet": 2, "columns_mobile": 2, "pagination": "numbers"})], 74),
        ]},
    ], "", 1240, (40, 20, 96, 20)),
])

# 4. Thank-you page: the order received page with a summary next to it.
save("woo-pro-thank-you", "Order received – thank you page", ["thank-you", "purchase-summary"], [
    box([
        {"id": i(), "elType": "container", "isInner": True, "settings": {
            "content_width": "full", "flex_direction": "row", "flex_direction_mobile": "column", "flex_wrap": "nowrap", "flex_gap": gap(32),
            "padding": pad(0, 0, 0, 0)}, "elements": [
            col([lgae("thank-you", {"use_page": "yes", "show_items": ""})], 62),
            col([lgae("purchase-summary", {"source": "order", "title": "Your order", "show_count": "yes"})], 38),
        ]},
    ], SOFT, 1180, (72, 20, 96, 20)),
])

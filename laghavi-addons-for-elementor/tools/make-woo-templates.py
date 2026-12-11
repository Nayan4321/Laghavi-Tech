"""Writes the WooCommerce templates (templates/woo-*.json). Run from the plugin folder: python3 tools/make-woo-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'wc%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def heading(text, tag, color, size, weight, extra=None, msize=None, align="center"):
    s = {"title": text, "header_size": tag, "align": align, "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight)}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def text(t, color, align="center"):
    return {"id": i(), "elType": "widget", "widgetType": "text-editor", "settings": {"editor": "<p style=\"text-align:%s\">%s</p>" % (align, t), "text_color": color}, "elements": []}
def box(children, bg, width, p=(80, 20, 80, 20)):
    return {"id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": {"unit": "px", "size": 12, "column": "12", "row": "12"},
        "padding": pad(*p), "background_background": "classic", "background_color": bg}, "elements": children}
def widget(key, settings):
    return {"id": i(), "elType": "widget", "widgetType": "lgae-" + key, "settings": settings, "elements": []}

def save(slug, title, widgets, content):
    json.dump({"title": title, "category": "WooCommerce", "widgets": widgets, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

# 1. Shop section: product grid with "Load more"
save("woo-shop-grid", "Shop – product grid with load more", ["product-grid"], [box([
    heading("OUR SHOP", "p", "#E2156B", 14, 700, {"typography_letter_spacing": px(2)}),
    heading("New in this week", "h2", "#111827", 44, 800, msize=30),
    text("Fresh pieces, picked by our team. Free returns within 30 days.", "#6B7280"),
    widget("product-grid", {"source": "recent", "per_page": 8, "columns": 4, "columns_tablet": 3, "columns_mobile": 2,
        "gap": px(28), "gap_mobile": px(14), "_margin": pad(28, 0, 0, 0),
        "card_style": "classic", "image_ratio": "4 / 5", "hover_image": "yes", "image_zoom": "yes", "show_quick_view": "yes",
        "show_rating": "yes", "badge_type": "percent", "pagination": "load", "load_text": "Show more products",
        "image_radius": px(14), "btn_radius": px(999), "badge_bg": "#E2156B", "btn_bg": "#111827", "btn_hover_bg": "#E2156B",
        "paging_active_bg": "#111827"}),
], "#FFFFFF", 1240)])

# 2. Best sellers carousel on a soft background
save("woo-bestsellers-carousel", "Best sellers – product carousel", ["product-carousel"], [box([
    heading("Best sellers", "h2", "#1B1449", 40, 800, msize=28, align="left"),
    text("Hand-picked favourites our customers keep coming back for.", "#4B5563", align="left"),
    widget("product-carousel", {"source": "best_selling", "per_page": 8, "per_view": 4, "per_view_tablet": 2.5, "per_view_mobile": 1.3,
        "gap": px(24), "_margin": pad(20, 0, 0, 0), "card_style": "overlay", "image_ratio": "1 / 1", "show_quick_view": "yes",
        "show_category": "yes", "arrows_pos": "top", "dots": "yes", "autoplay": "yes", "delay": 5000,
        "image_radius": px(18), "btn_radius": px(10),
        "btn_bg": "#FFFFFF", "btn_color": "#1B1449", "btn_hover_bg": "#1B1449", "btn_hover_color": "#FFFFFF",
        "qv_bg": "#1B1449", "qv_color": "#FFFFFF", "arrow_bg": "#FFFFFF", "arrow_hover_bg": "#1B1449", "dot_active": "#1B1449", "title_color": "#1B1449"}),
], "#EEF0FB", 1240)])

# 3. Product comparison section
save("woo-compare", "Compare – product comparison table", ["product-compare"], [box([
    heading("COMPARE", "p", "#E2156B", 14, 700, {"typography_letter_spacing": px(2)}),
    heading("Which one is right for you?", "h2", "#111827", 40, 800, msize=28),
    text("See prices, ratings and details side by side.", "#6B7280"),
    widget("product-compare", {"label_heading": "Compare", "row_sku": "yes", "row_category": "yes", "highlight": "yes",
        "_margin": pad(24, 0, 0, 0), "radius": px(18), "label_bg": "#F9FAFB", "diff_bg": "#FFF4F8", "btn_bg": "#E2156B", "btn_hover_bg": "#111827",
        "star_color": "#F59E0B"}),
], "#FFFFFF", 1100)])

# 4. Three product lists side by side (newest, on sale, top rated)
def col(title, settings):
    return {"id": i(), "elType": "container", "isInner": True, "settings": {"content_width": "full", "width": {"unit": "%", "size": 32}, "width_tablet": {"unit": "%", "size": 100},
            "flex_direction": "column", "padding": pad(24, 24, 24, 24), "background_background": "classic", "background_color": "#FFFFFF",
            "border_radius": {"unit": "px", "top": "16", "right": "16", "bottom": "16", "left": "16", "isLinked": True}},
            "elements": [widget("product-list", dict({"heading": title, "per_page": 3, "show_rating": "yes", "show_empty_rating": "yes", "dividers": "yes",
                         "image_size": px(76), "image_radius": px(12), "heading_color": "#111827", "title_hover": "#E2156B", "heading_type_typography": "custom", "heading_type_font_size": px(20), "heading_type_font_weight": "700"}, **settings))]}
row = {"id": i(), "elType": "container", "isInner": False, "settings": {"content_width": "boxed", "boxed_width": px(1240), "flex_direction": "row", "flex_wrap": "wrap",
       "flex_gap": {"unit": "px", "size": 24, "column": "24", "row": "24"}, "padding": pad(64, 20, 64, 20), "background_background": "classic", "background_color": "#F3F4F6"},
       "elements": [col("New arrivals", {"source": "recent"}), col("On sale", {"source": "sale"}), col("Top rated", {"source": "top_rated"})]}
save("woo-product-lists", "Product lists – new, on sale, top rated", ["product-list"], [row])
print("ok")

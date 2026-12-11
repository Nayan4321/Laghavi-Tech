"""Writes the Loop builder templates (templates/loop-*.json). Run from the Pro plugin folder: python3 tools/make-loop-templates.py

The grid uses the "Blog card" loop item that the plugin creates by itself (Laghavi Addons > Loop Items); pick another
loop item in the widget to change the design."""
import json, itertools
ids = itertools.count(1)
def i(): return 'lp%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def gap(v): return {"unit": "px", "size": v, "column": str(v), "row": str(v)}
def el(kind, settings): return {"id": i(), "elType": "widget", "widgetType": kind, "settings": settings, "elements": []}
def pro(key, settings): return el("lgae-" + key, settings)
def heading(text, tag, color, size, msize, align="center"):
    return el("heading", {"title": text, "header_size": tag, "align": align, "title_color": color, "typography_typography": "custom",
                          "typography_font_size": px(size), "typography_font_size_mobile": px(msize), "typography_font_weight": "800"})
def text(t, color):
    return el("text-editor", {"editor": "<p>" + t + "</p>", "text_color": color, "align": "center"})
def box(children, bg, width, p, extra=None):
    s = {"content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": gap(18),
         "padding": pad(*p), "padding_mobile": pad(max(p[0] // 2, 32), 16, max(p[2] // 2, 32), 16)}
    if bg: s.update({"background_background": "classic", "background_color": bg})
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}

def save(slug, title, keys, content):
    json.dump({"title": title, "category": "Loop builder", "widgets": keys, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

INK, MUTED, ACCENT, SOFT = "#1B1449", "#5B6275", "#E2156B", "#F6F5FB"

# 1. Blog section: title, category buttons and a three-column grid of "Blog card" loop items with "Load more".
save("loop-blog-section", "Blog section – filterable loop grid (Blog card loop item)", ["taxonomy-filter", "loop-grid"], [
    box([
        heading("From the journal", "h2", INK, 44, 30),
        text("Ideas, guides and behind-the-scenes notes from our team.", MUTED),
        pro("taxonomy-filter", {"target": "journal", "taxonomy": "category", "max": 6, "active_bg": INK, "active_color": "#FFFFFF",
                                "_margin": pad(8, 0, 8, 0)}),
        pro("loop-grid", {"template": "starter:blog-card", "per_page": 6, "columns": 3, "columns_tablet": 2, "columns_mobile": 1,
                          "gap_x": px(28), "gap_y": px(32), "pagination": "more", "more_text": "Show more stories", "filter_name": "journal",
                          "paging_active_bg": INK}),
    ], SOFT, 1180, (96, 20, 110, 20)),
])

# 2. Latest posts carousel with the same loop item.
save("loop-latest-carousel", "Latest posts – loop carousel (Blog card loop item)", ["loop-carousel"], [
    box([
        heading("Latest stories", "h2", INK, 40, 28, "left"),
        pro("loop-carousel", {"template": "starter:blog-card", "per_page": 8, "per_view": 3, "per_view_tablet": 2, "per_view_mobile": 1.15,
                              "dots": "yes", "arrows": "yes"}),
    ], "", 1180, (88, 20, 96, 20)),
])

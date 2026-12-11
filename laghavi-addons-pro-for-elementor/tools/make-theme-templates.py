"""Writes the Theme builder templates (templates/theme-*.json). Run from the Pro plugin folder: python3 tools/make-theme-templates.py

Insert them into a theme template (Laghavi Addons > Theme Builder) – the theme widgets show the post, archive or search
the template is used for."""
import json, itertools
ids = itertools.count(1)
def i(): return 'tb%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def gap(v): return {"unit": "px", "size": v, "column": str(v), "row": str(v)}
def el(kind, settings): return {"id": i(), "elType": "widget", "widgetType": kind, "settings": settings, "elements": []}
def free(key, settings): return el("lgae-" + key, settings)
def pro(key, settings): return el("lgae-" + key, settings)
def heading(text, tag, color, size, weight, extra=None, msize=None):
    s = {"title": text, "header_size": tag, "align": "center", "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight)}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return el("heading", s)
def text(t, color, align="center"):
    return el("text-editor", {"editor": "<p>" + t + "</p>", "text_color": color, "align": align})
def box(children, bg, width, p=(80, 20, 80, 20), extra=None):
    s = {"content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": gap(16),
         "padding": pad(*p), "padding_mobile": pad(max(p[0] // 2, 32), 16, max(p[2] // 2, 32), 16)}
    if bg: s.update({"background_background": "classic", "background_color": bg})
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}

def save(slug, title, keys, content):
    json.dump({"title": title, "category": "Theme builder", "widgets": keys, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

INK, MUTED, ACCENT, SOFT = "#1B1449", "#5B6275", "#4F46E5", "#F5F6FB"

# 1. Single post: title and details on a soft band, wide image, reading-width content, author, neighbours and comments.
save("theme-single-post", "Single post – classic article", ["post-title", "featured-image", "post-content", "author-box", "post-navigation", "post-comments"], [
    box([
        pro("post-title", {"tag": "h1", "align": "center", "color": INK, "typo_typography": "custom", "typo_font_size": px(46),
                           "typo_font_size_mobile": px(30), "typo_font_weight": "800", "typo_line_height": {"unit": "em", "size": 1.15, "sizes": []}}),
        free("post-info", {"align": "center", "color": MUTED, "_margin": pad(4, 0, 0, 0)}),
    ], SOFT, 900, (72, 20, 110, 20)),
    box([
        pro("featured-image", {"size": "full", "ratio": "21-9", "radius": px(22), "shadow_box_shadow_type": "yes",
                               "shadow_box_shadow": {"horizontal": 0, "vertical": 24, "blur": 60, "spread": -20, "color": "rgba(27,20,73,0.35)"},
                               "_margin": pad(-80, 0, 0, 0)}),
    ], "", 1140, (0, 20, 0, 20)),
    box([
        pro("post-content", {"max_width": {"unit": "ch", "size": 72, "sizes": []}}),
        pro("author-box", {"layout": "left", "_margin": pad(32, 0, 8, 0)}),
        pro("post-navigation", {"design": "cards"}),
        pro("post-comments", {"_margin": pad(24, 0, 0, 0)}),
    ], "", 820, (48, 20, 90, 20)),
])

# 2. Archive: title and description on a band, then the posts as cards with page numbers.
save("theme-archive-grid", "Archive – title band and card grid", ["archive-title", "archive-description", "archive-posts"], [
    box([
        pro("archive-title", {"prefix": "yes", "prefix_style": "above", "tag": "h1", "align": "center", "color": INK,
                              "typo_typography": "custom", "typo_font_size": px(48), "typo_font_size_mobile": px(32), "typo_font_weight": "800"}),
        pro("archive-description", {"align": "center", "color": MUTED, "max_width": px(640)}),
    ], SOFT, 1140, (80, 20, 72, 20)),
    box([
        pro("archive-posts", {"layout": "cards", "columns": "3", "columns_tablet": "2", "columns_mobile": "1", "excerpt_length": 18,
                              "meta": ["category", "date"], "pagination": "numbers"}),
    ], "", 1180, (64, 20, 96, 20)),
])

# 3. Search results: the search words, a fresh search box and the results as a list.
save("theme-search-results", "Search results – list with search box", ["archive-title", "archive-description", "archive-posts"], [
    box([
        pro("archive-title", {"tag": "h1", "align": "center", "color": "#FFFFFF", "typo_typography": "custom", "typo_font_size": px(40),
                              "typo_font_size_mobile": px(28), "typo_font_weight": "800"}),
        pro("archive-description", {"align": "center", "color": "#C7D2FE"}),
        free("search-form", {"layout": "inline", "align": "center", "width": px(560), "_margin": pad(10, 0, 0, 0)}),
    ], INK, 900, (72, 20, 72, 20)),
    box([
        pro("archive-posts", {"layout": "list", "excerpt_length": 26, "meta": ["type", "date"], "ratio": "4-3", "pagination": "numbers",
                              "empty_text": "Nothing matched your search. Try fewer or different words."}),
    ], "", 960, (56, 20, 96, 20)),
])

# 4. 404: friendly picture, message, search, a way home and a short sitemap.
save("theme-404", "404 – lost page with search and sitemap", ["archive-title", "sitemap"], [
    box([
        el("image", {"image": {"url": "{{LGAEP_URL}}/assets/img/theme-404.svg", "id": ""}, "width": {"unit": "px", "size": 360, "sizes": []},
                     "width_mobile": {"unit": "%", "size": 90, "sizes": []}, "align": "center"}),
        pro("archive-title", {"tag": "h1", "align": "center", "not_found_text": "This page took a wrong turn", "color": INK,
                              "typo_typography": "custom", "typo_font_size": px(42), "typo_font_size_mobile": px(28), "typo_font_weight": "800"}),
        text("The page may have moved or never existed. Search for it, or start again from the home page.", MUTED),
        free("search-form", {"layout": "inline", "align": "center", "width": px(520)}),
        el("button", {"text": "Back to the home page", "link": {"url": "/", "is_external": "", "nofollow": ""}, "align": "center",
                      "background_color": ACCENT, "button_text_color": "#FFFFFF", "border_radius": {"unit": "px", "top": "999", "right": "999", "bottom": "999", "left": "999", "isLinked": True},
                      "_margin": pad(8, 0, 0, 0)}),
    ], SOFT, 760, (80, 20, 64, 20)),
    box([
        heading("Popular places", "h2", INK, 26, 800, {"_margin": pad(0, 0, 12, 0)}),
        pro("sitemap", {"lists": [
            {"_id": i(), "source": "pt:page", "title": "Pages", "nested": "yes", "orderby": "menu", "limit": 8},
            {"_id": i(), "source": "pt:post", "title": "Latest posts", "orderby": "date", "limit": 6},
            {"_id": i(), "source": "tax:category", "title": "Topics", "counts": "yes", "nested": "yes"},
        ], "columns": "3", "columns_tablet": "3", "columns_mobile": "1"}),
    ], "", 1000, (56, 20, 88, 20)),
])
print("ok")

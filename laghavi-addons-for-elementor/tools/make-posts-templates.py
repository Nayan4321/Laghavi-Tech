"""Writes the Posts templates (templates/posts-*.json). Run from the plugin folder: python3 tools/make-posts-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'lp%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def heading(text, tag, color, size, weight, extra=None, msize=None):
    s = {"title": text, "header_size": tag, "align": "center", "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight)}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def text(t, color):
    return {"id": i(), "elType": "widget", "widgetType": "text-editor", "settings": {"editor": "<p style=\"text-align:center\">" + t + "</p>", "text_color": color}, "elements": []}
def box(children, bg, width, p=(80, 20, 80, 20)):
    return {"id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": {"unit": "px", "size": 12, "column": "12", "row": "12"},
        "padding": pad(*p), "background_background": "classic", "background_color": bg}, "elements": children}
def widget(key, settings):
    return {"id": i(), "elType": "widget", "widgetType": "lgae-" + key, "settings": settings, "elements": []}

def save(slug, title, cat, keys, content):
    json.dump({"title": title, "category": cat, "widgets": keys, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

kicker = {"typography_letter_spacing": px(2), "typography_text_transform": "uppercase"}

# 1. Blog section: news ticker, category filter and a card grid with load more
save("posts-blog", "Posts – blog section with filter and load more", "Posts", ["post-ticker", "post-grid"], [box([
    widget("post-ticker", {"label": "Latest", "effect": "scroll", "_margin": pad(0, 0, 36, 0)}),
    heading("From the blog", "p", "#E2156B", 14, 700, kicker),
    heading("Ideas, guides and news", "h2", "#1B1449", 44, 800, {"_margin": pad(0, 0, 24, 0)}, msize=30),
    widget("post-grid", {"layout": "grid", "columns": 3, "columns_tablet": 2, "columns_mobile": 1, "per_page": 6,
                         "excerpt_length": 16, "meta": ["date", "category"], "show_filter": "yes", "filter_all": "All posts",
                         "pagination": "more", "more_button": "Show more posts", "card_radius": px(16)}),
], "#F5F6FB", 1180)])

# 2. Timeline section: the story of the blog in date order
save("posts-timeline", "Posts – timeline of latest stories", "Posts", ["post-timeline"], [box([
    heading("Our story so far", "p", "#E2156B", 14, 700, kicker),
    heading("What happened, month by month", "h2", "#111827", 40, 800, msize=28),
    text("Every update we have shared, in the order it happened.", "#6B7280"),
    widget("post-timeline", {"layout": "alternate", "date_style": "bubble", "per_page": 4, "excerpt_length": 20,
                             "load_more": "yes", "more_button": "Show earlier stories", "_margin": pad(24, 0, 0, 0)}),
], "#FFFFFF", 1040)])

# 3. Pricing comparison built with the data table
yes = {"value": "fas fa-check", "library": "fa-solid"}
no = {"value": "fas fa-times", "library": "fa-solid"}
def cell(v, head=False):
    c = {"_id": i(), "type": "cell", "is_head": "yes" if head else ""}
    if isinstance(v, dict):
        c.update({"text": "", "media": "icon", "icon": v, "icon_color": "#16A34A" if v is yes else "#D1D5DB"})
    else:
        c["text"] = v
    return c
def row(*cells):
    return [{"_id": i(), "type": "row"}, cell(cells[0], True)] + [cell(v) for v in cells[1:]]
rows = []
for r in [("Projects", "3", "20", "Unlimited"), ("Team members", "1", "5", "25"), ("Storage", "5 GB", "50 GB", "500 GB"),
          ("Custom domain", no, yes, yes), ("Daily backups", no, yes, yes), ("Priority support", no, no, yes),
          ("Price per month", "Free", "£12", "£39")]:
    rows += row(*r)
save("posts-pricing-table", "Posts – pricing comparison table", "Posts", ["data-table"], [box([
    heading("Compare plans", "p", "#E2156B", 14, 700, kicker),
    heading("Pick the plan that fits", "h2", "#1B1449", 40, 800, {"_margin": pad(0, 0, 24, 0)}, msize=28),
    widget("data-table", {"head": [{"_id": i(), "text": t} for t in ("Features", "Starter", "Team", "Business")],
                          "rows": rows, "mobile": "stack", "striped": "yes", "hover": "yes", "first_left": "yes",
                          "head_bg": "#1B1449", "head_color": "#FFFFFF", "radius": px(14)}),
    text("All prices include VAT. Cancel at any time.", "#6B7280"),
], "#FFFFFF", 960)])
print("ok")

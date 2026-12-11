"""Writes the Media templates (templates/media-*.json). Run from the plugin folder: python3 tools/make-media-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'lm%05x' % next(ids)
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
def button(label, bg):
    return {"id": i(), "elType": "widget", "widgetType": "button", "settings": {"text": label, "link": {"url": "#", "is_external": "", "nofollow": ""},
            "background_color": bg, "border_radius": {"unit": "px", "top": "999", "right": "999", "bottom": "999", "left": "999", "isLinked": True}}, "elements": []}
def box(children, bg, width, p=(80, 20, 80, 20)):
    return {"id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": {"unit": "px", "size": 12, "column": "12", "row": "12"},
        "padding": pad(*p), "background_background": "classic", "background_color": bg}, "elements": children}
def row(children, gap=48):
    return {"id": i(), "elType": "container", "isInner": True, "settings": {
        "content_width": "full", "flex_direction": "row", "flex_direction_mobile": "column", "flex_align_items": "center",
        "flex_gap": {"unit": "px", "size": gap, "column": str(gap), "row": str(gap)}, "padding": pad(0, 0, 0, 0)}, "elements": children}
def col(children, width):
    return {"id": i(), "elType": "container", "isInner": True, "settings": {
        "content_width": "full", "width": {"unit": "%", "size": width}, "width_mobile": {"unit": "%", "size": 100}, "flex_direction": "column",
        "flex_gap": {"unit": "px", "size": 12, "column": "12", "row": "12"}, "padding": pad(0, 0, 0, 0)}, "elements": children}
def img(name): return {"url": "{{LGAE_URL}}/assets/img/media-%s.svg" % name, "id": "", "alt": "", "source": "library"}
def widget(key, settings): return {"id": i(), "elType": "widget", "widgetType": "lgae-" + key, "settings": settings, "elements": []}
def save(slug, title, widgets, content):
    json.dump({"title": title, "category": "Media", "widgets": widgets, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

# 1. Filterable project gallery
work = [("1", "Morning hills", "Landscapes"), ("2", "Quiet lake", "Water"), ("3", "Dune road", "Deserts"), ("4", "Tall pines", "Landscapes"),
        ("5", "Bay at dusk", "Water"), ("6", "Red canyon", "Deserts"), ("7", "Snow peaks", "Landscapes"), ("8", "Still harbour", "Water")]
save("media-gallery", "Media – filterable project gallery", ["gallery"], [box([
    heading("Portfolio", "p", "#4F46E5", 14, 700, {"typography_letter_spacing": px(2), "typography_text_transform": "uppercase"}),
    heading("Selected work", "h2", "#111827", 44, 800, msize=30),
    text("A few favourite projects. Pick a topic to filter, or open any picture to see it large.", "#6B7280"),
    widget("gallery", {"items": [{"_id": i(), "image": img(n), "title": t, "caption": "", "cats": c, "link": {"url": "", "is_external": "", "nofollow": ""}} for n, t, c in work],
                       "layout": "masonry", "columns": 4, "columns_tablet": 3, "columns_mobile": 2, "gap": px(14), "hover": "slide", "radius": px(14),
                       "show_count": "", "filter_active_bg": "#4F46E5", "filter_active_color": "#FFFFFF", "_margin": pad(16, 0, 0, 0)}),
], "#FFFFFF", 1180)])

# 2. Logo strip carousel
save("media-logos", "Media – logo carousel strip", ["carousel"], [box([
    heading("Trusted by teams everywhere", "h2", "#1F2937", 22, 600, msize=18),
    widget("carousel", {"slides": [{"_id": i(), "source": "image", "image": img("logo-%d" % k), "title": n, "caption": "", "link": {"url": "", "is_external": "", "nofollow": ""}}
                                   for k, n in enumerate(["Kestrel", "Orbitly", "Lumen", "Fjordia", "Nimbus", "Atlasco"], 1)],
                        "per_view": 5, "per_view_tablet": 4, "per_view_mobile": 2, "gap": px(32), "ratio": "5 / 2", "fit": "contain",
                        "show_title": "", "show_caption": "", "loop": "yes", "autoplay": "yes", "delay": 2500, "arrows": "", "dots": "",
                        "aria_label": "Our clients", "img_filter_css_filter": "custom", "img_filter_saturate": {"unit": "px", "size": 0},
                        "img_filter_brightness": {"unit": "px", "size": 100}, "img_filter_contrast": {"unit": "px", "size": 100},
                        "img_filter_blur": {"unit": "px", "size": 0}, "img_filter_hue": {"unit": "px", "size": 0},
                        "img_filter_hover_css_filter": "custom", "img_filter_hover_saturate": {"unit": "px", "size": 100},
                        "img_filter_hover_brightness": {"unit": "px", "size": 100}, "img_filter_hover_contrast": {"unit": "px", "size": 100},
                        "img_filter_hover_blur": {"unit": "px", "size": 0}, "img_filter_hover_hue": {"unit": "px", "size": 0},
                        "_margin": pad(12, 0, 0, 0)}),
], "#F8FAFC", 1140, (56, 20, 56, 20))])

# 3. Video highlight: text beside a video box
save("media-video", "Media – video highlight with text", ["video-box"], [box([row([
    col([
        heading("See it in action", "p", "#DB2777", 14, 700, {"typography_letter_spacing": px(2), "typography_text_transform": "uppercase"}, align="left"),
        heading("Two minutes to see how it all works", "h2", "#111827", 40, 800, msize=28, align="left"),
        text("Watch a short tour of the main ideas. The video loads only when you press play, so the page stays fast.", "#4B5563", align="left"),
        button("Get started", "#DB2777"),
    ], 42),
    col([widget("video-box", {"cover": img("cover"), "title": "Product tour", "subtitle": "2 min", "text_place": "below-icon",
                              "icon_style": "circle", "pulse": "yes", "open": "lightbox", "radius": px(22), "icon_bg": "#DB2777", "icon_color": "#FFFFFF",
                              "shadow_box_shadow_type": "yes", "shadow_box_shadow": {"horizontal": 0, "vertical": 24, "blur": 50, "spread": -12, "color": "rgba(17,24,39,0.35)"}})], 58),
])], "#FDF2F8", 1180)])

# 4. Before and after
save("media-before-after", "Media – before and after section", ["image-compare"], [box([
    heading("Drag to compare", "h2", "#0F172A", 40, 800, msize=28),
    text("Move the handle (or use the arrow keys) to see the change.", "#475569"),
    widget("image-compare", {"before": img("before"), "after": img("after"), "ratio": "16 / 9", "radius": px(18), "_margin": pad(16, 0, 0, 0)}),
], "#F1F5F9", 1000)])
print("ok")

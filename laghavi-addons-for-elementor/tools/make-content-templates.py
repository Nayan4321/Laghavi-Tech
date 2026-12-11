"""Writes the text and content templates (templates/content-*.json). Run from the plugin folder: python3 tools/make-content-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'lc%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def fr(v): return {"unit": "fr", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def fa(name): return {"value": "fas fa-" + name, "library": "fa-solid"}
def heading(text, tag, color, size, weight, extra=None, msize=None):
    s = {"title": text, "header_size": tag, "align": "center", "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight)}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def w(key, settings):
    return {"id": i(), "elType": "widget", "widgetType": "lgae-" + key, "settings": settings, "elements": []}
def grid(children, cols=3, tablet=None, gap=24):
    s = {"container_type": "grid", "content_width": "full", "grid_columns_grid": fr(cols), "grid_columns_grid_mobile": fr(1),
         "grid_rows_grid": fr(1), "grid_gaps": {"unit": "px", "size": gap, "column": str(gap), "row": str(gap), "isLinked": True},
         "padding": pad(0, 0, 0, 0)}
    if tablet: s["grid_columns_grid_tablet"] = fr(tablet)
    return {"id": i(), "elType": "container", "isInner": True, "settings": s, "elements": children}
def box(children, bg, width, p=(90, 20, 90, 20), gap=16, extra=None):
    s = {"content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": {"unit": "px", "size": gap, "column": str(gap), "row": str(gap)},
         "padding": pad(*p), "padding_mobile": pad(p[0] * 2 // 3, 16, p[2] * 2 // 3, 16), "background_background": "classic", "background_color": bg}
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}

def save(slug, title, widgets, content):
    json.dump({"title": title, "category": "Content", "widgets": widgets, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

PINK, NAVY, VIOLET, GREY = "#E2156B", "#1B1449", "#5B3DF5", "#6B7280"

# 1. Hero: highlighted headline, rotating words, two buttons and a short list
save("content-hero", "Hero – highlighted headline with rotating words", ["text-highlight", "animated-text", "dual-button", "icon-list"], [box([
    heading("NEW · BUILT FOR SPEED", "p", PINK, 13, 700, {"typography_letter_spacing": px(3)}),
    w("text-highlight", {"before": "Build pages that", "highlight": "convert", "after": "", "tag": "h1", "shape": "curly", "repeat": "yes",
                         "text_color": NAVY, "shape_color": PINK, "shape_color2": "#FF7A59", "stroke": px(7),
                         "text_type_typography": "custom", "text_type_font_size": px(60), "text_type_font_size_mobile": px(36),
                         "text_type_font_weight": "800", "text_type_line_height": {"unit": "em", "size": 1.15}}),
    w("animated-text", {"before": "Made for", "words": [{"_id": i(), "word": "designers"}, {"_id": i(), "word": "marketers"}, {"_id": i(), "word": "shop owners"}],
                        "tag": "p", "effect": "slide-up", "delay": 2200, "fixed_color": GREY, "word_color": VIOLET,
                        "fixed_type_typography": "custom", "fixed_type_font_size": px(24), "fixed_type_font_size_mobile": px(19), "fixed_type_font_weight": "500",
                        "word_type_typography": "custom", "word_type_font_weight": "700", "_margin": pad(0, 0, 18, 0)}),
    w("dual-button", {"text1": "Start free", "text2": "Book a demo", "icon1": fa("rocket"), "icon2": fa("calendar-alt"),
                      "bg1": PINK, "bd1": PINK, "bg1_h": NAVY, "bd1_h": NAVY, "fg2": NAVY, "bd2": NAVY, "bg2_h": NAVY, "bd2_h": NAVY,
                      "stack": "mobile", "_margin": pad(0, 0, 14, 0)}),
    w("icon-list", {"layout": "horizontal", "layout_mobile": "vertical", "align": "center", "circle": "", "icon_color": "#10B981", "text_color": GREY,
                    "text_type_typography": "custom", "text_type_font_size": px(15), "gap": px(20),
                    "items": [{"_id": i(), "text": "No card needed"}, {"_id": i(), "text": "Free updates"}, {"_id": i(), "text": "Cancel any time"}]}),
], "#FFF7FA", 980, p=(110, 20, 110, 20))])

# 2. Features: dual heading and three info boxes
features = [("rocket", "Launch faster", "Ready-made sections that look right on every screen, so you can spend time on content.", "lift"),
            ("mobile-alt", "Mobile first", "Every block adapts to phones and tablets without extra settings or custom code.", "lift"),
            ("headset", "Friendly help", "Real people who answer quickly and explain things in plain words.", "lift")]
save("content-features", "Features – heading with three info boxes", ["dual-heading", "info-box"], [box([
    w("dual-heading", {"first": "Everything you need", "second": "to grow", "subtitle": "Simple tools that work together, so your site looks sharp and loads fast.",
                       "bg_text": "FEATURES", "sep": "line", "sep_pos": "middle", "first_color": NAVY, "second_color": PINK, "second_color2": VIOLET,
                       "title_type_typography": "custom", "title_type_font_size": px(44), "title_type_font_size_mobile": px(30),
                       "bg_type_typography": "custom", "bg_type_font_size": px(130), "bg_type_font_size_mobile": px(64), "bg_type_font_weight": "900",
                       "_margin": pad(0, 0, 36, 0)}),
    grid([w("info-box", {"icon": fa(ic), "title": t, "text": d, "hover": hv, "shape": "rounded", "equal_height": "yes",
                         "icon_color": PINK, "icon_bg": "#FDE7F0", "icon_color_h": "#FFFFFF", "icon_bg_h": PINK,
                         "link": {"url": "#", "is_external": "", "nofollow": ""}, "button_text": "Learn more",
                         "box_radius": px(18), "padding": pad(40, 30, 36, 30)}) for ic, t, d, hv in features], cols=3, tablet=1),
], "#F6F7FB", 1140)])

# 3. Services: heading and three flip boxes
services = [("pen-nib", "Design", "Clean layouts and clear colours that put your message first.", ["#1B1449", "#5B3DF5"], PINK),
            ("code", "Build", "Fast, tidy pages that are easy for you to update later.", ["#0F766E", "#22C55E"], NAVY),
            ("chart-line", "Grow", "Pages that turn visitors into customers, measured and improved.", ["#E2156B", "#FF7A59"], VIOLET)]
def flip(ic, title, text, front, back):
    return w("flip-box", {"front_icon": fa(ic), "front_title": title, "front_text": text, "front_media": "icon",
                          "back_title": "Let's talk about " + title.lower(), "back_text": "Tell us what you need and get a clear plan within two days.",
                          "button_text": "Get in touch", "link": {"url": "#", "is_external": "", "nofollow": ""}, "height": px(320), "depth": "",
                          "front_bg_background": "gradient", "front_bg_color": front[0], "front_bg_color_b": front[1], "front_bg_gradient_angle": {"unit": "deg", "size": 135},
                          "back_bg_background": "classic", "back_bg_color": back, "radius": px(20),
                          "front_title_type_typography": "custom", "front_title_type_font_size": px(26), "front_title_type_font_weight": "800"})
save("content-flip", "Services – heading with flip boxes", ["dual-heading", "flip-box"], [box([
    w("dual-heading", {"first": "What we", "second": "do best", "subtitle": "Hover a card to see how we can help.", "sep": "icon", "sep_icon": fa("star"), "sep_pos": "top",
                       "first_color": NAVY, "second_fill": "color", "second_color": PINK,
                       "title_type_typography": "custom", "title_type_font_size": px(44), "title_type_font_size_mobile": px(30), "_margin": pad(0, 0, 36, 0)}),
    grid([flip(*s) for s in services], cols=3, tablet=1),
], "#FFFFFF", 1140)])

# 4. Call to action: gradient box with two buttons
save("content-cta", "Call to action – gradient box with two buttons", ["cta-box"], [box([
    w("cta-box", {"layout": "flex", "eyebrow": "Start today", "title": "Ready to build something great?",
                  "text": "Join thousands of site owners who build faster pages with less effort.",
                  "btn1_text": "Get started", "btn1_icon": fa("arrow-right"), "btn2_text": "Talk to us",
                  "box_bg_background": "gradient", "box_bg_color": NAVY, "box_bg_color_b": VIOLET, "box_bg_gradient_angle": {"unit": "deg", "size": 120},
                  "radius": px(24), "padding": pad(64, 64, 64, 64), "padding_mobile": pad(40, 24, 40, 24),
                  "box_shadow_box_shadow_type": "yes", "box_shadow_box_shadow": {"horizontal": 0, "vertical": 24, "blur": 50, "spread": -20, "color": "rgba(27,20,73,0.45)"},
                  "title_type_typography": "custom", "title_type_font_size": px(38), "title_type_font_size_mobile": px(28), "title_type_font_weight": "800"}),
], "#FFFFFF", 1140, p=(70, 20, 70, 20))])
print("ok")

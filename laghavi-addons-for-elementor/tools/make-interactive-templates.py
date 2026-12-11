"""Writes the Interactive templates (templates/interactive-*.json). Run from the plugin folder: python3 tools/make-interactive-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'li%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def heading(text, tag, color, size, weight, extra=None, msize=None):
    s = {"title": text, "header_size": tag, "align": "center", "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight)}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def text(t, color):
    return {"id": i(), "elType": "widget", "widgetType": "text-editor", "settings": {"editor": "<p style=\"text-align:center\">" + t + "</p>", "text_color": color, "_margin": pad(0, 0, 24, 0)}, "elements": []}
def box(children, bg, width, p=(80, 20, 80, 20)):
    return {"id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": {"unit": "px", "size": 12, "column": "12", "row": "12"},
        "padding": pad(*p), "background_background": "classic", "background_color": bg}, "elements": children}
def row(children, gap=24, mobile_col=True, wrap=False, tablet_wrap=False):
    s = {"content_width": "full", "flex_direction": "row", "flex_gap": {"unit": "px", "size": gap, "column": str(gap), "row": str(gap)},
         "flex_align_items": "stretch", "padding": pad(0, 0, 0, 0)}
    if wrap: s["flex_wrap"] = "wrap"
    if tablet_wrap: s.update({"flex_wrap": "nowrap", "flex_wrap_tablet": "wrap", "flex_wrap_mobile": "wrap", "justify_content": "center"})
    if mobile_col: s["flex_direction_mobile"] = "column"
    return {"id": i(), "elType": "container", "isInner": True, "settings": s, "elements": children}
def col(children, width, tablet=None, mobile=100):
    s = {"content_width": "full", "width": {"unit": "%", "size": width}, "width_mobile": {"unit": "%", "size": mobile}, "flex_direction": "column", "padding": pad(0, 0, 0, 0)}
    if tablet: s["width_tablet"] = {"unit": "%", "size": tablet}
    return {"id": i(), "elType": "container", "isInner": True, "settings": s, "elements": children}
def w(key, settings):
    return {"id": i(), "elType": "widget", "widgetType": "lgae-" + key, "settings": settings, "elements": []}
def save(slug, title, cat, widgets, content):
    json.dump({"title": title, "category": cat, "widgets": widgets, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

# 1. Pricing: three plans, the middle one featured with a badge
def feat(t, inc="yes", tip=""): return {"_id": i(), "text": t, "included": inc, "tip": tip}
def plan(name, sub, price, old, features, featured=False):
    s = {"title": name, "subtitle": sub, "price": price, "old_price": old, "period": "/month", "currency": "$", "features": features,
         "btn_text": "Choose " + name, "btn_link": {"url": "#", "is_external": "", "nofollow": ""}, "footnote": "Cancel any time", "dividers": "yes",
         "accent": "#E2156B", "box_radius": px(20), "box_shadow_box_shadow_type": "yes",
         "box_shadow_box_shadow": {"horizontal": 0, "vertical": 16, "blur": 40, "spread": -16, "color": "rgba(27,20,73,0.22)"}}
    if featured: s.update({"featured": "yes", "ribbon": "badge", "ribbon_text": "Most popular", "featured_bg": "#1B1449", "featured_lift": px(14)})
    return w("pricing-table", s)
save("interactive-pricing", "Pricing – three plans with a featured middle plan", "Pricing", ["pricing-table"], [box([
    heading("PRICING", "p", "#E2156B", 14, 700, {"typography_letter_spacing": px(2)}),
    heading("Simple plans for every stage", "h2", "#1B1449", 44, 800, msize=30),
    text("Start small and upgrade when you grow. All plans include free updates.", "#6B7280"),
    row([
        col([plan("Starter", "For personal sites and side projects.", "19", "", [feat("1 website"), feat("10 GB storage"), feat("Email support"), feat("Custom domain", ""), feat("Priority support", "")])], 33.33),
        col([plan("Business", "For growing teams that need more.", "49.99", "69", [feat("10 websites"), feat("50 GB storage"), feat("Priority support", "yes", "Answers within 4 working hours."), feat("Custom domain"), feat("Dedicated manager", "")], True)], 33.33),
        col([plan("Agency", "For studios that build for clients.", "99", "", [feat("Unlimited websites"), feat("200 GB storage"), feat("Priority support"), feat("Custom domain"), feat("Dedicated manager")])], 33.33),
    ], 28),
], "#F5F6FB", 1140, (90, 20, 90, 20))])

# 2. FAQ accordion with FAQ schema
qa = [("How long does a project take?", "Most websites are ready in four to six weeks. Smaller updates often take only a few days."),
      ("Can I change the content myself later?", "Yes. Every page is built with Elementor, so you can edit text, images and sections without writing code."),
      ("Do you offer support after launch?", "We do. Pick a monthly plan for updates, backups and small changes, or simply ask for help when you need it."),
      ("Will my website work on phones?", "Every layout is checked on phones, tablets and desktops before launch."),
      ("How do payments work?", "Half at the start and half at launch. Monthly plans are billed at the start of each month.")]
save("interactive-faq", "FAQ – accordion with FAQ schema", "FAQ", ["accordion"], [box([
    heading("FAQ", "p", "#E2156B", 14, 700, {"typography_letter_spacing": px(2)}),
    heading("Questions we hear a lot", "h2", "#111827", 40, 800, msize=28),
    text("Cannot find your answer? Write to us and we will reply within a day.", "#6B7280"),
    w("accordion", {"items": [{"_id": i(), "title": q, "content": "<p>" + a + "</p>", "content_type": "text"} for q, a in qa],
                    "faq_schema": "yes", "gap": px(14), "radius": px(14), "item_border_open": "#E2156B", "title_color_open": "#E2156B",
                    "item_shadow_box_shadow_type": "yes", "item_shadow_box_shadow": {"horizontal": 0, "vertical": 8, "blur": 24, "spread": -14, "color": "rgba(17,24,39,0.25)"},
                    "title_type_typography": "custom", "title_type_font_size": px(18), "title_type_font_weight": "600"}),
], "#FFFFFF", 860)])

# 3. Stats: four counters on a dark band
def counter(end, suffix, title, icon, prefix="", decimals=0):
    return col([w("counter", {"end": end, "suffix": suffix, "prefix": prefix, "decimals": decimals, "title": title, "icon": {"value": icon, "library": "fa-solid"},
                               "icon_color": "#FF5C9A", "icon_size": px(34), "num_color": "#FFFFFF", "title_color": "rgba(255,255,255,0.75)",
                               "num_type_typography": "custom", "num_type_font_size": px(52), "num_type_font_size_mobile": px(36), "num_type_font_weight": "800"})], 25, 45, 45)
save("interactive-stats", "Stats – four counters on a dark band", "Stats", ["counter"], [box([
    heading("Numbers we are proud of", "h2", "#FFFFFF", 36, 800, {"_margin": pad(0, 0, 30, 0)}, msize=26),
    row([counter(1250, "+", "Happy customers", "fas fa-smile"), counter(98, "%", "On-time delivery", "fas fa-clock"),
         counter(4.9, "/5", "Average rating", "fas fa-star", decimals=1), counter(12, "", "Years of experience", "fas fa-award")], 24, mobile_col=False, tablet_wrap=True),
], "#1B1449", 1140, (80, 20, 80, 20))])

# 4. Testimonials slider
def t(n, name, job, txt, r=5):
    return {"_id": i(), "name": name, "job": job, "text": txt, "rating": r, "image": {"url": "{{LGAE_URL}}/assets/img/interactive-avatar-%d.svg" % n, "id": "", "alt": "", "source": "library"}, "link": {"url": ""}}
save("interactive-testimonials", "Testimonials – slider with star ratings", "Testimonials", ["testimonials"], [box([
    heading("KIND WORDS", "p", "#E2156B", 14, 700, {"typography_letter_spacing": px(2)}),
    heading("What our clients say", "h2", "#111827", 40, 800, {"_margin": pad(0, 0, 24, 0)}, msize=28),
    w("testimonials", {"layout": "slider", "design": "centre", "columns": 3, "columns_tablet": 2, "columns_mobile": 1, "autoplay": "yes", "interval": 6000,
                       "items": [t(1, "Amelia Hart", "Founder, Bloom Studio", "Our new site loads fast, looks great on phones and brought in twice as many enquiries in the first month."),
                                 t(2, "Daniel Osei", "Marketing Lead, Northline", "Clear plans, honest advice and quick replies. They felt like part of our own team from the first call."),
                                 t(3, "Sofia Lindqvist", "Owner, Café Lumen", "I can finally change my menu and photos myself. Simple to use and the support is friendly.", 4.5),
                                 t(4, "Ravi Menon", "CTO, Fieldwork", "Tidy code, good tests and no surprises at launch. We will work with them again on the next product.")],
                       "card_bg": "#FFFFFF", "photo_size": px(56), "quote_color": "#E2156B", "dot_active": "#E2156B"}),
], "#F3F4F6", 1180)])
print("ok")

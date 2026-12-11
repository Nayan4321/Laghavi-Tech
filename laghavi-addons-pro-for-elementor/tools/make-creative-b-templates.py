"""Writes the content and data templates (templates/creative-b-*.json).
Run from the Pro plugin folder: python3 tools/make-creative-b-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'cb%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pc(v): return {"unit": "%", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def img(name): return {"url": "{{LGAEP_URL}}/assets/img/%s" % name, "id": "", "alt": "", "source": "library"}
def link(url="#"): return {"url": url, "is_external": "", "nofollow": ""}
def heading(t, tag, color, size, msize=None, align="center", weight=800):
    s = {"title": t, "header_size": tag, "align": align, "title_color": color, "typography_typography": "custom",
         "typography_font_size": px(size), "typography_font_weight": str(weight), "typography_line_height": {"unit": "em", "size": 1.2, "sizes": []}}
    if msize: s["typography_font_size_mobile"] = px(msize)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def text(t, color, align="center", size=17):
    return {"id": i(), "elType": "widget", "widgetType": "text-editor", "settings": {"editor": "<p>" + t + "</p>", "text_color": color, "align": align,
            "typography_typography": "custom", "typography_font_size": px(size)}, "elements": []}
def widget(t, s): return {"id": i(), "elType": "widget", "widgetType": "lgae-" + t, "settings": s, "elements": []}
def box(children, bg=None, width=1140, p=(80, 20, 80, 20), gap=16, direction="column", extra=None):
    s = {"content_width": "boxed", "boxed_width": px(width), "flex_direction": direction, "flex_gap": {"unit": "px", "size": gap, "column": str(gap), "row": str(gap)},
         "padding": pad(*p)}
    if bg: s.update({"background_background": "classic", "background_color": bg})
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}
def inner(children, width=None, gap=12, direction="column", extra=None):
    s = {"content_width": "full", "flex_direction": direction, "flex_gap": {"unit": "px", "size": gap, "column": str(gap), "row": str(gap)}}
    if width:
        s.update({"width": pc(width), "width_mobile": pc(100)})
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": True, "settings": s, "elements": children}
def save(slug, title, widgets, content):
    with open("templates/%s.json" % slug, "w") as f:
        json.dump({"title": title, "category": "Creative", "widgets": widgets, "content": content}, f, indent=1)

# 1. Restaurant menu: tabs by course with dietary legend, plus a quote from a guest.
def dish(cat, title, desc, price, tags, pic, hl=""):
    return {"_id": i(), "category": cat, "title": title, "description": desc, "price": price, "tags": tags,
            "image": img("creative-b-dish-%d.svg" % pic), "highlight": hl}
save("creative-b-restaurant-menu", "Restaurant menu – tabs by course", ["price-menu", "blockquote"], [box([
    heading("Our menu", "h2", "#3B2416", 44, 32),
    text("Seasonal food cooked fresh every day. Ask our team about allergies – we are happy to help.", "#6B5444"),
    widget("price-menu", {
        "categories": [{"_id": i(), "name": "Breakfast", "note": "Served until 11:30 am"},
                       {"_id": i(), "name": "Lunch", "note": "Served from 12 to 3 pm"},
                       {"_id": i(), "name": "Drinks", "note": ""}],
        "items": [
            dish("Breakfast", "Buttermilk pancakes", "Three fluffy pancakes with maple syrup and fresh berries.", "$12", ["v"], 2, "yes"),
            dish("Breakfast", "Avocado on sourdough", "Smashed avocado, lime, chilli flakes and a poached egg.", "$11", ["v"], 3),
            dish("Breakfast", "Warm porridge", "Oats with oat milk, banana and toasted seeds.", "$7", ["vg"], 4),
            dish("Lunch", "Tomato and basil pasta", "Fresh pasta, slow-cooked tomato sauce, basil and parmesan.", "$14", ["v"], 1),
            dish("Lunch", "Spicy bean chilli", "Three beans, smoked paprika, rice and lime yoghurt.", "$13", ["gf", "spicy"], 1),
            dish("Lunch", "Garden salad bowl", "Crisp leaves, cherry tomatoes, egg and a lemon dressing.", "$11", ["v", "gf"], 3),
            dish("Drinks", "Hot chocolate", "Rich cocoa with steamed milk and a little cinnamon.", "$5", ["gf"], 4),
            dish("Drinks", "Fresh lemonade", "Lemons, mint and sparkling water.", "$4", ["vg", "gf"], 4),
        ],
        "mode": "tabs", "all_tab": "", "columns": "2", "columns_mobile": "1", "leader": "yes", "legend": "yes"}),
    widget("blockquote", {"design": "centre", "quote": "The pancakes alone are worth the trip. Friendly staff, lovely light and the best lemonade in town.",
                          "author": "Hannah Clarke", "role": "Guest review", "photo": img("creative-b-avatar.svg"), "share": "",
                          "_margin": pad(40, 0, 0, 0)}),
], "#FFF8F0", 1100, (80, 20, 80, 20), gap=20)])

# 2. Pricing comparison: slider for team size, then the full comparison table.
save("creative-b-pricing-comparison", "Pricing – team size slider and comparison table", ["pricing-slider", "multicolumn-pricing"], [box([
    heading("Simple prices that grow with you", "h2", "#0F172A", 42, 30),
    text("Start free for 14 days. Move the slider to see the price for your team, then compare every plan below.", "#475569"),
    widget("pricing-slider", {"title": ""}),
    heading("Compare plans", "h3", "#0F172A", 28, 24),
    widget("multicolumn-pricing", {"corner": "", "sticky": "yes", "mobile": "pick"}),
], "#F8FAFC", 1100, (80, 20, 90, 20), gap=22)])

# 3. Hotspot product image: shoppable room scene with a short intro beside it.
save("creative-b-hotspot-product", "Shoppable image – product hotspots", ["hotspots"], [box([
    inner([
        heading("Shop the living room", "h2", "#1F2937", 40, 30, align="left"),
        text("Hover or tap the dots to see what is in the picture. Every piece is in stock and ships within three days.", "#4B5563", align="left"),
        text("Free returns for 30 days.", "#047857", align="left", size=15),
    ], width=32, gap=10, extra={"justify_content": "center"}),
    inner([
        widget("hotspots", {"image": img("creative-b-product.svg"), "alt": "A green armchair with cushions, a floor lamp and a plant",
                            "popup": "card", "trigger": "hover", "pulse": "yes", "list": "mobile"}),
    ], width=64),
], "#F3F4F6", 1200, (70, 20, 70, 20), gap=36, direction="row", extra={"flex_direction_mobile": "column"})])

# 4. Stats chart band: two charts side by side with a heading.
def series(name, values, color=""): return {"_id": i(), "name": name, "values": values, "color": color}
save("creative-b-stats-chart-band", "Stats band – two charts", ["fancy-chart"], [box([
    heading("A year of growth", "h2", "#111827", 40, 30),
    text("Visitors and sign-ups by quarter, and where new customers came from.", "#4B5563"),
    inner([
        inner([widget("fancy-chart", {"type": "bar", "title": "Visitors and sign-ups (thousands)", "description": "",
                                      "labels": "Q1, Q2, Q3, Q4",
                                      "series": [series("Visitors", "42, 55, 61, 78", "#2563EB"), series("Sign-ups", "12, 18, 22, 31", "#10B981")],
                                      "legend": "top", "suffix": "k", "table": "button", "height": 320})], width=58),
        inner([widget("fancy-chart", {"type": "doughnut", "title": "New customers by channel", "description": "",
                                      "labels": "Search, Social, Email, Referral",
                                      "series": [series("Customers", "46, 24, 18, 12")],
                                      "legend": "bottom", "suffix": "%", "table": "button", "height": 320})], width=42),
    ], gap=28, direction="row", extra={"flex_direction_mobile": "column", "padding": pad(10, 0, 0, 0)}),
], "#FFFFFF", 1140, (80, 20, 80, 20), gap=14)])
print("ok")

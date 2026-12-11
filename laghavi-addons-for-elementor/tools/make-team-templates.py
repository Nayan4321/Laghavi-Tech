"""Writes the Team templates (templates/team-*.json). Run from the plugin folder: python3 tools/make-team-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'lg%05x' % next(ids)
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
def img(n): return {"url": "{{LGAE_URL}}/assets/img/team-%d.svg" % n, "id": "", "alt": "", "source": "library"}
def member(n, name, role, bio="", social=None):
    m = {"_id": i(), "image": img(n), "name": name, "role": role, "bio": bio, "link": {"url": "", "is_external": "", "nofollow": ""}}
    for k, v in (social or {}).items(): m["social_" + k] = v
    return m
def team(settings):
    return {"id": i(), "elType": "widget", "widgetType": "lgae-team", "settings": settings, "elements": []}

def save(slug, title, cat, content):
    json.dump({"title": title, "category": cat, "widgets": ["team"], "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

# 1. Photo cards with a colour fade (like the first example)
save("team-cards", "Team – photo cards with colour fade", "Team", [box([
    heading("WHO MADE IT", "p", "#E2156B", 14, 700, {"typography_letter_spacing": px(2)}),
    heading("MEET THE TEAM", "h2", "#1B1449", 56, 900, {"typography_text_transform": "uppercase", "_margin": pad(0, 0, 28, 0)}, msize=34),
    team({"design": "card", "members": [member(1, "Chasity Jones", "Founder"), member(2, "David Knoxville", "Lead Developer"), member(4, "Chris Ericson", "Design Ninja")],
          "columns": 3, "columns_tablet": 3, "columns_mobile": 1, "gap_x": px(20), "gap_y": px(20), "ratio": "4 / 5", "radius": px(14),
          "fade_color": "#E2156B", "fade_height": {"unit": "%", "size": 55}, "show_bio": "", "show_social": "",
          "card_shadow_box_shadow_type": "yes", "card_shadow_box_shadow": {"horizontal": 0, "vertical": 14, "blur": 30, "spread": -8, "color": "rgba(27,20,73,0.25)"},
          "name_type_typography": "custom", "name_type_font_size": px(20), "name_type_font_weight": "700",
          "role_type_typography": "custom", "role_type_font_size": px(14)}),
], "#EEF0FB", 820)])

# 2. Round photos with an outer ring (like the second example)
people = [("Lyn Bryan", "CEO"), ("Lauren Pybus", "VP, Growth & Development"), ("Raelene Thomas", "VP, Finance & Operations"), ("Mitchell Fawcett", "VP, Strategy"),
          ("Jieun Segal", "VP, Sales & Marketing"), ("Darren Maher", "Creative Director"), ("Ben Van Exan", "Snr Account Executive"), ("John Blown", "Founding Partner"), ("Chris Breikss", "Founding Partner")]
save("team-circles", "Team – round photos with outer ring", "Team", [box([
    heading("Meet the team", "h2", "#1F2937", 32, 400, {"_margin": pad(0, 0, 36, 0)}, msize=26),
    team({"design": "circle", "members": [member(n, a, b) for n, (a, b) in zip([1, 3, 5, 2, 7, 4, 6, 8, 9], people)],
          "columns": 5, "columns_tablet": 3, "columns_mobile": 2, "gap_x": px(24), "gap_y": px(40), "last_row": "center",
          "photo_size": px(110), "photo_size_mobile": px(96), "ring_width": px(2), "ring_gap": px(6), "ring_color": "#D1D5DB", "ring_hover": "#E2156B", "photo_bg": "#E5E7EB",
          "text_gap": px(14), "show_bio": "", "show_social": "",
          "name_color": "#1F2937", "name_type_typography": "custom", "name_type_font_size": px(15), "name_type_font_weight": "500",
          "role_color": "#6B7280", "role_type_typography": "custom", "role_type_font_size": px(12)}),
], "#FFFFFF", 1040)])

# 3. Classic with bio and social links
soc = {"linkedin": "https://www.linkedin.com/", "x": "https://x.com/", "email": "hello@example.com"}
save("team-classic", "Team – classic with bio and social links", "Team", [box([
    heading("Our people", "p", "#E2156B", 14, 700, {"typography_letter_spacing": px(2), "typography_text_transform": "uppercase"}),
    heading("The team behind the work", "h2", "#111827", 40, 800, msize=28),
    text("A small team of makers, thinkers and problem solvers.", "#6B7280"),
    team({"design": "classic", "members": [member(3, "Lauren Pybus", "Head of Growth", "Turns ideas into plans and plans into results.", soc),
                                           member(2, "Mitchell Fawcett", "Strategy Lead", "Keeps every project pointed at the goal.", soc),
                                           member(4, "Darren Maher", "Creative Director", "Makes things look and feel right.", soc),
                                           member(6, "John Blown", "Founding Partner", "Started it all with a laptop and a big idea.", soc)],
          "columns": 4, "columns_tablet": 2, "columns_mobile": 1, "gap_x": px(28), "gap_y": px(40), "ratio": "1 / 1", "radius": px(18), "align": "left",
          "show_bio": "yes", "show_social": "yes", "name_color": "#111827", "role_color": "#E2156B",
          "name_type_typography": "custom", "name_type_font_size": px(19), "name_type_font_weight": "700"}),
], "#F9FAFB", 1140)])
print("ok")

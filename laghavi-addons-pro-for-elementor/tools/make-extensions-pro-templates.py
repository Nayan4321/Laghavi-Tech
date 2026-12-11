"""Writes the Pro extension templates (templates/ext-pro-*.json). Run from the Pro plugin folder:
python3 tools/make-extensions-pro-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'xp%05x' % next(ids)
def px(v, u="px"): return {"unit": u, "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def img(name): return {"url": "{{LGAEP_URL}}/assets/img/extensions-pro-%s.svg" % name, "id": "", "alt": "", "source": "library"}
def heading(text, tag, color, size, weight, extra=None, msize=None):
    s = {"title": text, "header_size": tag, "align": "center", "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight)}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def text(t, color, extra=None):
    s = {"editor": "<p style=\"text-align:center\">" + t + "</p>", "text_color": color, "typography_typography": "custom", "typography_font_size": px(18), "typography_line_height": px(1.6, "em")}
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "text-editor", "settings": s, "elements": []}
def button(label, bg, color, extra=None):
    s = {"text": label, "link": {"url": "#", "is_external": "", "nofollow": ""}, "align": "center", "background_color": bg, "button_text_color": color,
         "border_radius": {"unit": "px", "top": "999", "right": "999", "bottom": "999", "left": "999", "isLinked": True},
         "text_padding": pad(16, 32, 16, 32), "typography_typography": "custom", "typography_font_weight": "700"}
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "button", "settings": s, "elements": []}
def row(children):
    return {"id": i(), "elType": "container", "isInner": True, "settings": {"content_width": "full", "flex_direction": "row", "flex_justify_content": "center",
            "flex_wrap": "wrap", "flex_gap": {"unit": "px", "size": 14, "column": "14", "row": "14"}, "padding": pad(10, 0, 0, 0)}, "elements": children}
def save(slug, title, content):
    json.dump({"title": title, "category": "Pro extensions", "widgets": [], "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

# 1. Parallax hero: three image layers (sky, far hills, near hills) moving at different speeds, heading that fades on scroll.
save("ext-pro-parallax-hero", "Hero – parallax layers with scroll effects", [{
    "id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(860), "flex_direction": "column", "flex_justify_content": "center",
        "min_height": px(92, "vh"), "min_height_mobile": px(80, "vh"), "padding": pad(120, 20, 220, 20), "padding_mobile": pad(80, 20, 160, 20),
        "flex_gap": {"unit": "px", "size": 16, "column": "16", "row": "16"},
        "background_background": "classic", "background_color": "#1E1B4B",
        "lgaep_parallax": "yes",
        "lgaep_parallax_layers": [
            {"_id": i(), "image": img("sky"), "speed": px(60), "mouse": px(10), "size": "cover", "position": "center center", "opacity": px(1)},
            {"_id": i(), "image": img("clouds"), "speed": px(45), "mouse": px(30), "size": "cover", "position": "center center", "opacity": px(0.6)},
            {"_id": i(), "image": img("hills-back"), "speed": px(30), "mouse": px(20), "size": "cover", "position": "center bottom", "opacity": px(1)},
            {"_id": i(), "image": img("hills-front"), "speed": px(8), "mouse": px(40), "size": "cover", "position": "center bottom", "opacity": px(1)},
        ],
        "lgaep_parallax_devices": ["desktop", "tablet", "mobile"]},
    "elements": [
        heading("NEW SEASON", "p", "#FDE68A", 14, 700, {"typography_letter_spacing": px(3)}),
        heading("Go further than the map", "h1", "#FFFFFF", 64, 800, {"typography_line_height": px(1.1, "em"),
                "lgaep_mfx_scroll": "yes", "lgaep_mfx_y": "yes", "lgaep_mfx_y_dir": "down", "lgaep_mfx_y_speed": px(4),
                "lgaep_mfx_fade": "yes", "lgaep_mfx_fade_dir": "out", "lgaep_mfx_fade_speed": px(10),
                "lgaep_mfx_range": {"unit": "%", "size": "", "sizes": {"start": 40, "end": 100}}}, msize=38),
        text("Guided trips into quiet valleys and wild ridges. Small groups, local guides, no rush.", "#E0E7FF"),
        row([button("Plan a trip", "#FBBF24", "#1E1B4B"), button("See the routes", "rgba(255,255,255,0.12)", "#FFFFFF",
             {"border_border": "solid", "border_width": {"unit": "px", "top": "1", "right": "1", "bottom": "1", "left": "1", "isLinked": True}, "border_color": "rgba(255,255,255,0.5)"})]),
    ]}])

# 2. Particles header band: linked network on a dark gradient, with 3D tilt on the card.
save("ext-pro-particles-band", "Header band – particles network", [{
    "id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(960), "flex_direction": "column", "flex_justify_content": "center",
        "min_height": px(440), "padding": pad(90, 20, 90, 20), "flex_gap": {"unit": "px", "size": 14, "column": "14", "row": "14"},
        "background_background": "gradient", "background_color": "#0F172A", "background_color_b": "#4C1D95",
        "background_gradient_type": "linear", "background_gradient_angle": {"unit": "deg", "size": 135, "sizes": []},
        "lgaep_particles": "yes", "lgaep_particles_preset": "links", "lgaep_particles_color": "#C4B5FD", "lgaep_particles_line": "#A78BFA",
        "lgaep_particles_count": px(90), "lgaep_particles_size": px(2.5), "lgaep_particles_speed": px(0.8), "lgaep_particles_opacity": px(0.85),
        "lgaep_particles_mouse": "attract", "lgaep_particles_mobile": "yes"},
    "elements": [
        heading("Built for teams that ship", "h2", "#FFFFFF", 52, 800, {"typography_line_height": px(1.15, "em")}, msize=32),
        text("Plan, build and launch together. Everything your team needs in one calm place.", "#DDD6FE"),
        row([button("Start free", "#A78BFA", "#0F172A", {"lgaep_mfx_mouse": "yes", "lgaep_mfx_tilt": "yes", "lgaep_mfx_tilt_speed": px(4)}),
             button("Book a demo", "rgba(255,255,255,0.1)", "#FFFFFF")]),
    ]}])
print("ok")

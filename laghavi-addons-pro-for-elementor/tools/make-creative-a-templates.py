"""Writes the carousel templates (templates/creative-*.json) for the Creative A widgets.
Run from the Pro plugin folder: python3 tools/make-creative-a-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'ca%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def img(name): return {"url": "{{LGAEP_URL}}/assets/img/creative-a-%s.svg" % name, "id": "", "alt": "", "source": "library"}
def link(url="#"): return {"url": url, "is_external": "", "nofollow": ""}
def heading(t, tag, color, size, msize=None, weight=800, extra=None):
    s = {"title": t, "header_size": tag, "align": "center", "title_color": color, "typography_typography": "custom",
         "typography_font_size": px(size), "typography_font_weight": str(weight), "typography_line_height": {"unit": "em", "size": 1.2, "sizes": []}}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def kicker(t, color="#E2156B"):
    return heading(t, "p", color, 14, weight=700, extra={"typography_letter_spacing": px(2), "typography_text_transform": "uppercase"})
def widget(t, s): return {"id": i(), "elType": "widget", "widgetType": "lgae-" + t, "settings": s, "elements": []}
def box(children, bg=None, width=1140, p=(80, 20, 80, 20), gap=12, full=False):
    s = {"content_width": "full" if full else "boxed", "flex_direction": "column", "flex_gap": {"unit": "px", "size": gap, "column": str(gap), "row": str(gap)}, "padding": pad(*p)}
    if not full: s["boxed_width"] = px(width)
    if bg: s.update({"background_background": "classic", "background_color": bg})
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}
def save(slug, title, widgets, content):
    with open("templates/%s.json" % slug, "w") as f:
        json.dump({"title": title, "category": "Creative", "widgets": widgets, "content": content}, f, indent=1)

# 1. Full-width hero slider.
def slide(n, head, text, btn, bg, h="center", extra=None):
    s = {"_id": i(), "heading": head, "text": text, "btn_text": btn, "btn_link": link(), "bg_color": bg, "bg_image": img("slide-%d" % n),
         "overlay": "rgba(17, 12, 46, 0.35)"}
    if h != "center": s.update({"own_position": "yes", "h_pos": h, "v_pos": "center", "text_align": h})
    if extra: s.update(extra)
    return s
save("creative-hero", "Hero slider – full width with zoom", ["slides"], [box([
    widget("slides", {"slides": [
        slide(1, "Build pages people remember", "Bold slides with a gentle zoom, clear text and one button that matters.", "Get started", "#1B1449"),
        slide(2, "Made for every screen", "Text stays readable from a large monitor down to a small phone.", "See how", "#0F3D3E", "left"),
        slide(3, "Ready when you are", "Pick a layout, change the words and publish in minutes.", "Contact us", "#4A1942", "right")],
        "height": px(620), "height_tablet": px(520), "height_mobile": px(480), "heading_tag": "h2", "ken_burns": "yes", "content_anim": "up",
        "car_autoplay": "yes", "car_delay": 6, "car_arrows": "yes", "car_dots": "yes",
        "heading_type_typography": "custom", "heading_type_font_size": px(60), "heading_type_font_size_mobile": px(34), "heading_type_font_weight": "800",
        "btn_bg": "#E2156B", "btn_border": "#E2156B", "btn_color": "#FFFFFF", "btn_hbg": "#FFFFFF", "btn_hcolor": "#E2156B", "btn_radius": px(999)}),
], p=(0, 0, 0, 0), full=True)])

# 2. Logo strip that scrolls on its own.
names = ["Lumora", "Orbitra", "Kestrell", "Fernvale", "Quantix", "Halloak", "Brightlyn", "Novaro"]
save("creative-logos", "Logo strip – endless ticker", ["logo-carousel"], [box([
    heading("Trusted by teams who ship every week", "h2", "#4B5563", 18, weight=600, extra={"_margin": pad(0, 0, 18, 0)}),
    widget("logo-carousel", {"logos": [{"_id": i(), "name": n, "image": img("logo-%d" % (k + 1)), "link": link("")} for k, n in enumerate(names)],
        "car_mode": "ticker", "car_ticker_speed": 40, "car_gap": px(56), "car_gap_mobile": px(32), "logo_h": px(44), "logo_h_mobile": px(34),
        "logo_w": px(170), "logo_w_mobile": px(130), "grey": "yes", "edge_fade": "yes"}),
], bg="#F9FAFB", width=1200, p=(56, 20, 56, 20))])

# 3. Reviews band on a dark background.
reviews = [
    ("Amara Okafor", "Shop owner", 5, "Our new site went live in a week. Pages load fast and customers keep telling us how easy it is to book.", "google", 1),
    ("Tomasz Nowak", "Studio lead", 5, "The carousels are smooth on phones and the settings are easy to follow. Exactly what we needed.", "star", 2),
    ("Priya Raman", "Café owner", 4, "Changing the menu and the photos takes minutes now. The support team answered on a Sunday!", "facebook", 3),
    ("Liam Carter", "Photographer", 5, "Clean, quick and lovely to look at. My gallery finally shows the work the way I wanted.", "google", 4),
    ("Sofia Marín", "Yoga teacher", 5, "Students find the timetable straight away. Bookings went up in the first month.", "x", 5),
]
save("creative-reviews", "Reviews band – cards on a dark background", ["reviews-carousel"], [box([
    kicker("Kind words"),
    heading("What our clients say", "h2", "#FFFFFF", 42, msize=30, extra={"_margin": pad(0, 0, 24, 0)}),
    widget("reviews-carousel", {"design": "card", "reviews": [{"_id": i(), "name": a, "title": b, "rating": r, "text": t, "platform": p, "image": img("person-%d" % n), "link": link("")} for a, b, r, t, p, n in reviews],
        "car_per_view": 3, "car_per_view_tablet": 2, "car_per_view_mobile": 1, "car_gap": px(24), "car_autoplay": "yes", "car_delay": 5,
        "car_arrows": "yes", "car_arrow_pos": "outside", "car_dots": "yes",
        "card_bg": "#FFFFFF", "card_radius": px(18), "star_color": "#F5B301", "car_dot_color": "rgba(255,255,255,0.35)", "car_dot_active": "#FFFFFF",
        "car_arrow_bg": "#FFFFFF", "car_arrow_color": "#1B1449", "car_arrow_hbg": "#E2156B", "car_arrow_hcolor": "#FFFFFF"}),
], bg="#1B1449", width=1240)])

# 4. Team carousel with photo cards.
team = [("Lyn Bryan", "Founder", 1), ("Lauren Pybus", "Head of Growth", 2), ("Mitchell Fawcett", "Strategy Lead", 3),
        ("Jieun Segal", "Marketing Lead", 4), ("Darren Maher", "Creative Director", 5), ("Raelene Thomas", "Operations", 6)]
save("creative-team", "Team carousel – photo cards", ["team-carousel"], [box([
    kicker("The people"),
    heading("Meet the team", "h2", "#111827", 42, msize=30),
    heading("Six people, one shared love of good work.", "p", "#6B7280", 18, weight=400, extra={"_margin": pad(0, 0, 24, 0)}),
    widget("team-carousel", {"design": "card", "members": [{"_id": i(), "name": a, "role": b, "image": img("person-%d" % n),
            "social_linkedin": "https://www.linkedin.com/", "social_email": "hello@example.com"} for a, b, n in team],
        "show_bio": "", "show_social": "yes", "car_per_view": 4, "car_per_view_tablet": 3, "car_per_view_mobile": 1.3, "car_gap": px(20),
        "car_arrows": "yes", "car_arrow_pos": "outside", "car_dots": "yes", "fade_color": "#1B1449", "radius": px(16)}),
], bg="#EEF0FB", width=1240)])
print("ok")

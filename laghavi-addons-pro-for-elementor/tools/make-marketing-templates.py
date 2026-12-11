"""Writes the Popups and marketing templates (templates/marketing-*.json).
Run from the Pro plugin folder: python3 tools/make-marketing-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'mk%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pad(t, r, b, l): return {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def img(name): return {"url": "{{LGAEP_URL}}/assets/img/%s" % name, "id": "", "alt": "", "source": "library"}
def heading(text, tag, color, size, weight=800, align="center", msize=None, extra=None):
    s = {"title": text, "header_size": tag, "align": align, "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight),
         "typography_line_height": {"unit": "em", "size": 1.2, "sizes": []}}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def text(t, color, align="center", size=16):
    return {"id": i(), "elType": "widget", "widgetType": "text-editor", "settings": {"editor": "<p>" + t + "</p>", "text_color": color, "align": align,
            "typography_typography": "custom", "typography_font_size": px(size)}, "elements": []}
def image(name, width):
    return {"id": i(), "elType": "widget", "widgetType": "image", "settings": {"image": img(name), "image_size": "full", "width": {"unit": "px", "size": width, "sizes": []},
            "width_mobile": {"unit": "%", "size": 100, "sizes": []}}, "elements": []}
def button(label, url, bg, color, extra=None):
    s = {"text": label, "link": {"url": url, "is_external": "", "nofollow": ""}, "align": "justify", "background_color": bg, "button_text_color": color,
         "border_radius": {"unit": "px", "top": "12", "right": "12", "bottom": "12", "left": "12", "isLinked": True},
         "text_padding": pad(16, 24, 16, 24), "typography_typography": "custom", "typography_font_size": px(16), "typography_font_weight": "700"}
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "button", "settings": s, "elements": []}
def widget(t, s): return {"id": i(), "elType": "widget", "widgetType": "lgae-" + t, "settings": s, "elements": []}
def box(children, bg=None, width=1140, p=(80, 20, 80, 20), gap=14, extra=None):
    s = {"content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": {"unit": "px", "size": gap, "column": str(gap), "row": str(gap)},
         "padding": pad(*p)}
    if bg: s.update({"background_background": "classic", "background_color": bg})
    if extra: s.update(extra)
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}
def save(slug, title, widgets, content):
    with open("templates/%s.json" % slug, "w") as f:
        json.dump({"title": title, "category": "Popups and marketing", "widgets": widgets, "content": content}, f, indent=1)

# 1. Offer popup content: paste into a popup (Laghavi Addons > Popups), centred box about 480px wide.
save("marketing-offer-popup", "Popup content – 10% off offer", [], [box([
    image("marketing-gift.svg", 480),
    heading("Get 10% off your first order", "h2", "#1E1B4B", 30, msize=24, extra={"_margin": pad(10, 0, 0, 0)}),
    text("Use the code <strong>WELCOME10</strong> at checkout. Valid for 7 days on everything in the shop.", "#4B5563"),
    button("Shop now and save", "#", "#7C3AED", "#FFFFFF"),
    button("No thanks", "#lgaep-popup-close", "rgba(0,0,0,0)", "#6B7280", {"typography_font_weight": "500", "typography_font_size": px(14), "text_padding": pad(6, 12, 6, 12)}),
], "#FFFFFF", 480, (0, 28, 28, 28), gap=10)])

# 2. Link in bio page.
save("marketing-link-in-bio", "Link in bio – profile card page", ["link-in-bio"], [box([
    widget("link-in-bio", {
        "name": "Maya Fernández", "handle": "@maya.makes", "verified": "yes",
        "bio": "Ceramic artist and teacher in Lisbon. New pieces every Friday – classes, shop and free guides below.",
        "photo": img("marketing-avatar.svg"),
        "cover_background": "classic", "cover_image": img("marketing-cover.svg"), "cover_size": "cover", "cover_position": "center center",
        "links": [
            {"_id": i(), "text": "Book a pottery class", "sub": "Saturdays, beginners welcome", "icon": "gift", "highlight": "yes", "link": {"url": "#", "is_external": "", "nofollow": ""}},
            {"_id": i(), "text": "Shop new pieces", "sub": "", "icon": "globe", "highlight": "", "link": {"url": "#", "is_external": "", "nofollow": ""}},
            {"_id": i(), "text": "Free glazing guide (PDF)", "sub": "", "icon": "mail", "highlight": "", "link": {"url": "#", "is_external": "", "nofollow": ""}},
            {"_id": i(), "text": "Watch my latest video", "sub": "", "icon": "youtube", "highlight": "", "link": {"url": "#", "is_external": "", "nofollow": ""}},
            {"_id": i(), "text": "Message me on WhatsApp", "sub": "", "icon": "whatsapp", "highlight": "", "link": {"url": "https://wa.me/447700900123", "is_external": "on", "nofollow": ""}},
        ],
        "social": [
            {"_id": i(), "network": "instagram", "url": "https://www.instagram.com/"},
            {"_id": i(), "network": "tiktok", "url": "https://www.tiktok.com/"},
            {"_id": i(), "network": "youtube", "url": "https://www.youtube.com/"},
            {"_id": i(), "network": "pinterest", "url": "https://www.pinterest.com/"},
            {"_id": i(), "network": "email", "url": "hello@example.com"},
        ],
        "accent": "#7C3AED", "btn_style": "shadow", "btn_shape": "pill"}),
], "#F5F3FF", 560, (60, 16, 60, 16), extra={"background_background": "gradient", "background_color": "#EDE9FE", "background_color_b": "#FCE7F3", "background_gradient_angle": {"unit": "deg", "size": 160, "sizes": []}})])

# 3. Contact section: share buttons, an inline alert bar and the floating chat buttons.
save("marketing-contact-buttons", "Contact – floating chat buttons, share and alert bar", ["floating-buttons", "share-buttons", "contact-bar"], [box([
    widget("contact-bar", {"position": "inline", "icon": "gift", "dismiss": "", "message": "<strong>New:</strong> free delivery on orders over £40 this week.",
                           "buttons": [{"_id": i(), "text": "See the offer", "type": "link", "link": {"url": "#", "is_external": "", "nofollow": ""}, "style": "solid"}]}),
    heading("Talk to us the way you like", "h2", "#0F172A", 40, msize=28, extra={"_margin": pad(30, 0, 0, 0)}),
    text("Questions about an order, a quote or a booking? Tap the green chat button in the corner – WhatsApp, a call or an email, whatever suits you.", "#475569", size=17),
    widget("share-buttons", {"heading": "Know someone who needs this? Share it:", "align": "center", "skin": "soft", "shape": "pill",
                             "buttons": [{"_id": i(), "network": n, "label": ""} for n in ["facebook", "x", "linkedin", "whatsapp", "telegram", "email", "copy", "print"]],
                             "heading_color": "#334155"}),
    widget("floating-buttons", {"design": "chat", "chat_name": "Sophie from Support", "chat_status": "Usually replies within an hour",
                                "chat_avatar": img("marketing-avatar.svg"),
                                "chat_greeting": "Hi there! How can we help you today? Choose how you would like to reach us.",
                                "items": [
                                    {"_id": i(), "channel": "whatsapp", "value": "+44 7700 900123", "label": "Chat on WhatsApp", "message": "Hello! I have a question."},
                                    {"_id": i(), "channel": "telegram", "value": "example", "label": "Message on Telegram"},
                                    {"_id": i(), "channel": "phone", "value": "+44 20 7946 0000", "label": "Call us"},
                                    {"_id": i(), "channel": "email", "value": "hello@example.com", "label": "Send an email", "message": "Question from the website"},
                                ]}),
], "#FFFFFF", 900, (60, 20, 80, 20), gap=16)])
print("ok")

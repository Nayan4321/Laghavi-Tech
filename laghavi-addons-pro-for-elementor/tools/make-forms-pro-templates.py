"""Writes the Pro form templates (templates/forms-pro-*.json). Run from the Pro plugin folder: python3 tools/make-forms-pro-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'fp%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pct(v): return {"unit": "%", "size": v, "sizes": []}
def pad(t, r, b, l, unit="px"): return {"unit": unit, "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
def gap(v): return {"unit": "px", "size": v, "column": str(v), "row": str(v)}
def shadow(y, blur, spread, color): return {"horizontal": 0, "vertical": y, "blur": blur, "spread": spread, "color": color}
def heading(text, tag, color, size, weight, align="left", extra=None, msize=None):
    s = {"title": text, "header_size": tag, "align": align, "title_color": color,
         "typography_typography": "custom", "typography_font_size": px(size), "typography_font_weight": str(weight)}
    if msize: s["typography_font_size_mobile"] = px(msize)
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "heading", "settings": s, "elements": []}
def text(t, color, align="left", size=17):
    return {"id": i(), "elType": "widget", "widgetType": "text-editor", "settings": {"editor": "<p>" + t + "</p>", "text_color": color, "align": align,
            "typography_typography": "custom", "typography_font_size": px(size), "typography_line_height": {"unit": "em", "size": 1.6, "sizes": []}}, "elements": []}
def image(n, width):
    return {"id": i(), "elType": "widget", "widgetType": "image", "settings": {"image": {"url": "{{LGAEP_URL}}/assets/img/forms-%s.svg" % n, "id": "", "alt": "", "source": "library"},
            "width": pct(width), "align": "left"}, "elements": []}
def widget(kind, settings):
    return {"id": i(), "elType": "widget", "widgetType": kind, "settings": settings, "elements": []}
def box(children, settings):
    s = {"content_width": "boxed", "flex_direction": "column", "flex_gap": gap(16)}
    s.update(settings)
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}
def col(children, width, settings=None):
    s = {"content_width": "full", "width": pct(width), "width_mobile": pct(100), "flex_direction": "column", "flex_gap": gap(16), "padding": pad(0, 0, 0, 0)}
    if settings: s.update(settings)
    return {"id": i(), "elType": "container", "isInner": True, "settings": s, "elements": children}
def card(bg="#FFFFFF"):
    return {"background_background": "classic", "background_color": bg, "padding": pad(40, 40, 40, 40), "padding_mobile": pad(24, 18, 24, 18),
            "border_radius": pad(20, 20, 20, 20), "box_shadow_box_shadow_type": "yes", "box_shadow_box_shadow": shadow(24, 60, -24, "rgba(27,20,73,0.35)")}
def field(t, label, cid, **kw):
    d = {"_id": i(), "field_type": t, "field_label": label, "custom_id": cid}
    d.update(kw)
    return d
def form_style(accent, btn_bg, extra=None):
    s = {"accent": accent, "btn_bg": btn_bg, "btn_bg_hover": accent, "label_color": "#1F2937",
         "field_bg": "#F9FAFB", "field_border": "#E5E7EB", "field_radius": px(10), "field_pad": px(13),
         "label_type_typography": "custom", "label_type_font_size": px(14), "label_type_font_weight": "600",
         "button_type_typography": "custom", "button_type_font_size": px(16), "button_type_font_weight": "700"}
    if extra: s.update(extra)
    return s

def save(slug, title, cat, widgets, content):
    json.dump({"title": title, "category": cat, "widgets": widgets, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

# 1. Contact section: info panel and a form card.
contact_fields = [
    field("text", "Name", "name", placeholder="Your name", required="yes", width="50", width_mobile="100"),
    field("email", "Email", "email", placeholder="you@example.com", required="yes", width="50", width_mobile="100"),
    field("tel", "Phone", "phone", placeholder="Optional", width="50", width_mobile="100"),
    field("select", "Subject", "subject", placeholder="Choose a topic", field_options="General question\nA new project\nSupport\nSomething else", required="yes", width="50", width_mobile="100"),
    field("textarea", "Message", "message", placeholder="How can we help?", rows=5, required="yes"),
    field("acceptance", "", "consent", acceptance_text="I agree that my details are stored to answer my message.", required="yes"),
]
save("forms-pro-contact", "Contact – info panel with form", "Forms", ["form"], [box([
    col([
        heading("CONTACT", "p", "#F472B6", 13, 700, extra={"typography_letter_spacing": px(2)}),
        heading("Let's talk about your next project", "h2", "#FFFFFF", 38, 800, msize=28),
        text("Tell us a little about what you need. We reply to every message within one working day.", "#C7D2FE", size=16),
        image("contact", 70),
        text("<strong>hello@example.com</strong><br>+1 (555) 010-2030<br>Mon–Fri, 9:00–17:00", "#E0E7FF", size=15),
    ], 40, {"background_background": "classic", "background_color": "#1B1449", "padding": pad(44, 36, 44, 36), "padding_mobile": pad(28, 20, 28, 20),
            "border_radius": pad(20, 20, 20, 20), "flex_gap": gap(18)}),
    col([widget("lgae-form", dict(form_style("#E2156B", "#1B1449"), **{
        "form_name": "Contact", "form_fields": contact_fields, "button_text": "Send message",
        "submit_actions": ["save", "email", "email2"], "email_subject": "New message: [subject] from [name]",
        "email2_subject": "We have your message", "msg_success": "Thank you! We will be in touch soon."}))],
        56, card()),
], {"flex_direction": "row", "flex_direction_mobile": "column", "flex_gap": gap(40), "boxed_width": px(1140), "flex_align_items": "stretch",
    "padding": pad(90, 20, 90, 20), "padding_mobile": pad(48, 16, 48, 16), "background_background": "classic", "background_color": "#F5F3FF"})])

# 2. Multi-step quote form.
quote_fields = [
    field("step", "About you", "step_you"),
    field("text", "Full name", "name", placeholder="Jane Doe", required="yes", width="50", width_mobile="100"),
    field("email", "Email", "email", placeholder="jane@example.com", required="yes", width="50", width_mobile="100"),
    field("text", "Company", "company", placeholder="Optional", width="50", width_mobile="100"),
    field("tel", "Phone", "phone", placeholder="Optional", width="50", width_mobile="100"),
    field("step", "Your project", "step_project"),
    field("radio", "What do you need?", "service", field_options="A new website\nAn online shop\nA redesign\nOngoing support", required="yes", inline_list="yes"),
    field("select", "Budget", "budget", placeholder="Choose a range", field_options="Under $2,000\n$2,000 – $5,000\n$5,000 – $15,000\nOver $15,000", required="yes", width="50", width_mobile="100"),
    field("date", "Ideal start date", "start", width="50", width_mobile="100"),
    field("step", "Details", "step_details", next_label="Review"),
    field("textarea", "Tell us more", "details", placeholder="Goals, must-haves, links you like…", rows=5, required="yes"),
    field("upload", "Brief or sketches (optional)", "brief", file_types="pdf,doc,docx,png,jpg,jpeg", file_size="5", multiple="yes", file_count="3"),
    field("acceptance", "", "consent", acceptance_text="I agree that my details are stored to prepare my quote.", required="yes"),
]
save("forms-pro-quote", "Quote – multi-step form", "Forms", ["form"], [box([
    heading("GET A QUOTE", "p", "#7C3AED", 13, 700, "center", {"typography_letter_spacing": px(2)}),
    heading("Plan your project in three short steps", "h2", "#111827", 38, 800, "center", msize=27),
    text("It takes about two minutes. We send a tailored quote within two working days.", "#4B5563", "center", 16),
    box([widget("lgae-form", dict(form_style("#7C3AED", "#111827", {"step_idle": "#E5E7EB"}), **{
        "form_name": "Quote request", "form_fields": quote_fields, "progress": "both", "button_text": "Request my quote",
        "prev_text": "Back", "next_text": "Continue", "button_align": "stretch",
        "submit_actions": ["save", "email", "email2"], "email_subject": "Quote request from [name] ([service])",
        "email2_subject": "Your quote request", "msg_success": "Thank you! Your request is in. We will send your quote within two working days."}))],
        dict(card(), **{"content_width": "full", "width": px(760), "width_mobile": pct(100), "margin": pad(18, 0, 0, 0)})),
], {"boxed_width": px(1140), "flex_align_items": "center", "padding": pad(90, 20, 90, 20), "padding_mobile": pad(48, 16, 48, 16),
    "background_background": "gradient", "background_color": "#F5F3FF", "background_color_b": "#FDF2F8", "background_gradient_angle": {"unit": "deg", "size": 160, "sizes": []}})])

# 3. Newsletter band with the Mailchimp form.
save("forms-pro-newsletter", "Newsletter – sign-up band", "Forms", ["mailchimp"], [box([
    col([
        heading("Get one useful email a month", "h2", "#FFFFFF", 30, 800, msize=24),
        text("Tips, new templates and the odd discount. No spam, unsubscribe at any time.", "#E0E7FF", size=16),
    ], 45, {"flex_gap": gap(8)}),
    col([widget("lgae-mailchimp", {
        "form_name": "Newsletter", "layout": "inline", "show_name": "yes", "name_placeholder": "First name", "email_placeholder": "Your email address",
        "show_consent": "yes", "consent_text": "Yes, send me the newsletter. I can unsubscribe at any time.", "button_text": "Subscribe", "save_entry": "yes",
        "accent": "#FDE047", "btn_bg": "#FDE047", "btn_text": "#1B1449", "btn_bg_hover": "#FFFFFF", "btn_text_hover": "#1B1449",
        "label_color": "#FFFFFF", "field_border": "rgba(255,255,255,0)", "field_radius": px(10), "btn_radius": px(10),
        "ok_bg": "rgba(255,255,255,0.14)", "ok_color": "#FFFFFF", "err_color": "#FECACA",
        "button_type_typography": "custom", "button_type_font_weight": "800"})], 55),
], {"flex_direction": "row", "flex_direction_mobile": "column", "flex_gap": gap(40), "boxed_width": px(1140), "flex_align_items": "center",
    "padding": pad(64, 20, 64, 20), "padding_mobile": pad(44, 16, 44, 16),
    "background_background": "gradient", "background_color": "#1B1449", "background_color_b": "#6D28D9", "background_gradient_angle": {"unit": "deg", "size": 120, "sizes": []}})])
print("ok")

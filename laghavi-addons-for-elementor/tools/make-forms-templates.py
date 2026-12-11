"""Writes the form and extension templates (templates/forms-*.json). Run from the plugin folder: python3 tools/make-forms-templates.py"""
import json, itertools
ids = itertools.count(1)
def i(): return 'lf%05x' % next(ids)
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
def icon_box(icon, title, desc, extra=None):
    s = {"selected_icon": {"value": icon, "library": "fa-solid"}, "view": "stacked", "shape": "circle", "title_text": title, "description_text": desc,
         "title_size": "h3", "position": "inline-start", "position_mobile": "inline-start", "text_align": "left", "icon_size": px(18), "icon_padding": px(14), "icon_space": px(16),
         "primary_color": "#7C3AED", "secondary_color": "#FFFFFF", "title_color": "#111827", "description_color": "#4B5563",
         "title_typography_typography": "custom", "title_typography_font_size": px(17), "title_typography_font_weight": "700",
         "description_typography_typography": "custom", "description_typography_font_size": px(15), "title_bottom_space": px(4)}
    if extra: s.update(extra)
    return {"id": i(), "elType": "widget", "widgetType": "icon-box", "settings": s, "elements": []}
def widget(kind, settings):
    return {"id": i(), "elType": "widget", "widgetType": kind, "settings": settings, "elements": []}
def box(children, settings, inner=False):
    s = {"content_width": "boxed", "flex_direction": "column", "flex_gap": gap(16)}
    s.update(settings)
    return {"id": i(), "elType": "container", "isInner": inner, "settings": s, "elements": children}
def col(children, width, settings=None):
    s = {"content_width": "full", "width": pct(width), "width_mobile": pct(100), "flex_direction": "column", "flex_gap": gap(16), "padding": pad(0, 0, 0, 0)}
    if settings: s.update(settings)
    return {"id": i(), "elType": "container", "isInner": True, "settings": s, "elements": children}

def form_style(prefix_bg="#FFFFFF", accent="#7C3AED", accent_dark="#5B21B6", label="#111827"):
    """Shared style settings for a form styler widget."""
    return {
        "box_bg_background": "classic", "box_bg_color": prefix_bg,
        "box_padding": pad(36, 36, 36, 36), "box_padding_mobile": pad(22, 18, 22, 18),
        "box_radius": pad(20, 20, 20, 20), "box_shadow_box_shadow_type": "yes", "box_shadow_box_shadow": shadow(24, 48, -20, "rgba(17,24,39,0.25)"),
        "label_color": label, "label_type_typography": "custom", "label_type_font_size": px(14), "label_type_font_weight": "600",
        "field_type_typography": "custom", "field_type_font_size": px(15),
        "field_padding": pad(12, 14, 12, 14), "field_radius": pad(10, 10, 10, 10), "field_gap": px(18),
        "field_color": "#111827", "field_bg": "#F9FAFB",
        "field_border_border": "solid", "field_border_width": {"unit": "px", "top": "1", "right": "1", "bottom": "1", "left": "1", "isLinked": True}, "field_border_color": "#E5E7EB",
        "field_focus_bg": "#FFFFFF", "field_focus_border": accent, "field_focus_ring": "rgba(124,58,237,0.25)",
        "placeholder_color": "#9CA3AF", "textarea_height": px(130),
        "check_on": accent, "check_border": "#9CA3AF", "check_label_color": "#374151",
        "button_type_typography": "custom", "button_type_font_size": px(16), "button_type_font_weight": "700",
        "button_padding": pad(14, 28, 14, 28), "button_radius": pad(10, 10, 10, 10),
        "button_color": "#FFFFFF", "button_bg_background": "classic", "button_bg_color": accent,
        "button_bg_hover_background": "classic", "button_bg_hover_color": accent_dark, "button_color_hover": "#FFFFFF", "button_lift": "yes",
        "button_border_border": "none",
        "error_color": "#DC2626", "invalid_border": "#DC2626",
        "success_color": "#065F46", "success_bg": "#ECFDF5", "success_border": "#A7F3D0",
        "failure_color": "#991B1B", "failure_bg": "#FEF2F2", "failure_border": "#FECACA",
    }

def save(slug, title, cat, widgets, content):
    json.dump({"title": title, "category": cat, "widgets": widgets, "content": content}, open("templates/%s.json" % slug, "w"), indent=1)

# 1. Contact section: info boxes on the left, styled Contact Form 7 card on the right.
save("forms-contact-cf7", "Contact – info boxes and a styled Contact Form 7", "Forms", ["form-cf7"], [box([
    col([
        heading("GET IN TOUCH", "p", "#7C3AED", 13, 700, extra={"typography_letter_spacing": px(2)}),
        heading("Let's talk about your project", "h2", "#111827", 42, 800, msize=30),
        text("Tell us a little about what you need and we will get back to you within one working day.", "#4B5563"),
        icon_box("fas fa-phone", "Call us", "+44 20 7946 0000"),
        icon_box("fas fa-envelope", "Email", "hello@example.com"),
        icon_box("fas fa-map-marker-alt", "Visit", "12 Market Street, London"),
    ], 40, {"flex_gap": gap(18), "padding": pad(10, 0, 0, 0)}),
    col([widget("lgae-form-cf7", form_style())], 56),
], {"flex_direction": "row", "flex_direction_mobile": "column", "flex_gap": gap(48), "flex_justify_content": "space-between", "boxed_width": px(1140),
    "padding": pad(90, 20, 90, 20), "padding_mobile": pad(56, 16, 56, 16), "background_background": "classic", "background_color": "#F5F3FF"})])

# 2. Enquiry form on a frosted glass card over a colourful background with soft moving blobs.
glass_form = form_style(prefix_bg="#FFFFFF", accent="#111827", accent_dark="#7C3AED")
glass_form.update({"box_bg_background": "", "box_padding": pad(0, 0, 0, 0), "box_padding_mobile": pad(0, 0, 0, 0), "box_shadow_box_shadow_type": "",
                   "label_color": "#FFFFFF", "check_label_color": "#FFFFFF", "field_bg": "rgba(255,255,255,0.92)", "field_border_color": "rgba(255,255,255,0.6)",
                   "field_focus_ring": "rgba(255,255,255,0.55)", "check_on": "#111827", "check_border": "#FFFFFF", "button_width": "full",
                   "title_color": "#FFFFFF", "desc_color": "#F3E8FF"})
save("forms-wpforms-glass", "Enquiry – WPForms on a glass card", "Forms", ["form-wpforms"], [box([
    box([
        heading("Start your project", "h2", "#FFFFFF", 38, 800, "center", msize=28),
        text("Fill in the form and we will send you a plan and a price.", "#F3E8FF", "center"),
        widget("lgae-form-wpforms", glass_form),
    ], {"content_width": "full", "width": px(640), "width_mobile": pct(100), "padding": pad(44, 40, 44, 40), "padding_mobile": pad(28, 18, 28, 18),
        "lgae_glass": "yes", "lgae_glass_blur": px(18), "lgae_glass_tint": "rgba(255,255,255,0.14)", "lgae_glass_radius": px(24)}, inner=True),
], {"flex_direction": "column", "flex_align_items": "center", "padding": pad(110, 20, 110, 20), "padding_mobile": pad(64, 14, 64, 14),
    "background_background": "gradient", "background_color": "#6D28D9", "background_color_b": "#DB2777", "background_gradient_angle": {"unit": "deg", "size": 135, "sizes": []},
    "lgae_bgs": "blobs", "lgae_bgs_c1": "#22D3EE", "lgae_bgs_c2": "#F472B6", "lgae_bgs_c3": "#A78BFA", "lgae_bgs_opacity": {"unit": "px", "size": 0.6, "sizes": []}})])

# 3. Feature cards using the extensions: wave dividers, equal heights, hover lift and a floating badge.
def card(icon, title, desc):
    return col([icon_box(icon, title, desc, {"position": "block-start", "position_mobile": "block-start", "text_align": "left", "primary_color": "#A78BFA", "secondary_color": "#1F1B3A",
                                             "title_color": "#FFFFFF", "description_color": "#C7C3E6", "icon_size": px(22), "title_typography_font_size": px(20)})],
               31, {"padding": pad(30, 28, 30, 28), "background_background": "classic", "background_color": "#1F1B3A", "border_radius": pad(18, 18, 18, 18),
                    "lgae_hfx": "lift", "lgae_hfx_lift": px(10), "lgae_hfx_glow": "rgba(167,139,250,0.45)", "lgae_hfx_glow_size": px(36), "lgae_hfx_radius": px(18)})
save("forms-ext-features", "Features – cards with wave dividers and hover lift", "Extensions", [], [box([
    heading("NEW", "p", "#111827", 12, 800, "center", {"_background_background": "classic", "_background_color": "#A78BFA", "_padding": pad(4, 12, 4, 12),
                                                     "_border_radius": pad(99, 99, 99, 99), "_element_width": "auto", "lgae_fe_enable": "yes", "lgae_fe_y": px(-8),
                                                     "lgae_fe_duration": px(2.4), "typography_letter_spacing": px(2)}),
    heading("Everything you need, nothing you don't", "h2", "#FFFFFF", 40, 800, "center", msize=28),
    text("Small touches that make a page feel finished.", "#C7C3E6", "center"),
    box([
        card("fas fa-bolt", "Fast by default", "Files load only on the pages that use them, so your site stays quick."),
        card("fas fa-universal-access", "Built for everyone", "Keyboard friendly, screen reader labels and calm motion for people who ask for it."),
        card("fas fa-sliders-h", "Yours to shape", "Colours, sizes and spacing from the panel, with no code to touch at all."),
    ], {"content_width": "full", "flex_direction": "row", "flex_direction_mobile": "column", "flex_gap": gap(24), "flex_wrap": "wrap", "padding": pad(26, 0, 0, 0),
        "lgae_eh_enable": "yes", "lgae_eh_target": "widget", "lgae_eh_widget": "icon-box"}, inner=True),
], {"flex_align_items": "center", "boxed_width": px(1140), "padding": pad(150, 20, 150, 20), "padding_mobile": pad(110, 16, 110, 16),
    "background_background": "classic", "background_color": "#120F26",
    "lgae_sd_top": "waves-layered", "lgae_sd_top_color": "#FFFFFF", "lgae_sd_top_height": px(90), "lgae_sd_top_height_mobile": px(50),
    "lgae_sd_bottom": "curve", "lgae_sd_bottom_color": "#FFFFFF", "lgae_sd_bottom_height": px(70), "lgae_sd_bottom_height_mobile": px(40)})])
print("ok")

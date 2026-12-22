"""Writes the full-page templates (templates/page-*.json): Real Estate, Asset Management and Property Rental.
Page body only (no header or footer). Everything is built from Elementor containers and widgets, so every part can be edited.
Run from the plugin folder: python3 tools/make-page-templates.py"""
import json, itertools

ids = itertools.count(1)
def i(): return 'lp%05x' % next(ids)
def px(v): return {"unit": "px", "size": v, "sizes": []}
def pc(v): return {"unit": "%", "size": v, "sizes": []}
def em(v): return {"unit": "em", "size": v, "sizes": []}
def vh(v): return {"unit": "vh", "size": v, "sizes": []}
def deg(v): return {"unit": "deg", "size": v, "sizes": []}
def box4(t, r=None, b=None, l=None, unit="px"):
    r = t if r is None else r; b = t if b is None else b; l = r if l is None else l
    return {"unit": unit, "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": t == r == b == l}
def gap(v, row=None):
    row = v if row is None else row
    return {"unit": "px", "size": v, "column": str(v), "row": str(row), "isLinked": v == row}
def fa(name, lib="fa-solid"): return {"value": ("fas fa-" if lib == "fa-solid" else "far fa-") + name, "library": lib}
def link(url="#"): return {"url": url, "is_external": "", "nofollow": "", "custom_attributes": ""}
IMG = "{{LGAE_URL}}/assets/img/pages/"
def img(name): return {"url": IMG + name, "id": "", "size": "", "alt": "", "source": "library"}

# ---------- Look ----------
HF, BF, SF = "Marcellus", "DM Sans", "Caveat"          # heading, body, handwritten
INK, MAROON, RED = "#2B1214", "#3A0F12", "#8B1E24"
CREAM, PEACH, WHITE = "#FAF3EC", "#FCEBDD", "#FFFFFF"
LINE, MUTED, ROSE = "#EADBCF", "#6E5A5C", "#E3A9A4"
NIGHT, NIGHT2, WINE = "#1A0809", "#260D10", "#3E1315"
GREEN, GREEN_BG, ORANGE, ORANGE_BG = "#1E7D43", "#E3F4E8", "#B4541A", "#FDEBDD"

def typo(prefix, family=None, size=None, weight=None, lh=None, ls=None, tt=None, msize=None, tsize=None, style=None):
    s = {prefix + "_typography": "custom"}
    if family: s[prefix + "_font_family"] = family
    if size is not None: s[prefix + "_font_size"] = px(size)
    if msize is not None: s[prefix + "_font_size_mobile"] = px(msize)
    if tsize is not None: s[prefix + "_font_size_tablet"] = px(tsize)
    if weight: s[prefix + "_font_weight"] = str(weight)
    if lh is not None: s[prefix + "_line_height"] = em(lh)
    if ls is not None: s[prefix + "_letter_spacing"] = px(ls)
    if tt: s[prefix + "_text_transform"] = tt
    if style: s[prefix + "_font_style"] = style
    return s

# ---------- Elements ----------
def el(wtype, settings): return {"id": i(), "elType": "widget", "widgetType": wtype, "settings": settings, "elements": []}

def C(children, inner=True, **s):
    """Container. Short names: d=direction, w=width %, wp=width px, g=gap, p=padding, bg=background colour, jc, ai, wrap, r=radius."""
    st = {"content_width": "full", "flex_direction": s.pop("d", "column")}
    # Elementor makes containers full width and lets rows wrap on phones; keep sizes unless a phone value is given.
    if "w" in s:
        w = s.pop("w"); st["width"] = pc(w); st["width_mobile"] = pc(s.pop("wm", w)); st["width_tablet"] = pc(s.pop("wt", w if "dm" not in s else w))
    if "wp" in s:
        w = s.pop("wp"); st["width"] = px(w); st["width_tablet"] = px(w); st["width_mobile"] = px(w)
    if "wm" in s: st["width_mobile"] = pc(s.pop("wm"))
    if "wt" in s: st["width_tablet"] = pc(s.pop("wt"))
    if st["flex_direction"] == "row" and "dm" not in s:
        st["flex_wrap_mobile"] = s.get("wrap", "nowrap"); st["flex_wrap_tablet"] = s.get("wrap", "nowrap")
    g = s.pop("g", 0); st["flex_gap"] = gap(g) if not isinstance(g, tuple) else gap(*g)
    st["padding"] = box4(*s.pop("p")) if "p" in s else box4(0)
    if "pm" in s: st["padding_mobile"] = box4(*s.pop("pm"))
    if "pt" in s: st["padding_tablet"] = box4(*s.pop("pt"))
    if "bg" in s: st.update({"background_background": "classic", "background_color": s.pop("bg")})
    if "jc" in s: st["flex_justify_content"] = s.pop("jc")
    if "ai" in s: st["flex_align_items"] = s.pop("ai")
    if "wrap" in s: st["flex_wrap"] = s.pop("wrap")
    if "r" in s:
        r = s.pop("r"); st["border_radius"] = box4(*r) if isinstance(r, tuple) else box4(r)
    if "dm" in s: st["flex_direction_mobile"] = s.pop("dm")
    if "dt" in s: st["flex_direction_tablet"] = s.pop("dt")
    if "minh" in s: st["min_height"] = px(s.pop("minh"))
    st.update(s.pop("x", {}))
    st.update(s)
    if not children and "min_height" in st:
        # A decorative box (bar, dot, ring): a spacer inside keeps the editor from showing an empty drop area.
        children = [el("spacer", {"space": px(1), "space_mobile": px(1), "_css_classes": "lgae-deco"})]
    return {"id": i(), "elType": "container", "isInner": inner, "settings": st, "elements": children}

def section(children, bg, p=(100, 20, 100, 20), width=1200, g=48, x=None, inner_x=None):
    """Full-width band with a boxed inner column."""
    pm = (max(56, p[0] * 3 // 5), 20, max(56, p[2] * 3 // 5), 20)
    s = {"content_width": "boxed", "boxed_width": px(width), "flex_direction": "column", "flex_gap": gap(g),
         "padding": box4(*p), "padding_mobile": box4(*pm), "background_background": "classic", "background_color": bg}
    if x: s.update(x)
    return {"id": i(), "elType": "container", "isInner": False, "settings": s, "elements": children}

def border(width=1, color=LINE, sides=None, prefix="border"):
    t, r, b, l = sides if sides else (width, width, width, width)
    return {prefix + "_border": "solid", prefix + "_width": box4(t, r, b, l), prefix + "_color": color}

def shadow(v=24, blur=60, spread=-20, color="rgba(58,15,18,0.18)", prefix="box_shadow"):
    return {prefix + "_box_shadow_type": "yes", prefix + "_box_shadow": {"horizontal": 0, "vertical": v, "blur": blur, "spread": spread, "color": color}}

def H(text, size, color=INK, tag="h2", align=None, family=HF, weight="400", lh=1.15, ls=None, tt=None, msize=None, tsize=None, x=None, style=None):
    s = {"title": text, "header_size": tag, "title_color": color}
    if align: s["align"] = align
    s.update(typo("typography", family, size, weight, lh, ls, tt, msize, tsize, style))
    if x: s.update(x)
    return el("heading", s)

def eyebrow(text, color=RED, align=None, size=11, ls=3, x=None):
    return H(text, size, color, "p", align, BF, "600", 1.4, ls, "uppercase", x=x)

def script(text, color=RED, size=28, align=None, x=None):
    return H(text, size, color, "p", align, SF, "400", 1.2, x=x)

def P(html, color=MUTED, size=15, align=None, lh=1.7, x=None, weight=None):
    s = {"editor": html, "text_color": color}
    if align: s["align"] = align
    s.update(typo("typography", BF, size, weight, lh))
    s["_margin"] = box4(0)
    if x: s.update(x)
    return el("text-editor", s)

def B(text, bg=RED, fg=WHITE, bd=None, r=999, pad=(14, 26), size=13, icon=True, hover_bg=None, hover_fg=None, url="#", x=None):
    s = {"text": text, "link": link(url), "button_text_color": fg, "border_radius": box4(r),
         "text_padding": box4(pad[0], pad[1], pad[0], pad[1]), "hover_color": hover_fg or fg}
    s.update(typo("typography", BF, size, "600", 1.2))
    if bg:
        s.update({"background_background": "classic", "background_color": bg})
    else:
        s.update({"background_background": "classic", "background_color": "rgba(0,0,0,0)"})
    s.update({"button_background_hover_background": "classic", "button_background_hover_color": hover_bg or (bg or "rgba(0,0,0,0)")})
    if bd:
        s.update({"border_border": "solid", "border_width": box4(1), "border_color": bd, "button_hover_border_color": bd})
    if icon:
        s.update({"selected_icon": fa("arrow-right"), "icon_align": "row-reverse", "icon_indent": px(8)})
    if x: s.update(x)
    return el("button", s)

def image(name, h=None, r=0, w=100, x=None, hm=None, ht=None):
    s = {"image": img(name), "image_size": "full", "width": pc(w), "object-fit": "cover", "object-position": "center center"}
    if h:
        s["height"] = px(h)
    if hm: s["height_mobile"] = px(hm)
    if ht: s["height_tablet"] = px(ht)
    if isinstance(r, tuple):
        s["image_border_radius"] = box4(*r)
    elif r:
        s["image_border_radius"] = box4(r)
    if x: s.update(x)
    return el("image", s)

def icon(name, color=RED, bg=None, size=14, pad=None, bd=None, lib="fa-solid", view=None, x=None):
    s = {"selected_icon": fa(name, lib), "primary_color": color, "size": px(size), "align": "left"}
    if bg or bd:
        s.update({"view": "stacked" if bg else "framed", "shape": "circle"})
        if bg:
            s["primary_color"] = bg; s["secondary_color"] = color
        else:
            s["primary_color"] = bd; s["secondary_color"] = "rgba(0,0,0,0)"; s["border_width"] = box4(1)
            s["_css_classes"] = ""
        if pad is not None: s["icon_padding"] = px(pad)
    if view: s["view"] = view
    if x: s.update(x)
    return el("icon", s)

def ring_icon(name, color=INK, bd="#D9C6BA", size=11, d=36, x=None):
    """Icon inside a thin round border (a small container, so the ring and the icon can have different colours)."""
    st = {**border(1, bd), "_flex_size": "none"}
    if x: st.update(x)
    return C([icon(name, color, None, size, x={"align": "center"})], wp=d, minh=d, r=999, jc="center", ai="center", x=st)

def counter(end, suffix, title, prefix="", num_color=WHITE, title_color="rgba(255,255,255,0.7)", size=34, tsize=12, align="left", raise_suffix=False, decimals=0, x=None):
    s = {"start": 0, "end": end, "decimals": decimals, "prefix": prefix, "suffix": suffix, "title": title, "media": "none", "align": align,
         "thousands": ",", "duration": 1800, "num_color": num_color, "title_color": title_color, "affix_color": num_color}
    s.update(typo("num_type", HF, size, "400", 1.1, msize=max(26, size * 3 // 4)))
    s.update(typo("title_type", BF, tsize, "400", 1.4))
    if raise_suffix: s["affix_raise"] = "yes"
    if x: s.update(x)
    return el("lgae-counter", s)

def chip(text, bg=CREAM, fg=INK, bd=None, size=11, pad=(8, 14), r=4):
    s = {"text": text, "link": link(), "button_text_color": fg, "hover_color": fg, "border_radius": box4(r), "text_padding": box4(pad[0], pad[1], pad[0], pad[1]),
         "background_background": "classic", "background_color": bg, "button_background_hover_background": "classic", "button_background_hover_color": bg}
    s.update(typo("typography", BF, size, "500", 1.2))
    if bd: s.update({"border_border": "solid", "border_width": box4(1), "border_color": bd, "button_hover_border_color": bd})
    s["_element_width"] = "auto"
    return el("button", s)

def textlink(text, color=RED, size=12, underline=True, x=None):
    s = {"text": text, "link": link(), "button_text_color": color, "hover_color": color, "text_padding": box4(0, 0, 3, 0),
         "background_background": "classic", "background_color": "rgba(0,0,0,0)", "button_background_hover_background": "classic", "button_background_hover_color": "rgba(0,0,0,0)",
         "border_radius": box4(0), "_element_width": "auto"}
    if underline: s.update({"border_border": "solid", "border_width": box4(0, 0, 1, 0), "border_color": color, "button_hover_border_color": color})
    s.update(typo("typography", BF, size, "600", 1.3))
    if x: s.update(x)
    return el("button", s)

def line_eyebrow(text, color=RED):
    """Short line + small capitals, as used above headings."""
    d = el("divider", {"style": "solid", "weight": px(1), "color": color, "width": px(26), "gap": px(2), "_element_width": "initial", "_element_custom_width": px(26), "_margin": box4(0)})
    return C([d, eyebrow(text, color, size=10.5)], d="row", ai="center", g=10)

def form(fields, button, btn_full=False, field_bg=CREAM, field_bd=None, label_color=INK, x=None):
    fl = []
    for f in fields:
        label, ftype, width = f[0], f[1], f[2]
        d = {"_id": i(), "field_label": label, "field_type": ftype, "field_width": width, "field_required": "yes" if (len(f) > 4 and f[4]) else "", "field_placeholder": f[3] if len(f) > 3 else ""}
        if ftype == "select": d["field_options"] = f[5]
        if ftype == "textarea": d["field_rows"] = 3
        fl.append(d)
    s = {"fields": fl, "show_labels": "yes", "button_text": button, "button_icon": fa("arrow-right"),
         "col_gap": px(14), "row_gap": px(14), "label_gap": px(6), "label_color": label_color,
         "field_color": INK, "field_bg": field_bg, "field_radius": box4(4), "field_pad": box4(11, 14, 11, 14),
         "field_focus": RED, "field_focus_bg": WHITE, "button_color": WHITE, "button_bg": RED, "button_bg_h": MAROON, "button_color_h": WHITE,
         "button_radius": box4(999), "button_pad": box4(12, 22, 12, 22), "button_space": px(12),
         "button_width": "full" if btn_full else "auto", "email_subject": "New enquiry from {site}",
         "success_message": "Thank you. A named manager will reply within one business day."}
    if field_bd:
        s.update({"field_border_border": "solid", "field_border_width": box4(1), "field_border_color": field_bd})
    else:
        s.update({"field_border_border": "solid", "field_border_width": box4(1), "field_border_color": field_bg})
    s.update(typo("label_type", BF, 11.5, "600", 1.3))
    s.update(typo("field_type_font", BF, 13, "400", 1.4))
    s.update(typo("button_type", BF, 13, "600", 1.2))
    if x: s.update(x)
    return el("lgae-contact-form", s)

def absolute(h="start", v="start", x=0, y=0, z=2, xu="px", yu="px", widget=False):
    k = "_position" if widget else "position"
    return {k: "absolute", "_offset_orientation_h": h, "_offset_x": {"unit": xu, "size": x, "sizes": []},
            "_offset_x_end": {"unit": xu, "size": x, "sizes": []}, "_offset_orientation_v": v,
            "_offset_y": {"unit": yu, "size": y, "sizes": []}, "_offset_y_end": {"unit": yu, "size": y, "sizes": []},
            ("_z_index" if widget else "z_index"): z}

def bg_image(name, overlay=None, opacity=None, pos="center center", grad=None):
    s = {"background_background": "classic", "background_image": img(name), "background_position": pos, "background_size": "cover", "background_repeat": "no-repeat"}
    if overlay:
        s.update({"background_overlay_background": "classic", "background_overlay_color": overlay, "background_overlay_opacity": {"unit": "px", "size": opacity if opacity is not None else 1, "sizes": []}})
    if grad:
        s.update({"background_overlay_background": "gradient", "background_overlay_color": grad[0], "background_overlay_color_b": grad[1],
                  "background_overlay_gradient_type": "linear", "background_overlay_gradient_angle": deg(grad[2]),
                  "background_overlay_color_stop": pc(grad[3] if len(grad) > 3 else 0), "background_overlay_color_b_stop": pc(grad[4] if len(grad) > 4 else 100),
                  "background_overlay_opacity": {"unit": "px", "size": 1, "sizes": []}})
    return s

def name_sections(content, names):
    """Names shown in Elementor's Structure panel."""
    for c, n in zip(content, names):
        c["settings"]["_title"] = n
    return content

def save(slug, title, widgets, content):
    json.dump({"title": title, "category": "Pages", "widgets": widgets, "content": content}, open("templates/%s.json" % slug, "w"), indent=1, ensure_ascii=False)


SERVICES = [
    ("Property & Leasing Management", "The full property life cycle, so buildings stay profitable, compliant and exceptionally maintained, with a superior resident experience."),
    ("Owners Association Management", "Transparent budgets, clear governance and responsive support that protect community assets and owners' trust."),
    ("Master Community Management", "Connecting neighbourhoods into communities that thrive: shared facilities, security, landscaping and community life."),
    ("Unit Management", "Leasing, renewals, collections and maintenance under one fixed annual fee, built to maximise occupancy and returns."),
    ("Handover & Defects Management", "Guiding developers and owners from pre-handover snagging to final documentation and the defects liability period."),
    ("Advisory & Consultancy", "Independent guidance backed by market intelligence, financial modelling and two decades of regional expertise."),
]

# =====================================================================================
# 1. PROPERTY RENTAL - warm cream, arched photos, list of services, enquiry form
# =====================================================================================
def rental():
    out = []
    # Hero
    arch = lambda name, h, hm: image(name, h, (999, 999, 0, 0), x={"height_mobile": px(hm)})
    centre = C([
        arch("skyline.jpg", 440, 300),
        C([eyebrow("Portfolio under management", MUTED, size=9, ls=2), H("$1.2bn+", 22, INK, "p", family=HF)],
          g=4, p=(14, 18, 14, 18), bg=WHITE, r=6, x={**absolute("start", "end", 24, 26), **shadow(10, 30, -10), "width": px(190)}),
    ], w=38, wm=100, x={"position": ""})
    centre["settings"]["_css_classes"] = ""
    out.append(section([
        C([
            eyebrow("Property & community management", RED, "center", size=10.5),
            H("Caring for your <span style=\"color:%s\">homes</span>, towers and communities" % RED, 64, INK, "h1", "center", lh=1.12, msize=38, tsize=50,
              x={"_element_width": "initial", "_element_custom_width": pc(50), "_element_custom_width_tablet": pc(80), "_element_custom_width_mobile": pc(100)}),
            P("Full-lifecycle property, owners association and community management for developers, family offices and investors, run to the highest standard of the built environment.",
              MUTED, 15, "center", x={"_element_width": "initial", "_element_custom_width": px(540), "_element_custom_width_mobile": pc(100)}),
            C([B("Schedule a consultation", RED, WHITE, hover_bg=MAROON),
               B("Explore services", None, INK, bd="#CDB8AC", icon=False, hover_bg=WHITE)], d="row", jc="center", g=12, wrap="wrap", x={"_margin": box4(10, 0, 0, 0)}),
            script("continuous improvement, every day", RED, 26, "center"),
        ], ai="center", g=18),
        C([
            C([arch("tablet-city.jpg", 300, 220)], w=27, wm=100),
            centre,
            C([arch("office-man.jpg", 300, 220)], w=27, wm=100),
        ], d="row", dm="column", jc="center", ai="flex-end", g=22, x={"_margin": box4(40, 0, 0, 0)}),
    ], CREAM, p=(90, 20, 0, 20), g=24))

    # Stats band with a zigzag edge on top
    stats = [(20, "+", "Years of trust", ""), (300, "+", "Managed projects", ""), (1.2, "bn", "Portfolio value", "$"), (100, "K+", "Happy residents", ""), (68, "", "Customer satisfaction", "NPS ")]
    cells = []
    for n, (end, suf, title, pre) in enumerate(stats):
        cells.append(C([counter(end, suf, title, pre, WHITE, "rgba(255,255,255,0.65)", 32, 11, decimals=1 if isinstance(end, float) else 0)],
                       w=20, wm=50, p=(4, 0, 4, 18), x=border(1, "rgba(255,255,255,0.16)", (0, 0, 0, 1))))
    out.append(section([C(cells, d="row", wrap="wrap", g=(0, 24))], MAROON, p=(64, 20, 52, 20),
                       x={"shape_divider_top": "zigzag", "shape_divider_top_color": CREAM, "shape_divider_top_height": px(12), "shape_divider_top_width": pc(100)}))

    # Our approach
    out.append(section([C([
        C([eyebrow("Our approach", INK, size=11, ls=3), H("Elevating assets and everyday living", 34, INK, lh=1.2, msize=28)], w=42, wm=100, g=14),
        C([
            P("Since 2006 we have managed buildings and communities the way an owner would: with disciplined asset performance on one side and genuine hospitality for residents on the other.", MUTED, 14),
            P("Our digital owner portal gives you live visibility of collections, occupancy, service charges and maintenance, so every decision is made on real numbers, not monthly guesswork.", MUTED, 14),
            C([icon("building", INK, WHITE, 14, 11), script("The management team", RED, 24)], d="row", ai="center", g=12, x={"_margin": box4(8, 0, 0, 0)}),
        ], w=54, wm=100, g=14),
    ], d="row", dm="column", jc="space-between", g=40)], CREAM, p=(100, 20, 40, 20)))

    # What we manage
    rows = [C([H("What we manage", 40, INK, msize=30), B("All services", None, INK, bd="#CDB8AC", pad=(10, 18), size=12, hover_bg=WHITE)],
              d="row", jc="space-between", ai="center", g=20, x={"_margin": box4(0, 0, 18, 0)})]
    for n, (t, d) in enumerate(SERVICES):
        sides = (1, 0, 1, 0) if n == len(SERVICES) - 1 else (1, 0, 0, 0)
        rows.append(C([
            H("%02d" % (n + 1), 13, RED, "p", family=BF, x={"_element_width": "initial", "_element_custom_width": pc(8), "_flex_size": "none"}),
            H(t, 20, INK, "h3", lh=1.3, msize=18, x={"_element_width": "initial", "_element_custom_width": pc(36), "_element_custom_width_mobile": pc(85)}),
            P(d, MUTED, 12.5, lh=1.6, x={"_element_width": "initial", "_element_custom_width": pc(42), "_element_custom_width_mobile": pc(100)}),
            ring_icon("arrow-right"),
        ], d="row", wrap="wrap", ai="center", jc="space-between", g=(16, 8), p=(22, 0, 22, 0), x=border(1, LINE, sides)))
    out.append(section(rows, CREAM, p=(70, 20, 100, 20), g=0))

    # Local regulation, international standards
    checks = [("Regulation-ready governance", "Owners association set-up and reporting aligned with local requirements."),
              ("Leasing on the national platforms", "Contracts and collections managed through the official systems."),
              ("Developer handover expertise", "A structured path from construction completion to a living community."),
              ("Bilingual service", "Arabic and English support for owners, residents and boards.")]
    items = []
    for t, d in checks:
        items.append(el("icon-box", {"selected_icon": fa("check"), "view": "stacked", "shape": "circle", "position": "left", "position_tablet": "left", "position_mobile": "left", "text_align": "left", "text_align_mobile": "left", "title_text": t, "description_text": d,
                                     "title_size": "h4", "primary_color": RED, "secondary_color": WHITE, "icon_size": px(10), "icon_padding": px(6), "icon_space": px(14),
                                     "content_vertical_alignment": "top", "title_color": INK, "description_color": MUTED, "title_bottom_space": px(2),
                                     **typo("title_typography", BF, 13, "600", 1.4), **typo("description_typography", BF, 12, "400", 1.5),
                                     "_padding": box4(14, 0, 14, 0), **border(1, "#F1D9C6", (0, 0, 1, 0), "_border")}))
    out.append(section([C([
        C([image("meeting.jpg", 400, (999, 999, 0, 0), x={"height_mobile": px(280)})], w=47, wm=100),
        C([eyebrow("Built for local markets", INK, size=11, ls=3), H("Local regulation, international standards", 34, INK, lh=1.2, msize=28),
           P("Real estate is moving fast. We bring proven operating systems and adapt them to local frameworks and the expectations of owners and residents.", MUTED, 14,
             x={"_margin": box4(0, 0, 8, 0)}),
           C(items, g=0, x=border(1, "#F1D9C6", (1, 0, 0, 0)))], w=48, wm=100, g=14),
    ], d="row", dm="column", jc="space-between", ai="center", g=40)], PEACH))

    # Across the region
    regions = [("City centre", "Downtown", "Residential towers, mixed-use developments and gated communities in the capital."),
               ("Waterfront", "Marina District", "Waterfront residences, serviced apartments and family compounds by the sea."),
               ("Suburbs", "Garden Communities", "Corporate housing, villa communities and commercial assets.")]
    cards = []
    for tag, city, d in regions:
        ring = C([], wp=110, minh=110, r=999, x={**absolute("end", "start", -36, -36, 0), **border(1, "#F2E6DC")})
        cards.append(C([ring, eyebrow(tag, RED, size=9.5, ls=2), H(city, 24, INK, "h3", msize=22), P(d, MUTED, 12.5, lh=1.6), textlink(city + " services", RED)],
                       w=32, wm=100, g=10, p=(26, 24, 26, 24), bg=WHITE, r=6, x={"overflow": "hidden"}))
    out.append(section([C([eyebrow("Where we work", RED, size=9.5), H("Across the region", 38, INK, msize=30)], g=8),
                        C(cards, d="row", dm="column", jc="space-between", g=20)], CREAM, g=28))

    # Quote band
    out.append(section([
        icon("quote-left", RED, None, 22, x={"align": "center"}),
        H("We don't just manage buildings. We add value to people's lives and to their properties.", 26, "#F5E9E1", "h2", "center", lh=1.45, msize=21,
          x={"_element_width": "initial", "_element_custom_width": px(640), "_element_custom_width_mobile": pc(100)}),
        eyebrow("Asset management services", "rgba(255,255,255,0.55)", "center", size=9.5, ls=2),
    ], MAROON, p=(90, 20, 90, 20), g=18, x={"flex_align_items": "center"}))

    # Enquiry
    out.append(section([C([
        C([image("consultation.jpg", None, 0, x={"height": pc(100), "height_mobile": px(260), "_flex_size": "grow", "_flex_size_mobile": "none"})], w=50, wm=100, ai="stretch"),
        C([eyebrow("Free consultation", MUTED, size=9.5, ls=2), H("Change starts with a conversation", 30, INK, lh=1.2, msize=26),
           P("Tell us about your building, community or portfolio. A named manager will reply within one business day.", MUTED, 13, lh=1.6, x={"_margin": box4(0, 0, 10, 0)}),
           form([("Full name", "text", "50", "", True), ("Company", "text", "50"), ("Work email", "email", "50", "", True), ("Mobile", "tel", "50", "+1"),
                 ("City", "select", "100", "", False, "Downtown\nMarina District\nGarden Communities\nOther"), ("How can we help?", "textarea", "100")],
                "Send my enquiry")],
          w=50, wm=100, g=10, p=(40, 36, 40, 36), pm=(28, 20, 28, 20), jc="center"),
    ], d="row", dm="column", g=0, bg=WHITE, r=10, x={"overflow": "hidden", **shadow(20, 60, -24)})], CREAM, p=(90, 20, 110, 20)))
    return out


# =====================================================================================
# 2. ASSET MANAGEMENT - light, split hero with live card, service grid, steps, dashboard, tabs, FAQ, form
# =====================================================================================
def asset():
    out = []
    # Hero
    bars = [18, 24, 20, 30, 30, 44]
    bar_els = [C([], wp=22, minh=h, bg=(RED if n == len(bars) - 1 else "#F6E3D3"), r=2) for n, h in enumerate(bars)]
    metric = lambda label, val: C([P(label, MUTED, 9.5, lh=1.3), H(val, 18, INK, "p", family=HF)], g=4, p=(10, 12, 10, 12), bg="#FBEFE4", r=5, w=48)
    live = C([
        C([H("Tower A · Downtown", 11, INK, "p", family=BF, weight="600"), H("● Live", 9.5, GREEN, "p", family=BF, weight="600")], d="row", jc="space-between", ai="center"),
        C([metric("Occupancy", "96%"), metric("Collections", "98.4%")], d="row", jc="space-between", g=8),
        C(bar_els, d="row", ai="flex-end", jc="space-between", g=6, x={"_margin": box4(4, 0, 0, 0)}),
    ], wp=220, g=12, p=(14, 14, 14, 14), bg=WHITE, r=8, x={**absolute("start", "end", -44, 44), **shadow(18, 50, -14, "rgba(58,15,18,0.28)"),
                                                        "_offset_x_mobile": px(12), "_offset_y_mobile": px(12)})
    badge = C([eyebrow("Portfolio managed", "rgba(255,255,255,0.7)", size=8.5, ls=1.5), H("$1.2bn+", 20, WHITE, "p")], wp=170, g=4, p=(12, 16, 12, 16), bg=MAROON, r=6,
              x={**absolute("end", "start", -22, 30), **shadow(16, 40, -12, "rgba(58,15,18,0.35)"), "_offset_x_mobile": px(12)})
    stats = C([counter(20, "+", "years managing assets", "", INK, MUTED, 22, 10.5), counter(300, "+", "projects managed", "", INK, MUTED, 22, 10.5),
               counter(68, "", "resident satisfaction", "NPS ", INK, MUTED, 22, 10.5)], d="row", g=40, wrap="wrap", p=(22, 0, 0, 0), x=border(1, LINE, (1, 0, 0, 0)))
    out.append(section([C([
        C([line_eyebrow("Property & asset management"),
           H("Real estate, run to the <span style=\"color:%s\">highest standard</span>" % RED, 54, INK, "h1", lh=1.12, msize=36, tsize=46),
           P("We manage residential towers, master communities and commercial assets for developers, family offices and investors, with live reporting from day one.", MUTED, 14.5),
           C([B("Book a free consultation", RED, WHITE, r=3, hover_bg=MAROON), B("Our services", WHITE, INK, bd="#E4D6CB", r=3, icon=False, hover_bg=CREAM)],
             d="row", g=10, wrap="wrap", x={"_margin": box4(8, 0, 14, 0)}),
           stats], w=50, wm=100, g=18),
        C([image("towers.jpg", 430, 12, x={"height_mobile": px(320)}), badge, live], w=44, wm=100),
    ], d="row", dm="column", jc="space-between", ai="center", g=50)], CREAM, p=(70, 20, 80, 20),
        x={"background_background": "gradient", "background_color": CREAM, "background_color_b": WHITE, "background_gradient_angle": deg(180)}))

    # Trusted by
    logos = [C([H(t, 10, "#9B8C8D", "p", "center", BF)], p=(12, 14, 12, 14), r=4, x=border(1, "#EFE6DF"), jc="center") for t in ["Developer logo", "Developer logo", "Institution logo", "Developer logo"]]
    isos = [C([H(t, 10, INK, "p", "center", BF, "600")], p=(9, 12, 9, 12), r=4, bg="#FBEFE4") for t in ["ISO 9001", "ISO 45001", "ISO 50001"]]
    out.append(section([C([
        P("Trusted by leading developers and institutions", MUTED, 12, lh=1.5, x={"_element_width": "initial", "_element_custom_width": px(190), "_flex_size": "none"}),
        C(logos, d="row", g=10, w=46, wm=100, dm="column"), C(isos, d="row", g=8, w=26, wm=100, jc="flex-end", x={"flex_justify_content_mobile": "flex-start"}),
    ], d="row", dm="column", jc="space-between", ai="center", g=24)], WHITE, p=(26, 20, 26, 20), x=border(1, "#F1EAE4", (1, 0, 1, 0))))

    # Services grid
    def light_card(ic, title, text, minh=170):
        return C([C([icon(ic, RED, None, 12)], wp=34, minh=34, bg=WHITE, r=6, jc="center", ai="center"),
                  C([H(title, 17, INK, "h3", lh=1.3), P(text, MUTED, 11.5, lh=1.55)], g=6)], jc="space-between", g=20, p=(20, 20, 20, 20), bg="#FBF1E8", r=10, minh=minh)
    def photo_card(name, title, text, minh=170, big=False):
        return C([H(title, 22 if big else 17, WHITE, "h3", lh=1.3), P(text, "rgba(255,255,255,0.8)", 11.5, lh=1.5)], jc="flex-end", g=6, p=(20, 20, 20, 20), r=10, minh=minh,
                 x=bg_image(name, grad=("rgba(26,8,9,0.05)", "rgba(26,8,9,0.85)", 180, 20, 100)))
    ring = C([], wp=300, minh=300, r=999, x={**absolute("end", "start", -60, 40, 0), **border(36, "rgba(255,255,255,0.04)")})
    big = C([ring, C([icon("home", ROSE, None, 12)], wp=34, minh=34, bg="rgba(255,255,255,0.08)", r=6, jc="center", ai="center"),
             C([H("Property & Leasing Management", 26, WHITE, "h3", lh=1.25, msize=22),
                P("Managing the full property life cycle so buildings stay profitable, compliant and exceptionally maintained, with a superior resident experience.",
                  "rgba(255,255,255,0.75)", 12.5, lh=1.6, x={"_element_width": "initial", "_element_custom_width": pc(80), "_element_custom_width_mobile": pc(100)}),
                textlink("Explore property management →", WHITE, 12, False)], g=10)],
            w=50, wm=100, jc="space-between", g=20, p=(26, 26, 26, 26), bg=MAROON, r=10, minh=360, x={"overflow": "hidden"})
    grid = C([C([light_card("users", "Owners Association", "Governance, budgets and owner reporting.")], w=48, wm=100),
              C([light_card("key", "Unit Management", "Leasing, renewals and collections for one fee.")], w=48, wm=100),
              C([photo_card("city-sunset.jpg", "Master Communities", "Neighbourhoods that thrive.")], w=48, wm=100),
              C([light_card("check", "Handover & Defects", "From snagging to final documentation.")], w=48, wm=100)],
             w=48, wm=100, d="row", wrap="wrap", jc="space-between", g=(0, 16))
    out.append(section([
        C([line_eyebrow("What we do"), H("One partner for the full asset lifecycle", 40, INK, lh=1.2, msize=30),
           P("From pre-handover to everyday operations, choose a single service or a fully managed mandate.", MUTED, 14, x={"_element_width": "initial", "_element_custom_width": px(440), "_element_custom_width_mobile": pc(100)})], g=14),
        C([big, grid], d="row", dm="column", jc="space-between", g=16),
        C([C([light_card("chart-line", "Advisory, Sales & Capital Markets", "Market intelligence, financial modelling, sales management and capital advisory for owners and developers.", 170)], w=50, wm=100),
           C([photo_card("laptop.jpg", "Not sure where to start?", "Book a 30-minute portfolio review →", 170)], w=50, wm=100)], d="row", dm="column", g=16),
    ], WHITE, g=28))

    # Steps
    steps = [("Assess", "Site visit, document review and a clear view of the asset's condition, contracts and service charges.", "Week 1"),
             ("Propose", "A fixed-scope proposal with budget, staffing plan and service-level targets.", "Week 2"),
             ("Onboard", "Contract novation, resident communication and data moved into the owner portal.", "Weeks 3–6"),
             ("Operate & report", "Day-to-day management with monthly reporting and live dashboards.", "Ongoing")]
    cols = []
    for n, (t, d, wk) in enumerate(steps):
        first = n == 0
        dot = C([H(str(n + 1), 13, WHITE if first else INK, "p", "center", BF, "500")], wp=40, minh=40, r=999, jc="center", ai="center",
                bg=RED if first else WHITE, x=({} if first else border(1, "#E7D5C8")))
        rule = el("divider", {"style": "solid", "weight": px(1), "color": "#E7D5C8", "width": pc(100), "gap": px(2), "_flex_size": "grow"})
        cols.append(C([C([dot, rule] if n < 3 else [dot, rule], d="row", ai="center", g=8),
                       H(t, 19, INK, "h3", lh=1.3), P(d, MUTED, 12, lh=1.6),
                       chip(wk, WHITE, INK, None, 10, (5, 10), 999)], w=24, wm=100, g=10))
    out.append(section([C([line_eyebrow("How we take over"), H("A smooth start in four steps", 40, INK, msize=30)], g=14),
                        C(cols, d="row", dm="column", jc="space-between", g=20)], CREAM, g=40))

    # Owner portal / dashboard
    feats = [("Live dashboards", "Occupancy, arrears and service requests as they happen."), ("Transparent budgets", "Service charges and spend, line by line."),
             ("Resident app", "Requests, payments and community news."), ("Board reporting", "Monthly packs ready for owners associations.")]
    fcols = [C([H(t, 13, WHITE, "h4", family=BF, weight="600"), P(d, "rgba(255,255,255,0.6)", 11.5, lh=1.5)], w=47, wm=100, g=4) for t, d in feats]
    def m3(label, val, delta, col=GREEN):
        return C([P(label, MUTED, 9, lh=1.2), H(val, 20, INK, "p"), H(delta, 9, col, "p", family=BF, weight="600")], g=3, p=(10, 12, 10, 12), bg="#FBEFE4", r=6, w=31)
    def row(name, status, ok=True):
        return C([P(name, INK, 11, lh=1.3), chip(status, GREEN_BG if ok else ORANGE_BG, GREEN if ok else ORANGE, None, 9, (4, 8), 3)],
                 d="row", jc="space-between", ai="center", p=(9, 0, 9, 0), x=border(1, "#F1E8E1", (1, 0, 0, 0)))
    dots = C([C([], wp=7, minh=7, r=999, bg="#E3DAD5") for _ in range(3)], d="row", g=5)
    card = C([dots,
              C([H("Portfolio overview", 18, INK, "p"), H("● Live", 9.5, GREEN, "p", family=BF, weight="600")], d="row", jc="space-between", ai="center"),
              C([m3("Occupancy", "94.8%", "▲ 2.1%"), m3("Collections", "97.2%", "▲ 0.9%"), m3("Open requests", "38", "▼ 12")], d="row", jc="space-between", g=8),
              C([image("chart-area.svg", 120, 0)], p=(8, 8, 8, 8), r=6, x=border(1, "#F1E8E1")),
              C([row("Tower A · Downtown", "On target"), row("Villa Compound · Marina", "On target"), row("Mixed-use · Business Bay", "Review", False)])],
             w=46, wm=100, g=12, p=(16, 18, 18, 18), bg=WHITE, r=10,
             x={**shadow(30, 70, -20, "rgba(0,0,0,0.45)"), "_transform_rotate_popover": "transform", "_transform_rotateZ_effect": deg(-2), "_transform_rotateZ_effect_mobile": deg(0)})
    out.append(section([C([
        C([line_eyebrow("The owner portal", ROSE), H("See your asset's performance in real time", 36, WHITE, lh=1.2, msize=28),
           P("Owners and boards get one secure place for occupancy, collections, maintenance and budgets, in English and Arabic.", "rgba(255,255,255,0.7)", 13.5),
           C(fcols, d="row", wrap="wrap", jc="space-between", g=(0, 18), x={"_margin": box4(10, 0, 0, 0)})], w=46, wm=100, g=16),
        card,
    ], d="row", dm="column", jc="space-between", ai="center", g=50)], MAROON, p=(90, 20, 90, 20)))

    # Local teams (tabs)
    tabs = [("City Centre", "city-aerial.jpg", "Residential towers, mixed-use developments and gated communities in the capital, managed by a local team with head-office support.",
             ["Residential towers", "Gated communities", "Mixed-use", "Office buildings"]),
            ("Waterfront", "waterfront.jpg", "Waterfront residences, serviced apartments and family compounds, with on-site teams and 24/7 maintenance.",
             ["Serviced apartments", "Waterfront towers", "Family compounds", "Retail podiums"]),
            ("Suburbs", "villas.jpg", "Villa communities, corporate housing and commercial assets, run with clear budgets and resident-first service.",
             ["Villa communities", "Corporate housing", "Commercial assets", "Community centres"])]
    tab_items, tab_children = [], []
    for name, pic, text, chips in tabs:
        tab_items.append({"_id": i(), "tab_title": name})
        chip_els = [C([P(c, INK, 11.5, lh=1.3, weight="500")], w=48, p=(9, 12, 9, 12), bg="#FBEFE4", r=4) for c in chips]
        tab_children.append(C([
            C([image(pic, 320, 10, x={"height_mobile": px(220)})], w=54, wm=100),
            C([H(name, 28, INK, "h3", msize=24), P(text, MUTED, 13.5, lh=1.65), C(chip_els, d="row", wrap="wrap", jc="space-between", g=(8, 8), x={"_margin": box4(6, 0, 0, 0)})], w=42, wm=100, g=12),
        ], d="row", dm="column", jc="space-between", ai="center", g=36, p=(30, 0, 0, 0), x={"_title": name}))
    tabs_el = {"id": i(), "elType": "widget", "widgetType": "nested-tabs", "elements": tab_children, "settings": {
        "tabs": tab_items, "tabs_justify_horizontal": "start", "tabs_title_space_between": px(28), "tabs_title_spacing": px(0),
        "title_text_color": MUTED, "title_text_color_hover": INK, "title_text_color_active": INK,
        "tabs_title_background_color_background": "classic", "tabs_title_background_color_color": "rgba(0,0,0,0)",
        "tabs_title_background_color_hover_background": "classic", "tabs_title_background_color_hover_color": "rgba(0,0,0,0)",
        "tabs_title_background_color_active_background": "classic", "tabs_title_background_color_active_color": "rgba(0,0,0,0)",
        "tabs_title_border_border": "solid", "tabs_title_border_width": box4(0, 0, 2, 0), "tabs_title_border_color": "rgba(0,0,0,0)",
        "tabs_title_border_active_border": "solid", "tabs_title_border_active_width": box4(0, 0, 2, 0), "tabs_title_border_active_color": RED,
        "tabs_title_border_hover_border": "solid", "tabs_title_border_hover_width": box4(0, 0, 2, 0), "tabs_title_border_hover_color": "#E7D5C8",
        "tabs_title_border_radius": box4(0), "padding": box4(10, 4, 12, 4),
        "box_background_color_background": "classic", "box_background_color_color": "rgba(0,0,0,0)", "box_border_border": "solid", "box_border_width": box4(1, 0, 0, 0), "box_border_color": "#EFE4DB",
        "box_padding": box4(0), "box_border_radius": box4(0), "horizontal_scroll": "enable", "breakpoint_selector": "none",
        **typo("title_typography", BF, 12.5, "600", 1.3)}}
    out.append(section([C([line_eyebrow("Where we work"), H("Local teams across the region", 40, INK, msize=30)], g=14), tabs_el], WHITE, g=30))

    # FAQ (accordion)
    faqs = [("Do you manage owners associations?", "Yes. We set up and run owners associations, including budgets, board meetings, owner communication and the reporting the regulator requires."),
            ("Can you take over from our current management company?", "Yes. We plan a handover that keeps services running: contracts, vendors, records and resident communication move across in a few weeks."),
            ("Do you work with developers before handover?", "Yes. We join before completion to plan operations, review snagging and set up the owners association, so residents move in to a working community."),
            ("Is reporting available in Arabic?", "Yes. The owner portal, monthly reports and board packs are available in English and Arabic.")]
    acc_items, acc_children = [], []
    for q, a in faqs:
        acc_items.append({"_id": i(), "item_title": q})
        acc_children.append(C([P(a, MUTED, 12.5, lh=1.65)], p=(0, 20, 18, 20), bg=WHITE, r=(0, 8, 8, 0), x={"_title": q}))
    acc = {"id": i(), "elType": "widget", "widgetType": "nested-accordion", "elements": acc_children, "settings": {
        "items": acc_items, "default_state": "expanded", "max_items_expended": "one", "title_tag": "h3", "faq_schema": "yes",
        "accordion_item_title_position_horizontal": "stretch", "accordion_item_title_icon_position": "end", "accordion_item_title_space_between": px(10), "accordion_item_title_distance_from_content": px(0),
        "accordion_item_title_icon": fa("plus"), "accordion_item_title_icon_active": fa("minus"),
        "accordion_background_normal_background": "classic", "accordion_background_normal_color": WHITE,
        "accordion_background_hover_background": "classic", "accordion_background_hover_color": WHITE,
        "accordion_background_active_background": "classic", "accordion_background_active_color": WHITE,
        "accordion_border_normal_border": "none", "accordion_border_hover_border": "none", "accordion_border_active_border": "none",
        "accordion_border_radius": box4(8), "accordion_padding": box4(18, 20, 18, 20),
        "content_background_background": "classic", "content_background_color": WHITE, "content_border_border": "none",
        "content_border_radius": box4(0, 0, 8, 8), "content_padding": box4(0, 20, 18, 20),
        "title_normal_color": INK, "title_hover_color": INK, "title_active_color": INK, "icon_size": px(11), "icon_normal_color": INK, "icon_active_color": RED,
        **typo("title_typography", BF, 13, "600", 1.4)}}
    out.append(section([C([
        C([line_eyebrow("FAQ"), H("Questions owners ask us", 40, INK, lh=1.2, msize=30), P("Can't see your question? Our team will answer within one business day.", MUTED, 13.5)], w=40, wm=100, g=14),
        C([acc], w=55, wm=100),
    ], d="row", dm="column", jc="space-between", g=40)], CREAM))

    # Contact block
    info = lambda label, val: C([eyebrow(label, "rgba(255,255,255,0.55)", size=8.5, ls=1.5), H(val, 12.5, WHITE, "p", family=BF, weight="500")], g=2)
    ring2 = C([], wp=260, minh=260, r=999, x={**absolute("start", "end", -90, -110, 0), **border(1, "rgba(255,255,255,0.08)")})
    out.append(section([C([
        ring2,
        C([H("Change starts with a conversation", 32, WHITE, lh=1.2, msize=26),
           P("Tell us about your building, community or portfolio. A named manager will reply within one business day.", "rgba(255,255,255,0.72)", 13, lh=1.6, x={"_margin": box4(0, 0, 10, 0)}),
           info("Call", "+1 000 000 0000"), info("Email", "info@example.com"), info("Visit", "Head office: your address here")], w=46, wm=100, g=12),
        C([form([("Full name", "text", "50", "", True), ("Company", "text", "50"), ("Work email", "email", "50", "", True), ("Mobile", "tel", "50", "+1"),
                 ("Asset type", "select", "50", "", False, "Residential tower\nMaster community\nVilla compound\nMixed-use\nCommercial"),
                 ("City", "select", "50", "", False, "City Centre\nWaterfront\nSuburbs\nOther")],
                "Send my enquiry", True, WHITE, "#E6DDD6", x={"button_radius": box4(4), "button_space": px(6)})],
          w=46, wm=100, p=(20, 20, 20, 20), bg=WHITE, r=10),
    ], d="row", dm="column", jc="space-between", ai="center", g=40, p=(44, 44, 44, 44), pm=(30, 20, 30, 20), bg=MAROON, r=14, x={"overflow": "hidden"})], WHITE, p=(80, 20, 80, 20)))
    return out


# =====================================================================================
# 3. REAL ESTATE - dark, photo hero, pattern bands, audience cards, numbered list, stats, scrolling cards, photo CTA
# =====================================================================================
def realestate():
    out = []
    band = lambda h: C([], minh=h, x={"background_background": "classic", "background_color": RED, "background_image": img("pattern-band.svg"),
                                      "background_position": "center left", "background_repeat": "repeat-x", "background_size": "auto"}, inner=False)
    # Hero
    hero = {"id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(1200), "flex_direction": "column", "flex_justify_content": "flex-end", "flex_gap": gap(26),
        "min_height": vh(88), "min_height_mobile": vh(80), "padding": box4(150, 20, 60, 20), "padding_mobile": box4(110, 20, 44, 20),
        **bg_image("skyline.jpg", grad=("rgba(26,8,9,0.25)", "rgba(26,8,9,0.92)", 180, 25, 100))}, "elements": [
        eyebrow("Property & asset management", "rgba(255,255,255,0.8)", size=11, ls=3),
        H("Where your assets <span style=\"color:%s\">perform.</span>" % ROSE, 82, WHITE, "h1", lh=1.05, msize=44, tsize=64,
          x={"_element_width": "initial", "_element_custom_width": pc(62), "_element_custom_width_tablet": pc(90), "_element_custom_width_mobile": pc(100)}),
        C([P("Full-lifecycle property, owners association and community management for developers, family offices and investors.", "rgba(255,255,255,0.78)", 13.5, lh=1.65,
             x={"_element_width": "initial", "_element_custom_width": px(360), "_element_custom_width_mobile": pc(100), "_flex_size": "none", "_flex_size_mobile": "initial"}),
           C([B("Schedule a consultation", RED, WHITE, r=2, hover_bg="#A3262D"), B("Explore services", None, WHITE, bd="rgba(255,255,255,0.45)", r=2, icon=False, hover_bg="rgba(255,255,255,0.08)")],
             d="row", g=10, wrap="wrap", jc="flex-end", x={"flex_justify_content_mobile": "flex-start"})],
          d="row", dm="column", jc="space-between", ai="flex-end", g=24, x={"flex_align_items_mobile": "flex-start"}),
    ]}
    out.append(hero)
    out.append(band(22))

    # Statement
    out.append(section([
        script("our promise — continuous improvement", ROSE, 24, "center"),
        H("We don't just manage buildings. We protect <span style=\"color:%s\">long-term value</span> for owners and create <span style=\"color:%s\">everyday living</span> residents are proud of." % (ROSE, ROSE),
          32, "#F5E9E1", "h2", "center", lh=1.4, msize=23, x={"_element_width": "initial", "_element_custom_width": px(760), "_element_custom_width_mobile": pc(100)}),
        icon("building", NIGHT, "#F5E9E1", 14, 12, x={"align": "center"}),
    ], NIGHT, p=(100, 20, 100, 20), g=22, x={"flex_align_items": "center"}))

    # Two audience cards
    def audience(pic, tag, title, text, chips, btn):
        chip_els = [chip(c, "rgba(0,0,0,0)", "rgba(255,255,255,0.85)", "rgba(255,255,255,0.3)", 10, (6, 11), 999) for c in chips]
        return C([eyebrow(tag, "rgba(255,255,255,0.7)", size=9.5, ls=2), H(title, 32, WHITE, "h3", lh=1.2, msize=26),
                  P(text, "rgba(255,255,255,0.75)", 12.5, lh=1.65, x={"_element_width": "initial", "_element_custom_width": pc(80), "_element_custom_width_mobile": pc(100)}),
                  C(chip_els, d="row", wrap="wrap", g=(8, 8)),
                  B(btn, None, WHITE, bd="rgba(255,255,255,0.45)", r=2, pad=(12, 20), size=12, hover_bg="rgba(255,255,255,0.08)", x={"_margin": box4(12, 0, 0, 0)})],
                 w=50, wm=100, jc="center", g=14, p=(80, 40, 80, 40), pm=(60, 22, 60, 22), minh=480,
                 x=bg_image(pic, grad=("rgba(26,8,9,0.55)", "rgba(26,8,9,0.85)", 90, 0, 100)))
    out.append(C([
        audience("building.jpg", "For developers", "From last brick to living community",
                 "Appoint a manager early. We plan handover, set up the owners association and run the defects liability period, so your brand is protected long after sales close.",
                 ["Pre-handover planning", "Snagging & defects", "Association set-up", "Master communities"], "Developer services"),
        audience("office.jpg", "For owners & investors", "Higher returns, fewer surprises",
                 "Family offices and portfolio owners get leasing, collections, maintenance and transparent reporting under one accountable partner.",
                 ["Leasing & renewals", "Collections", "Maintenance", "Live reporting"], "Owner services"),
    ], inner=False, d="row", dm="column", g=0, bg=NIGHT, x={"border_border": "solid", "border_width": box4(0), "padding": box4(0)}))

    # Eight ways (numbered list + photo)
    eight = SERVICES[:5] + [SERVICES[5], ("Sales Management", ""), ("Capital Markets Advisory", "")]
    rows = []
    for n, (t, d) in enumerate(eight):
        first = n == 0
        body = [H(t, 21 if first else 20, "#F5E9E1" if first else "rgba(245,233,225,0.55)", "h3", lh=1.3, msize=18)]
        if first: body.append(P(SERVICES[0][1], "rgba(255,255,255,0.6)", 12, lh=1.6))
        rows.append(C([
            H("%02d" % (n + 1), 11, "rgba(255,255,255,0.45)", "p", family=BF, x={"_element_width": "initial", "_element_custom_width": px(44), "_flex_size": "none", "_margin": box4(6, 0, 0, 0)}),
            C(body, g=6, x={"_flex_size": "custom", "_flex_grow": 1, "_flex_shrink": 1, "width": pc(80)}),
            icon("arrow-right", ROSE if first else "rgba(255,255,255,0.25)", None, 11, x={"_element_width": "auto"}),
        ], d="row", ai="flex-start" if first else "center", g=14, p=(20, 0, 20, 0), x=border(1, "rgba(255,255,255,0.08)", (1, 0, 1 if n == len(eight) - 1 else 0, 0))))
    out.append(section([C([
        C([eyebrow("Services", ROSE, size=9.5), H("Eight ways we add value", 40, "#F5E9E1", msize=30, x={"_margin": box4(0, 0, 20, 0)}), C(rows)], w=53, wm=100, g=10),
        C([image("interior.jpg", 560, 2, x={"height_mobile": px(320)})], w=40, wm=100),
    ], d="row", dm="column", jc="space-between", g=50)], NIGHT, p=(100, 20, 110, 20)))
    out.append(band(12))

    # Stats grid
    def cell(end, suf, title, last_col=False, bottom=True, x=None, first_col=False):
        sides = (0, 0 if last_col else 1, 1 if bottom else 0, 0)
        return C([counter(end, suf, title, "", "#F5E9E1", "rgba(255,255,255,0.55)", 56, 10.5, raise_suffix=True)],
                 w=33.33, wm=100, p=(34, 28, 34, 0 if first_col else 32), pm=(24, 0, 24, 0), x={**border(1, "rgba(255,255,255,0.1)", sides), **(x or {})})
    iso = C([P("ISO 9001, ISO 45001 and ISO 50001 certified operations.", "#F5E9E1", 16, lh=1.5, x={"typography_font_family": HF})],
            w=33.33, wm=100, p=(34, 0, 34, 32), pm=(24, 0, 24, 0), jc="center")
    out.append(section([C([
        cell(20, "+", "Years of trust", first_col=True), cell(300, "+", "Managed projects"), cell(1.2, "bn", "Portfolio value ($)", True, x=None),
        cell(100, "K+", "Happy residents", bottom=False, first_col=True), cell(68, "", "Net Promoter Score", bottom=False), iso,
    ], d="row", wrap="wrap", g=0)], WINE, p=(70, 20, 70, 20)))
    # decimals for the portfolio value counter
    stats_row = out[-1]["elements"][0]["elements"]
    stats_row[2]["elements"][0]["settings"]["decimals"] = 1

    # Every kind of address (side-scrolling cards)
    types = [("Residential towers", "High-rise living with hotel-grade front of house."), ("Master communities", "Villas, parks, schools and retail working as one."),
             ("Family compounds", "Private, secure and impeccably maintained."), ("Mixed-use", "Residential, retail and office under one plan."),
             ("Commercial offices", "Workplaces that tenants renew, year after year.")]
    tcards = []
    for n, (t, d) in enumerate(types):
        hot = n == 1
        tcards.append(C([H("%02d" % (n + 1), 10, "rgba(255,255,255,0.6)", "p", family=BF),
                         C([H(t, 20, WHITE, "h3", lh=1.25), P(d, "rgba(255,255,255,0.7)", 11.5, lh=1.55)], g=6)],
                        wp=250, jc="space-between", g=40, p=(20, 20, 22, 20), minh=190, bg=RED if hot else NIGHT2,
                        x={**({} if hot else border(1, "rgba(255,255,255,0.08)")), "_flex_size": "none"}))
    out.append(section([
        C([C([eyebrow("Asset types", ROSE, size=9.5), H("Every kind of address", 40, "#F5E9E1", msize=30)], g=8, w=70),
           script("scroll →", ROSE, 22, x={"_element_width": "auto", "_flex_size": "none"})], d="row", jc="space-between", ai="flex-end", g=20),
        C(tcards, d="row", g=16, wrap="nowrap", x={"overflow": "auto", "padding": box4(0, 0, 10, 0)}),
    ], NIGHT, p=(90, 20, 100, 20), g=30))

    # Photo call to action
    out.append({"id": i(), "elType": "container", "isInner": False, "settings": {
        "content_width": "boxed", "boxed_width": px(760), "flex_direction": "column", "flex_align_items": "center", "flex_gap": gap(18),
        "padding": box4(130, 20, 130, 20), "padding_mobile": box4(80, 20, 80, 20), **bg_image("meeting-dark.jpg", "rgba(26,8,9,1)", 0.78)}, "elements": [
        eyebrow("Free consultation", "rgba(255,255,255,0.75)", "center", 11, 3),
        H("Change starts with a conversation", 52, WHITE, "h2", "center", lh=1.15, msize=34),
        P("Tell us about your building, community or portfolio. A named manager replies within one business day.", "rgba(255,255,255,0.75)", 13.5, "center",
          x={"_element_width": "initial", "_element_custom_width": px(420), "_element_custom_width_mobile": pc(100)}),
        C([B("Book a consultation", RED, WHITE, r=2, hover_bg="#A3262D"),
           B("WhatsApp us", "#25D366", "#06301A", r=2, icon=False, hover_bg="#1FBE5B", url="https://wa.me/")], d="row", jc="center", g=10, wrap="wrap", x={"_margin": box4(8, 0, 0, 0)}),
    ]})
    return out


CORE = ["contact-form", "counter"]
save("page-property-rental", "Property Rental – warm landing page with arched photos and enquiry form", CORE,
     name_sections(rental(), ["Hero", "Numbers", "Our approach", "What we manage", "Local standards", "Where we work", "Quote", "Enquiry form"]))
save("page-asset-management", "Asset Management – services, steps, owner portal, FAQ and enquiry form", CORE,
     name_sections(asset(), ["Hero", "Trusted by", "Services", "Four steps", "Owner portal", "Local teams (tabs)", "FAQ", "Enquiry form"]))
save("page-real-estate", "Real Estate – dark landing page with photo hero and service list", ["counter"],
     name_sections(realestate(), ["Hero", "Pattern band", "Statement", "Developers and owners", "Services", "Pattern band", "Numbers", "Asset types", "Call to action"]))
print("ok")

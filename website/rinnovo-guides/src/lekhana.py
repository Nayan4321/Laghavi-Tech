"""Guide posts for laghavi.site in Lekhana's layout (License Manager 1.4.0 + Lekhana Blog Manager).

Every guide becomes plain block-editor content: an h2 per section (Lekhana builds the table of contents from
them) and the section's parts as HTML (numbered steps, tables, notes, code). The intro is the post excerpt,
shown by Lekhana under the title. Guides of the Rinnovo family come from guides.py / free.py / setup.py, the
others from src/more/*.py (one GUIDE dict per file).

Output: ../lekhana/guides.json (read once by the sync script on the site) and one .html per guide for review.
Run: python3 src/lekhana.py
"""
import glob, html, json, os, runpy, sys
here = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, here)
from guides import G
from build import block, WORKS, slugify
from wxr import MAP
from setup import START, REF

out_dir = os.path.join(os.path.dirname(here), 'lekhana')
os.makedirs(out_dir, exist_ok=True)
x = html.escape

# Family (top guide category) for each family key: (name, slug, order).
FAMILIES = {
    'Rinnovo': ('Rinnovo', 'rinnovo', 10),
    'Rinnovo (free plugin)': ('Rinnovo', 'rinnovo', 10),
    'Sarala': ('Sarala Login Page', 'sarala-login-page', 20),
    'Transara': ('Transara', 'transara', 30),
    'Vacanam': ('Vacanam Language Switcher', 'vacanam-language-switcher', 40),
    'Manohara': ('Manohara Menu Design', 'manohara-menu-design', 50),
    'Aarye': ('Aarye Marketing Addon', 'aarye-marketing-addon', 60),
    'Lekhana': ('Lekhana Blog Manager', 'lekhana-blog-manager', 70),
    'Laghavi Subscriptions': ('Laghavi Subscriptions', 'laghavi-subscriptions', 80),
    'Performance Insight': ('Performance Insight', 'performance-insight', 90),
    'Parichaya': ('Parichaya Visitor Consent', 'parichaya-visitor-consent', 100),
    'Sabdah': ('Sabdah Contact Form', 'sabdah-contact-form', 110),
    'Nyasah': ('Nyasah Social Feed', 'nyasah-social-feed', 120),
    'Laghavi Addons': ('Laghavi Addons for Elementor', 'laghavi-addons-for-elementor', 130),
}

# Free plugins that are not on WordPress.org yet: install by uploading the zip.
UPLOAD = {'laghavi-subscriptions', 'nyasah-social-feed', 'parichaya', 'sabdah-contact-form', 'lekhana-blog-manager', 'laghavi-addons-for-elementor'}

def upload_install(name):
    return ('Install and activate', [
        ('ol', [f'Download the {name} zip file to your computer.',
                'In WordPress go to Plugins › Add New › Upload Plugin, choose the zip and click Install now.',
                'Click Activate plugin.']),
        ('note', f'Once {name} is listed on WordPress.org you can also find it in Plugins › Add New by searching its name, and updates arrive in Dashboard › Updates.'),
    ])

def section_html(blocks):
    h = ''.join(block(b) for b in blocks)
    return h

def content(g):
    out = ''
    for h, blocks in g['sections']:
        out += f'<!-- wp:heading --><h2 class="wp-block-heading" id="{slugify(h)}">{x(h, quote=False)}</h2><!-- /wp:heading -->\n'
        out += '<!-- wp:html -->' + section_html(blocks) + '<!-- /wp:html -->\n'
    fam = g.get('works')
    if fam and fam in WORKS:
        works = '<div class="llm-works"><strong>Works great with</strong><ul>' + ''.join(f'<li><a href="{u}">{x(n)}</a>: {x(t)}</li>' for n, u, t in WORKS[fam]) + '</ul></div>'
        out += '<!-- wp:html -->' + works + '<!-- /wp:html -->\n'
    return out

posts = []

# Rinnovo and Sarala guides (existing posts, now without Elementor).
for g in G:
    gg = dict(g, sections=START.get(g['slug'], []) + g['sections'] + REF.get(g['slug'], []))
    post_slug, cat_name, cat_slug, products, order = MAP[g['slug']]
    fam_key = g.get('family', 'Rinnovo')
    fam = FAMILIES['Sarala' if g['slug'].startswith('sarala') else fam_key]
    posts.append(dict(slug=post_slug, title=g['title'], excerpt=g['intro'], content=content(dict(gg, works=fam_key)),
                      cat=cat_name, cat_slug=cat_slug, free=not products, products=products,
                      family=fam[0], family_slug=fam[1], order=fam[2] + (order + 3 if fam_key.startswith("Rinnovo") else 5)))

# New guides.
for f in sorted(glob.glob(os.path.join(here, 'more', '*.py'))):
    g = runpy.run_path(f)['GUIDE']
    fam = FAMILIES[g['family']]
    sections = list(g['sections'])
    if g['slug'] in UPLOAD and sections and sections[0][0].lower().startswith('install'):
        sections[0] = upload_install(g['product'])
    pro = g['access'].startswith('pro:')
    posts.append(dict(slug=g['slug'], title=g['title'], excerpt=g['intro'], content=content(dict(g, sections=sections)),
                      cat=g['cat'], cat_slug=slugify(g['cat']), free=not pro, products=[g['access'][4:]] if pro else [],
                      family=fam[0], family_slug=fam[1], order=fam[2] + (5 if pro else 0)))

slugs = [p['slug'] for p in posts]
assert len(slugs) == len(set(slugs)), 'duplicate slugs'
json.dump({'version': '2026-12-27b', 'guides': posts}, open(os.path.join(out_dir, 'guides.json'), 'w'), ensure_ascii=False, indent=1)
for p in posts:
    open(os.path.join(out_dir, p['slug'] + '.html'), 'w').write(f'<h1>{x(p["title"])}</h1><p><em>{x(p["excerpt"])}</em></p>\n' + p['content'])
print('wrote', len(posts), 'guides to', out_dir)
for p in posts:
    print(f'  {p["order"]:>4}  {p["family"]:<30} {"free" if p["free"] else "pro:" + ",".join(p["products"]):<45} {p["slug"]}')

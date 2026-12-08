"""Build koorapress-core/demo/demo.json (demo v2, 2026-12) from:
  - export.json   : live pages, countries, categories, competitions, teams (read-only export)
  - demo_posts.json: the 36 approved demo posts (made by demo_posts.py)
  - photos/manifest.json: the Pexels photo chosen for each post
  - extra_pages.json: About and Contact pages (the Contact page has an editor-only note where the owner's form goes)
  - site_options.json: site settings, Customizer look, header/footer, ProScores colours, plugins to install
Pexels photos are NOT shipped (their terms forbid passing on unmodified files);
the importer downloads each one from Pexels on the new site.

Usage: python3 make_demo.py export.json demo_posts.json choices.json
"""
import json, re, sys, os

HERE = os.path.dirname(os.path.abspath(__file__))
CORE = os.path.join(HERE, '..', 'koorapress-core', 'demo')
SITE = 'https://example.com'

exp = json.load(open(sys.argv[1]))
posts = json.load(open(sys.argv[2]))
choices = json.load(open(sys.argv[3]))
man = json.load(open(os.path.join(HERE, 'photos', 'manifest.json')))

cats = {c['id']: c['name'] for c in exp['categories']}
cat_by_slug = {c['slug']: c['name'] for c in exp['categories']}
page_keys = {155: 'home', 148: 'today', 187: 'standings', 151: 'leagues', 153: 'privacy', 154: 'terms'}
page_slugs = {p['slug']: page_keys[int(i)] for i, p in exp['pages'].items()}
page_slugs['أخبار'] = 'news'


def unsite(html):
    """Swap the live site's IDs and links for placeholders the importer fills in."""
    html = re.sub(r'"category":\[(\d+)\]', lambda m: '"category":[{{cat_id:%s}}]' % cats[int(m.group(1))], html)

    def link(m):
        from urllib.parse import unquote
        path = unquote(m.group(1)).strip('/')
        if path in page_slugs:
            return '{{page_url:%s}}' % page_slugs[path]
        if path in cat_by_slug:
            return '{{cat_url:%s}}' % cat_by_slug[path]
        raise SystemExit('unknown link ' + path)
    html = re.sub(re.escape(SITE) + r'(/[^"]*)', link, html)
    assert 'example.com' not in html
    return html


pages = []
for i, p in exp['pages'].items():
    pages.append({'key': page_keys[int(i)], 'title': p['title'], 'slug': p['slug'], 'template': p['tpl'], 'content': unsite(p['content'])})
pages.append({'key': 'news', 'title': 'الأخبار', 'slug': 'أخبار', 'template': '', 'content': ''})
# About and Contact (owner, 2026-12-08): written for the demo, also on the live site.
pages += json.load(open(os.path.join(HERE, 'extra_pages.json')))

comp_by_id = {c['id']: c['title'] for c in exp['ka_competition']}
competitions = []
for c in exp['ka_competition']:
    m = c['meta']
    competitions.append({
        'title': c['title'], 'slug': c['slug'], 'content': c['content'], 'order': c['order'],
        'country': (c['country'] or [''])[0], 'icon': m.get('ka_icon', ''), 'featured': m.get('ka_featured') == '1',
        'season': m.get('ka_season', ''), 'ps_path': m.get('ka_ps_path', ''),
        'in_menu': m.get('ka_in_menu', '0') == '1', 'in_tables': m.get('ka_in_tables', '0') == '1',
        'logo': '',  # the live UCL logo is UEFA's trademark: not shipped
    })

teams = []
for t in exp['ka_team']:
    m = t['meta']
    teams.append({
        'title': t['title'], 'slug': t['slug'], 'content': t['content'], 'order': t['order'],
        'country': (t['country'] or [''])[0], 'competition': comp_by_id.get(int(m.get('ka_competition') or 0), ''),
        'short': m.get('ka_short', ''), 'color': m.get('ka_color', ''), 'color2': m.get('ka_color2', ''),
        'founded': m.get('ka_founded', ''), 'stadium': m.get('ka_stadium', ''),
        'ps_name': m.get('ka_ps_name', ''), 'ps_logo': m.get('ka_ps_logo', ''), 'in_menu': m.get('ka_in_menu', '0') == '1',
    })

# Post categories as names (the live export and demo_posts.py agree on these IDs).
out_posts = []
for i, p in enumerate(posts):
    ph = man[i]
    assert ph['alt'] == p['title']
    src = next(o['src'] for c in choices for o in c['o'] if o['id'] == ph['pexels'])
    out_posts.append({
        'title': p['title'], 'excerpt': p['excerpt'], 'content': p['content'], 'hours_ago': p['hours_ago'], 'views': p['views'],
        'categories': [cats[c] for c in p['cats']],
        'photo': {'pexels': ph['pexels'], 'by': ph['by'], 'url': src.split('?')[0] + '?auto=compress&cs=tinysrgb&w=1600'},
    })

demo = {
    'version': 2,
    'countries': exp['countries'],
    'categories': [{'name': c['name'], 'slug': c['slug'], 'default': c['id'] == 1} for c in exp['categories']],
    'competitions': competitions,
    'teams': teams,
    'posts': out_posts,
    'pages': pages,
    'site': {k: v for k, v in json.load(open(os.path.join(HERE, 'site_options.json'))).items() if not k.startswith('_')},
}
json.dump(demo, open(os.path.join(CORE, 'demo.json'), 'w'), ensure_ascii=False, indent=1)
print({k: len(v) for k, v in demo.items() if isinstance(v, list)})

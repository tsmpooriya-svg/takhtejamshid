"""Build a WordPress WXR (eXtended RSS) import file from migration/export/articles.json.

Usage:  python -I -X utf8 migration/scripts/make_wxr.py
Output: migration/export/takht-wordpress.xml

- Joomla intro/full text are joined with <!--more-->.
- Inline style/font markup is removed (except on images) so the theme typography applies.
- Each post keeps `_joomla_id` (for the redirect plugin), `_takht_hits`, `_takht_image`, and the meta description.
- Joomla dates are UTC; WordPress local dates are written for Asia/Tehran (+03:30).
"""
import json, re, html, collections
from datetime import datetime, timedelta
from email.utils import format_datetime
from datetime import timezone

SRC = 'migration/export/articles.json'
CATS = 'migration/export/categories.json'
OUT = 'migration/export/takht-wordpress.xml'
import sys, csv
V2 = '--v2' in sys.argv          # approved category tree + club tags (see apply_plan.py); the v1 file is left untouched
if V2:
    OUT = 'migration/export/takht-wordpress-v2.xml'
    APPLY = {int(r['joomla_id']): r for r in csv.DictReader(open('migration/CATEGORY-APPLY.csv', encoding='utf-8-sig'))}
    TERMS = json.load(open('migration/category-terms.json', encoding='utf-8'))
    TAG_SLUG = {'پرسپولیس': 'persepolis', 'تاج': 'taj', 'استقلال': 'esteghlal', 'پاس': 'pas', 'هما': 'homa', 'عقاب': 'oghab',
                'شاهین': 'shahin', 'دارایی': 'daraei', 'ارتش': 'artesh', 'راه آهن': 'rah-ahan', 'بانک ملی': 'bank-melli',
                'آرارات': 'ararat', 'شهباز': 'shahbaz', 'ملوان': 'malavan', 'ذوب آهن': 'zob-ahan', 'سپاهان': 'sepahan',
                'تراکتور': 'tractor', 'ماشین سازی': 'machine-sazi', 'صنعت نفت': 'sanat-naft', 'ابومسلم': 'aboumoslem',
                'برق شیراز': 'bargh-shiraz', 'برق تهران': 'bargh-tehran', 'آب و برق': 'ab-o-bargh', 'نورد اهواز': 'navard-ahvaz',
                'نیرو اهواز': 'niroo-ahvaz', 'رستاخیز خرمشهر': 'rastakhiz-khorramshahr'}
SITE = 'https://takhtejamshidcup.com'
TEHRAN = timedelta(hours=3, minutes=30)

# Joomla category id -> (new name, new slug). Everything else keeps its name.
RENAME = {78: ('آرشیو', 'archive'), 100: ('آرشیو', 'archive'), 82: ('آرشیو', 'archive'), 9: ('آرشیو', 'archive'),
          99: ('آرشیو', 'archive')}  # "behnam": a one-article category named after a person, not a topic

items = json.load(open(SRC, encoding='utf-8'))
jcats = {c['id']: c for c in json.load(open(CATS, encoding='utf-8'))}


def cdata(s):
    return '<![CDATA[' + (s or '').replace(']]>', ']]]]><![CDATA[>') + ']]>'


def esc(s):
    return html.escape(s or '', quote=False)


def clean_html(h):
    h = re.sub(r'<(/?)font\b[^>]*>', '', h, flags=re.I)
    # drop style/class/dir/lang on everything but <img>
    def strip_attrs(m):
        tag = m.group(1).lower()
        if tag == 'img':
            return m.group(0)
        attrs = re.sub(r'\s(style|class|dir|lang|face|size)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)', '', m.group(2), flags=re.I)
        return f'<{m.group(1)}{attrs}>'
    h = re.sub(r'<([a-zA-Z][a-zA-Z0-9]*)(\s[^>]*)>', strip_attrs, h)
    h = re.sub(r'<span>(.*?)</span>', r'\1', h, flags=re.S)        # now-empty spans
    h = re.sub(r'<span>(.*?)</span>', r'\1', h, flags=re.S)        # nested once more
    h = re.sub(r'(<p>\s*(&nbsp;|\xa0)?\s*</p>\s*)+', '', h)
    return h.strip()


def text_of(h):
    return re.sub(r'\s+', '', html.unescape(re.sub(r'<[^>]+>', '', h)))


def cat_of(it):
    if V2:
        r = APPLY[it['id']]
        return r['wp_category_name'], r['wp_category_slug']
    cid = it['category']['id']
    if cid in RENAME:
        return RENAME[cid]
    c = jcats.get(cid) or {}
    name = (c.get('title') or 'آرشیو').strip().translate(str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹'))
    alias = c.get('alias') or ''
    slug = alias if re.fullmatch(r'[a-z0-9-]+', alias) and not re.fullmatch(r'[0-9-]+', alias) else f'cat-{cid}'
    return name, slug


def wpdate(s):
    d = datetime.strptime(s, '%Y-%m-%d %H:%M:%S')
    return (d + TEHRAN).strftime('%Y-%m-%d %H:%M:%S'), d.strftime('%Y-%m-%d %H:%M:%S'), format_datetime(d.replace(tzinfo=timezone.utc))


cats = {}  # slug -> (name, [joomla ids])
for it in items:
    name, slug = cat_of(it)
    cats.setdefault(slug, (name, set()))[1].add(it['category']['id'])

out = ['<?xml version="1.0" encoding="UTF-8" ?>',
       '<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:wfw="http://wellformedweb.org/CommentAPI/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">',
       '<channel>', '<title>جام تخت جمشید</title>', f'<link>{SITE}</link>', '<language>fa-IR</language>',
       '<wp:wxr_version>1.2</wp:wxr_version>', f'<wp:base_site_url>{SITE}</wp:base_site_url>', f'<wp:base_blog_url>{SITE}</wp:base_blog_url>',
       '<wp:author><wp:author_id>1</wp:author_id><wp:author_login><![CDATA[admin]]></wp:author_login><wp:author_display_name><![CDATA[جام تخت جمشید]]></wp:author_display_name></wp:author>']
if V2:
    order = [t for t in TERMS if not t['parent']] + [t for t in TERMS if t['parent']]      # parents first
    for i, t in enumerate(order, 1):
        metas = ''.join(f'<wp:termmeta><wp:meta_key>_joomla_cat_id</wp:meta_key><wp:meta_value>{j}</wp:meta_value></wp:termmeta>' for j in sorted(t['joomla_cat_ids']))
        out.append(f"<wp:category><wp:term_id>{i}</wp:term_id><wp:category_nicename>{t['slug']}</wp:category_nicename><wp:category_parent>{t['parent']}</wp:category_parent><wp:cat_name>{cdata(t['name'])}</wp:cat_name><wp:category_description>{cdata(t['description'])}</wp:category_description>{metas}</wp:category>")
    used_tags = sorted({x for r in APPLY.values() for x in r['club_tags'].split('|') if x})
    for i, name in enumerate(used_tags, 500):
        out.append(f'<wp:tag><wp:term_id>{i}</wp:term_id><wp:tag_slug>{TAG_SLUG[name]}</wp:tag_slug><wp:tag_name>{cdata(name)}</wp:tag_name></wp:tag>')
    cats = {}
for i, (slug, (name, jids)) in enumerate(sorted(cats.items()), 1):
    metas = ''.join(f'<wp:termmeta><wp:meta_key>_joomla_cat_id</wp:meta_key><wp:meta_value>{j}</wp:meta_value></wp:termmeta>' for j in sorted(jids))
    out.append(f'<wp:category><wp:term_id>{i}</wp:term_id><wp:category_nicename>{slug}</wp:category_nicename><wp:category_parent></wp:category_parent><wp:cat_name>{cdata(name)}</wp:cat_name>{metas}</wp:category>')

stats = collections.Counter()
for it in items:
    intro, full = clean_html(it['intro_html']), clean_html(it['full_html'])
    body = intro + ('\n<!--more-->\n' + full if full else '')
    # safety: cleaning must never remove visible text
    assert text_of(body.replace('<!--more-->', '')) == text_of(it['intro_html'] + it['full_html']), it['id']
    local, gmt, rfc = wpdate(it['created'])
    name, slug = cat_of(it)
    status = 'publish' if it['status'] == 'publish' else 'draft'
    image = it['images'].get('image_intro') or it['images'].get('image_fulltext') or ''
    meta = {'_joomla_id': it['id'], '_takht_hits': it['hits'] or 0}
    if image:
        meta['_takht_image'] = image
    if (it.get('meta_description') or '').strip():
        meta['_takht_meta_description'] = it['meta_description'].strip()
    if it.get('date_note'):
        meta['_takht_date_note'] = it['date_note']
    metas = ''.join(f'<wp:postmeta><wp:meta_key>{k}</wp:meta_key><wp:meta_value>{cdata(str(v))}</wp:meta_value></wp:postmeta>' for k, v in meta.items())
    out.append(
        '<item>'
        f'<title>{cdata(it["title"])}</title>'
        f'<link>{SITE}/?joomla_id={it["id"]}</link>'
        f'<pubDate>{rfc}</pubDate>'
        '<dc:creator><![CDATA[admin]]></dc:creator>'
        f'<guid isPermaLink="false">{SITE}/joomla/{it["id"]}</guid>'
        '<description></description>'
        f'<content:encoded>{cdata(body)}</content:encoded>'
        '<excerpt:encoded><![CDATA[]]></excerpt:encoded>'
        f'<wp:post_date>{cdata(local)}</wp:post_date><wp:post_date_gmt>{cdata(gmt)}</wp:post_date_gmt>'
        '<wp:comment_status>closed</wp:comment_status><wp:ping_status>closed</wp:ping_status>'
        '<wp:post_name></wp:post_name>'
        f'<wp:status>{status}</wp:status><wp:post_parent>0</wp:post_parent><wp:menu_order>0</wp:menu_order>'
        '<wp:post_type>post</wp:post_type><wp:post_password></wp:post_password>'
        f'<wp:is_sticky>0</wp:is_sticky>'
        f'<category domain="category" nicename="{slug}">{cdata(name)}</category>'
        + (''.join(f'<category domain="post_tag" nicename="{TAG_SLUG[x]}">{cdata(x)}</category>' for x in APPLY[it['id']]['club_tags'].split('|') if x) if V2 else '') +
        f'{metas}'
        '</item>')
    stats[status] += 1

out += ['</channel>', '</rss>']
open(OUT, 'w', encoding='utf-8').write('\n'.join(out))
print('posts:', sum(stats.values()), dict(stats), '| categories:', len(cats))
print('wrote', OUT)

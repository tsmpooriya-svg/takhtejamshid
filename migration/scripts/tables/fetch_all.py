"""Downloads every published article (rendered HTML, public REST) into all-posts.json."""
import json, urllib.request, time
out, page = [], 1
while True:
    url = f'https://takhtejamshidcup.com/wp-json/wp/v2/posts?per_page=50&page={page}&_fields=id,slug,link,title,content'
    req = urllib.request.Request(url, headers={'User-Agent': 'takht-scan/1.0'})
    try:
        with urllib.request.urlopen(req, timeout=90) as r:
            data = json.loads(r.read().decode('utf-8'))
            total = int(r.headers.get('X-WP-TotalPages', '1'))
    except urllib.error.HTTPError as e:
        if e.code == 400:
            break
        raise
    out += [{'id': d['id'], 'slug': d['slug'], 'link': d['link'], 'title': d['title']['rendered'], 'html': d['content']['rendered']} for d in data]
    print(page, total, len(out), flush=True)
    if page >= total:
        break
    page += 1
    time.sleep(0.5)
json.dump(out, open('all-posts.json', 'w', encoding='utf-8'), ensure_ascii=False)
print('done', len(out))

import json,re,os,collections,sys
D='migration/data'; root='homedir/public_html'
c=json.load(open(f'{D}/content.json',encoding='utf-8'))
cats={x['id']:x for x in json.load(open(f'{D}/categories.json',encoding='utf-8'))}
k2=json.load(open(f'{D}/k2_items.json',encoding='utf-8'))
print('state:',collections.Counter(x['state'] for x in c))
print('ids unique:',len({x['id'] for x in c}), 'max id', max(x['id'] for x in c))
print('lang:',collections.Counter(x['language'] for x in c))
print('k2 published/trash:',collections.Counter((x['published'],x['trash']) for x in k2))
cc=collections.Counter(x['catid'] for x in c)
print('top categories:')
for cid,n in cc.most_common(15): print(f'  {n:5} {cid} {cats.get(cid,{}).get("path")} | {cats.get(cid,{}).get("title")}')
# mojibake: typical double-encoded persian shows Ø/Ù/Ú chars
moj=[x['id'] for x in c if re.search('[ØÙÚÛ][\x80-\xbf]',(x['title'] or '')+(x['introtext'] or ''))]
fa=sum(1 for x in c if re.search('[\u0600-\u06ff]',x['title'] or ''))
print('titles with persian:',fa,'mojibake suspects:',len(moj),moj[:10])
print('sample titles:',[x['title'] for x in c[-3:]])
# images
refs=collections.Counter(); missing=set(); ext=collections.Counter()
for x in c+k2:
    html=(x['introtext'] or '')+(x['fulltext'] or '')
    imgs=re.findall(r'<img[^>]+src=["\']([^"\']+)',html,re.I)
    if x.get('images'):
        try:
            for k,v in json.loads(x['images']).items():
                if k in('image_intro','image_fulltext') and v: imgs.append(v)
        except Exception: pass
    for s in imgs:
        s2=re.sub(r'^https?://(www\.)?takhtejamshidcup\.(com|net)/','',s).lstrip('/')
        if s2.startswith('http'): ext[re.sub(r'^https?://([^/]+).*',r'\1',s2)]+=1; continue
        from urllib.parse import unquote
        p=os.path.join(root,unquote(s2).split('?')[0])
        refs[s2]+=1
        if not os.path.exists(p): missing.add(s2)
print('local image refs:',len(refs),'missing files:',len(missing)); print(' sample missing:',list(missing)[:8])
print('external image hosts:',ext.most_common(8))
# K2 images live in media/k2/items/cache/<md5(Image+id)>_XL.jpg
import hashlib
k2img=sum(os.path.exists(f'{root}/media/k2/items/src/{hashlib.md5(("Image"+str(x["id"])).encode()).hexdigest()}.jpg') for x in k2)
print('k2 items with main image:',k2img)
json.dump(sorted(missing),open('migration/missing_images.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)

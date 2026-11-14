// Data access + search helpers
const BASE = 'content/';
let _index, _gallery, _stats;
export const loadIndex = () => (_index ??= fetch(BASE + 'index.json').then(r => r.json()));
export const loadGallery = () => (_gallery ??= fetch(BASE + 'gallery.json').then(r => r.json()));
export const loadStats = () => (_stats ??= fetch(BASE + 'stats.json').then(r => r.json()));

const _arts = new Map();
export function loadArticle(id) {
  if (!_arts.has(id)) {
    _arts.set(id, fetch(BASE + 'articles/' + id + '.json').then(r => {
      if (!r.ok) throw new Error('article not found: ' + id);
      return r.json();
    }));
  }
  return _arts.get(id);
}

// Persian-aware normalization for search
export function norm(s) {
  return (s == null ? '' : String(s)).toLowerCase()
    .replace(/ي/g, 'ی').replace(/ك/g, 'ک')
    .replace(/\u200c/g, ' ')
    .replace(/[\u064B-\u0652\u0670]/g, '')
    .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه')
    .replace(/[۰-۹]/g, d => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
    .replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
    .replace(/[^\w\u0600-\u06FF\s]/g, ' ')
    .replace(/\s+/g, ' ').trim();
}

export function searchIndex(items, q, limit = 40) {
  const nq = norm(q);
  if (!nq) return [];
  const terms = nq.split(' ').filter(Boolean);
  const scored = [];
  for (const it of items) {
    if (it.demo) continue;
    if (it._s === undefined) it._s = norm(it.title + ' ' + (it.excerpt || '') + ' ' + (it.catName || ''));
    const hay = it._s;
    let ok = true, score = 0;
    for (const t of terms) {
      const i = hay.indexOf(t);
      if (i < 0) { ok = false; break; }
      score += (norm(it.title).includes(t) ? 10 : 0) + (i < 40 ? 3 : 1);
    }
    if (ok) scored.push([score + (it.hits || 0) / 100000, it]);
  }
  scored.sort((a, b) => b[0] - a[0]);
  return scored.slice(0, limit).map(x => x[1]);
}

export const GROUPS = {
  all: 'همه', matches: 'مسابقات', scorers: 'آقای گل', archive: 'آرشیو', k2: 'مجله', slider: 'اسلایدر'
};
export function groupLabel(g) { return GROUPS[g] || g; }
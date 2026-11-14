// View renderers
import { loadIndex, loadGallery, loadArticle, searchIndex, norm, groupLabel } from './data.js';
import { $, $$, faNum, escapeHtml, debounce, observeReveals, openLightbox, toast, ICONS } from './ui.js';

const CUP = ICONS.cup;
const PAGE = 24, GPAGE = 60;

/* ---------- shared bits ---------- */
function cardHTML(it) {
  const thumb = it.thumb
    ? `<img src="${it.thumb}" alt="${escapeHtml(it.title)}" loading="lazy">`
    : `<div class="card-noimg">${CUP}</div>`;
  return `<a class="card reveal" href="#/article/${it.id}">
    <div class="card-thumb">${thumb}<span class="tag ${it.group}">${groupLabel(it.group)}</span>${it.imgCount ? `<span class="imgcount">${ICONS.image} ${faNum(it.imgCount)}</span>` : ''}</div>
    <div class="card-body">
      <h3 class="card-title">${escapeHtml(it.title)}</h3>
      ${it.excerpt ? `<p class="card-excerpt">${escapeHtml(it.excerpt)}</p>` : ''}
      <div class="card-meta"><span>${it.fa || '—'}</span><span class="hits">${ICONS.eye} ${faNum(it.hits)}</span></div>
    </div></a>`;
}
const LEGEND_NAMES = ['حسن روشن', 'غفور جهانی', 'علی پروین', 'پرویز دهداری', 'همایون بهزادی', 'صفر ایرانپاک', 'ناصر حجازی', 'علی دایی', 'مهدی مهدوی کیا', 'یحیی گل محمدی', 'مارادونا', 'یوهان کرایف', 'روماریو', { m: 'Rivellino', n: 'ریولینو' }, 'محمدرضا عادلخانی', 'محمد نصیری', 'حسین کلانی', 'جعفر کاشانی'];
function pickLegends(index) {
  const out = [], used = new Set();
  for (const entry of LEGEND_NAMES) {
    const match = typeof entry === 'string' ? entry : entry.m;
    const name = typeof entry === 'string' ? entry : entry.n;
    const nn = norm(match);
    const it = index.find(x => !x.demo && x.thumb && !used.has(x.id) && norm(x.title).includes(nn));
    if (it) { out.push({ it, name }); used.add(it.id); }
  }
  return out;
}
function legendHTML({ it, name }) {
  return `<a class="legend-card reveal" href="#/article/${it.id}">
    <img src="${it.thumb}" alt="${escapeHtml(name)}" loading="lazy">
    <span class="legend-name"><b>${escapeHtml(name)}</b><span>${escapeHtml(it.catName || '')}</span></span></a>`;
}
function seasonData(index) {
  return [1352, 1353, 1354, 1355, 1356, 1357].map(y => {
    const items = index.filter(it => !it.demo && it.group === 'matches' && it.matchYear === y);
    return { y, count: items.length, thumb: items.find(i => i.thumb)?.thumb || null };
  });
}
function seasonHTML(s) {
  return `<a class="season-card reveal" href="#/season/${s.y}">
    ${s.thumb ? `<img src="${s.thumb}" alt="فصل ${s.y}" loading="lazy">` : ''}
    <span class="corner">فصل</span>
    <span class="season-body"><span class="season-year">${faNum(s.y)}</span><span class="season-label">جام تخت جمشید</span><span class="season-count">${faNum(s.count)} گزارش</span></span></a>`;
}
function photoHTML(g, i) {
  return `<figure data-i="${i}"><img src="${g.src}" alt="${escapeHtml(g.caption || '')}" loading="lazy"><span class="zoom">${ICONS.maximize}</span>${g.caption ? `<figcaption>${escapeHtml(g.caption)}</figcaption>` : ''}</figure>`;
}

/* ---------- HOME ---------- */
export async function renderHome() {
  const [index, gallery] = await Promise.all([loadIndex(), loadGallery()]);
  // hero plates: prefer slider/featured images
  const featured = index.filter(it => it.thumb && (it.group === 'slider' || it.group === 'matches')).slice(0, 3);
  const plates = $$('#heroArt .plate img');
  const picks = (featured.length >= 3 ? featured : index.filter(it => it.thumb).slice(0, 3));
  plates.forEach((img, i) => { if (picks[i]) { img.src = picks[i].thumb; img.alt = picks[i].title; } });

  $('#seasonsGrid').innerHTML = seasonData(index).map(seasonHTML).join('');
  const legends = pickLegends(index);
  $('#legendsRow').innerHTML = legends.slice(0, 6).map(legendHTML).join('');
  $('#homeCards').innerHTML = index.filter(it => !it.demo).slice(0, 8).map(cardHTML).join('');
  const wall = gallery.filter(g => g.caption).slice(0, 18);
  const wallAll = gallery.filter(g => g.caption);
  $('#homeWall').innerHTML = wall.map((g, i) => photoHTML(g, i)).join('');
  $('#homeWall').addEventListener('click', e => {
    const f = e.target.closest('figure'); if (!f) return;
    openLightbox(wallAll, wallAll.findIndex(x => x.src === wall[+f.dataset.i].src));
  });
  observeReveals($('#home'));
}

/* ---------- ARCHIVE ---------- */
function filterSort(index, st) {
  let arr = index.filter(it => !it.demo);
  if (st.group && st.group !== 'all') arr = arr.filter(it => it.group === st.group);
  if (st.year) arr = arr.filter(it => String(it.matchYear) === String(st.year) || String(it.gy) === String(st.year));
  if (st.q && st.q.trim()) { const ids = new Set(searchIndex(arr, st.q, 1e6).map(x => x.id)); arr = arr.filter(it => ids.has(it.id)); }
  if (st.sort === 'hits') arr.sort((a, b) => (b.hits || 0) - (a.hits || 0));
  else if (st.sort === 'title') arr.sort((a, b) => a.title.localeCompare(b.title, 'fa'));
  else arr.sort((a, b) => (b.ts || 0) - (a.ts || 0));
  return arr;
}
export async function renderArchive(container, opts = {}) {
  const index = await loadIndex();
  const st = { q: opts.q || '', group: opts.group || 'all', year: opts.year || '', sort: opts.sort || 'newest', page: 1 };
  const fixedYear = !!opts.year;
  const title = opts.title || 'آرشیو کامل';
  const desc = opts.desc || 'همهٔ مقاله‌ها، گزارش‌ها و مصاحبه‌های جام تخت جمشید؛ با جستجو، فیلتر و مرتب‌سازی';
  container.innerHTML = `
    <div class="view-head">
      <div class="breadcrumb"><a href="#/">خانه</a><span class="sep">/</span><span>${escapeHtml(title)}</span></div>
      <h1 class="view-title">${escapeHtml(title)}</h1>
      <p class="view-desc">${escapeHtml(desc)}</p>
    </div>
    <div class="toolbar">
      <label class="search-field">${searchIcon()}<input type="search" id="arqQ" placeholder="جستجو در عنوان و خلاصه" value="${escapeHtml(st.q)}" autocomplete="off"></label>
      ${fixedYear ? '' : `<div class="filter-chips" id="arqChips">
        ${['all', 'matches', 'scorers', 'archive'].map(g => `<button class="chip${st.group === g ? ' active' : ''}" data-g="${g}">${groupLabel(g)}</button>`).join('')}
      </div>`}
      <div class="select-wrap"><select id="arqSort">
        <option value="newest">جدیدترین</option><option value="hits">پربازدیدترین</option><option value="title">الفبایی</option>
      </select></div>
    </div>
    <div class="result-bar"><span id="arqCount"></span><span id="arqActive"></span></div>
    <div class="cards-grid" id="arqGrid"></div>
    <div class="load-more" id="arqMore"></div>`;
  $('#arqSort', container).value = st.sort;

  const grid = $('#arqGrid', container), more = $('#arqMore', container);
  function draw() {
    const arr = filterSort(index, st);
    const shown = arr.slice(0, st.page * PAGE);
    $('#arqCount', container).innerHTML = `<b>${faNum(arr.length)}</b> مورد یافت شد`;
    $('#arqActive', container).textContent = st.q ? `جستجو: «${st.q}»` : '';
    grid.innerHTML = shown.length ? shown.map(cardHTML).join('') : emptyHTML('چیزی یافت نشد', 'عبارت دیگری را امتحان کنید یا فیلترها را بردارید.');
    more.innerHTML = shown.length < arr.length ? `<button class="btn btn-ghost" id="arqLoad">نمایش بیشتر (${faNum(arr.length - shown.length)} مورد دیگر)</button>` : '';
    $('#arqLoad', container)?.addEventListener('click', () => { st.page++; draw(); });
    observeReveals(grid);
  }
  $('#arqQ', container).addEventListener('input', debounce(e => { st.q = e.target.value; st.page = 1; draw(); }, 200));
  $('#arqChips', container)?.addEventListener('click', e => {
    const b = e.target.closest('.chip'); if (!b) return;
    st.group = b.dataset.g; st.page = 1;
    $$('#arqChips .chip', container).forEach(c => c.classList.toggle('active', c === b));
    draw();
  });
  $('#arqSort', container).addEventListener('change', e => { st.sort = e.target.value; st.page = 1; draw(); });
  draw();
}
function searchIcon() { return `<svg viewBox="0 0 24 24" width="18" height="18"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>`; }
function emptyHTML(h, p) { return `<div class="empty" style="grid-column:1/-1">${CUP}<h3>${escapeHtml(h)}</h3><p>${escapeHtml(p)}</p></div>`; }

/* ---------- ARTICLE ---------- */
// The lead image is shown once as .article-hero; bodies also embed that same
// file as their first image. Drop only that top duplicate for display — the
// stored article body, captions and data files are never modified (captions
// remain available through the lightbox). Images that appear after body text
// (e.g. mid-article galleries) are left untouched.
function stripHeroFromBody(bodyHtml, thumb) {
  if (!thumb || !bodyHtml) return bodyHtml || '';
  const base = s => String(s).split('/').pop().split('?')[0].split('#')[0];
  const target = base(thumb);
  const clean = s => s.replace(/[\s\u00a0\u200c]/g, '');
  const doc = new DOMParser().parseFromString(`<div id="__art">${bodyHtml}</div>`, 'text/html');
  const root = doc.getElementById('__art');
  const firstImg = root.querySelector('img');
  if (!firstImg || base(firstImg.getAttribute('src') || '') !== target) return bodyHtml;
  const range = doc.createRange();
  range.setStart(root, 0); range.setEndBefore(firstImg);
  if (clean(range.toString())) return bodyHtml; // not a top-of-article duplicate
  const wrap = firstImg.parentElement;
  firstImg.remove();
  if (wrap && wrap.tagName === 'FIGURE') {
    const gal = wrap.parentElement;
    wrap.remove();
    if (gal && gal.classList.contains('art-gallery') && !gal.querySelector('figure')) gal.remove();
  } else {
    let el = wrap;
    while (el && el !== root) {
      if (el.querySelector('img,figure,video,iframe,hr,table') || clean(el.textContent)) break;
      const up = el.parentElement; el.remove(); el = up;
    }
  }
  return root.innerHTML;
}
export async function renderArticle(container, id) {
  container.innerHTML = `<div class="empty">${CUP}<h3>در حال بارگذاری…</h3></div>`;
  let a;
  try { a = await loadArticle(id); }
  catch { container.innerHTML = `<div class="empty">${CUP}<h3>مقاله یافت نشد</h3><p>این مقاله در آرشیو موجود نیست.</p><a class="btn btn-ghost" href="#/archive" style="margin-top:16px">بازگشت به آرشیو</a></div>`; return; }
  document.title = a.title + ' | جام تخت جمشید';
  const index = await loadIndex();
  const list = index.filter(it => !it.demo);
  const pos = list.findIndex(it => String(it.id) === String(id));
  const prev = pos > 0 ? list[pos - 1] : null;
  const next = pos >= 0 && pos < list.length - 1 ? list[pos + 1] : null;
  const related = index.filter(it => !it.demo && it.group === a.group && String(it.id) !== String(id)).slice(0, 4);
  const hero = a.thumb ? `<figure class="article-hero" data-hero><img src="${a.thumb}" alt="${escapeHtml(a.title)}"></figure>` : '';
  const bodyHtml = stripHeroFromBody(a.body, a.thumb) || '<p>متنی موجود نیست.</p>';
  container.innerHTML = `
    <article class="article">
      <div class="article-head">
        <div class="breadcrumb" style="justify-content:center"><a href="#/">خانه</a><span class="sep">/</span><a href="#/archive">آرشیو</a><span class="sep">/</span><span>${escapeHtml(a.catName || '')}</span></div>
        <h1 class="article-title">${escapeHtml(a.title)}</h1>
        <div class="article-meta">
          ${a.fa ? `<span>${ICONS.calendar} ${a.fa}</span>` : ''}
          <span>${ICONS.eye} ${faNum(a.hits)} بازدید</span>
          ${a.imgCount ? `<span>${ICONS.image} ${faNum(a.imgCount)} عکس</span>` : ''}
          <span class="tag ${a.group}">${groupLabel(a.group)}</span>
        </div>
      </div>
      ${hero}
      <div class="article-body" id="artBody">${bodyHtml}</div>
      <div class="article-foot">
        <div class="article-nav">
          ${prev ? `<a href="#/article/${prev.id}" class="prev"><small>→ مقالهٔ پیشین</small><b>${escapeHtml(prev.title)}</b></a>` : '<span></span>'}
          ${next ? `<a href="#/article/${next.id}" class="next"><small>مقالهٔ بعدی ←</small><b>${escapeHtml(next.title)}</b></a>` : '<span></span>'}
        </div>
        ${related.length ? `<h3 class="related-title">مرتبط</h3><div class="cards-grid">${related.map(cardHTML).join('')}</div>` : ''}
      </div>
    </article>`;
  // lightbox wiring
  const imgs = (a.images || []).filter(i => i.src && !i.external).map(i => ({ src: i.src, caption: i.caption, articleId: a.id }));
  const openBySrc = src => { const i = imgs.findIndex(x => x.src === src); if (i >= 0) openLightbox(imgs, i); else if (imgs.length) openLightbox(imgs, 0); };
  $('#artBody', container).addEventListener('click', e => { const im = e.target.closest('img'); if (im && im.src) openBySrc(im.getAttribute('src')); });
  $('[data-hero]', container)?.addEventListener('click', () => { if (imgs.length) openLightbox(imgs, 0); });
  observeReveals(container);
  window.scrollTo({ top: 0 });
}

/* ---------- GALLERY ---------- */
export async function renderGallery(container) {
  const gallery = await loadGallery();
  const st = { q: '', capOnly: false, page: 1 };
  container.innerHTML = `
    <div class="view-head">
      <div class="breadcrumb"><a href="#/">خانه</a><span class="sep">/</span><span>گالری</span></div>
      <h1 class="view-title">گالری تصاویر</h1>
      <p class="view-desc">${faNum(gallery.length)} عکس کمیاب از فوتبال ایران؛ روی هر عکس بزنید تا بزرگ‌نمایی شود</p>
    </div>
    <div class="gallery-tools">
      <label class="search-field">${searchIcon()}<input type="search" id="galQ" placeholder="جستجو در توضیح عکس‌ها" autocomplete="off"></label>
      <button class="chip" id="galCap">فقط عکس‌های دارای توضیح</button>
    </div>
    <div class="result-bar"><span id="galCount"></span></div>
    <div class="photo-wall" id="galWall"></div>
    <div class="load-more" id="galMore"></div>`;
  const wall = $('#galWall', container), more = $('#galMore', container);
  let filtered = gallery;
  function apply() {
    const nq = norm(st.q);
    filtered = gallery.filter(g => (!st.capOnly || g.caption) && (!nq || norm(g.caption).includes(nq)));
    st.page = 1; draw();
  }
  function draw() {
    const shown = filtered.slice(0, st.page * GPAGE);
    $('#galCount', container).innerHTML = `<b>${faNum(filtered.length)}</b> عکس`;
    wall.innerHTML = shown.length ? shown.map((g, i) => photoHTML(g, i)).join('') : emptyHTML('عکسی یافت نشد', 'عبارت دیگری را جستجو کنید.');
    more.innerHTML = shown.length < filtered.length ? `<button class="btn btn-ghost" id="galLoad">نمایش بیشتر</button>` : '';
    $('#galLoad', container)?.addEventListener('click', () => { st.page++; draw(); });
  }
  wall.addEventListener('click', e => { const f = e.target.closest('figure'); if (!f) return; openLightbox(filtered, +f.dataset.i); });
  $('#galQ', container).addEventListener('input', debounce(e => { st.q = e.target.value; apply(); }, 200));
  $('#galCap', container).addEventListener('click', e => { st.capOnly = !st.capOnly; e.target.classList.toggle('active', st.capOnly); apply(); });
  apply();
}

/* ---------- SEASONS OVERVIEW ---------- */
export async function renderSeasons(container) {
  const index = await loadIndex();
  const seasons = seasonData(index);
  const scorers = index.filter(it => it.group === 'scorers' && !it.demo);
  container.innerHTML = `
    <div class="view-head">
      <div class="breadcrumb"><a href="#/">خانه</a><span class="sep">/</span><span>فصل‌ها</span></div>
      <h1 class="view-title">فصل‌های جام تخت جمشید</h1>
      <p class="view-desc">شش فصل لیگ سراسری فوتبال ایران، از ۱۳۵۲ تا ۱۳۵۷. هر فصل شامل گزارش بازی‌ها و جدول آقای گل‌هاست</p>
    </div>
    <div class="seasons-grid" style="grid-template-columns:repeat(3,1fr)">${seasons.map(seasonHTML).join('')}</div>
    <div class="section-head" style="margin-top:56px"><div><span class="kicker">گلزنان برتر</span><h2 class="section-title">آقای گل‌های هر فصل</h2></div></div>
    <div class="cards-grid">${scorers.map(cardHTML).join('')}</div>`;
  observeReveals(container);
}

/* ---------- LEGENDS ---------- */
export async function renderLegends(container) {
  const index = await loadIndex();
  const legends = pickLegends(index);
  container.innerHTML = `
    <div class="view-head">
      <div class="breadcrumb"><a href="#/">خانه</a><span class="sep">/</span><span>افسانه‌ها</span></div>
      <h1 class="view-title">افسانه‌ها و چهره‌ها</h1>
      <p class="view-desc">بازیکنان، مربیان و ستارگانی که تاریخ فوتبال ایران را ساختند. روی هر چهره بزنید تا روایتش را بخوانید</p>
    </div>
    <div class="legends-row" style="grid-template-columns:repeat(5,1fr)">${legends.map(legendHTML).join('')}</div>`;
  observeReveals(container);
}

/* ---------- ABOUT ---------- */
export async function renderAbout(container) {
  const stats = await (await import('./data.js')).loadStats();
  container.innerHTML = `
    <div class="view-head">
      <div class="breadcrumb"><a href="#/">خانه</a><span class="sep">/</span><span>درباره</span></div>
      <h1 class="view-title">دربارهٔ جام تخت جمشید</h1>
    </div>
    <div class="article" style="max-width:860px">
      <div class="article-body">
        <p><b>جام تخت جمشید</b> نام لیگ برتر فوتبال ایران در سال‌های ۱۳۵۲ تا ۱۳۵۷ (۱۹۷۳–۱۹۷۸ میلادی) بود؛ نخستین لیگ سراسری و منظم فوتبال کشور که نامش را از تخت جمشید، پایتخت آیینی هخامنشیان، گرفته بود. این جام پیش از انقلاب و پیش از شکل‌گیری لیگ آزادگان، مهم‌ترین آوردگاه فوتبال ایران به شمار می‌رفت.</p>
        <p>در این شش فصل، باشگاه‌هایی چون <b>تاج (استقلال)</b>، <b>پرسپولیس</b>، شاهین، عقاب، راه‌آهن، ملوان، پاس، آرارات، هما، ابومسلم، تراکتورسازی، ذوب‌آهن، بانک ملی و دارایی به رقابت می‌پرداختند و ورزشگاه‌های امجدیه و آزادی میزبان دیدارهای ماندگار بودند.</p>
        <p>ستارگانی مانند حسن روشن، غفور جهانی، علی پروین، پرویز دهداری، همایون بهزادی، صفر ایرانپاک، ناصر حجازی، جعفر کاشانی و حسین کلانی در این دوران درخشیدند و نسل طلایی فوتبال ایران را رقم زدند.</p>
        <hr class="art-sep">
        <h2>این آرشیو</h2>
        <p>این آرشیو، مجموعهٔ کاملی از گزارش‌ها، مصاحبه‌ها و تصاویر جام تخت جمشید را در خود جای داده است:</p>
        <ul>
          <li><b>${faNum(stats.articles)}</b> مقاله و گزارش بازی</li>
          <li><b>${faNum(stats.galleryImages)}</b> عکس کمیاب، همراه با ${faNum(stats.captions)} توضیح اصلی</li>
          <li>گزارش شش فصل مسابقات و جدول آقای گل‌های هر سال</li>
        </ul>
        <p>همهٔ مقاله‌ها، تصاویر و توضیح‌ها برای مرور آسان دسته‌بندی شده‌اند تا این گنجینهٔ تاریخی فوتبال ایران در دسترس بماند.</p>
      </div>
      <div class="hero-stats" style="margin-top:36px">
        <div class="stat"><b>${faNum(stats.articles)}</b><span>مقاله</span></div>
        <div class="stat"><b>${faNum(stats.galleryImages)}</b><span>عکس</span></div>
        <div class="stat"><b>${faNum(6)}</b><span>فصل</span></div>
        <div class="stat"><b>${faNum(stats.captions)}</b><span>توضیح عکس</span></div>
      </div>
    </div>`;
  observeReveals(container);
}
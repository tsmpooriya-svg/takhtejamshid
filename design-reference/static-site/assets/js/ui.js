// UI infrastructure: nav, mobile menu, search, lightbox, reveals, misc
import { loadIndex, searchIndex, norm } from './data.js';

export const $ = (s, r = document) => r.querySelector(s);
export const $$ = (s, r = document) => [...r.querySelectorAll(s)];
export const faNum = n => Number(n || 0).toLocaleString('fa-IR');
export const escapeHtml = s => (s == null ? '' : String(s)).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
export function debounce(fn, ms = 180) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; }

/* ---------- line icons (one set, 1.5 stroke) ---------- */
const ic = (body, vb = '0 0 24 24', size = 16) => `<svg viewBox="${vb}" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${body}</svg>`;
export const ICONS = {
  image: ic('<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m4 17 4.5-4.5 3 3L16 11l4 4"/>'),
  eye: ic('<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>'),
  calendar: ic('<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 9h18M8 3v4M16 3v4"/>'),
  maximize: ic('<path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/>'),
  cup: ic('<path d="M10 7h12v3a6 6 0 0 1-12 0V7Z"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z"/>', '0 0 32 32', 46),
};

/* ---------- reveals ---------- */
let io;
export function observeReveals(root = document) {
  if (!io) {
    io = new IntersectionObserver((entries) => {
      for (const e of entries) if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
  }
  $$('.reveal:not(.in)', root).forEach(el => io.observe(el));
}

/* ---------- count up ---------- */
let counted = false;
export function runCountUp() {
  if (counted) return; counted = true;
  $$('[data-count]').forEach(el => {
    const target = +el.dataset.count; const dur = 900; const t0 = performance.now();
    const step = now => {
      const p = Math.min(1, (now - t0) / dur);
      const eased = 1 - Math.pow(1 - p, 3);
      el.textContent = faNum(Math.round(target * eased));
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  });
}

/* ---------- nav ---------- */
export function setActiveNav(name) {
  $$('[data-nav]').forEach(a => a.classList.toggle('active', a.dataset.nav === name));
}
function blurInside(el) { const a = document.activeElement; if (a && el.contains(a) && a.blur) a.blur(); }
export function closeMobileMenu() {
  const m = $('#mobileMenu'); blurInside(m); m.inert = true;
  m.classList.remove('open');
  m.setAttribute('aria-hidden', 'true');
  $('#menuToggle').setAttribute('aria-expanded', 'false');
  document.body.style.overflow = '';
}

/* ---------- toast ---------- */
let toastT;
export function toast(msg) {
  const t = $('#toast'); t.textContent = msg; t.classList.add('show');
  clearTimeout(toastT); toastT = setTimeout(() => t.classList.remove('show'), 2600);
}

/* ---------- lightbox ---------- */
let lbList = [], lbIndex = 0;
export function openLightbox(list, index = 0) {
  if (!list || !list.length) return;
  lbList = list; lbIndex = index; renderLb();
  const lb = $('#lightbox'); lb.inert = false; lb.classList.add('open'); lb.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
}
function renderLb() {
  const it = lbList[lbIndex]; if (!it) return;
  const img = $('#lbImg'); img.src = it.src; img.alt = it.caption || '';
  const cap = $('#lbCap');
  let html = escapeHtml(it.caption || '');
  if (it.articleId != null) html += (html ? ' · ' : '') + `<a href="#/article/${it.articleId}" data-lb-link>مشاهدهٔ مقاله ←</a>`;
  cap.innerHTML = html || 'بدون توضیح';
  $('#lbCount').textContent = `${faNum(lbIndex + 1)} / ${faNum(lbList.length)}`;
}
export function closeLightbox() {
  const lb = $('#lightbox'); blurInside(lb); lb.inert = true;
  lb.classList.remove('open'); lb.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
}
const lbMove = d => { lbIndex = (lbIndex + d + lbList.length) % lbList.length; renderLb(); };

/* ---------- search overlay ---------- */
let searchSel = -1, searchItems = [];
export function openSearch() {
  const o = $('#searchOverlay'); o.inert = false; o.classList.add('open'); o.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
  setTimeout(() => $('#searchInput').focus(), 60);
}
function closeSearch() {
  const o = $('#searchOverlay'); blurInside(o); o.inert = true;
  o.classList.remove('open'); o.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
}
function highlight(title, q) {
  const nt = norm(title); const terms = norm(q).split(' ').filter(Boolean);
  let out = escapeHtml(title);
  // simple highlight on normalized match positions is complex; highlight whole terms occurrences
  for (const t of terms) {
    if (t.length < 2) continue;
    const re = new RegExp('(' + t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    out = out.replace(re, '<mark>$1</mark>');
  }
  return out;
}
async function runSearch(q) {
  const meta = $('#searchMeta'), box = $('#searchResults');
  if (!q.trim()) { meta.textContent = 'برای جستجو تایپ کنید'; box.innerHTML = ''; searchItems = []; return; }
  const idx = await loadIndex();
  searchItems = searchIndex(idx, q, 40); searchSel = searchItems.length ? 0 : -1;
  meta.textContent = searchItems.length ? `${faNum(searchItems.length)} نتیجه برای «${q}»` : `نتیجه‌ای برای «${q}» یافت نشد`;
  box.innerHTML = searchItems.map((it, i) => `
    <div class="search-item${i === searchSel ? ' sel' : ''}" data-id="${it.id}" data-i="${i}">
      ${it.thumb ? `<img src="${it.thumb}" alt="" loading="lazy">` : `<div class="si-noimg">${ICONS.cup}</div>`}
      <div><b>${highlight(it.title, q)}</b><small>${escapeHtml(it.catName || '')}${it.fa ? ' · ' + it.fa : ''}</small></div>
    </div>`).join('');
}
function moveSel(d) {
  if (!searchItems.length) return;
  searchSel = (searchSel + d + searchItems.length) % searchItems.length;
  $$('.search-item').forEach((el, i) => el.classList.toggle('sel', i === searchSel));
  $$('.search-item')[searchSel]?.scrollIntoView({ block: 'nearest' });
}
function goSel() {
  const it = searchItems[searchSel] || searchItems[0];
  if (it) { closeSearch(); location.hash = '#/article/' + it.id; }
}

/* ---------- init ---------- */
export function initUI() {
  $$('[data-fa]').forEach(el => { el.textContent = faNum(+el.dataset.fa); });
  $$('[data-fa-plain]').forEach(el => { el.textContent = faNum(+el.dataset.faPlain).replace(/\u066C/g, ''); });
  ['#mobileMenu', '#searchOverlay', '#lightbox'].forEach(s => { const el = $(s); if (el) el.inert = true; });
  const nav = $('#nav');
  const onScroll = () => {
    nav.classList.toggle('scrolled', window.scrollY > 24);
    $('#toTop').classList.toggle('show', window.scrollY > 700);
  };
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  $('#menuToggle').addEventListener('click', () => {
    const m = $('#mobileMenu'); const open = m.classList.toggle('open');
    m.inert = !open;
    m.setAttribute('aria-hidden', String(!open));
    $('#menuToggle').setAttribute('aria-expanded', String(open));
    document.body.style.overflow = open ? 'hidden' : '';
  });
  $$('#mobileMenu a').forEach(a => a.addEventListener('click', closeMobileMenu));
  $('#mmSearch').addEventListener('click', () => { closeMobileMenu(); openSearch(); });
  const mqDesktop = window.matchMedia('(min-width:901px)');
  const closeOnDesktop = () => { if (mqDesktop.matches) closeMobileMenu(); };
  if (mqDesktop.addEventListener) mqDesktop.addEventListener('change', closeOnDesktop);
  else mqDesktop.addListener(closeOnDesktop);

  $('#toTop').addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

  // search
  $('#searchBtn').addEventListener('click', openSearch);
  $('#searchClose').addEventListener('click', closeSearch);
  $('#searchOverlay').addEventListener('click', e => { if (e.target.id === 'searchOverlay') closeSearch(); });
  $('#searchInput').addEventListener('input', debounce(e => runSearch(e.target.value), 160));
  $('#searchResults').addEventListener('click', e => {
    const item = e.target.closest('.search-item'); if (!item) return;
    closeSearch(); location.hash = '#/article/' + item.dataset.id;
  });
  $('#searchInput').addEventListener('keydown', e => {
    if (e.key === 'ArrowDown') { e.preventDefault(); moveSel(1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); moveSel(-1); }
    else if (e.key === 'Enter') { e.preventDefault(); goSel(); }
    else if (e.key === 'Escape') closeSearch();
  });

  // lightbox
  $('#lbClose').addEventListener('click', closeLightbox);
  $('#lbPrev').addEventListener('click', () => lbMove(-1));
  $('#lbNext').addEventListener('click', () => lbMove(1));
  $('#lightbox').addEventListener('click', e => { if (e.target.id === 'lightbox') closeLightbox(); });
  $('#lbCap').addEventListener('click', e => { if (e.target.closest('[data-lb-link]')) closeLightbox(); });
  document.addEventListener('keydown', e => {
    if ($('#lightbox').classList.contains('open')) {
      if (e.key === 'Escape') closeLightbox();
      else if (e.key === 'ArrowLeft') lbMove(1);
      else if (e.key === 'ArrowRight') lbMove(-1);
    } else if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) {
      e.preventDefault(); openSearch();
    } else if (e.key === 'Escape') { closeSearch(); closeMobileMenu(); }
  });

  // global image error -> hide gracefully
  document.addEventListener('error', e => {
    const t = e.target;
    if (t.tagName === 'IMG' && !t.dataset.errHandled) {
      t.dataset.errHandled = '1';
      if (t.closest('.card-thumb,.search-item,.legend-card,.season-card,.plate')) t.style.opacity = '0';
      else if (t.classList.contains('art-img') || t.closest('.art-figure')) { const f = t.closest('.art-figure'); if (f) f.style.display = 'none'; else t.style.display = 'none'; }
    }
  }, true);
}
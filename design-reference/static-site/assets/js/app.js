// Router + bootstrap
import { initUI, setActiveNav, observeReveals, runCountUp, closeMobileMenu, $ } from './ui.js';
import { renderHome, renderArchive, renderArticle, renderGallery, renderSeasons, renderLegends, renderAbout } from './views.js';

const home = $('#home'), view = $('#view');
let homeReady = false;
const DEFAULT_TITLE = 'جام تخت جمشید | آرشیو کامل فوتبال ایران ۱۳۵۲ تا ۱۳۵۷';

function showHome() {
  view.hidden = true; home.hidden = false;
  setActiveNav('home'); document.title = DEFAULT_TITLE;
  if (!homeReady) { homeReady = true; renderHome().then(() => { observeReveals(home); runCountUp(); }); }
  else { observeReveals(home); runCountUp(); }
}
function showView() { home.hidden = true; view.hidden = false; }

async function route() {
  closeMobileMenu();
  const raw = location.hash.slice(1);
  // plain section anchor on home (e.g. #seasons)
  if (raw && !raw.startsWith('/')) {
    showHome();
    const el = document.getElementById(raw);
    if (el) setTimeout(() => el.scrollIntoView({ behavior: 'smooth' }), homeReady ? 0 : 350);
    return;
  }
  const path = raw || '/';
  const parts = path.split('/').filter(Boolean); // e.g. ['article','121']
  const seg = parts[0] || '';

  if (seg === '') { showHome(); window.scrollTo({ top: 0 }); return; }

  showView();
  window.scrollTo({ top: 0 });
  view.innerHTML = '';

  switch (seg) {
    case 'archive':
      setActiveNav('archive'); document.title = 'آرشیو | جام تخت جمشید';
      await renderArchive(view); break;
    case 'article':
      setActiveNav('archive');
      await renderArticle(view, parts[1]); break;
    case 'gallery':
      setActiveNav('gallery'); document.title = 'گالری تصاویر | جام تخت جمشید';
      await renderGallery(view); break;
    case 'seasons':
      setActiveNav('seasons'); document.title = 'فصل‌ها | جام تخت جمشید';
      await renderSeasons(view); break;
    case 'season': {
      setActiveNav('seasons');
      const y = parts[1];
      document.title = `مسابقات سال ${y} | جام تخت جمشید`;
      await renderArchive(view, { year: y, group: 'matches', title: `مسابقات سال ${y}`, desc: `گزارش بازی‌ها و نتایج فصل ${y} جام تخت جمشید` });
      break;
    }
    case 'legends':
      setActiveNav('legends'); document.title = 'افسانه‌ها | جام تخت جمشید';
      await renderLegends(view); break;
    case 'about':
      setActiveNav('about'); document.title = 'درباره | جام تخت جمشید';
      await renderAbout(view); break;
    default:
      setActiveNav('home');
      view.innerHTML = `<div class="empty"><h3>صفحه یافت نشد</h3><a class="btn btn-ghost" href="#/" style="margin-top:16px">بازگشت به خانه</a></div>`;
  }
}

window.addEventListener('hashchange', route);
initUI();
observeReveals(document); // animate static hero immediately
route();
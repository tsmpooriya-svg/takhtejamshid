# Notes for Claude

Project: redesign of takhtejamshidcup.com (Persian, RTL archive of Iranian football history,
1350s Jalali). Old site: Joomla 2.5. New site: WordPress + custom theme. See README.md for the map.

## Current state (2026-11-14)
- Active theme: `new-site/wp-content/themes/takht-gold` — a WordPress port of the static
  dark-and-gold design in `design-reference/static-site/`. `assets/css/base.css` is that design's
  CSS copied unchanged; WordPress-specific CSS goes in the theme's `style.css`.
- `assets/css/ui21.css` + `assets/js/ui21.js` (2026-11-14): interaction layer adapted from 21st.dev
  components, rewritten as plain CSS/JS in the theme's own tokens (search palette with Ctrl+K,
  zoom-from-tile lightbox, expanding season cards, featured home card, nav pill, reading progress).
  The palette and lightbox logic live in `app.js`. Dropping the two `tg-ui21` enqueue lines in
  `functions.php` returns the plain static look. 21st.dev account is on the free tier (2 code
  retrievals a day; search is free); its key is a network secret on the cloud environment.
- Two home sections in the ui21 layer (2026-11-15, the day's two 21st.dev retrievals; the owner picked them):
  `template-parts/timeline.php` = `#years` «سال به سال» (year tabs; `tg_timeline()` gives each cup season's most-read
  report that has a photo) and `template-parts/orbit.php` = `#orbit` «عکس‌های کمیاب» (eight photos from
  `tg_orbit_photos()` spread from a stack into an ellipse as the tall section scrolls; each links to its article;
  plain grid with reduced motion or no JS). CSS/JS are at the end of ui21.css / in ui21.js; `front-page.php` prints
  both only while `tg-ui21` is enqueued. `#years` covers the same six seasons as the film strip `#seasons` — the
  owner has not yet said whether to keep both. Screenshots `new-site/screenshots/home21-*` (placeholder photos).
- `assets/css/lux.css` + `assets/js/lux.js` (2026-11-15): the "premium" layer the owner asked for,
  still plain CSS/JS on WordPress (no build step, no CDN): cross-page view transitions (card photo →
  article lead photo), one-time intro curtain, hero floodlights + canvas gold dust + pointer parallax,
  club-tag marquee, ghost section numerals, film-strip seasons, tilt/glare cards, editorial featured
  card, pointer companion, footer wordmark. Markup hooks: `.lux-curtain` (header.php), `.lux-marquee`
  (front-page.php), `.lux-wordmark` (footer.php). Dropping the two `tg-lux` enqueue lines unloads it.
  Screenshots in `new-site/screenshots/lux-*` use generated placeholder photos, not real ones.
- Reader layer (2026-11-15): `inc/reader.php` + `assets/css/reader.css` + `assets/js/reader.js`, loaded by one
  `require` line in `functions.php` (templates guard with `function_exists`, so dropping the line unloads it).
  (1) Share card: drawn on a canvas in the browser (square / story / wide PNG), plus `og:` meta tags that use the
  article's own photo; the tags stay silent if an SEO plugin is active. (2) Random article: `/?random=1`
  (`&in=<cat id>&not=<post id>`), picked in PHP because `ORDER BY RAND()` is not random on Playground's SQLite.
  (3) Reading path: previous / next inside the article's most specific category, by site publication date; it
  replaces the site-wide previous / next on `single.php`. (4) Visitor reports: mu-plugin `takht-reports.php`
  (private post type `takht_report`, public `POST takht/v1/report`, honeypot + 5 per hour per visitor, no IP stored,
  no uploads; list under «پنل تخت جمشید ← گزارش‌های بازدیدکنندگان»). Missing body photos become a
  «این عکس را دارید؟» box, only when the site's `images/` folder exists. A report never edits an article.
  Screenshots `new-site/screenshots/reader-*` use generated placeholder photos.
- «دسته‌ها» menu (2026-11-15): the owner said visitors could not see the non-football content. `tg_cat_tree()`
  (functions.php, cached 10 min) feeds a mega menu in the top bar (`#navCats` / `#navMega` in header.php, logic in
  app.js, CSS in style.css), a `<details>` list in the mobile menu, and the «همهٔ دسته‌های آرشیو» section under the
  home hero (`#topics`). It lists only real categories with their real counts; the six old nav items are unchanged.
  `migration/MENU-PROPOSAL.md` (replace the nav with 7 category items) is still only a proposal.
- Type layer (2026-11-15): `assets/css/type.css` (the `tg-type` enqueue line) adds two accent faces on top of
  Lalezar + Vazirmatn, chosen by the owner from a specimen sheet: IranNastaliq for the big titles (`.section-title`,
  `.view-title`, `.article-title`, `.related-title`, intro curtain, «سپاس از شما») and B Titr for descriptions,
  sub-headings and captions (`.section-sub`, `.view-desc`, photo captions, blockquotes, «مسیر مطالعه»). Self-hosted
  Persian-only subsets (`assets/fonts/irannastaliq.woff2` ~200 KB, `titr.woff2`; source and rights in `FONTS-NOTE.txt`).
  Neither is open-licensed; the owner said the licence is not a concern. Never letter-space either face; Nastaliq needs
  line-height ≈ 2. Card titles, the hero title, the hero slogan line and the hero lead stay in the theme's original
  fonts (the owner asked for the original back on the slogan and lead). Kickers are back in the theme's own font.
- `DEPLOY.md` is referenced below but is not in the repository (noticed 2026-11-15); ask the owner before recreating it.
- The older newspaper theme `themes/takht` is abandoned; keep it, don't build on it.
- Import file: `migration/export/takht-wordpress-v2.xml`, built by
  `migration/scripts/apply_plan.py` + `make_wxr.py --v2` from `migration/CATEGORY-MAPPING.csv`.
  Never edit the export by hand; change the CSV / scripts and regenerate.
- QA runs 5 and 6 (after ui21 + panel, then after lux; `qa-runs/run5-…`, `run6-lux-NO-IMAGES-FOLDER-*`): everything equals run 4 except
  the image check, which is invalid there because the cloud workspace has no `images/` folder.
  Repeat the image check where the photos exist.
- Last full QA: `migration/qa-runs/run4-gold-qa-results.json` — all checks pass; the only flag is
  "pages=6" (5 pages the theme needs + a draft Privacy Policy the owner chose to keep).
- Deployment is prepared but not done: `DEPLOY.md` is the owner's checklist; on a real host the
  mu-plugin `takht-setup.php` (Tools → راه‌اندازی تخت جمشید) does what the Playground blueprint's
  runPHP step does locally. Keep its page list in step with `blueprint-gold.json`.
- Category review: the owner fills `migration/REVIEW-WORKSHEET.xlsx`; `merge_review.py --write` copies
  the choices into the CSV as `confidence=human`, which `apply_plan.py` treats like `definite`.
- Admin panel: mu-plugin `takht-panel.php` + `takht-panel/panel.{js,css}` (wp-admin → «پنل تخت جمشید»,
  plain JS on the core REST API, tokens copied from the theme). It deliberately has no delete action.
  Categories the owner sets there are flagged with post meta `_takht_reviewed`; the panel's CSV export
  goes back into the mapping with `merge_review.py --from-panel`.
- Decided 2026-11-14: old users / newsletter subscribers are not migrated; the two "Hello" QA
  matches are kept.
- Nothing is deployed. Do not deploy, and do not touch any production server, without the
  owner's explicit go-ahead.

## Identity (told by the owner, 2026-11-15)
- The site describes itself as «نخستین رسانهٔ تخصصی تاریخ ورزش ایران — تأسیس ۱۳۹۲»: a medium for the history of all
  Iranian sport (not only football), founded in 1392. Shown in the hero eyebrow, mobile-menu head and footer bar;
  the nav brand line is the short form «رسانهٔ تاریخ ورزش ایران». Write new copy in that spirit.

## Owner's standing rules
- Never delete or move articles, and never assign a category on a guess: every assignment must
  be traceable to the author's old menu, the old category, or an explicit word in the title.
- Preserve all earlier QA logs and reports, including invalid/aborted ones (label them, don't delete).
- Report findings and wait for approval before structural changes.
- The owner writes in Persian; answer in Persian.

## Things to know
- Photos (`/images/…`, ~1 GB) are NOT in the repo. Locally the site works without them; 173
  photos were already missing on the old site (`migration/export/missing_images.json`).
- Old Joomla URLs (`index.php?option=com_content&…&id=N`) are 301-redirected by the mu-plugin via
  post meta `_joomla_id` and term meta `_joomla_cat_id`. K2 URLs return 410 (K2 held only demo
  text and injected spam).
- Article bodies contain long runs of `&nbsp;`; the theme uses `overflow-wrap:anywhere` so they
  don't widen the page on phones.
- 335 articles still need human category review (`confidence=review` in CATEGORY-MAPPING.csv);
  they sit in the «آرشیو» category until then.
- Local WordPress: `.claude/launch.json` → `wordpress-gold` (port 9400). The QA script expects
  that server. The QA run takes ~50 minutes; don't restart the server while it runs.

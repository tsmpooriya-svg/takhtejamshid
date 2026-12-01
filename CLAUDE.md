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
  line-height ≈ 2. Card titles, the hero slogan line and the hero lead stay in the theme's original fonts (the owner
  asked for the original back on the slogan and lead). Kickers are back in the theme's own font. 2026-11-19 (owner's
  request): the hero title «جام / تخت جمشید» is now in Nastaliq too (type.css, line-height 1.3 + padding so the gold
  background-clip text is not cut), and `.section-head .kicker` is a block with margin-bottom .95em so Nastaliq's tall
  strokes (ک) no longer run into the kicker (e.g. «دیوار عکس» / «عکس‌های تاریخی»). TG_VERSION 1.2.4.
  1.2.5 (live): the hero's gold text is a background-clip, which paints only inside the line's box, so Nastaliq's dots
  («تخت» above, «جمشید» below) were cut; `.hero-title .line` now has padding .85em/.6em cancelled by negative margins.
  The hero shop ribbon has a short text on phones (`.sr-short` «فروشگاه · N آیتم کمیاب», ≤600px) instead of wrapping.
- 1.2.6 (2026-11-19, owner's requests): founding year is ۱۳۹۱ everywhere (hero eyebrow, mobile menu, footer, about-page
  text in takht-setup.php + blueprint). Real trophy: the owner's picture (app-icon style, ruins background) was cut out with
  OpenCV GrabCut + the base drawn by hand → `assets/img/trophy.webp` (514×946) and `trophy-sm.webp`; `loader-bg.webp` is the
  same picture with the trophy inpainted away. Intro curtain rebuilt (header.php `.lc-*`, CSS in lux.css, timers in the
  functions.php inline script): framed tile with the ruins, gold frame draws, trophy rises + light sweep, name writes in,
  slogan; exit at 2.9 s (click/key skips); on the home page the trophy flies into the hero trophy `.hero-cup-img`, which
  replaced the drawn `.seal`. Hero plates: big = first season team photo, small = /images/1000451.jpg + 100008133.jpg
  (match scenes). Hero button «ورق‌زدن آرشیو». Archive sort box padding fixed (arrow ran into «جدیدترین»). Nav «فروشگاه»:
  ui21's sliding pill skips it and its hover keeps the gold fill (text vanished on hover); dot sits inside. Video search
  rebuilt as `.vid-find` (count, clear, «/» shortcut, empty state with reset).
  1.2.7: ring around the hero trophy removed (owner). 1.2.8: loader name `.lc-name` got padding .75em/.45em (cancelled by
  margins) and its write-in clip-path uses negative insets — the dots of «تخت» (ink 1.23em above baseline) were cut.
  1.2.9: hero title tiered like a calligraphy panel — `.hero-title .line:first-child{position:relative; inset-inline-start:.48em}`
  (type.css), because the dot under «ج» of «جام» merged with the dots of «ت» in «تخت». Measured ink gap (canvas, per column):
  before -9 px; with .48em 66 px desktop / 38 px phone (.5em is the best spot; .54em hits another stroke).
- Site Health (2026-11-19, owner's go-ahead): deleted Hello Dolly, Akismet, themes twentytwentythree/-four; enabled imagick,
  intl and opcache in PHP Selector (PHP 8.3 untouched). Page cache deliberately NOT added: the view counter
  (`template_redirect` in tools.php), 404 log, owner redirects and `/?random=1` run in PHP on every request.
- Admin shell (2026-11-19, owner's request, live; TAKHT_PANEL_VERSION 1.7.x, TAKHT_SHELL_VERSION 1.0.1):
  `mu-plugins/takht-panel/shell.{php,js,css}` (required by takht-panel.php) replaces WordPress's menu on every wp-admin
  page for users with TAKHT_PANEL_CAP. Pattern from the 21st.dev "Rail Panel Sidebar" (dhxwhy, code retrieved): icon rail
  of sections + context panel; pin (localStorage `tkPin`, default pinned ≥1280px) or unpinned with hover peek; phones get
  a drawer (toolbar button `tk-toggle`, also replaces WordPress's phone menu button); `[` toggles. Sections (shell.php
  `takht_shell_sections()`): خانه / محتوا / فروشگاه / رسیدگی / ساختار سایت / فنی. «فنی» (blue "blueprint" style) is shown
  only to user meta `takht_mode`=`dev` (default for administrators); `editor` hides it (menu only, WP capabilities
  unchanged). Set live: admin_zaie0m9h = dev, user #2 (bb.babak.bb) = editor; change in «فنی ← اعضا و نقش‌ها» (#team,
  REST `takht-panel/v1/team`, refuses to leave zero developers). Ctrl+K palette (sections, actions, articles/pages via
  wp/v2/search, categories; skipped inside the writing editor, whose Ctrl+K inserts a link). Escape hatch:
  `?tk_classic=1` on any admin URL; if shell.js fails, WordPress's menu returns after 4 s. Panel: greeting + quick
  actions on the dashboard, «وضعیت فنی» / quick WP links only for dev, categories rebuilt (toolbar `.tp-listbar` with
  search / fold / «دستهٔ تازه», foldable tree, add/edit in a side sheet `sheet()` with Persian→Latin slug suggestion,
  `#categories?new=1[&parent=ID]`), «برگهٔ تازه» moved to the top. `/counts` now also returns `review`.
  Note: `.tp-toolbar` is the WRITING page's formatting bar; list toolbars are `.tp-listbar`.
- Requests & security (2026-11-20, owner's go-ahead, live): mu-plugin `takht-hardening.php`. (1) Visitors get 404 for
  `?author=N` / `/author/…`, 401 for REST `/wp/v2/users` (allowed for edit_posts), no users sitemap, site name instead of
  account name in feeds/oEmbed — before this, `/?author=1|2` exposed both admin logins. (2) Baidu mojibake addresses
  ("Ø¬Ø§Ù-…": UTF-8 read as Latin-1/CP1252) are decoded by `takht_fix_mojibake()` and 301'd to the article (404 time).
  (3) Icon addresses (favicon*, apple-touch-icon*, old Joomla template icon) 301 to theme `assets/img/` (favicon.ico,
  favicon-32.png, icon-192/512.png, apple-touch-icon.png, made from the trophy) on `parse_request` (WordPress claims any
  path ending in favicon.ico); `get_site_icon_url` falls back to them (check `get_option('site_icon')`, NOT
  has_site_icon(): it runs the same filter → infinite loop, crashed Playground). The host's front server answers
  /favicon.ico itself, so a real `favicon.ico` sits in `public_html/takht-new/` (and a spare in `public_html/`).
  (4) `takht_is_probe()` = known scans; tools.php no longer logs them, and a one-time sweep (option
  `takht_probe_sweep2`) moved old scan rows to «نادیده» (state 1, nothing deleted). Smileys: the 16 Joomla TinyMCE
  smiley `<img>`s in posts 1067, 1044, 1040, 1036, 1025 were replaced with emoji on the host via REST (revisions keep the
  old text); the WXR export still has them — not regenerated. 2026-11-20: bare photo names at the root ("/005023.jpg",
  asked by old pages in the dejavu.org archive) 301 to /images/<name> when that photo exists (takht-hardening.php).
- Logo (2026-11-20, owner, live, TG_VERSION 1.3.1): `.brand-mark.has-img` in the header, mobile-menu head and footer
  shows `assets/img/brand-mark.png` (128 px, the trophy cut-out on dark with a gold glow; CSS at the end of style.css)
  instead of the drawn SVG cup. `$tg_cup` in header.php is now unused by the brand.
- Archive tree menu (2026-11-20, owner's request; built locally, TG_VERSION 1.4.0, NOT YET UPLOADED when written):
  the owner sent three tree images (ورزش بانوان / تیم ملی / مسابقات) saying they "used to be in the header menu". They are
  NOT in the old data: Joomla's real header menu (`migration/export/menu.json`, menutype `mainmenu`, 431 items, 393 linked
  to articles) is a different, smaller tree; the DB dump has the names only inside article text. Owner chose: build the
  IMAGES' structure; items without an article are shown dimmed «به‌زودی». Transcribed to `inc/archive-tree.json`
  (377 nodes; duplicates in the images dropped: «فرشته گلستانی» ×2, «۱۳۱۹» ×2; the unlabeled «جام باشگاه‌های آسیا» stub in
  the national-team image kept only under مسابقات ← تورنمنت). `inc/archive-tree.php`: REST GET `takht/v1/tree` (public,
  transient `tg_archive_tree` with a stamp = json filemtime + rules version). Links only when certain: explicit 3rd
  value (post ID or "joomla:N"), category with the same name for the 3 topics only, or the ONE published article with
  exactly that title (a title shared by 2+ articles is not linked). Locally 26 of 377 linked. UI: tabs in `#navMega`
  (`.nm-tabs`: «دسته‌های آرشیو» = old columns | 3 topics) + `assets/{js,css}/tree-menu.*`: drill-down after the 21st.dev
  "Drilldown Menu" (ruixen.ui) and "Drill-down Submenu Dropdown" (shadcnspace), both code-retrieved 2026-11-20; rows
  animate as wholes (per-letter animation would break Persian joining), opened row FLIPs into its breadcrumb, year-only
  levels as chips, search across all three trees, mobile copy in `.mm-tree`. Tree clicks stopPropagation (app.js closes
  the panel on clicks "outside", and the clicked row is gone after re-render). LIVE since 2026-11-20 (TG_VERSION 1.4.1).
  Review of links (live, TAKHT_PANEL_VERSION 1.8.0): `migration/scripts/tree_suggest.py` writes
  `inc/archive-tree-suggest.json` (path → up to 3 candidates: Joomla article id or category slug, score, level
  strong/medium/weak, Persian reason; evidence = title, Joomla category, old menu path, meta keywords; English menu titles
  mapped to Persian words; Gregorian↔Jalali years). 118 items have suggestions (30 strong), 233 none. Panel view `#tree`
  («ساختار سایت ← فهرست تاریخی», `mu-plugins/takht-panel/panel-tree.js`, REST `takht-panel/v1/tree-review`): accept a
  suggestion, search any article, «بدون لینک بماند», back to automatic, bulk «پذیرفتن N پیشنهاد قوی» (asks first). Choices
  live in option `takht_tree_links` (path key = labels joined by « › ») and win over the automatic rules; the menu's data
  URL carries `?v=` = json filemtime + crc32(choices) (`tg_tree_version()`), so a choice shows at once. No choices were
  made by Claude on the host; the owner reviews. Medium/weak suggestions can be wrong (e.g. «تهران ۱۹۶۸» → «جام دوستی ۱۳۴۷»).
- Git (2026-11-20, owner's go-ahead): all work since the initial import committed on branch `site-live-2026-11`
  (commit 1cf4b8d, then later commits). The root `.gitignore` is a whitelist (the folder is also a cPanel backup with
  password hashes, SSL keys and the DB dump): only README/CLAUDE/.21st/.claude/launch.json/migration/new-site/design-reference.
  Remote `origin` = github.com/tsmpooriya-svg/takhtejamshid (SSH). The repo is PRIVATE (public API answers 404, SSH lists
  it) and must stay private: the fonts IranNastaliq/Titr are not open-licensed. Branch `site-live-2026-11` pushed on the
  owner's request 2026-12-02 (11b0296..a505a91, fast-forward); `main` untouched; `gh` not installed.
- Backups (2026-11-20, live, TAKHT_PANEL_VERSION 1.9.0): `mu-plugins/takht-panel/backup.php` + `panel-backup.js`
  («فنی ← پشتیبان‌ها», developers only). WP-Cron `takht_bk_daily` (~03:30 site time) dumps the `wp_` tables to
  `db-*.sql.gz` (chunks of 300 rows; esc_sql's % placeholder removed), `takht_bk_weekly` zips wp-content (no cache) to
  `files-*.zip`; keeps 14 / 6. Folder on the host: /home/takhteja/takht-backups (outside public_html; 404 from the web);
  download via admin-post `takht_bk_get` (manage_options + nonce). First run 2026-11-20: db 3.5 MB (15 tables, 10,222 rows),
  files 24 MB (757 files). GLOB_BRACE is not available everywhere: use plain globs. /images (~1 GB) is not included.
  JetBackup 5 exists in cPanel but first asks to accept its user agreement/privacy policy — left for the owner.
  Locally: Playground auto-logs-in every request; test as a visitor with cookie `playground_auto_login_already_happened=1`
  and use 127.0.0.1:9400 (localhost redirects there).
  Video comments: each `<p>` gets dir="ltr" only for Latin-only text, else "rtl" (emoji-only comments were going left).
- Employer's four requests (2026-11-23, live; TG_VERSION 1.5.0, TAKHT_PANEL_VERSION 1.10.0):
  (1) Home: «تازه‌ترین مطلب» spotlight `#fresh` (`tg_fresh_post()` = newest by date, ignores the showcase; `tg_ago()`;
  CSS `.fresh-*` at the end of style.css; lux.js view transition covers `a.fresh-card`) right under the hero/marquee, then
  «تازه‌های آرشیو» (spotlight post excluded from it), THEN the shop band. The hero «تازه» ribbon points to the newest
  article for 30 days after it is published (`.fresh-ribbon`), otherwise back to the shop ribbon.
  (2)+(3) Writing page: editor text 18→20 px; A−/A+ (`WSIZES`, localStorage `tpWriteSize`, CSS var `--tp-wz` on
  `.tp-write`); colour palette `.tp-colwrap` (text colour / highlight via execCommand styleWithCSS → `<span style>`).
  (4) Lead photo shown twice: #1161 had `<h2><img></h2><figure></figure>`. `tg_drop_lead_dupe()` (functions.php) drops
  the first body photo when it matches the hero (any wrapper, size variants -WxH) and the empty wrappers after it;
  the writing page's `cleanHtml()` moves photos out of headings/quotes on save. Stored articles were not edited.
- Season standings (2026-11-23, live, TG_VERSION 1.5.3): the owner sent the final table + top scorers of all six cups
  (1352–1357, images transcribed; every row checked: games = W+D+L, points = 2W+D, GD = GF−GA). Data: `inc/seasons.json`
  (row = rank, team as in the table, post ID, P W D L GF GA GD Pts, zone champion|relegated, optional name of that season
  — «فولاد خوزستان» was «نورد اهواز» (1352), «آب و برق اهواز» (1353), «نیرو اهواز» (1354–57) per the owner);
  `"unfinished": true` for 1357 (12–13 games: no champion badges, «فصل ناتمام» in the caption). `tg_season_table()`
  (functions.php) resolves each team to its article: the file's ID only if it is in the season category AND its title
  (without «( … )») starts with / is the start of the team name; else the one such article by name; titles with « و »
  are match reports unless the team name has « و » itself. Season pages (template-parts/listing.php, default sort only):
  standings table (team names linked, champion gold, relegated red) + scorers table, then «تیم‌های فصل» cards in table
  order with rank badges (`tg_card( $post, $badge )`), then «گزارش‌ها و مطالب فصل»; all posts on one page. Live: 88/88
  teams linked. Source oddities kept as sent: 1355 بانک ملی and ابومسلم GD ≠ GF−GA; 1357 ماشین سازی listed 7th with
  rank 11; 1352 scorers image cut after 4 names («در حال تکمیل»).
- Season champion banner (2026-11-23, owner's photo for 1355, live, TG_VERSION 1.5.5): `"photo"` in a season of
  `inc/seasons.json` (src/sm under assets/img/champions/, w/h, x/y = trophy in % of the photo, post = article linked by
  the button). `.champ` in template-parts/listing.php: one frame in two parts — the whole photo uncropped at 16:9 and the
  champion panel (kicker, name in Nastaliq, stats from the standings, «داستان قهرمانی …»); ~40% of a laptop screen so
  the table starts on the same screen (owner found the first full-width version too big). Iris reveal from the trophy +
  gold ring (21st.dev "Aperture Reveal Image Carousel", code retrieved), light beam + pointer light ("Spotlight" idea);
  the trophy's on-screen point is computed from object-fit/object-position (`--sx/--sy`); safety nets: scroll check +
  2.4 s finish timeout, no-JS/reduced-motion = shown at once. The standings section gets `.has-photo` (the photo blurred
  behind the standings + scorers, tables on dark glass). On season pages with standings the toolbar (search/filters/sort)
  is printed under the tables (output buffer `$toolbar`). Other seasons: add a photo entry the same way.
  2026-11-26 (TG_VERSION 1.5.6, live): all five champions have photos. 1356 = owner's photo (cropped to 16:9). 1352,
  1353, 1354 = chosen by Claude from the champions' own season articles (the owner asked for all champions without sending
  photos): 1352 /images/1000663.jpg (lead photo of post 5), 1353 /images/1000623.jpg (post 18), 1354 /images/100008347.jpg
  (post 29, caption «سرخپوشان پرسپولیس بهمراه جام تخت جمشید»; grey frame trimmed; carries the site's own watermark).
  The photo frame now takes each photo's own shape (`--ar` = w/h on `.champ-stage`), so wide photos are not cropped.
  Note: the Playground on :9400 since 2026-11-24 was started elsewhere (workers 1, debug) and does not see new files.
- Phone audit (2026-11-26, owner: «کل بخش‌های سایت روی موبایل», live, TG_VERSION 1.5.9): every page type checked at
  375 px on the live site (pages loaded in a 375×812 same-origin iframe from /robots.txt, with html font-size forced to
  16px because this Chrome's default is 13px; never use ?m= as a cache-buster: `m` is a WordPress date query var).
  No horizontal overflow anywhere. Fixed: article paragraphs justified (base.css) → start-aligned on ≤700px; category
  chips in the archive toolbar = one sliding row (app.js centres the active chip); «جدول را به چپ بکشید…» hint under
  tables of 3+ columns (single.php callback + season standings); search palette titles showed «&#8211;» (double
  encoded; app.js decodes item titles/categories); keyboard hints in the search window hidden on phones (needs
  `html body .search-foot`: ui21.css loads after style.css); hero stat labels 10.9→11.8px. CSS block "Phone audit" at
  the end of style.css. Footer blurb still says «گنجینهٔ کامل فوتبال ایران» (identity is all sport) — not changed.
- Phone layout (2026-11-26, owner: «سایت روی موبایل خیلی عمودیه … باید افقی باشه», live, TG_VERSION 1.6.0):
  `assets/css/phone.css`, enqueued in functions.php at wp_enqueue_scripts priority 99 (prints after shop.css/video.css;
  dropping that block restores the old phone layout). Everything inside `@media (max-width:700px)`. Home 14,225 → 6,513 px
  at 375 px. Hero: `.hero-copy{display:contents}` + grid areas, title beside the trophy/plates, three buttons in one row.
  «تازه‌ترین مطلب» card: title on the photo. «تازه‌های آرشیو»: only 3 cards (1 cover across + 2 side by side, the rest
  hidden by CSS). All `.cards-grid` are 2 columns with no excerpt (was 1 column under 400 px); a rank badge hides the
  category tag. Sideways snap rows: shop items, seasons (film strip, sprockets as background), legends, the 3 topic
  cards; other topics = 2-column tiles without sub-links. Section heads: Nastaliq title 2.3rem with the «more» link
  beside it. Footer: link chips, numbers in one row of 4. Ideas from 21st.dev searches (Bento Grid, Snap Carousel,
  Carousel Cards, Footer Section); no code retrieved. 1.6.1: card category tag uses inset-inline-start only (setting
  both sides stretched it across the photo); `.era-text{text-align:center}` in style.css (label under each year was
  start-aligned).
- 1.6.2 / panel 1.11.3 (2026-11-26, live): era card «۱۳۵۲ … ۱۳۵۷» balanced (same space above/below the years) with the
  real trophy (`.era-cup.has-img`, trophy-sm.webp). Writing page: the colour box had the table box's classes
  (`tp-colwrap/tp-colpop`, first in the toolbar) so it never opened → own classes `tp-clrwrap/tp-clrpop`. List buttons:
  Chrome nested `<ul>` in `<p>` and, turning a list off, left `<span style="font-family…;background-color…">` + `<br>`
  → `liftLists()` / `tidyList(before)` in panel.js (only nodes the command created; `cleanHtml` lifts lists on save).
  Every toolbar button was tested live with server writes blocked. Tools: `scratchpad/phplint.mjs` = PHP syntax check
  with the Playground's php-wasm (no PHP on this PC): `token_get_all(…, TOKEN_PARSE)`; needs `processId: 1`.
- 2026-11-27 (owner: «همشون عالیه انجامشون بده», + «درگاه پرداخت … کارت به کارت»), TG_VERSION 1.7.0, panel 1.12.0.
  Built and tested on a second local Playground (`wordpress-gold-test`, port 9410, no /images); LIVE since 2026-11-27
  (TG 1.7.1: W/D/L as separate boxes, «·» between Persian digits read as ۰). Live checks: all new pages 200 without errors,
  photo copies made and cached (card 108 KB JPG → 40 KB WebP), uploads/takht-visitor/ answers 403. One test photo report
  («آزمایش فنی ارسال عکس») was left pending on the host because WordPress was logged out in Chrome: trash it. Styles for all of it: `assets/css/plus.css` (enqueued `tg-plus`), script `plus.js`.
  (1) Card-to-card: `inc/shop-pay.php`. Settings pay_card (Luhn-checked; typed by the OWNER in «فروشگاه ← تنظیمات»,
  never by Claude), pay_holder, pay_bank, pay_sheba, pay_hold (h), pay_ship, pay_note. An order for an available item
  with one price (no `per`) → state `await`, token (hash in `_tr_pay_key`), `_tr_amount`, hold in option
  `takht_shop_holds` (item shows «رزرو شده»); buyer sees card + deadline, reports ref + last 4 digits (POST
  takht/v1/pay) → `reported` (pending = red badge) + e-mail; link `/shop/?tg_pay=ID.TOKEN` reopens it. Panel states
  await/reported, pay box per order; cancelled/paid/sent/contacted/new release the hold. Empty card = old behaviour.
  (2) Clubs `/clubs/`, `/club/<slug>/` (inc/clubs.php + club.php): 21 clubs from seasons.json; merges only spelling
  variants + the Ahvaz club the owner named (+ «نیرو» in the 1355 scorers). Rank chart SVG, season table, scorers,
  articles (title names the club, whole word). Standings rows get a ↗ link; scorer names/clubs linked.
  (3) Players `/players/`, `/player/<name-with-dashes>/` (inc/players.php + player.php): the 19 scorers + legends.
  (4) Fast photos: `inc/img.php` `tg_img($src,$w)` (240/480/800/1200) → `uploads/tg-img/<w>/<path>.webp`, made on first
  request by `/?tg_img=<path>&w=` (WP image editor, never upscales, falls back to the original). Used in cards
  (srcset), legends, wall, seasons, hero plates, fresh, topics, shop, clubs. Article bodies/lightbox keep originals.
  (5) «امروز در تاریخ» (inc/today.php, home under #fresh): `inc/today.json` from `migration/scripts/today_dates.py`
  (articles.json): one full Jalali date per article; birth/death only right after «تولد»/«وفات»; an event only when
  the title has the same year (Jalali or +621/622). 146 articles, 119 days; else the next 10 days.
  (6) «این کیست؟» weekly quiz (inc/quiz.php, home after legends): pool = biography articles (birth items) + legends,
  lead photo; ISO-week seeded; answers in localStorage `tgQuiz`; filter `tg_quiz_skip` (post IDs) to leave one out.
  (7) Timeline `/timeline/` (inc/timeline.php + timeline.php): one column per year 1352–1357 (champion photo, runner-up,
  top scorer, dated events of that year from today.json); drag/year chips in plus.js.
  (8) Visitor photos: «این عکس را دارید؟» takes an optional file (JPG/PNG/WebP ≤ 8 MB) → re-encoded JPEG ≤ 2400 px,
  random name, `uploads/takht-visitor/` (.htaccess deny; owner preview via admin-post `takht_report_photo` + nonce)
  → panel report card shows it; «جای عکس گم‌شده بگذار» = `takht_tools_report_place()`: media_handle_sideload +
  replaces the report's missing src in the text (revision kept), else only to the media library.
  New addresses need rewrite flushes: options tg_club_rewrite / tg_player_rewrite / tg_timeline_rewrite.
  Club page round 2 (2026-11-27, owner: «فصل به فصل … خلاقانه‌تر، مخصوصاً رتبه در فصل‌ها», live TG 1.7.3): code retrieved
  from 21st.dev «Bump Chart» (starc007, id 29017) and «Peak Chart» (louisstudios, id 44670), rewritten as plain SVG/CSS/JS.
  `tg_club_rank_stage()` (inc/clubs.php): bump curves between seasons, medal dots (gold/silver/bronze radial gradients set
  INLINE — the stylesheet's .rk-dot fill beats a fill attribute), crown on titles, podium band (ranks 1–3), scale follows
  the club's own worst rank (min 6), drawn on view (`.rk-stage.is-in/.is-drawn` from plus.js), pulse on the best season,
  readout on hover/focus/tap that also lights and scrolls to that season's card. `tg_club_rank_facts()` = best / average /
  podiums / best points, counted up. «فصل به فصل» = `.ss-card` per season (medal, pill, points, W/D/L bar, goals for/against,
  links); champion card has a running conic border. Phone: chart slides sideways (min-width 560), cards slide.
  Never use «·» between Persian numbers: it reads as the digit ۰ (use «؛» / «،» or separate boxes).
- View-transition error (2026-11-30, owner saw «خطای جاوااسکریپت: Transition was aborted because of invalid state.
  ViewTransition opt-in disabled» in «خطاها و باگ‌ها»; live TG 1.11.9): lux.css `@view-transition{navigation:auto}`
  page-to-page transitions are skipped by the browser on some navigations (reload, new tab, a page without the
  opt-in) and their promises reject. lux.js caught `finished`/`ready` only, and only once the deferred script ran
  (`pagereveal` can fire earlier). Now an inline wp_head script (priority 0, functions.php) catches `finished`, `ready`
  and `updateCallbackDone` on pageswap/pagereveal from the start, lux.js catches all three too, and audit-ops.php's
  /audit/js endpoint ignores messages matching «Transition was aborted|ViewTransition|view transition». Harmless to
  visitors (the page just loads without the animation). The old issue row stays until the owner marks it «حل شد».
- Sign-in attacks (2026-11-30, owner: «یک آیپی هی داره تلاش میکنه برای لاگین»; owner's go-ahead, live): the event log
  showed 102.22.171.84 (467 tries in ~6 h) and 203.177.99.x guessing passwords for «admin» (no such user) through
  xmlrpc.php with a fake «Jetpack» user agent, and 193.37.33.x guessing «جام تخت جمشید» on wp-login.php. None got in.
  takht-hardening.php: (1) XML-RPC closed — xmlrpc.php answers 403 «XML-RPC is disabled on this site.» at
  plugins_loaded priority 0 before any password check (`XMLRPC_REQUEST`), xmlrpc_enabled false, no methods, no
  X-Pingback header, no RSD link; one «درخواست XML-RPC رد شد» row per address per hour in the event log. (2) Lockout:
  5 wrong passwords from one address within 15 min → `authenticate` (priority 99, after WordPress's own check, so a right
  password cannot slip past) returns `takht_locked` for 30 min («… تا ۳۰ دقیقهٔ دیگر بسته است»); transients
  `tkh_fail_<md5 ip>` / `tkh_lock_<md5 ip>`; a right password clears the count; one «قفل ورود» row (level 4) per lock;
  audit.php skips logging `takht_locked` failures (wp_login_failed now takes 2 args). Members' sign-in codes have their
  own limits and are not affected. Tested locally (6th try locked, real account also refused while locked); live:
  xmlrpc 403, home / wp-login / account 200. Locking yourself out = wait 30 min (or delete the tkh_lock transient).
- Hidden staff sign-in (2026-12-01, owner: «کلا میخوام این wp-login.php برای عموم اصلا باز نشه», also //wp-login.php etc.;
  live): end of takht-hardening.php. Secret address https://takhtejamshidcup.com/darvazeh-4de688 (option
  `takht_login_slug` overrides it) sets httponly cookie `tkh_gate` (HMAC of the slug with wp_salt('auth'), 30 days) and
  302s to wp-login.php (or wp-admin if signed in). Without the cookie and not signed in: wp-login.php (checked by
  $pagenow AND basename(SCRIPT_FILENAME), so //, ///, %77p-login, WP-LOGIN.PHP, /./ all hit it) and any real /wp-admin/
  file (SCRIPT_FILENAME contains /wp-admin/; a script that only defines WP_ADMIN is not caught: Playground's
  activateTheme step does that) answer a plain 404 page; one «درخواست صفحهٔ ورود مدیران بدون نشانی مخفی» row per IP
  per hour (level 2). Still open: signed-in users, admin-ajax.php, admin-post.php, wp-login actions rp / resetpass /
  postpass / confirmaction. /login /admin /dashboard shortcuts removed; application passwords off. Kill switch:
  define('TAKHT_LOGIN_GATE', false) in wp-config.php. Live check: all variants 404, slug 302 → form 200 with the
  cookie, account/home 200, panel opens for a signed-in admin. Local Playground would not start (SQLite lock), so it
  was tested live only.
  Round 2 (same day, owner saw the form at /wp-login.php in their own browser): signed-in users no longer pass the gate
  on wp-login.php (only the tkh_gate cookie does; `logout` still allowed when signed in); /wp-admin/ still open to
  signed-in users. The owner's Chrome holds the gate cookie, so it shows the form there; from outside (direct and
  VPN) every variant is 404.
  Round 3 (same day, owner: still opens in their browser; «کلا این لینک … برای هیچکس باز نشه»): the cookie is GONE.
  The form is served only at https://takhtejamshidcup.com/darvazeh-4de688/ (init flags it, wp_loaded requires
  ABSPATH.'wp-login.php' with $pagenow set and globals $error/$interim_login/$action/$user_login, like «WPS Hide Login»);
  filters site_url / network_site_url / wp_redirect / login_url / logout_url / lostpassword_url / register_url swap any
  wp-login.php address for the slug (query kept), so form action, lost password, log out and reset mails use it.
  wp-login.php = 404 for everyone incl. signed-in staff, except action rp / resetpass / postpass. Live: slug 200 with
  form action = slug; a POST with an unknown user returned WordPress's normal error (login processing works).
  Round 4 (owner): instead of the 404 page, takht_gate_404() now 302-redirects to the home page (wp-login.php in any
  spelling and /wp-admin/ for visitors → https://takhtejamshidcup.com/). /login is the theme's ordinary 404.
  Round 5 (owner): the address is now https://takhtejamshidcup.com/modiriat (default in takht_login_slug(); the old
  darvazeh-4de688 is an ordinary 404). Live: /modiriat and /modiriat/ show the form, action = /modiriat/.
- Writing-page colours on the site (2026-12-01, owner: text / background colours showed in the editor but not on the
  site; live TG 1.12.4, panel 1.18.5): cause = base.css `.article-body span{color:inherit !important}` (keeps the old
  Joomla copied colours neutral). Colours WERE saved (e.g. post 2894 rgb(183,155,240)). Now panel.js applyColor() marks
  the spans it colours `tg-ink` (text) / `tg-hl` (background) (clearColor removes the mark), and functions.php
  `tg_keep_ink()` (the_content, priority 30) adds `!important` inline to colour / background-color on marked spans and on
  spans whose value is one of the writing page's own 12+12 palette colours (hex or rgb; for articles coloured before the
  marks). inherit / transparent / rgba(0,0,0,0) and every other old colour untouched. Checked live: post 2894's span
  computes rgb(183,155,240). A custom-picker colour set before 2026-12-01 has no mark: re-apply it once.
- Writing page: alignment + photo remove (2026-12-01, owner; live panel 1.18.6, uploaded UNTESTED at the owner's request
  «آپلود کن تست نمیخواد»): toolbar buttons justifyRight / justifyCenter / justifyLeft (icons alr / alc / all, state in
  syncToolbar) → Chrome writes style="text-align:…" on the block; inline beats the site's `.article-body p{text-align:
  justify}` (no !important). Photo ×: `.tp-imgx` (fixed button in document.body, never inside the text) shows on the
  photo under the pointer / tapped; click selects the figure (or link / img) and execCommand('delete') (direct remove as
  fallback), toast «عکس از متن برداشته شد» with «برگرداندن» = execCommand('undo'); file stays in the media library;
  removed with the editor (MutationObserver). CSS at the end of panel.css.
- Writing page: font size of selected text (2026-12-01, owner; live TG 1.12.5, panel 1.18.7, uploaded untested): select
  `[data-fsize]` in the toolbar («اندازه», 10…48 px, «عادی»). execCommand fontSize 7 marks the selection, the new
  <font size=7> become <span class="tg-fs" style="font-size:Npx"> (nested tg-fs inside are flattened); «عادی» strips
  tg-fs from selected spans. tg_keep_ink() also adds !important to font-size on tg-fs spans (base.css forces span
  font-size:inherit !important for the old Joomla text).
  Round 2 (owner; live panel 1.18.8, uploaded untested): the size control is a popover button `[data-fsbtn]` /
  `.tp-fspop` (− / + steps through FSIZES, 13 sizes, «عادی»), the new text stays selected after a size; the colour and
  size boxes stay OPEN after a choice (close by click outside or Esc; opening one closes the other); the swatch / size
  of the selected text is outlined (.is-on). syncToolbar() now reads the selected text itself (computed weight ≥600 =
  bold, italic, underline, ul/ol, block text-align, h2/h3/blockquote, tg-fs size shown on the button, text colour shown
  in the colour button's bar).
  Round 3 (owner: «عادی یعنی چند؟»; live TG 1.12.6, panel 1.18.9): the site's text is rem-based, so its real size follows
  the visitor's browser setting (owner's Chrome has a 13px root: body 14px; a standard 16px root: body 17.28px). Measured
  ratios → standard sizes: normal text / li 17, h3 20, blockquote 19, h2 26 (`baseOf()`). A chosen size N is stored as
  `data-fs="N"` + font-size in em relative to that block (N / base), so it scales like the rest of the text everywhere,
  editor included. The button and the box always show a number («۱۷ (عادی)» when none is chosen); sizes 10…48 incl. 17
  and 26. Spans saved in px earlier are turned into rem (N/16) by tg_keep_ink().
- Colour lost after bold (2026-12-01, owner; live TG 1.12.7): base.css gives `.article-body strong, b` their own colour
  (parchment), so text coloured and THEN made bold (<span color><b>…</b></span>) showed parchment, and recolouring did
  not help (Chrome changes the outer span). Fix: tg_keep_ink() also adds class tg-ink to any span whose colour it keeps,
  and style.css (end) `.article-body span.tg-ink :is(b,strong,em,i,u,span,mark,small,big,sub,sup){color:inherit
  !important}` (an inner span with its own kept colour still wins: inline !important). Checked live on post 2894: the
  bold gold line computes rgb(216,178,74).
- Reading tools on articles (2026-12-01, owner: tools so readers can personalise the reading page; live TG 1.12.8):
  `inc/read-tools.php` (one require in functions.php; enqueues only on is_singular('post'); head script at wp_head 2 applies
  saved choices before paint) + `assets/css/read-tools.css` + `assets/js/read-tools.js`. Gold «آآ» button bottom-left
  (inline-end; .to-top is bottom-right) opens a side sheet (bottom sheet ≤700px): text size 80–160% (slider + steps,
  --rt-fs on .article-body), page colour dark / paper / light / black (the .article becomes a sheet, --rt-* colours),
  line spacing, text width (640 / 820 / 1040), typeface site / Tahoma, alignment auto / justify / start, focus mode
  (hides .nav, .footer, .article-foot, .to-top), table of contents from h2/h3 (2+), listening via speechSynthesis (section
  shown only if the browser has a fa-* voice; Chrome on Windows has none, Edge has), reset. «N دقیقه مانده» chip (200
  words/min, articles > 250 words). Visitors (not members, who have account resume) get «دفعهٔ قبل تا N٪ خوانده بودید»
  (localStorage tgReadAt, 60 articles). All choices per browser: localStorage tgRead. Designs after 21st.dev «Settings
  Panel» (aadixc0de) / «Theme Tabs» (designali-in), searched only. Checked live: panel, paper + focus, time chip; the
  owner's Chrome prefs were cleared after the test. Phone width not checked in a browser.
  Round 2 (owner: paper should be better; switching colours shifted the page and felt «zoomed out»; live TG 1.12.9): the
  sheet grows OUTWARD — .article box-sizing:content-box + padding with the same negative margins (≤960px: negative
  margin-inline, pad 16px) — measured live: text column left / width, title top and font size identical in all 4 colours.
  Paper: cream gradient + SVG fractal-noise grain + inner edge shadow, deeper brown ink/headings, photos as prints,
  tables / captions / tags / quote rule in paper tones, writer colours (tg-ink) darkened with filter brightness(.5) and
  tg-hl backgrounds lifted (brightness 2.4) on paper/light; the part after the text (.article-foot) stays a dark band
  closing the sheet. Checked at phone width in the owner's (narrow) Chrome window.
  Round 3 (owner; live TG 1.13.1): focus mode pauses by itself at the end of the article (end of the text on screen or
  page bottom reached → html.rt-focus removed, S.focus kept) and returns when the end of the text is again > 160px below
  the screen (gap against flicker) — only when the reader turned it on. While on, a pill at the top «حالت تمرکز — خروج ✕»
  (.rt-focus-pill; body.admin-bar moves it down) turns it off in one tap. Page colours change with a circular reveal from
  the pressed swatch: same-document View Transition scoped by html.rt-vt (`::view-transition-new(root)` clip-path
  animation, 720ms), every promise caught; without the API a .6s colour fade (html.rt-fade). Checked live: on → end
  paused (footer shown) → back up on → pill off; theme change no errors.
  Round 4 (owner; live TG 1.13.2): (1) the panel closed after a few colour switches — during a View Transition clicks
  land on <html>; the outside-click handler now ignores html/body targets and html.rt-vt. (2) Photo corners vanished
  during the change — lux.css names .article-hero img / .article-title / .nav for page-to-page transitions, so they were
  lifted out without their rounded frame; html.rt-vt sets view-transition-name:none on them. (3) Focus pausing / returning
  is soft: html.rt-reveal (menu slides down, .article-foot / .footer rise and fade in, 1.1s) and html.rt-hiding (fade out
  .4s, then hidden); syncFocus(soft). (4) Colour change slower and softer: 1250ms cubic-bezier(.65,0,.35,1) circle with
  the new view fading .35→1 and the old .55. Checked live: panel open after 5 switches with page clicks, hero name
  "none" during rt-vt, reveal/hide classes and animations, no errors; the owner's saved prefs restored after tests.
  Round 5 (owner: a nice transition when focus mode is turned on; live TG 1.13.3): `.rt-dim` overlay (z 150, under the
  panel) plays once — a vignette closes around the text and lifts (1.7s) while a thin gold line runs across the top —
  the page around fades out (rt-hiding → rt-focus), the text settles (brightness .88 → 1), the exit pill drops in with a
  small bounce (.25s delay). The switch no longer calls apply(); it saves, paints and syncFocus(true). Reduced motion =
  none of it. Checked live at phone width: focus on, pill on, overlay cleared.
  Round 6 (owner: on phones the button and its menu filled the screen; live TG 1.13.4): ≤700px the button is a 44px
  round glass button with a progress ring (SVG circle, pathLength 100, stroke-dasharray var(--rt-p)) instead of the
  «N دقیقه مانده» chip; it slips away while reading down (after 300px) and returns on the way up / at the end, and hides
  while the sheet is open. The sheet is compact (grab handle, drag the head down > 70px to close, light scrim): text size,
  page colour as four 44px circles, focus switch, then «تنظیمات بیشتر» (.rt-more) unfolds .rt-adv (spacing, typeface,
  alignment, listening, contents, reset; text width hidden on phones — .rt-wide-only); folds back each time it opens.
  Desktop unchanged. Checked in a 375×812 same-origin iframe on the live article: sheet 409px of 812 (634 with «بیشتر»),
  button hides on the way down and returns on the way up, ring 21%.
  Round 7 (owner; live TG 1.13.5): (1) on phones the sheet jumped to the top when focus was turned on — the desktop rule
  `html.rt-focus .rt-panel{top:12px}` also applied to the bottom sheet; now only ≥701px (checked at 415px: sheet stays
  494–903 with focus on). (2) The reading bar (ui21.css .read-progress, under the menu, right to left) is now vertical:
  4px (3px on phones) along the right edge (inset-inline-start) from under the menu to the bottom, filling top → bottom
  (scaleY, gold glow); top:0 in focus mode, admin-bar offsets kept. ui21.js unchanged (same --p).
- Comments first (2026-12-01, owner; live TG 1.13.7): single.php prints tg_acc_comments() as the FIRST thing in
  .article-foot (then share actions, reading path / prev-next, related). account.css (end): `.article-foot >
  .cm-box:first-child{margin-top:0}` and a ≤700px block that tightens the box (padding 14, smaller title / avatars / text,
  textarea 70px, slim full-width sign-in button). read-tools.js: a thread with more than 3 top comments shows 3 + «نمایش
  همهٔ N نظر» (.cm-list.is-clip, phones only; opened by a #cm- link). Checked live: order comments → rd-actions → trail →
  related; box 270px at 375px for a visitor with no comments yet.
- Reading bar round 2 + focus bar round 2 (2026-12-01, owner; live TG 1.13.8): ui21.css .read-progress is now on the
  LEFT edge (inset-inline-end:10px; phones 4px), a rounded 6px track (4px on phones) from under the menu to 96px above
  the bottom (20px on phones), the fill grows by height (not scale) and carries a glowing round head (i::after). The
  focus pill lost its pulsing dot: desktop = glass capsule at the top centre (focus icon in a circle, «حالت تمرکز», a
  hairline, «✕ خروج»); phones = a compact chip at the bottom centre (icon + gold «✕ خروج از تمرکز», no label).
  Checked live at 415px: bar left 4px, top 18 in focus; pill 165×44 at the bottom centre, no dot. Desktop not
  re-checked (the owner's Chrome window was phone-sized).
  Round 3 (owner; live TG 1.13.9): focus pill flex-direction:row-reverse = «خروج» on the right, icon + «حالت تمرکز» on
  the left; desktop radius 14px (inner 10/9px). Reading-bar head dimmer than the bar (darker gold, small glow). Phones:
  plain 3px line, no head, no glow. Checked at 444px; desktop not re-checked.
- No red dots (2026-12-01, owner; live TG 1.14.0): end of style.css hides `.nav-links .nav-shop i` (pulsing dot beside
  «فروشگاه»), `.fresh-badge i`, `.vid-now i`, `.vid-livebar i`; the header «فروشگاه» box radius 999px → 10px. The archive
  tree's legend / link dots (gold, meaningful) were kept. Checked live on the home page (radius 10px, dots hidden).
- Performance + showcase (2026-12-01, owner sent 4 Lighthouse reports: LCP 4.6 s on .hero-cup-img, CLS 1.00; live TG 1.14.2,
  panel 1.19.1). TTFB from Iran ~0.6 s (the reports' 2 s came through the owner's VPN). Fixes: lux.css `.lux-intro
  .hero-cup-img{opacity:.01}` (opacity 0 is not "painted", so LCP waited for the curtain); front page preloads trophy-sm.webp
  (fetchpriority high) + irannastaliq.woff2; type.css fixed heights for `.hero-title .line` (1.3em) and `.lc-name` (1.7em)
  so the Nastaliq swap does not move the hero (CLS); hero plates use tg_img_attrs srcset 240/480/800 (+ lazy for plates
  2-3); lux.js gold dust = one pre-drawn sprite + globalAlpha, 40 motes on phones / 90 max. Measured live after: CLS 0.007,
  LCP ~0.9 s. «Unused JS» items in the reports were Chrome extensions. The owner's Chrome root font is 13px (browser font
  setting «small»), so text looks smaller to them than to most visitors. Dates / views bigger (end of style.css: body
  .card-meta .96rem, .article-meta 1.02rem, .fresh-meta, comment times, video meta). Home video section title
  «سینمای تخت جمشید».
  «ویترین صفحهٔ اول» rebuilt (owner: page buggy, too few options, what is it for): option `takht_showcase` now holds
  featured, featured_until (timestamp), picks (≤12), count 5|9|13, fill newest|popular (30-day takht_views, transient
  tg_sc_pop30 1 h)|random (seeded by the day)|cat + fill_cat, photo_only, exclude_cats, fresh_mode newest|pin|off +
  fresh_pin, hide[] (home section ids from `tg_home_sections()`, hidden by a wp_head <style id="tg-home-hide">). Theme:
  `tg_showcase_opts()`, `tg_showcase_fill_ids()`, `tg_home_latest( $n, $explain )` (explain = id → featured|pick|sticky|auto),
  `tg_fresh_post()` honours fresh_mode; front-page uses the count. Server (tools.php): GET /showcase (opts, rows with thumb /
  cat / pub, resolved preview, suggestions popular / alltime / newest, cats, sections, history), POST /showcase (merges only
  the keys sent — the writing page and bulk actions still post featured+picks only), POST /showcase/preview (pre_option
  filter, nothing stored), POST /showcase/restore {at}; option `takht_showcase_hist` = last 10 versions (each save pushes
  the previous one). Panel: `takht-panel/panel-showcase.js` (EXT.showcase; overrides panel.js's old showcase()), tabs
  «تازه‌های آرشیو» (count, featured + «ویژه بماند تا», picks with drag / arrows / make featured, fill rules, photo-only,
  excluded categories, finder with search + suggestion tabs, live preview with source dots), «تازه‌ترین مطلب», «بخش‌های
  صفحهٔ اول» (switches), «نسخه‌های قبلی»; sticky unsaved bar with «لغو تغییرات», leave guard in panel.js route(). CSS
  «ویترین صفحهٔ اول» at the end of panel.css (container queries on .sc-body). Tested in a mock harness (local Playground
  would not start: SQLite lock) and live in the owner's signed-in Chrome without saving: preview follows count / fill,
  undo works, no console errors. Nothing was saved on the host by Claude.
- Phone performance, «استعلام», SMS templates (2026-12-01, owner sent Lighthouse mobile 65 / desktop 93; live TG 1.15.0,
  panel 1.20.0). Mobile LCP 9.9 s = the CURTAIN trophy `.lc-cup` (render delay 2.65 s: lc-rise started at opacity 0) →
  keyframe from opacity .01. Phones (≤700px, end of lux.css): no .lc-shine (its CSS mask fetched trophy.webp a second
  time), no filters inside the curtain, no hero-title shimmer, no looping box-shadow on .shop-buy / #hero .shop-ribbon.
  inc/img.php: tg_img copies now also for `wp-content/themes/*/assets/img/` (season-1352/1353 were 1100 px originals);
  season cards, topic lead cards and the quiz photo use tg_img_attrs srcset. Scripts had NO cache lifetime (served as
  text/javascript, the host's default covers css/images only): `public_html/takht-new/.htaccess` got a «takht cache»
  block above «BEGIN WordPress» (mod_expires + Cache-Control 7 days for .js, both in IfModule); backup of the old file =
  `.htaccess-backup-2026-12-01` in the same folder. Checked: home 200, app.js max-age=604800. «Unused JS» 351 KB in the
  reports = Chrome extensions; app.js long tasks at ~6 s (forced reflow line 39) not changed.
  Shop: item field `ask` («در سایت قیمت با استعلام نوشته شود», price kept) + setting `ask_all` («همهٔ قیمت‌ها با
  استعلام»); `tg_shop_site_price()` nulls the price for tg_shop_items() and tg_shop_item() (so no card-to-card step);
  the panel list shows a «استعلامی» pill. SMS: `inc/sms.php` (required after account.php): option `takht_sms_tpl` =
  event → {on, tpl, vars [[NAME, source, text]], states} + `_admin` mobiles; events login (falls back to the old
  sms_template/sms_param until saved), welcome (added_user_meta tg_mobile), order_new / order_admin
  (takht_order_received), order_state (new action `takht_order_state` fired by takht-panel/shop.php; default states
  paid/sent/cancelled), pay_admin (takht_pay_reported). Sources: code, name, mobile, orderid, title, price, status, count,
  link, date (own Jalali converter tg_sms_jdate), time, site, text. Kavenegar: names must be token/token2/token3/token10/
  token20 (spaces → ZWNJ in token…token3). Filter `tg_sms_pre` for tests. Panel «کاربران سایت ← قالب‌های پیامک»
  (panel-members.js smsTplHtml / wireSmsTpl / smsTplOut; datalist of sms.ir names, name typed → value guessed), test per
  template via POST members/sms-test {event} with sample values. Not sent for real: the owner creates the templates in
  sms.ir and tests. Checked live (viewing only): login row read 198940 / OTP, 6 rows, shop switches present, no errors.
- Curtain on phones (2026-12-01, owner: «هر روز روی گوشی به هر کاربر فقط یک بار»; live TG 1.15.1): the inline intro script
  in functions.php (wp_head) plays the curtain on ≤700px screens once per 24 h per browser on ANY page (localStorage
  `tgIntroDay` = time of the last showing; without localStorage: once per session). Desktop unchanged (home every load,
  other pages once per session). Checked live in a 375 px frame: first load plays, second load and /shop/ skip, a key
  older than 24 h plays again; the test key was removed.
- Skeleton loading (2026-12-01, owner: «Yes, build it»; live TG 1.16.1): `assets/css/skel.css` + `assets/js/skel.js`
  (enqueued as `tg-skel` after tg-plus; dropping the two lines removes it). Behaviour after the 21st.dev «Skeleton Swap»
  (ddoemonn, id 23557, code retrieved 2026-12-01): skeleton only when the wait is > 120 ms, kept ≥ 380 ms, crossfade with a
  little blur. (1) Photos: skel.js gives every not-yet-loaded <img> `.sk-wait` (shimmering frame) and `.sk-in` when it
  arrives after > 120 ms; skips .article-body, the curtain, logo, hero trophy, avatars, eNamad, and the gallery wall
  (own shimmer); a MutationObserver covers pictures added later. (2) Search window (app.js): result-shaped `.sk-row`s
  while the article search is on its way; the old query's articles are cleared (postsQ) so the skeleton takes their
  place; results fade in (`.sk-fresh`). Checked live: 4 rows, results at ~500 ms. (3) «دسته‌ها» tree (tree-menu.js):
  `.at-wait.is-sk` rows shaped like the tree (dot, bar, count), shown after 120 ms; checked live: 6 → 12 real rows.
  The account page is rendered by the server (nothing to wait for), so it has no skeleton.
- Owner's batch 2026-12-01 evening (live TG 1.17.1, panel 1.21.0):
  (1) Phone hero (phone.css end): areas eyebrow / title+art / ribbon / lead / cta / stats (the «تازه» ribbon under the
  name), `.hero-title{font-size:min(18.5vw,78px)}` (vw so the visitor's font setting does not shrink it; «تخت جمشید» 200 of
  205 px at 375), `.lux-marquee` hidden on phones. (2) «در تاریخ ورزش ایران» (plus.css end + inc/today.php): tear-off
  calendar (red band with the month, two binder rings, big day, page edges), event card 190 px photo, title 1.85rem, the
  event's year as a large outlined watermark `.today-year` in the empty half. (3) Shop banner `.shop-featured.is-v2`
  (page-templates/shop.php + shop.css end): «ویترین» in 3 columns — the piece in a tilted gold frame under a light beam
  (whole picture), specs as chips (4) + 2 points + «و N ویژگی دیگر در جزئیات», and «در ویترین هم ببینید» = 3 more available
  pieces (`.sf-mini[data-code][data-shop-open]` opens their details); 387 px tall at 1920. (4) Staff sign-in (login.css
  «round 2» + login.js): the site's trophy (trophy-sm.webp) floating on a lit floor instead of the drawn cup, no centre
  line, no language box, links in one row. Sign-in form is sent with fetch (redirect:'manual'): a redirect = success →
  drawn tick «خوش آمدید» + bar, trophy glows, a dark-gold iris (`.lg-iris`, clip-path circle from the trophy) covers the
  page, then location = redirect_to (~2.3 s). Any other answer = WordPress's page written in as it came (password never
  sent twice); fetch error → normal submit. Success animation checked live without signing in (DOM simulated); a real
  sign-in was not done by Claude. (5) Dashboard: «N مقاله منتظر دسته‌بندی» and «N نشانی شکسته…» moved from the top row
  into «وضعیت فنی» (`.tp-devtodo`, counted in its pill) for developers; editors still see them on top.
  (6) «اعضا و نقش‌ها» round 2: `takht-panel/staff.php` (REST GET/POST /staff, POST/DELETE /staff/{id}; developers only)
  + `panel-staff.js` (EXT.team replaces panel.js team()). Levels = real roles: dev (administrator + mode dev), admin
  (administrator, no «فنی»), editor, author, contributor. Add member: name + e-mail + level → random 32-char password never
  shown + WordPress's own «set your password» mail (wp_new_user_notification). Level select, password-reset mail
  (retrieve_password), block (tg_blocked + all sessions destroyed; the theme's authenticate filter refuses sign-in),
  delete only after choosing who receives their articles (wp_delete_user reassign; articles never deleted). Never
  yourself; always one active developer. `tg_last_login` now also saved for staff on wp_login. Live list (viewed only):
  4 members; an account «ادمین» with a member-style login m_okbtvgyekn holds the author level — the owner should check it.
  TG 1.17.2 (owner): the hero «تازه» ribbon is hidden on phones (phone.css end; grid without the ribbon row). Checked at 375 px.
  TG 1.17.3 (owner): staff sign-in page darker (login.css «round 3»): page #0f0c08 with a soft gold light behind the trophy,
  card dark solid glass with a thin gold edge, darker fields. Checked live.
  TG 1.17.4 (2026-12-02, owner: like the copy-code screen; calmer blurred centred background; trophy higher, card centred;
  bigger text; dot of «ن» in «پنل» cut; a soft glow round the whole screen that changes colour with the card): login.css
  «round 4» + login.js. `.lg-lines` = the copy-code screen's flowing gold lines (every 3rd of 36 per side, 42–58 s, blur
  2.2px, own layer); `.lg-halo` = fixed inset box-shadow glow round the screen; `.lg-edge` = conic light running round the
  card; trophy badge `.lg-badge` (spinner / tick / ✕). State on `<body data-st>`: idle gold, wait yellow (on submit),
  ok green (success → tick + iris), bad red (WordPress page with #login_error, back to idle after 4.2 s); halo, edge and
  badge share the --e1..--e4 / --halo variables. Centring: body border-box, padding top = trophy room, bottom 41 px less
  (the links row) → card mid = 430 of 860, 370 of 700 (short screens shift it down so the trophy fits). Title 3rem with
  padding .85em/.6em cancelled by margins (gold background-clip text paints only its padding box). Checked locally in the
  built-in browser on a copy of the live page (positions, four state colours). LIVE 2026-12-02 (owner gave cpsess8825490643):
  live at 1440x860 card mid 430, trophy top 10, no scroll, Nastaliq loaded; title ink 204–282 inside the gold paint box
  183–320 (dots of «پنل» not cut).
  TG 1.17.5 (owner: the yellow «checking» was not noticeable): vivid yellow wait state (#ffd60a/#ffc300, screen glow
  inset 140px at .75 + a 3px yellow frame pulsing .8 s, thicker edge, yellow card shadow, bright button, glowing trophy)
  and login.js holds «wait» at least 1.4 s before success / WordPress's answer. Checked live (state set by hand).
  TG 1.17.6 (owner: the screen glow must not be loud): in «wait» only the CARD is vivid yellow; the screen glow is a calm
  yellow (rgba(255,204,0,.3), 90px, no frame line, slow breathing 2.4 s). Checked live.
- Outgoing mail (2026-11-30, owner: «کد ورود با info@takhtejamshidcup.com ارسال شه که اسپم نشه»; live TG 1.12.1, panel
  1.18.3): option `takht_mail` (theme `tg_mail_settings()` in inc/account.php: from = info@<domain>, name, smtp, host
  mail.<domain>, port 465, secure ssl|tls|'', user (empty = from), pass). All mail from wordpress@ / no-reply@ now leaves
  as info@, and PHPMailer `Sender` (envelope / Return-Path) = the same mailbox so SPF aligns for DMARC. With smtp on and a
  password saved, `phpmailer_init` (priority 99) sends through the mailbox (authenticated SMTP, 12 s timeout); if SMTP
  fails, `wp_mail_failed` (priority 5) resends the SAME PHPMailer object with mail() and logs «SMTP جواب نداد…»
  (channel mail, level 3/4); tg_acc_mail_send() counts that as sent. Panel «کاربران سایت ← ایمیل خروجی» (own form,
  REST takht-panel/v1/members/mail + /mail-test: test goes through SMTP only, no fallback, and returns PHPMailer's error).
  The mailbox password is typed by the OWNER (never by Claude), shown back only as ••••••••. mail.takhtejamshidcup.com:465
  answers with a valid Let's Encrypt certificate (Exim on melon.7ho.st). Local test: wrong host → clear error, fallback ran
  (Playground cannot send mail at all). Owner confirmed 2026-11-30: the test mail arrived in the Gmail inbox, not spam.
- SMS failure details (2026-12-01, owner: sms.ir login code never arrived; live TG 1.12.3, panel 1.18.4): settings were
  smsir / template 198940 / param OTP (template text uses #OTP#), ready=true; the event log had 4 REST 502s on
  account/sms/send = sms.ir answered something other than status 1, but the answer was thrown away. Now
  `tg_acc_sms_fail()` (inc/account.php) keeps it in $GLOBALS['tg_sms_err'] and logs channel http / sms_failed / level 3
  with the gateway's HTTP code, status and message; the panel's «فرستادن پیامک آزمایشی» shows that text. api.sms.ir is
  reachable from Iran and from abroad (answers 401 «کلید وب سرویس نامعتبر است» to a fake key). Cause still unknown until
  the owner presses the test button (likely: template not yet approved, key limited to other IPs, or no credit).
- eNamad (2026-11-30, owner; live TG 1.11.6): `<meta name="enamad" content="70235389" />` printed by functions.php
  at wp_head priority 1 on every page (checked live on the home page as a visitor: in <head>, once). The owner presses
  «تایید متاتگ» on the eNamad site. Keep this tag.
  The first «تایید متاتگ» failed («متاتگ … گذاشته نشده است») although the tag was there for http/https, with and
  without www (byte 1,099, inside <head>) — probably the checker could not reach the host or ran early. Second proof
  added the same day: an empty `70235389.txt` in `public_html/takht-new/` (the root .htaccess sends every request
  to WordPress's folder, so a copy in `public_html/` alone gave 404; that copy is also there, harmless). Checked:
  https/http/www → 200, text/plain, 0 bytes. Keep both the tag and the file.
  Then all three eNamad checks (meta, file, title) failed again. Diagnosis: DNS fine (A 136.243.80.35, Hetzner DE, no
  AAAA); the site answers from inside Iran without the local proxy (port 10809 = the owner's VPN; curl uses it unless
  `--noproxy '*'`) and to any client signature (curl/Go/python/Java/HEAD). cPanel Raw Access log (read in-page, not
  saved) from 01:30 to 01:42 Tehran shows NO request for 70235389.txt except Claude's own tests (172.236.208.93 = VPN,
  82.180.242.117 = direct) → eNamad's checker never reaches the web server. Message for the host's support (firewall /
  reachability from Iranian datacenters, whitelist eNamad): `migration/ENAMAD-SUPPORT-MESSAGE.md`.
  The owner then bought the seal (id 8988119). Trust seal in footer.php `.fb-trust` (footer bar, beside the copyright),
  the owner's code UNCHANGED: referrerpolicy='origin', target _blank, NO rel attribute (eNamad: «rel="noopener
  noreferrer"» hides the logo). Light tile only after the image loads (`.fb-trust.is-on`, small inline script), so no
  empty white box while it is missing. At 2026-11-30 02:20 trustseal.enamad.ir answered 503 from inside Iran and nothing
  through the VPN — eNamad says a new seal can take 24 h to appear; after that, the owner sends them a ticket. Live
  TG 1.11.8.
  TG 1.12.0 (owner: «یه باکس قشنگ برای اینماد تا زمانی که نمایش داده بشه»): `.fbt-card` beside eNamad's untouched
  link — gold shield-with-tick SVG, «نماد اعتماد الکترونیکی», «ثبت‌شده در اینماد · شماره ۸۹۸۸۱۱۹», «enamad.ir», a
  slow light sweep; it links to the same trustseal page. While the image is missing, eNamad's link stays in the page
  at 1 px (still loading); once the image loads (`.fb-trust.is-on`) our box hides and the real seal shows on the
  white tile. Checked desktop + 375 px locally, live box shown.
  2026-12-01: the seal image now answers from inside Iran (direct: 200, 125x136 PNG, grey eNamad logo + 5 stars) but
  NOT through a foreign IP / VPN (eNamad blocks those) - so a visitor on a VPN sees our box, others see the real seal.
  Owner asked to drop the line «ثبت‌شده در اینماد · شماره …» from the box (TG 1.12.2).
- Season card photos (2026-11-29, owner; live TG 1.11.5): `tg_seasons()` takes a fixed photo from `$own` (year → file in
  assets/img/) before the season's first article photo; 1352 = `season-1352.webp` (owner's photo: the team holding up
  the flower basket, 1100×619). Used by the home film strip and /seasons/ (template-parts/seasons.php).
  TG 1.11.5 (owner: the contain fade-in left the widened card half empty — always fill the card like the others):
  `$own` = year → [file, focus while narrow, focus when widened]; `.season-card.has-own` with inline `--sc-x/--sc-xh`,
  object-position slides between them on desktop hover/focus (≥1101px). 1352 = 12% → 28% (basket, then basket +
  players); 1353 = `season-1353.webp` (owner's Taj team photo with the trophy, 1100×680), 60% → 55%.
- /seasons/ top scorers by year (2026-11-29, owner; live TG 1.11.2): page-templates/seasons.php groups the «آقای گل‌ها»
  articles (category top-scorers, 20 posts; titles «نام (N گل)» carry no year) under «جام ۱۳۵۲ … ۱۳۵۷», most goals first,
  «آقای گل» badge on the season's top goals. Match through inc/seasons.json scorers: same goals + same name (near
  spelling allowed: «نظام آزادی» = «نظام‌آبادی»); the owner's own placements in `$tg_own` (title → season):
  «عزیز اسپندار (10 گل)» = 1353 (owner, 2026-11-29; it had first been put in 1352 by posting order). Inside a season:
  goals, then the row order of the owner's table (1353: مظلومی، اسپندار، شرفی; both 10-goal men get «آقای گل»); goals that differ from the table (حبیب شریفی 8 vs
  7) fall back to the name in one season only. Unmatched → «فصل‌های دیگر» (none now). Note: `sed -i` in Git Bash turns
  CRLF files (functions.php, style.css) into LF — use Python for edits there.
- «دسته‌های آرشیو» drill-down (2026-11-29, owner: the first tab of «دسته‌ها» should open level by level like the
  historical trees and end with the articles; live TG 1.11.0): `inc/cat-tree.php` → REST `takht/v1/cat-tree` (public,
  same {l,u,k} shape as the archive tree; category = {l, u, n (articles in the branch), k: [sub-categories…, its own
  articles…]}, article = {l, u, a:1}; links site-relative and rawurldecoded; one SQL query for all post↔category pairs;
  transient `tg_ctree`, stamp option `tg_ctree_stamp` in the data URL (`TG_ATREE.cats`), refreshed on save_post_post,
  deleted_post, set_object_terms (category), category create/edit/delete). ~206 KB raw / ~20 KB gzip for 1,076 articles.
  tree-menu.js: `Source` objects (HIST = archive tree, CATS = categories), `Tree(box, src)`; root `cats:1` changes the
  side panel (دسته / مقاله counts), rows show «N زیرشاخه» + article count, article rows (`.is-post`) have a page icon.
  Desktop: `[data-ctree]` in #navMega opens when the panel opens (cats tab), the old `.nav-mega-cols` stay in the HTML
  for no-JS and are hidden (`.nav-mega.has-ctree`). Phones: `[data-ctree]` inside `.mm-cats` replaces the folding
  `<details>` lists (hidden by JS), opens on the first menu tap. Position remembered per tab (sessionStorage `tgCtree`).
- Articles in several categories (2026-11-29, owner: attach an article to a sub-branch, e.g. «تقدیم به بیژن رفیعی عزیز»
  (709, in «آرشیو») under «تالار مشاهیر رسانه › قلم های زرین ورزش › بیژن رفیعی»; live panel 1.18.2): link icon on every
  category row (except «آرشیو») opens `linkSheet()`: search any article, «وصل کن» / «جدا کردن». An article only in «آرشیو»
  moves there; otherwise the category is ADDED and its own category stays; detaching its last category sends it back
  to «آرشیو». WordPress returns a post's categories sorted by name, so the article's own («home») category is post meta
  `_tg_home_cat` (REST `takht.home`, set by the panel whenever a post has 2+ categories; 0 clears it); theme filter
  `get_the_categories` puts it first (cards, breadcrumbs, tg_main_cat) and `tg_trail_term()` follows it. Panel helpers
  `homeOf()/ordered()/withHome()`; quick edit, bulk move and the writing page keep the extra links (writing page:
  «دسته‌های دیگرِ این مقاله» chips + «وصل کردن به دستهٔ دیگر» select). No article was linked by Claude on the host.
- Categories to ANY depth (2026-11-29, owner: «هر چقدر دلش خواست … در هر دسته‌بندی‌ای»; live TG 1.10.6, panel 1.18.1):
  CAT_MAX_DEPTH removed from panel.js; «+» (زیرشاخهٔ تازه) on every category except «آرشیو»; the sheet has «دستهٔ اصلی |
  زیرشاخه» with a parent list of the whole tree (full paths); level label «سطح ۳…» on rows from level 3; nested groups
  keep stepping in. Site: `tg_cat_tree()` is recursive (one get_categories, cache key `tg_cat_tree3`, empty branches
  dropped, level 2 by size, deeper by name); `tg_nm_deep()` (mega menu, nested `.nm-sub2.is-deep`) and `tg_mm_deep()`
  (phone menu, nested `details.mm-sub2`); category chips count every level below (`child_of`). Tested locally with a
  5-level chain made through the panel's own form (deleted after).
- Second row of sub-categories (2026-11-27, employer: main › sub › sub-sub, live; TG 1.7.4, panel 1.12.1). WordPress
  always allowed any depth; the limits were ours. Panel (panel.js): `CAT_MAX_DEPTH = 2`, `catDepth()`, `catPath()` = full
  path, `catOptions()` walks every level (writing page / filters), the tree renders a sub with children as its own
  foldable `.tp-cgroup.is-nested` with `.tp-crow.sub2` rows on a dashed guide line, «+» on mains and subs, search matches
  any level, the sheet has a third kind «زیردستهٔ دوم» (parent list = «اصلی › زیردسته») with an address preview of the whole
  path. Site: `tg_cat_tree()` cache key `tg_cat_tree2`, each kid has `kids` and counts add up both levels; «دسته‌ها» mega
  menu `.nm-sub2` under its sub, mobile menu nested `details.mm-sub2`; category-page chips count the deeper level and
  mark `.has-kids`. Breadcrumbs already showed every ancestor. Moving an EXISTING category under another was not added
  (its address would change) — ask the owner first. Ideas from 21st.dev searches «Tree View» (uibrik) and
  «Multi-level Collapsible Menu» (guide lines, folders easing open); the day's 2 code retrievals were already used.
- «ی‌ک» unifier fix (2026-11-27, owner: «غیر فعاله و پیغام میده چیزی برای یکسان سازی وجود نداره», panel 1.12.2): the
  writing page's button now also turns ى→ی and Arabic-Indic digits (٠-٩, what Arabic phone keyboards type) into Persian
  digits, counts changes in the title and summary too, and turns Latin digits into Persian only in Persian-majority text
  nodes outside dir=ltr/code/pre/links, never inside words, addresses or numbers like 2:1 / 1.5. A scan of 500 live posts
  found ي 189, ى 43, ك 47 and 0 Arabic-Indic digits; ى was missing from the old rule.
- Quiz fix (1.7.4): `.btn` display beat the `hidden` attribute, so «زندگی‌نامه را بخوانید» (which names the answer) showed
  before any answer; now `.quiz-box [hidden]{display:none !important}` — it appears after a right or a wrong answer.
- 2026-11-27, owner's batch (live; TG_VERSION 1.8.0, TAKHT_PANEL_VERSION 1.13.0, TAKHT_SHELL_VERSION 1.0.4):
  (1) Panel easier on the eyes: whole panel one step lighter (tokens + sticky bars at the end of panel.css, sidebar tones in
  shell.css); writing page has a cream «کاغذی» sheet (`.tp-write.is-paper`, default on, button in the bar, localStorage
  `tpPaper`='0' turns it off). Text colours picked in the editor are meant for the site's dark page, so a light-gold colour
  may read faintly on paper. (2) List search box: `#takht-panel label{display:grid}` beat `.tp-tb-find{display:flex}`
  (icon above, text below) → `#takht-panel label.tp-tb-find`. (3) Save rows stay in reach: `.tp-savebar.is-static` /
  `.is-stick` stick to the bottom (shop settings, video settings, site settings, showcase). (4) Shop terms box is always
  open (`div.shop-terms`, no details). (5) «در تاریخ ورزش ایران»: one event at a time with «رویداد بعدی»/قبلی and «N از M»
  (plus.js `[data-today]`); a day that has events shows ALL of that day's events and nothing else; otherwise the next
  10 days (up to 6). Without JS the list shows. (6) Card-to-card: card drawn as brushed slate-blue metal with a gold chip,
  like the owner's own card (no bank logo copied; bank name = the owner's text); bigger type in the whole pay box; the
  buyer sends a PHOTO OF THE RECEIPT instead of tracking number / last 4 / time (field `receipt`, stored by the
  mu-plugin's `takht_reports_store_photo()` in uploads/takht-visitor/, `_tr_pay['receipt']`); the panel order card shows
  it via admin-post `takht_shop_receipt` (nonce). The old three-field report is still accepted by the endpoint. A saved
  pay_note with the old default sentence is shown with «عکس رسید» instead. Never put «·» after an order number (it read
  «۱۱۰۴ ۰ ۴۲۰»). Tested end to end on the local test site only (dummy Luhn-valid card 6037990000000006 there), not live.
  (7) Club page: kicker «تاریخچهٔ باشگاه در جام تخت جمشید»; larger labels/numbers (`.club-facts`, `.rk-facts`, season
  cards, scorers; block at the end of plus.css); «رتبه در فصل‌ها» has a second, narrower drawing for phones
  (`tg_club_rank_stage( $c, 'phone' )`, 380 wide, same type sizes) so all six seasons fit without sliding; on phones the
  «سکوی قهرمانی» label sits under the band. `tg_today_map_v2_` cache key (local rebuild).
- Pay card round 3 (2026-11-28, owner sent a photo of a black bank debit card to copy; live TG 1.9.1): `.shop-paycard.is-black`
  (shop.js markup + end of shop.css): matte black, bank name (the owner's own text) + «Debit Card», blue chip, gold
  number with a red arrow, gold holder name, nine gold rosettes; copy button under the card; no bank logo, no expiry
  date or CVV2. The owner gave a new card number and holder name in chat: NOT typed by Claude — the owner enters them
  (and the bank name) in «فروشگاه ← تنظیمات فروشگاه»; the number passes the Luhn check.
  TG 1.9.2 (owner: «لوگو بانک پاسارگاد … دقیقا»): bank logo `assets/img/bank-pasargad.webp` cut from the owner's own card
  photo (straightened, background removed; soft because the photo is small — swap in an official logo file if the owner
  sends one), shown only when the bank name contains «پاسارگاد» (`.has-logo`, TGShop.banks = assets/img/ URL).
  TG 1.9.4 (owner then sent the bank's own flat 400×250 card image, «اینه عکس اصلی»): card rebuilt as `.shop-paycard.is-bank`
  laid out in proportion to that image (cqw units; physical left/right like the image): top streak, bank name + «کارت
  نقدی», blue network badge left (`card-chip-blue.webp`), logo right (`bank-pasargad.webp`, recut from the flat image,
  only for «پاسارگاد»), red arrow, number in a dashed box, ten rosettes (`card-rosette.webp`), holder name where the
  image has CVV2. Never show expiry/CVV2. The older `.is-black` CSS was removed.
  TG 1.9.5 (owner sent a finished Pasargad card image with their number printed on it: «نوشته بالاشو حذف کن و تمیزش کن»):
  `assets/img/card-pasargad.webp` = that image with the header text AND the printed number inpainted away (OpenCV TELEA)
  and the white edge cropped; `.shop-paycard.is-photo` (only for «پاسارگاد») draws the number and holder name from the
  shop settings on top (`.pcp-num`, `.pcp-name`), so the picture and the copy button always agree. Other banks keep
  the drawn `.is-bank` card.
- 2026-11-29 (owner; live TG 1.10.6, panel 1.18.1): (1) bot account «francisca7742» (disposable e-mail, Chrome 103,
  made through WordPress's own wp-login.php?action=register, which was open) — the owner closed WordPress's sign-up
  themself and asked for the account to be deleted: deleted on the host. (2) «حذف کامل» on member cards: REST DELETE
  `takht-panel/v1/members/{id}` (manage_options only; never staff or yourself; wp_delete_user; comments stay, orders
  keep their contact copy); list reply carries `canDelete`. (3) Club «فولاد خوزستان» is now «نیرو اهواز» everywhere
  visitors see (owner: no «فولاد» on the site for this club): slug `niroo-ahvaz` (/club/foolad/ → 301), seasons.json
  rows carry the season's own name (1352 نورد اهواز، 1353 آب و برق اهواز، 1354–57 نیرو اهواز; alias field dropped),
  1355 scorer club «نیرو» → «نیرو اهواز». Eight articles still contain «فولاد» but none is this club in the cup years
  (Foolad Khuzestan 1371/1379, Foolad Yazd, a Tehran youth club, surname Fooladi) — not edited. (4) Bank Melli club
  page photo = the owner's team photo `assets/img/club-bank-melli.webp` (override map `$own` in tg_club()).
- Visitor accounts (2026-11-27/28, owner: «حساب کاربری … همه چیز تمام»; owner chose email+password AND mobile+SMS code,
  saves, reading history, shop orders, comments, and a panel screen). TG 1.9.0, panel 1.14.0, shell 1.0.8.
  Theme `inc/account.php` (REST takht/v1/account/* + takht/v1/comments, /account/ rewrite → template `account.php`,
  `assets/{css,js}/account.*`). UI after the 21st.dev «Magic Link and OTP Code Login Form» (dhxwhy, id 37523) and «Sign
  Up Flow» (romanvasnev, id 40166), both code-retrieved 2026-11-27, rewritten as plain JS. Members = role subscriber,
  random login `m_…`, no wp-admin (redirect to /account/), no toolbar; WordPress's own registration stays off.
  Meta: tg_mobile (verified by code), tg_saves [{t:p|v,id,at}], tg_hist [{id,at,pct}], tg_blocked, tg_joined_via,
  tg_pass_set, tg_last_login. Orders: `_tr_user` (set on takht_order_received when the request carries the member's
  nonce — shop.js sends X-WP-Nonce) or the member's verified mobile as contact; «حساب من» opens the pay step with
  `?tg_pay=ID.me` (tg_shop_pay_order accepts token «me» for the owner). Comments: WordPress comments, ONLY through
  takht/v1/comments (members, always held for approval; `comments_open` is false site-wide so wp-comments-post.php
  takes nothing). Settings option `takht_account` (register, comments, sms_provider kavenegar|smsir, sms_key — typed
  by the OWNER in «پنل ← ساختار سایت ← کاربران سایت», never by Claude —, sms_template, sms_param). SMS: 5-digit code,
  hashed in a transient 5 min, 5 tries, 60 s between sends, 8/hour per connection; filter `tg_acc_sms_pre` lets a test
  answer instead of the gateway. Panel: `takht-panel/members.php` + `panel-members.js`: «کاربران سایت» (list, search by
  name/email/mobile, block = sessions destroyed, settings, test SMS) and «محتوا ← نظرها» (approve / take down / spam /
  trash / reply as staff; badge = moderated count; the sidebar's «دیدگاه‌ها» now points here). wp_localize_script sends
  scalars as text: account.js converts them («0» read as true showed a 0% resume pill). Tested end to end locally
  (email sign-up/sign-in/wrong password/reset, SMS sign-up via the test filter, save, history + resume, comment +
  staff reply, order + pay step from the account, block/unblock, phone 375 px). SMS against a real gateway NOT tested:
  the owner must save a provider + key and press «فرستادن پیامک آزمایشی». All live since 2026-11-28 (panel 1.14.0 checked).
  Sign-in round 2 (2026-11-28, owner: «برای ورود و ثبت نام … از این استفاده کن» = the 21st.dev «Magic Link and OTP Code
  Login Form»; live TG 1.9.6): passwordless by default. account.js `AuthCard`: header bar (logo, name, «بدون رمز» pill),
  ONE field for email or mobile (mobile only when SMS is on) → code step with the opening envelope, separate code boxes
  (paste / one-time-code autofill / arrows / backspace), auto-check, shake, resend countdown → success stamp with
  «ایمیل تأیید شد»; footer steps ایمیل · کد · ورود; «ورود با رمز» link keeps the password route (+ lost password). The
  password sign-up form is gone: a new email or number gets an account on its first code (name step after). Server:
  takht/v1/account/email/send|verify — 6-digit code by wp_mail, hashed in a transient 10 min, 5 tries, 30 s between
  sends, 8/hour per connection; meta tg_joined_via='code' (password form then asks no current password), tg_email_ok.
  Filter `tg_acc_mail_pre` lets a test capture the code. Tested locally end to end; real e-mail delivery from the host
  NOT tested (the owner should try once; if mails do not arrive, an SMTP plugin is needed).
  TG 1.9.7 (owner: field ugly while typing, «ورود با رمز» bigger, texts «AI slop»): Chrome autofill colour painted over
  (`-webkit-autofill` inset shadow), LTR field gets a physical padding-left (logical padding follows the input's own ltr
  direction); «ورود با رمز» is a full-width button under a «یا» divider; plain wording: «ورود به حساب», «ایمیلتان را
  بنویسید تا کد ورود برایتان فرستاده شود.», «دریافت کد ورود», «هنوز عضو نیستید؟ با همین کد عضو می‌شوید.», «کد ورود را
  بنویسید», «ارسال دوباره (۰:۲۸)», «یک قدم مانده», pill «ورود با کد». Avoid catchy slogans in UI copy.
- Sign-in round 3 + mails (2026-11-28, owner; live TG 1.9.9, panel 1.14.2): card icon/title/line centred, the
  dialog's × on the right. Mails: `tg_acc_mail_layout()` / `tg_acc_mail_send()` in inc/account.php = one designed HTML
  frame (dark header + logo, white sheet, code in a dashed gold box / gold button) with a plain-text AltBody
  (multipart) for the login code, the welcome mail and WordPress's reset mail (`retrieve_password_notification_email`).
  Default sender wordpress@ → «جام تخت جمشید <no-reply@takhtejamshidcup.com>» (wp_mail_from filters). cPanel Email
  Deliverability: DKIM/SPF/PTR valid; DMARC installed 2026-11-29 on the owner's request («رکورد DMARC رو نصب کن») =
  cPanel's suggested `_dmarc.takhtejamshidcup.com TXT "v=DMARC1; p=none;"` (monitor only, rejects nothing); confirmed on the
  authoritative NS ml1.7hostir.com. The .net domain was not touched.
  Sign in with Google: settings `google_id` / `google_secret` in option takht_account (typed by the OWNER in
  «کاربران سایت», secret shown as ••••+4); redirect URI = REST GET `takht/v1/account/google` (start: state in a
  transient + httponly cookie `tg_gstate`, 10 min; back: code exchanged at oauth2.googleapis.com/token, id_token claims
  checked aud/iss/exp/email_verified). Staff emails refused (they use wp-login). New member tg_joined_via=google.
  Errors return to /account/?tg_g=<code> (TG_ACC.gerr). The button (`.mk-google`, Google's white pill) shows only when
  both are saved. Playground's CLI drops an `error` query param, so "no code" also counts as cancel. Tested locally with
  a faked token endpoint; NOT tested against real Google (needs the owner's OAuth client). Google is filtered in Iran.
- Account page round 2 (2026-11-28, owner: «صفحهٔ اکانت خیلی بهتر … پرآپشن‌تر», cancel/delete orders, settings icon
  unrelated, «پ» avatar ugly; TG 1.10.0, panel 1.14.3; built + tested locally, LIVE since 2026-11-28 (all
  10 files checked by size; /account/, /, /shop/, /archive/ 200 without errors)). Designs from 21st.dev searches «User Profile Dropdown Menu» (shadcnspace), «Settings Sidebar Layout»
  (felipemenezes098), «Order History» (kavikatiyar); no code retrieved (day's quota used). `tg_acc_avatar()` (ring +
  dark face + gold letter + green dot) in header, menu, phone menu and page; member header button opens `.acc-menu`
  (links, panel for staff, خروج; Esc/arrows). Icons: real cog `gear`, new account/idcard/shield/book/… in
  `tg_acc_icon()`. account.php: banner (loader-bg ruins) + chips + 4 stat tiles; side menu grouped فعالیت من / خرید /
  حساب; panes خلاصه (completeness ring, resume, open order with steps, saves, suggestions from read categories),
  نشان‌شده‌ها (+search), ادامهٔ مطالعه (filter, remove one: REST account/history/remove), سفارش‌ها (4-step tracker;
  «لغو سفارش» only in new/await/contacted → REST account/order/cancel: state cancelled, `_tr_cancel` {by:buyer,at,why},
  hold released, takht_log; «reported» = contact the shop; «برداشتن از فهرست» for cancelled/sent → `_tr_hidden_by`
  meta, the order is never deleted), نظرها («پس گرفتن» pending → wp_trash_comment), مشخصات (+ «دریافت فایل» = GET
  account/export JSON), ورود و امنیت (sign-in ways, password, account/sessions = wp_destroy_other_sessions, delete).
  `#settings` maps to `#profile`. Styled yes/no `<dialog data-acc-ask>`. Panel order card shows «به دست خریدار».
- Mail round 3 + paste fix (2026-11-28, owner; live TG 1.10.1): (1) a pasted code left the last box looking selected (focus
  runs select(); put() now puts the caret at the end, and `.mk-boxes input::selection` is transparent). (2) The code is
  no longer in the subject («کد ورود به جام تخت جمشید») or the preview line. (3) «کپی کد ورود» button under the digit
  boxes → `/account/#otp-CODE` (the part after # never reaches the server): account.js shows `.acc-otp-dlg` (code +
  clipboard copy with an execCommand fallback), removes the hash, and hands the code to any sign-in card waiting at the
  code step in another tab of the same browser (BroadcastChannel 'tg-otp', localStorage 'tgOtp' + storage event), which
  fills the boxes and checks the code by itself (tested locally across two tabs). (4) Moving background in the site's
  colours, from the 21st.dev «Sparkles Title» (uilayout.contact, id 26153, code retrieved 2026-11-28): mail apps run no
  code, so it is drawn as GIFs with the site's fonts — `assets/img/mail-head.gif` (900×300, 16 frames, 239 KB: light sweep
  over the Nastaliq name, three-layer glowing line, twinkling sparkles; only those regions change per frame) and
  `mail-bg.gif` (240×240 tile, 10 KB, twinkling gold points on #120d08) as the page background; Apple Mail/iOS also get
  CSS keyframes (glow, running gold rule). Card on parchment, footer on ink. mail-head.jpg removed from the repo (still on
  the host, unused). Frames were drawn on a canvas on the local test site and assembled with PIL (shared palette, no
  dither: dithering made it 1.2 MB). 21st.dev has no ready e-mail templates (only shadcn-labs «Email Progress Bar»).
- Copy-code page round 2 (2026-11-28, owner: «فقط پیام موفق بودن ورود را ببیند»; the account page showed behind the code
  dialog, sometimes signed in, sometimes not; live TG 1.10.3): /account/#otp-CODE now covers the page completely (inline
  wp_head script on the account page adds `html.tg-otp-mode` before paint; `.acc-otp-screen` on the mail-bg tile) and
  talks to the waiting tab: it posts {code, from}; the card at the code step answers {ack} at once and, after the check,
  {result: ok|bad}; ok → only «وارد شدید» + «رفتن به حساب من»; bad → message + code + copy; no ack within 1.6 s (no
  waiting tab, or the mail app's own browser) → code + copy; no result in 15 s → code + copy. The localStorage backup is
  written only without BroadcastChannel (receiving both wiped `st.via`, the id to answer). Bug found in testing: a
  `var body` in that block was overwritten by the reading-progress `var body` later in account.js (same function scope)
  → renamed `obody`. Tested locally across two tabs (and a third tab listening to the channel).
- Copy-code page round 3 (2026-11-28, owner: no pointer, no «رفتن به حساب من», no word «زبانه», card and background
  «خیلی خفن‌تر» from 21st.dev, no stars; live TG 1.10.4): the gold lux pointer was hidden with the page
  (`html.tg-otp-mode body > .lux-cursor/.lux-burst{visibility:visible}`). Success = drawn tick (circle + check stroke,
  two ripples), «ورود انجام شد», display-name chip, «حالا می‌توانید این صفحه را ببندید.», no button. Background after
  the 21st.dev «Aurora Hero» (sarmaasis): four blurred gold/amber light blobs drifting (CSS keyframes) and easing
  toward the pointer (--mx/--my), masked grid, SVG film grain. Card after «Animated Border» (kevingirelli) + «Glass
  Shine Card» (dhileepkumargm): dark glass with backdrop blur, a light running round the edge (`@property --otp-a`
  conic gradient masked to the border), one shine sweep, trophy on top. Designs only: the day's 2 code retrievals were
  used (Notification Center, Sparkles Title).
- Event log «فنی ← گزارش رویدادها» (2026-11-29, owner: «یک سیستم لاگ کامل و خفن … همه چیز تمام»; live panel 1.17.0,
  shell 1.0.12). `mu-plugins/takht-panel/audit.php` + `panel-logs.js` (`#logs`, manage_options + dev mode) + CSS
  «گزارش رویدادها» at the end of panel.css. Table `{prefix}takht_audit` (option takht_audit_db; level 1 info…5 critical,
  channel, action, object_type/id, user_id, ip, ua, url, title, meta JSON). `takht_audit( channel, action, title, args )`.
  Records: sign-ins/out, failed sign-ins, password resets, wrong / too many login codes (theme inc/account.php), Google
  sign-in failures; new members, role changes, account deletions, staff e-mail/password changes; article/page edits
  (title change, text delta), permanent deletes, categories/tags, media upload/delete; comments and status changes; shop
  order / receipt / buyer cancel; settings (whitelist; arrays log only the changed field NAMES, secrets never), plugins,
  theme switch, updates; e-mail sent/failed (recipient masked); PHP fatal errors (shutdown); REST 5xx. tools.php
  takht_log() fires `takht_log_written` → mirrored (except member/order, which have richer entries); the old activity
  table was copied in once (option takht_audit_seeded). PRIVACY (owner's choice «فقط رویدادهای امنیتی»): IP + browser
  only for security events and staff actions; secrets in addresses (key, token, code, tg_pay, nonce, pass) are blanked.
  Retention: WP-Cron `takht_audit_trim` daily — info/notice 180 days, warning+ 730 days; no delete in the panel.
  View: 4 numbers (today, errors 24 h, failed sign-ins 24 h, people signed in today; click = filter), 24-hour chart
  stacked by level, search («/»), level segments, time and person selects, kind chips with counts, list by day with
  expandable rows (full record, open, copy JSON, «همهٔ رویدادهای این IP»), live mode (every 10 s; «N رویداد تازه» pill
  when scrolled), load older, export CSV (Excel, BOM) / JSON of the current filter (up to 2000). Designs from 21st.dev
  searches (Interactive Logs Table, Audit Log Table, Log Viewer, Illos Audit Log Panel); no code retrieved (quota).
  Locally Playground bypasses the password check, so failed sign-ins were tested only through wp_authenticate.
  Round 2 (2026-11-29, owner: page messy/buggy, more options, errors and bugs listed apart, live log + uptime on a chart,
  each important figure with its own chart; live panel 1.18.0). Bug cause: round 1 set `.lg-bar{position:relative}`
  on the sticky .tp-listbar, which kept `top:40px` and pushed the bar 40 px onto the tiles — rule removed.
  `mu-plugins/takht-panel/audit-ops.php` (required after audit.php): (1) table `{prefix}takht_pulse` (one row per
  minute: requests, 5xx, 404, slow > 2 s, ms sum/max; written on shutdown; panel polling, cron, admin-ajax not counted;
  30 days). (2) `{prefix}takht_uptime`: WP-Cron `takht_uptime_check` every 5 min (schedule `takht_five`) asks
  `/?tg_ping=…` (answered at init priority 0 after a `SELECT 1`; text «ok»), 120 days; down/up transitions logged
  (channel uptime). WP-Cron runs only on visits and a dead host runs nothing: gaps > 15 min are drawn as «بدون داده».
  (3) New error sources: PHP warnings (chained set_error_handler), $wpdb->last_error, slow requests > 3 s, failed
  outgoing HTTP (host only), browser JS errors via a sendBeacon snippet in wp_head/admin_head → public POST
  `takht-panel/v1/audit/js` (no extensions / «Script error.», 60 rows an hour). Repeats = one row per 10 min
  (`takht_ops_grouped`). (4) REST (dev only): /audit/kpi?range=24h|14d (each figure's own series + the previous
  period), /audit/issues GET|POST (level ≥ 3 in channels php, rest, db, js, http, perf, uptime, mail — not theme/plugin
  changes; grouped by channel+action+title, 14-day line; state in option takht_audit_issues, a resolved issue that
  happens again shows «دوباره رخ داد»), /audit/live (newest rows, 60 minutes, last check), /audit/uptime GET (90 days +
  24 h checks) | POST («بررسی همین حالا»). panel-logs.js rewritten with four tabs (hash `#logs?tab=`): نمای کلی (18
  figure cards in سلامت سایت / امنیت / فعالیت, each with its own chart, hover readout, change vs the period before,
  link to filtered events; 90-day uptime bar; open issues; IPs with most failed sign-ins), خطاها و باگ‌ها, همهٔ
  رویدادها (round-1 list; selects dir=rtl; «برچسب: متن» titles shown as tag + text), زنده و آپتایم (status ring,
  60-minute requests + response-time chart, 24 h checks, live stream every 5 s with pause). Designs from 21st.dev
  searches «Status Bar» (openstatusHQ), «Uptime Card» (kokonutd), «KPI Tile» (osagi), «Stat Card» (aadixc0de),
  «Spark Table» (isaiahbjork); no code retrieved (quota). Pulse/uptime start empty on the host on 2026-11-29.
- Notifications round 3 (2026-11-29, owner: nicer bell; «وقتی نوتیفیکیشن در لحظه آمد یک پاپ‌آپ به ادمین‌ها نشان بده»;
  live panel 1.16.2, shell 1.0.11): bell = filled gold SVG (gradient ids tkbgRail / tkbgBar) with a separate clapper
  (`.tkb-body` swings, `.tkb-clap` strikes, on hover and on a new notification), in a gold tile; a breathing glow while
  unread (`.tk-bellb:has(.tk-bell-n:not(.is-0))::after`). After the 21st.dev «Kokonut UI Bell Button» + «BellNotify».
  Pop-ups: `.tkn-island` top centre (under the admin bar) on every admin page and on the public site for staff; newest in
  front, older ones peek behind (deck), hover fans them out and pauses the 9 s timers; each has the kind label, title,
  text, a gold open button, «خوانده شد», ×; «بستن همه (N)» when stacked; up to 4. After «Interactive Expandable
  Notification Stack» (themeocean) + «Notification Stack» (sarmaasis); designs only (no retrievals left). New ones are
  checked every 15 s while the page is in view (was 45 s). Settings: «پاپ‌آپ اعلان تازه» switch + the matrix column.
  Tested locally: events fired from another tab arrived as pop-ups by themselves.
- Round 4 of the copy-code screen + notifications round 2 (2026-11-29, owner; live TG 1.10.5, panel 1.16.0, shell 1.0.9).
  Result screen: bigger trophy (104×170) with a small status badge at its base (spinner / tick / ✕ / envelope) instead of
  the big tick; the card's running edge is coloured by state (`.otp-card[data-st=wait|ok|bad|code]`: amber, green, red,
  gold); closing line bigger. Background replaced (owner disliked the aurora) by flowing gold lines after the 21st.dev
  «Modern Background Paths» / «Floating paths» (18 of the 36 curves × 2 mirrored sets, only stroke-dashoffset animated,
  own layer with `contain:strict`; the card is solid, no backdrop blur). The first version (72 paths animating the dash
  pattern + a blurred glass card) froze Chrome / painted black — keep this one light. Measured 61 fps in Chrome.
  Notifications: in wp-admin the bell is the first item of the shell rail, ABOVE the logo (owner, 2026-11-29; shell 1.0.10, panel 1.16.1) (`[data-notes]`, shell.js); the admin-bar bell
  only on the public site. notes.js rewritten: full-height sheet beside the rail with a scrim (dropdown on the site),
  tabs تازه / همه / انجام‌شده, kind chips with counts, search, per item: read, «انجام شد» (new `done` state, REST
  /notes/done|undone), dismiss + undo, quick «تأیید»/«اسپم» for comments (POST takht-panel/v1/comments/{ref} do=…),
  open link; «پاک کردن خوانده‌شده‌ها» (/notes/clearread); settings view (per browser, localStorage tkNotePrefs): desktop
  switch with test + clear state text, sound (WebAudio chime) with test, in-panel card switch, matrix kind × (کارت،
  دسکتاپ، صدا). Desktop notices now fire whenever the window is not focused. Why «اعلان دسکتاپ کار نمی‌کند»: the
  owner's Chrome has Notification.permission = "denied" for takhtejamshidcup.com (checked live 2026-11-29) — the owner
  must allow it (lock icon → Notifications → Allow); the panel now says so. wp-admin's checkbox CSS beat the switch class
  → `.tkn input[type=checkbox].tkn-sw`. Designs from 21st.dev searches (Notification Panel, Sheet, Notification Settings
  Field, Notification Preferences Matrix); no code retrieved (quota used).
- Staff notifications (2026-11-28, owner: «سیستم نوتیفیکیشن … نظر جدید، سفارش جدید»; live, panel 1.15.0):
  `mu-plugins/takht-panel/notes.{php,js,css}` (required by takht-panel.php). Table `{prefix}takht_notes` (option
  takht_notes_db), `takht_note( kind, ref, title, body, url )`; events: order (takht_order_received), pay
  (takht_pay_reported), cancel (new action `takht_order_cancelled` fired by the theme's account/order/cancel), comment
  (wp_insert_comment, held, not staff), member (user_register, not staff), report (wp_after_insert_post takht_report,
  kind ≠ order). Rows older than 60 days removed. Read state per user: meta `takht_notes_state` {upto, read[], gone[]}.
  REST takht-panel/v1/notes (GET ?after=) + /notes/read|unread|dismiss|restore|all (TAKHT_PANEL_CAP). Bell = admin-bar
  node `tk-notes` in top-secondary on wp-admin AND the public site (staff only), badge with Persian count. Panel after the
  21st.dev «Notification Center» (infiniterraetincelle, id 47830, code retrieved 2026-11-28): همه/خوانده‌نشده tabs with
  sliding pill + arrow keys, groups by day (امروز/دیروز/Jalali date), colour per kind, read/unread toggle, dismiss with
  «برگرداندن» (6 s), «همه خوانده شد», empty state; polls every 45 s while visible, toast for new ones, «(N)» in the tab
  title, optional desktop notifications (localStorage tkNoteDesk). Client writes are queued one at a time (each request
  rewrites the whole state; two at once lost «همه خوانده شد» in a test). Tested locally (all events, actions, phone).
  Live: files checked by size, REST answers 401 to visitors; the bell itself not seen live (Chrome was signed out).
- Mail round 2 (2026-11-28, owner: «فونت ایمیل … خیلی ساده و بده … زیباترش کن», live): mail apps (Gmail) ignore web
  fonts, so the brand header is a picture `assets/img/mail-head.jpg` (1200×340 JPEG, 39 KB, shown 600 wide): ruins,
  trophy, «جام تخت جمشید» in IranNastaliq, identity line in Titr — drawn on a canvas with the site's own woff2 fonts on
  the local test site (PIL here has no raqm, so it cannot shape Persian). Text asks for Vazirmatn (Google Fonts link;
  Apple Mail/iOS) then Segoe UI, Tahoma. Gold-marked title, code in six digit boxes, gradient gold button, footer links
  (صفحهٔ اول | آرشیو | فروشگاه | حساب من). The account header menu was already on every page for signed-in users
  (hidden on phones ≤480 px; the owner said the menu is fine as it is).
- Plain-Persian pass (2026-11-28, owner: «check the whole … write the texts in plain everyday Persian»; live TG 1.9.8,
  panel 1.14.1): all visible theme/panel strings were extracted (scratch strings.py, ~2,150 runs) and the slogan-like
  ones rewritten (37 edits): «افسانه‌ها» → «چهره‌ها» (nav, home, page, palette), «سینمای تخت جمشید» → «ویدیوها» /
  «ویدیوهای جام تخت جمشید» (nav, menus, page, footer, video titles); footer blurb, column titles «آرشیو / بیشتر /
  آمار آرشیو»; home «دربارهٔ جام تخت جمشید» + plain about text, «گالری عکس», «همهٔ رشته‌ها», «بازیکنان و مربیان»,
  shop band «نشریه‌ها و کتاب‌های ورزشی قدیمی»; «گزارش قهرمانی …»; «ویدیوی این مطلب»; account «ورود یا عضویت».
  The stored page titles «افسانه‌ها» / «سینمای تخت جمشید» stay in the database; `the_title` + `document_title_parts`
  filters in functions.php show the new names. A saved video intro that is still the 2026-11-18 default is shown with
  the new default. Kept on purpose (owner's own choices): identity line, hero title/slogan/lead, «ورق‌زدن آرشیو»,
  guard notice. NOT changed: the site tagline (blogdescription «روایت ورزش ایران، از زمین خاکی تا جام جهانی», a
  setting in the database) and article texts.
- Buy button round 2 (2026-11-27, owner, live TG 1.8.1): icon and text were off-centre (physical LTR padding in an RTL
  button + line-height:1 on Persian text) → logical padding + `.shop-buy-t` line box; radius 999px → 12/14px; icon in a
  rounded square, new bag drawing (`tg_shop_bag( $s, $bolt )`, same paths in shop.js `BAG`/`BOLT`). Items that can be
  paid at once by card-to-card (`tg_shop_instant()`: one fixed price, available, not held, payment set up) say
  «خرید آنی» with a bag-and-lightning icon (`.is-now`); the others keep «درخواست خرید».
- TG 1.8.2 (2026-11-27, owner, live; checked: refresh at scroll 1600 stays at 1600, curtain fades ~1 s): product card footer = price left,
  button right (`.shop-foot{flex-direction:row-reverse}`; featured item: price `order:3`), column on ≤560px as before;
  a reserved item's card button says only «خبرم کنید» (it ran out of the card), the detail view's button knows `held`.
  Intro curtain: `body{overflow:hidden}` removed (a refresh partway down a page snapped to its scroll position when the
  curtain left); inner pages exit with a soft fade + slight zoom + blur (lux.css) instead of the upward wipe, `end()` at
  1.2 s there. Files: assets/css/shop.css, assets/css/lux.css, assets/js/shop.js, inc/shop.php, functions.php.
  1.8.3 (phone check, live): the featured item on /shop/ ignored «reserved» (said «درخواست خرید») → it now checks sold /
  held like the cards («خبرم کنید»); on ≤560px its price is one centred line and the buy + details buttons sit side by side.
  Checked at 375 px: grid cards (column foot, full-width button), home shop band, detail view, intro on an inner page
  (scroll kept at 1111 through the whole curtain, fade ~1 s).
- Panel colour switch (2026-11-27, employer, live; panel 1.13.1, shell 1.0.5): «رنگ پنل» in the panel head = «طلایی»
  (unchanged default) | «خاکستری». Round 2 (panel 1.13.2, shell 1.0.6; employer: darker, «آبی‌ها قشنگ نشد», colours must
  match): neutral greys only (page #2b2b2b, cards #383838, fields #232323, bars #262626), gold muted to brass #c9a95c /
  #e3c987 / #8c7440 in this theme. The «فنی» blueprint tone is no longer blue in either theme: `--tk-dev*` variables, pewter
  #bdb5a3 in gold, silver #b2b8c0 in grey (also the «بایگانی» pill). WordPress's top bar follows the grey theme in wp-admin (shell 1.0.7: the theme's
  admin.css `--tg-*` variables swapped on `html.tk-th-ps #wpadminbar`); on the public site it stays dark-and-gold. Class `html.tk-th-ps`, localStorage `tkTheme`='ps' (per browser, not per
  user); set before paint by shell.php's inline head script and again by panel.js (for ?tk_classic=1). CSS at the end of
  panel.css and shell.css. Other wp-admin screens keep the theme's admin skin; only the sidebar follows the switch.
- Archive tree, second batch (2026-11-23, live, TG_VERSION 1.5.2): five more topics from the owner's next three images
  appended to `inc/archive-tree.json` (now 8 topics, 538 nodes): دو و میدانی، کشتی، والیبال مردان، بازیهای آسیایی
  (all sports — the owner said the site's «بازی‌های آسیایی» category is the football one, so this topic carries pin
  "none" = never link; new rule in archive-tree.php, cache stamp -r4), بزرگان رسانه. Items marked «مقاله موجوده/دارد»
  are pinned to their articles by ID even when titles differ (e.g. «بازیهای آسیایی ۱۹۷۰» → 364 «1970 Asian Games»;
  volleyball «تاج ۱۳۵۴» → 212, since football has a same-titled twin); «بزودی» items stay unlinked; «بیژن رفیعی» (two
  articles) has two sub-items (471, 709); «علی کاوه» → 343 (biography; the others are birthday notes). Image errors
  fixed: ستارکان→ستارگان, پاسارکارد→پاسارگارد, under 1966 «دو و میدانی … ۱۹۷۴» read as ۱۹۶۶ (→ 489); duplicates dropped
  (محمد خرمی, باقر زرافشان). Live: 98 of the 161 new items linked. Tab bar: one row that scrolls sideways (gold pill
  moves with it, edge fade when it overflows); phones: two columns of chips. Still awaited from the owner: the
  «آقای گل‌ها» tree and the season standings (season pages list teams by article date, not by rank).
- Tables (2026-11-23, live; TG_VERSION 1.5.1, TAKHT_PANEL_VERSION 1.11.0): old articles faked tables with runs of
  `&nbsp;` between label and value (never real tables, not even in Joomla). Data tables carry class `tg-table`
  (`tg-spec` = 2-column label/value card, `dir="ltr"` for English); single.php wraps each in `.tg-table-wrap` (sideways
  scroll on phones); CSS "Data tables" at the end of style.css; old class-less layout tables untouched. Writing page:
  table button (grid insert, «تبدیل سطرهای انتخاب‌شده به جدول» = split at 4+ spaces or Tab, row/col/header/label/
  caption/ltr actions, Tab moves between cells); pasted tables are kept. Conversion: the 4 articles the employer named
  were built by hand (`migration/scripts/tables/tables.py`), then the whole archive automatically
  (`fetch_all.py` → `detect.py` → `convert.py` → `apply-tables.js` run in wp-admin; applied list
  `applied-2026-11-23.json`): 261 articles, ~470 tables, word-for-word check of every article before/after (only
  differences: numbers that inline tags had split now read whole; 22 junk Wikipedia links on single digits dropped).
  Bug found and repaired the same day: sections split into a Persian + an English table had lost the second table in 9
  articles (404, 418, 450, 451, 488, 489, 505, 507, 521) — re-inserted; the applier now inserts all tables. Closing
  lines («ادامه دارد», «در حال تکمیل») that ended up in a last cell were moved under the table (14 articles). Not
  converted (irregular, or stored text differs from the rendered one): `migration/TABLES-REVIEW.md` (126 articles) — for
  the owner/editor to do with the writing page's table tool. Revisions keep every previous version.
- 2026-11-17 (owner's request): the intro curtain now plays on EVERY home-page load, refresh and Back/Forward
  return (inline script in functions.php `wp_head`; other pages still once per session). Login layer:
  `inc/login.php` + `assets/css/login.css` + `assets/js/login.js` (one `require` in functions.php) restyles
  wp-login.php in the gold theme, adapted from the 21st.dev component "Sign In Card" (jatin-yadav05/sign-in-card-2:
  border light beams, breathing glow, pointer tilt, submit spinner). It only decorates WordPress's own form.
  Admin skin: `inc/admin.php` + `assets/css/admin.css` put wp-admin and the toolbar in Vazirmatn and a dark-gold
  skin (token roles from the free 21st.dev theme "Black Forest Gold", re-tinted to the site's ink/gold). Menu and
  toolbar everywhere; content-area rules only under `body.tg-skin`, which is not set on «پنل تخت جمشید» or in the
  block editor. Icons and code untouched. The owner wants 21st.dev used for UI changes; the free tier allows 2 code retrievals a day (`get_component`).
- Guard layer (2026-11-17, owner's request, live): `inc/guard.php` + `assets/css/guard.css` + `assets/js/guard.js`
  (one `require` in functions.php). For visitors only (not users who can edit_posts; `?tg_guard=1` forces it on):
  no text selection, copy/cut/right-click/image drag/long-press blocked, Ctrl+S/U/P blocked, print shows a notice.
  Form fields keep copy/paste. A deterrent only: screenshots and devtools still work. Notice wording (owner): use is
  allowed only with the site admin's permission and with credit to the source. Guard files carry their own version ('1.1').
- Custom pointer (2026-11-17, owner's request, live, TG_VERSION 1.0.5): in lux.js/lux.css the system pointer is replaced
  by a drawn gold SVG arrow (straight edges, 19×27 px, chosen by the owner after "too big / too round" then "too small") (`.lux-cursor`, tip = hotspot), shown and `html.lux-cur{cursor:none}` set only after the
  first mousemove. Over links: tilt + glow + a ring at the tip (`.lux-tip`, dashed orbit). Over photos: a gold label
  pill. In text fields: the system text cursor. Left/right click presses the arrow and fires `.lux-burst` (ripples + 8 sparks).
  Desktop mice only; nothing for touch or reduced motion.
- Mobile top bar (2026-11-17, live, TG_VERSION 1.0.6, end of style.css): `.nav-actions{margin-inline-start:auto}` below
  901px (search + menu were drifting mid-bar once `.nav-links` is hidden). New menu button: staggered gold lines that even
  out on hover, a half-turn into an X when open, and a conic light running round the edge (`@property --mt-a`). Adapted
  from descriptions of the 21st.dev "Menu Toggle" (efferd) and "Animated Icon Buttons", because the daily code quota was spent.
- Shop (2026-11-17, owner's request, live, TG_VERSION 1.0.7): «فروشگاه جام تخت جمشید» at /shop/ (page #1114 on the host,
  template `page-templates/shop.php`, added to `takht_setup_pages()` and the blueprint) + home section `#shop-preview`
  (front-page.php, 4 available items). Items live in `inc/shop.php` `tg_shop_items()`: 23 items (16 available, 7 sold) copied
  from the old Joomla shop (#715 «۰۰ فروشگاه جام تخت جمشید» + item articles #556, #558–#562), with their photos, specs and
  old prices; each links to its archive article via `_joomla_id`. No cart/payment: «درخواست خرید» posts to
  `takht/v1/report` with new kind `order` (only accepted from the page with slug `shop`, contact required) and shows in the
  panel's reports list. Design adapted from 21st.dev search results (Product Card, Shop by Category Grid, Elite Plan Card,
  Gallery Grid with Lightbox); the code quota was spent.
- Shop, round 2 (2026-11-18, owner's request, live; TG_VERSION 1.0.8, TAKHT_PANEL_VERSION 1.4.0):
  - Store: items and settings are options `takht_shop_items` / `takht_shop_settings` (inc/shop.php: `tg_shop_all_items()`,
    `tg_shop_normalize()`, `tg_shop_settings()`); the PHP list is now `tg_shop_default_items()`, used until the first save.
    Item status: avail / sold / hidden / trash (trash = the shop's own bin, restorable).
  - Panel group «فروشگاه» (`takht-panel/panel-shop.js`, plugged into panel.js through `window.TAKHT_PANEL_EXT`; server
    `takht-panel/shop.php`): سفارش‌ها (states in `_tr_state`: new/contacted/paid/sent/cancelled, private note
    `_tr_admin_note`, item code `_tr_item`; "paid/sent" can mark the item sold), محصولات (edit/add/order/duplicate/hide/
    bin, photo upload, save-and-publish bar with leave guard), تنظیمات فروشگاه (open/closed, contacts, texts, terms,
    home band count, hero ribbon, nav item, e-mail on new order via `takht_order_received`; not yet tested on the host).
    Orders no longer appear in «گزارش‌های خوانندگان» or its count.
  - Home: «تازه» ribbon above the hero title, a «فروشگاه» hero button, and the shop band right under the hero/marquee;
    «فروشگاه» pill with a red dot in the top menu and an item in the mobile menu (all switchable in the settings).
  - Order form redesigned (item photo + 3 steps + floating fields + spinner + drawn-check success); buy buttons are gold
    pills. lux.js moves the gold pointer and click bursts into any open modal `<dialog>` (top layer) so it stays visible.
- Video layer (2026-11-18, owner's request, live; TG_VERSION 1.1.0, TAKHT_PANEL_VERSION 1.5.0): YouTube channel
  @takhtejamshidcup (channel id UCac4w0CT68ke8IXxYYlm9cg) on the site. `inc/video.php` + `assets/{css,js}/video.*`,
  page «سینمای تخت جمشید» (/video/, page #1116 on the host, template `page-templates/video.php`, in setup list +
  blueprint), home film strip `#video-preview` (after «تازه‌های آرشیو»), «این داستان را ببینید» card in single.php,
  red play icon-btn in the top bar, mobile-menu item, footer links. Store: options `takht_videos`,
  `takht_video_settings`, `takht_video_state`. The SERVER reads the public feed (latest 15; whole channel only with a
  YouTube Data API key saved in the panel) daily via WP-Cron `takht_video_cron` and on «به‌روزرسانی از کانال»;
  thumbnails are saved to uploads/takht-videos/ (YouTube and i.ytimg.com are filtered in Iran). Player loads only on
  press (www.youtube.com/embed with origin + referrerpolicy, TG_VERSION 1.1.1; youtube-nocookie showed «Sign in to
  confirm you're not a bot» to the owner on VPN), or Aparat first when an Aparat link is set per video. The API key
  must be typed by the owner in the panel (Claude must not enter keys); any Google account's key works. Video↔article links: suggestions by
  name match (`tg_video_suggest`), shown on the site ONLY after the owner confirms them in «پنل ← محتوا ← ویدیوها»
  (`takht-panel/video.php` + `panel-video.js`). Design from the 21st.dev "Hero Video Dialog" (code retrieved) and the
  "Hero Carousel" filmstrip idea. Locally Playground cannot reach YouTube (feed was fed through the `xml` param), and
  this Playground start lost the fa_IR language pack (no `dir="rtl"` locally; the host is fine).
- Video layer, API round (2026-11-18, owner asked for «هر قابلیتی که یوتیوب دارد»; live, TG_VERSION 1.2.0,
  TAKHT_PANEL_VERSION 1.6.0): `inc/video-api.php` (required at the end of inc/video.php). With a key saved in the
  panel the server reads a "bundle" (channel + all uploads + playlists + top comments, ~40 API units) →
  `tg_video_apply_bundle()`: options `takht_video_channel` (live subs/views/count, avatar + banner saved locally),
  `takht_video_playlists` (owner can hide; 1-video lists hidden by default), `takht_video_comments`; video fields
  likes / ncomments / duration / live / live_at / playlists / gone (removed from channel = kept, not shown).
  Cinema: banner hero + numbers, live/premiere bar (also on home), «ادامهٔ تماشا» + progress bars (IFrame API via
  postMessage, localStorage only), playlist tabs after the 21st.dev "Animated Tabs" (code retrieved), sort, search.
  Page per video `/video/<id>/` (rewrite + query var `tg_vid`; title, canonical, og:video, schema.org VideoObject,
  wp-sitemap provider `videos`), with inline player, chapters from description timestamps (seek), comments, related,
  share. Panel: channel card, playlist toggles, comments/likes switches, password-type key field (key never sent
  back, only «••••» + last 4). The panel refresh accepts a `bundle` param (admins) — used for local tests since
  Playground cannot reach Google. Claude must NOT type the key into the site; the owner pasted one in chat
  (2026-11-18) and was asked to paste it in the panel and restrict it to YouTube Data API v3.
- Home order (2026-11-18, owner's request, live, TG_VERSION 1.2.1): hero → shop band → «فصل‌های مسابقات» →
  «همهٔ دسته‌های آرشیو» → legends …; the categories section was redesigned (`.tx-*` at the end of style.css): the
  first three categories as photo cards (first wide, with its sub-categories), the rest as a numbered index list with
  a round photo, count and arrow. Photos: `tg_topic_cover()` in functions.php (newest article with a photo per
  category, transient `tg_topic_covers`, 12 h, cleared with `tg_cat_tree`). The YouTube key is saved on the host
  (owner pasted it in the panel 2026-11-18); the API refresh brought 30 videos, playlists, comments, avatar, banner.
- Video page as the only player (2026-11-18, owner's request, live, TG_VERSION 1.2.2): every tile thumb is now
  `<a href="/video/<id>/#play">`; the page starts the inline player on `#play` (Aparat first when set) and drops the
  hash. The small dialog player stays in video.js only as a fallback for triggers without a link. On the video page the
  order is «دربارهٔ این ویدیو» (card with icon, date/length/views, fade + «ادامهٔ توضیح» for long text) → «در آرشیو
  بخوانید» → comments; commenter names sit in a `<bdi>` beside the avatar (they were `dir=auto` blocks).
- `DEPLOY.md` is referenced below but is not in the repository (noticed 2026-11-15); ask the owner before recreating it.
- The older newspaper theme `themes/takht` is abandoned; keep it, don't build on it.
- Import file: `migration/export/takht-wordpress-v2.xml`, built by
  `migration/scripts/apply_plan.py` + `make_wxr.py --v2` from `migration/CATEGORY-MAPPING.csv`.
  Never edit the export by hand; change the CSV / scripts and regenerate.
- QA run 5 (after ui21 + panel, `qa-runs/run5-ui21-NO-IMAGES-FOLDER-*`): everything equals run 4 except
  the image check, which is invalid there because the cloud workspace has no `images/` folder.
  Repeat the image check where the photos exist.
- Last full QA: `migration/qa-runs/run4-gold-qa-results.json` — all checks pass; the only flag is
  "pages=6" (5 pages the theme needs + a draft Privacy Policy the owner chose to keep).
- Deployment is prepared but not done: `DEPLOY.md` is the owner's checklist; on a real host the
  mu-plugin `takht-setup.php` (Tools → راه‌اندازی تخت جمشید) does what the Playground blueprint's
  runPHP step does locally. Keep its page list in step with `blueprint-gold.json`.
- Category review: the owner fills `migration/REVIEW-WORKSHEET.xlsx`; `merge_review.py --write` copies
  the choices into the CSV as `confidence=human`, which `apply_plan.py` treats like `definite`.
- Panel tools (2026-11-17, live): `takht-panel/tools.php` (required by takht-panel.php) adds stats (own view counter in
  table `{prefix}takht_views`; bots, previews and logged-in editors not counted; no IP/cookie), an activity log
  (`{prefix}takht_log`), a 404 log (`{prefix}takht_404`, referrer host only) with owner-made 301s (option
  `takht_redirects`), missing-photo scan + replace-by-upload, visitor reports, content-quality lists, the home
  showcase (option `takht_showcase`, read by `tg_home_latest()` in the theme: featured → picks → sticky → newest),
  search & replace (text outside HTML tags only; WordPress revisions keep the old text) and bulk actions in «مقاله‌ها».
  Upload panel files one at a time in cPanel (multi-file upload sends only the first).
- Writing page (2026-11-17, live): «پنل ← محتوا ← نوشتن مقاله» (`#write`, `#write?id=N`) replaces the block editor
  for articles: contenteditable editor with toolbar, Markdown shortcuts, inline link field, pictures by button /
  drag / paste (placed as their own `<figure>` block), Word-paste cleanup, half-space (Shift+Space), ی/ک fixer,
  lead-photo dropzone (featured image), tags, category, schedule, showcase, pre-publish checklist, browser copy +
  server autosave for drafts only (a published article changes only on «به‌روزرسانی»), leave-page guard.
  `post-new.php` for posts redirects there; WordPress's editor stays at `post-new.php?wp=1` / `post.php`.
  Panel article links open `#write?id=`; pages still use WordPress's editor.
- "Views reset to 0 after editing" (owner's report, 2026-11-17) was not data loss: the archive has same-title twins
  (e.g. «غلامرضا توانایی»: #427 published, 36,423 views; #1092 an unpublished 2021 copy with 0 views), and the list
  column showed the last-edit date. Verified locally that editing/publishing keeps `_takht_hits` and the publish date.
  The list now shows the publish date (last edit small), the writing page shows an «این مقاله» facts card and a
  warning naming any same-title twin. Gallery (`app.js` + `style.css`): stable column masonry (`.pw-col`, photos never
  move), shimmer placeholder + fade-in, a busy «نمایش بیشتر» that cannot double-load; lightbox order by `data-i`.
- Panel actions (2026-11-17, owner asked for delete/edit/archive/draft): grouped two-level navigation (خانه / محتوا /
  رسیدگی / ساختار و تنظیمات), styled confirm dialog, undo toast, and per-row "⋯" menus. "Delete" = WordPress trash only
  (restorable via `takht-panel/v1/restore/{id}`, which brings back the previous status); "archive" = status `private`.
  The theme's own pages (archive, seasons, legends, gallery, about) cannot be drafted/archived/trashed from the panel;
  only empty categories can be deleted. Nothing is ever erased for good from the panel.
- Admin panel: mu-plugin `takht-panel.php` + `takht-panel/panel.{js,css}` (wp-admin → «پنل تخت جمشید»,
  plain JS on the core REST API, tokens copied from the theme). Until 2026-11-17 it had no delete action; now it has trash-only delete (see "Panel actions" above).
  Categories the owner sets there are flagged with post meta `_takht_reviewed`; the panel's CSV export
  goes back into the mapping with `merge_review.py --from-panel`.
- Decided 2026-11-14: old users / newsletter subscribers are not migrated; the two "Hello" QA
  matches are kept.
- LIVE FOR EVERYONE since 2026-11-17 (owner said «برای همه روشن کن»); the current `.htaccess` is
  `deploy/htaccess-live.txt`, the preview version `deploy/htaccess-preview.txt`. Admins: `admin_zaie0m9h`
  (pfr1383@gmail.com) and `bb.babak.bb`; site admin email bb.babak.bb@gmail.com. `?takht_preview=off` still shows
  the old Joomla page only while PHP is 7.4. PHP is 8.3 since 2026-11-17, set in TWO places that must match:
  MultiPHP Manager (domain → alt-php83; it writes the handler line in `.htaccess`) and PHP Selector (account → 8.3,
  which holds the extension list). Changing only the Selector gave a 500 for ~2 minutes. Rolling back to Joomla =
  delete the takht-switch block AND set both places back to 7.4. Earlier state:
- Deployed in PREVIEW on the real host (2026-11-17, owner's go-ahead): host 7ho.st (cPanel, account `takhteja`,
  Apache + alt-php74; the account PHP must stay 7.4 while Joomla is the public site). WordPress lives in
  `public_html/takht-new` (home/siteurl = https://takhtejamshidcup.com); Joomla is untouched in `public_html`, photos
  stay in `public_html/images` (shared). The «takht-switch» block in `public_html/.htaccess` (copy in
  `deploy/htaccess-switch-block.txt`) routes only browsers with the `takht_preview` cookie (`/?takht_preview=on`)
  to WordPress; go live = delete its two "preview only" lines; roll back = delete the block. Backup of the original
  file: `/home/takhteja/htaccess-backup-before-takht-2026-11-17.txt`. WP Toolkit's Log in/Setup fail on this host
  (its WP-CLI PHP lacks json); log in at /wp-login.php. Going live for everyone needs the owner's explicit go-ahead.

## Identity (told by the owner, 2026-11-15)
- The site describes itself as «نخستین رسانهٔ تخصصی تاریخ ورزش ایران — تأسیس ۱۳۹۱»: a medium for the history of all
  Iranian sport (not only football), founded in 1391. Shown in the hero eyebrow, mobile-menu head and footer bar;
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

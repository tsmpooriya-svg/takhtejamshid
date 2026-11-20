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
  Remote `origin` = github.com/tsmpooriya-svg/takhtejamshid; NOT pushed (visibility unknown, `gh` not installed; the fonts
  IranNastaliq/Titr are not open-licensed, so the repo must stay private if pushed).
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

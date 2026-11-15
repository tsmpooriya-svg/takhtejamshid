# QA report — takhtejamshidcup.com migration (local copy only)

**Status: 1 check fails, on one default WordPress draft page that the owner decided to keep. Nothing was deleted.**

- Final report: `migration/qa-results.json` (run 2, `"complete": true`)
- Run 2 copy: `migration/qa-runs/run2-qa-results.json`, progress log: `migration/qa-runs/run2-progress.log`
- Run 1 (preserved unchanged): `migration/qa-runs/run1-qa-results.json`, `run1-stdout.txt`, `run1-qa.py`
- Script: `migration/scripts/qa.py` (read-only: GET requests only)

## Run 2

| | |
|---|---|
| Started / finished | 2026-11-13 05:26:39 / 06:27:37 (61 minutes) |
| Default WordPress post (id 1) at start | HTTP 404, so the run happened after its deletion |
| Requests that failed or timed out | 0 |
| Theme under test | v2.1 templates (ticker, season strip, footer, share row) |

One theme change was made **after** run 2: thumbnails now skip a missing image and use the article's
next one (`takht_image_url()` in `functions.php`). It has not been through a full QA run.

## Pass / fail per check

| # | Check | Result | Detail |
|---|---|---|---|
| 1 | Published articles | PASS | 1,075 of 1,075 |
| 1 | Drafts | PASS | 18 of 18 (total 1,093) |
| 1 | No other content | **FAIL** | 1 page exists (see Failures) |
| 1b | Exact match, title + date and time | PASS | 1,093 paired; 0 missing, 0 extra, 0 status or text differences |
| 2 | Demo / sample content | PASS | 0 posts flagged; 0 posts without a Joomla origin |
| 3 | "Hello" search results | REVIEW | 2 results, both genuine articles (see below) |
| 4 | Categories | PASS | counts match the export; 0 wrong assignments; 13 used categories, all with Persian names and Persian digits |
| 6 | Images | PASS | 8,952 `<img>` tags (parser and regex agree); 0 new missing; 80 of 80 sampled images load over HTTP |
| 6b | Links | PASS | 0 broken internal links |
| 7 | Persian text | PASS | 0 posts with broken encoding |
| 8a | Article redirects | PASS | 1,075 of 1,075 return 301 to the right post; destination title matches |
| 8a | Drafts not exposed | PASS | 18 of 18 old draft URLs go to the home page |
| 8b | Category redirects | PASS | 15 of 15 return 301 to the right category |
| 8c | K2 URLs | PASS | 166 of 166 return 410 |
| 8d | Other Joomla URLs | PASS | 6 of 6 as expected |
| 9 | PHP errors / templates | PASS | 0 errors on 1,075 article pages and 8 templates (home, category, paged category, search, empty search, 404, feed, date archive) |

Not covered by the script: check 5 ("On This Day" shows only genuine content) and the visual part of
check 7 (RTL layout, Persian dates and digits). Both were checked by eye on screenshots. "On This Day"
picks from the same 1,075 published posts, all of which have a verified Joomla origin.

## Failures

| Item | URL | Expected | Actual | ID |
|---|---|---|---|---|
| Extra page | `/?page_id=3` (not public) | 0 pages | 1 page: "Privacy Policy", status `draft` | WordPress page id 3 |

This is the draft WordPress creates on every new install. It is not published and not linked anywhere.
**Decision (2026-11-13): keep it**, as the starting point for a real privacy page. The check will keep
reporting this page; it is an accepted exception, not a migration error.

## Needs your decision (nothing was changed)

| WP id | Joomla id | Title | Why it matched "Hello" | Recommendation |
|---|---|---|---|---|
| 348 | 423 | 1974 Asian Games | text: "…Goodbye Tehran and say hello to Lahore…" | keep: 54,718 characters, 84 images, 86,852 views |
| 430 | 510 | ایران و صربستان لیگ جهانی والیبال 2016 | the name "Juan Manuel Cic**hello**" | keep: 25,518 characters, 109 images, 42,790 views |

## Pre-existing source problems (not caused by the migration)

These existed on the old Joomla site before any migration work.

1. **173 missing images.** The files are referenced by articles but are not in the backup (nor in
   `images.zip`). Full list: `migration/export/missing_images.json`. New missing images caused by the
   migration: **0**.
2. **7 images without an `alt` attribute.**
3. **26 internal links still use old Joomla addresses.** All 26 redirect correctly (301) to the new
   posts. One of them is written with leading spaces in the source (`"     http://takhtejamshidcup.com/…"`,
   used 3 times); browsers trim the spaces, so it works.
4. **4 articles had impossible dates** (for example `0837-03-23`). They use their last-modified date;
   the original value is kept in `_takht_date_note`.
5. **Mixed content inside articles**: decorative lines typed as `______` and `........`. Left as the
   author wrote them.
6. **K2 held only template demo text and injected spam** (163 items). Not migrated; their URLs return 410.

## Run 1 vs run 2

Run 1 (04:39–05:24) reported one extra failure: "1 image missing that was not missing before". That
was a bug in the QA script, not a migration problem: `/images/1000070 13.jpg` has a space in its name,
and the script compared the URL-encoded form (`1000070%2013.jpg`) against the known-missing list. The
comparison now decodes the path first. Every other result is identical in both runs.

Changes to the script between the runs: timestamped progress log, atomic partial saves after each
section (`qa-results.partial.json`), recording of failed requests, and the comparison fix above. No
check or pass criterion was changed.

## Not done

- Nothing was deployed. The production site and server were not touched.
- The original backup and `migration/export/` are unchanged.
- Users (~83,500) and newsletter subscribers (~84,000) were not migrated; that decision is still open.

## Decisions recorded 2026-11-14

The owner asked for everything outstanding to be carried out; the open items above were closed on the
recommendations already given. Neither changes any content.

- **The two "Hello" matches (Joomla ids 423 and 510): keep.** Both are genuine articles.
- **Users and newsletter subscribers: not migrated.** The data stays only in the owner's backup, so this
  can still be reversed later.

Added the same day (no change to the import file or to any check): `DEPLOY.md`, the one-time setup
tool `new-site/wp-content/mu-plugins/takht-setup.php`, the review worksheet
`migration/REVIEW-WORKSHEET.xlsx` with `scripts/make_review_sheet.py` / `merge_review.py`, and the
`new_url` column of `export/url_map.csv` (filled by `scripts/fill_url_map.py`).

## Run 5 (2026-11-14, 18:31–19:13) — after the ui21 theme layer and the admin panel

Run in the cloud workspace, which has **no `images/` folder** (the photos are not in the repository).
Files: `qa-runs/run5-ui21-NO-IMAGES-FOLDER-*`. `migration/qa-results.json` still holds run 4, the last
run made with the photos present.

| Check | Run 5 | Same as run 4? |
|---|---|---|
| 1 counts | 1,075 published, 18 drafts, pages=6 (accepted exception) | yes |
| 1b exact match with the export | 1,093 of 1,093 | yes |
| 2 demo posts / 2b posts without Joomla origin | 0 / 0 | yes |
| 3 "Hello" matches | the same 2 articles (kept) | yes (WordPress ids differ by one: fresh import) |
| 4 categories | 44 terms, counts equal | yes |
| 6 images | **not valid in this run**: all 7,681 report missing because the folder is absent | no — environment, not a regression |
| 6b links, 7 Persian text | equal | yes |
| 8 redirects | 1,075 articles, 18 drafts, 17 categories, 166 K2 URLs: 0 failures | yes |
| 9 PHP errors / templates | 0 errors on 1,075 article pages and 10 templates | yes (page sizes changed, as expected) |

The image check must be repeated where the photos exist (the owner's computer, or the host after
deployment) before the theme changes count as fully verified.

## Run 6 (2026-11-15, 00:41–01:19) — after the premium "lux" theme layer

Same cloud workspace as run 5 (no real `images/` folder; the site was served with generated
placeholder photos, which the image check does not count). Files: `qa-runs/run6-lux-NO-IMAGES-FOLDER-*`.
`migration/qa-results.json` still holds run 4.

Every check equals run 4 and run 5: 1,075 published + 18 drafts, 1,093 of 1,093 matched, 44 categories,
links and Persian text unchanged, redirects 0 failures (1,075 articles, 18 drafts, 17 categories, 166 K2
URLs), 0 PHP errors on 1,075 article pages and 10 templates. The image check is again not valid here
and still has to be repeated where the real photos exist.

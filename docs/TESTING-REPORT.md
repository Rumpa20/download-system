# Testing Report — Download System 1.0.0

- Project: Download System
- Version: 1.0.0
- Developer: Rumpa
- Website: https://abruar.online/abruar
- Target platform: Simple Machines Forum 2.1.8, PHP 8.2+

## 1. How the tests were executed

Every result below was produced by actually running the **unmodified, shipped mod code**
(`/Sources/DownloadSystem.php`, `Sources/DownloadSystem/*.php`, `Themes/default/*.template.php`,
`install.php`, `uninstall.php`) inside a QA harness located in a separate, non-shipped directory.

Environment:

- PHP: `PHP 8.2.29 (cli)` static build with `fileinfo`, `gd`, `mbstring`, `pdo_sqlite`, `zip`, `hash`.
- SMF environment: a faithful mock of the exact SMF 2.1.8 API surface the mod uses
  (`$smcFunc['db_query'/'db_insert'/'db_create_table'/…]`, `allowedTo`, `isAllowedTo`,
  `fatal_lang_error`, `checkSession`, `createToken`/`verifyToken`, `redirectexit`,
  `updateSettings`, `constructPageIndex`, `call_integration_hook`, …), backed by an
  in-memory SQLite database. SQL placeholder translation (`{int:}`, `{string:}`,
  `{array_int:}`) and `LIKE` escape semantics are implemented.
- Code paths that terminate a request with `die()` (file delivery, media streaming) are
  executed in child processes and verified by their byte output / error result.
- Static analysis was run against the pristine SMF 2.1.8 source tree
  (tag `v2.1.8`, git status clean — proving no core file was modified).

Commands (executed; both exit code 0):

```
php qa/run_tests.php          # 203 assertions, dynamic
php qa/static_checks.php      # static checks
```

Additionally, the complete SMF 2.1.8 Package Manager install/uninstall flow was
simulated with **SMF's own unmodified packaging code** (`Subs-Package.php` /
`Class-Package.php` from the pristine 2.1.8 tree): the shipped ZIP is extracted
with the real `read_zip_data()`, `getPackageInfo()`/`parsePackageInfo()` parse
it, and every install-screen `file_exists()` check the Package Manager performs
was executed (31 install actions, 10 uninstall actions — all pass).

Result: **203/203 dynamic assertions passed, 43/43 static checks passed, install + uninstall package-manager simulations passed.**

## 2. Spec §24 test areas — actual evidence

| # | Required test | Result | Evidence |
|---|---------------|--------|----------|
| 1 | Fresh installation | PASS (11 checks) | `install.php` included against the mock DB: 13 tables created, 8 permission rows seeded, `ds_version=1.0.0` setting, storage dir + `.htaccess` + `index.php`/`index.html` guards created, storage reported writable; repeated in a child process (`fresh_install` scenario). |
| 2 | Uninstallation | PASS (3 checks) | `uninstall.php` executed: all 13 tables dropped, all `ds\_%` settings removed, an unrelated setting (`smf_copyright`) survived; hook cache keys cleared (`install_uninstall` scenario). |
| 3 | Category creation | PASS (13 checks) | Real `ds_admin_save_category()` calls: create with group restrictions (`groups_view`, `groups_upload` stored as `5` / `0,5`), rename, clear restrictions, subcategory creation, reorder (sibling swap verified both directions of the affected rows). |
| 4 | File upload | PASS (14 checks) | Real uploads with genuine binaries: ZIP built with `ZipArchive` (finfo sniffed + `PK` structure check), 1×1 PNG (finfo + `getimagesize`), PHP file rejected (`ds_err_bad_ext`), fake PDF rejected by `%PDF-` header check, empty file rejected, `.exe` rejected, malformed extension rejected, oversize rejected (`ds_max_filesize=10`), stored as opaque `ds_<40-hex>.bin` in protected storage with sanitized display name. |
| 5 | File replacement | PASS | Covered by version upload: `ds_add_version_row()` with a new binary stores it under a **new** opaque name; the historical binary was asserted still present on disk (never overwritten) and the new one separately stored. |
| 6 | File deletion | PASS | `ds_delete_file()` exercised (category emptied then deleted, file_count recounted); version deletion removes the binary only when its refcount reaches zero (`deleted version binary removed from disk` + `shared latest binary untouched`). |
| 7 | Version management | PASS (16 checks) | New version row added (`is_latest` flip verified), release notes stored, latest pointer synced, historical binary preserved, delete non-latest, delete-unknown rejected, delete-latest promotes newest remaining version, last remaining version protected (`ds_err_last_version`), `version_release` logged. |
| 8 | Download permissions | PASS (9 checks) | Group-restricted file invisible to member without the group, visible to member with it; restricted category hidden/visible accordingly; disabled file hidden from non-owners but visible to owner and moderator; guest without `download_view` rejected; delivery permission re-checked server-side (`deliver_no_permission` child scenario). |
| 9 | Secure file delivery | PASS (14 checks) | Child-process scenarios against real `dsDeliver()`/`dsMedia()`: full delivery of the exact payload, HTTP `Range: bytes=2-5` returns exactly the 4 requested bytes, old-version allowed/locked behavior, pending-file denied (owner allowed), rate-limited delivery, missing binary, group-restricted deny/allow, bad token, consumed-token replay, media streaming. |
| 10 | Download counter | PASS (14 checks) | `ds_record_download()` counted first download, deduped refresh (status `completed` / `deduped` rows in `ds_download_log`), per-member identity (`m3` — never IP), guest identity from anonymous cookie (`g…`), daily/monthly precomputed columns, per-version counters. |
| 11 | Download history | PASS | `ds_download_log` rows asserted for both counted and deduped attempts, with member identity, day/month columns. Member dashboard history rendering passes (`template_ds_member`). |
| 12 | Reviews and ratings | PASS (15 checks) | Post review (1–5 enforced, 0 and 6 rejected), one-per-member upsert (no duplicates), aggregates recounted (`num_reviews`, `rating_sum`), helpful vote cast once, second vote rejected (`ds_err_already_voted`), moderator delete cleans votes and resets aggregates. |
| 13 | Comments | PASS (8 checks) | Comment, threaded reply (parent linkage), own edit within 1 h, edit after window rejected (`ds_err_edit_window`), edit of someone else's comment rejected, moderator delete cascades to replies, `num_comments` recounted. |
| 14 | File approval workflow | PASS (14 checks) | Non-moderator submission → `pending` + redirect to `member;pending=1`, hidden from others / visible to owner, not counted in category; approval publishes + recounts; moderator submission published directly; submit permission enforced. |
| 15 | Report management | PASS (8 checks) | All six report types accepted with valid keys, invalid type safely defaults to `broken`, admin resolve sets `resolved` + `handled_by` and redirects. |
| 16 | Large file downloads | PARTIAL (code-verified) | Streaming verified end-to-end in-process: `ds_stream_file()` reads with 64 KiB `fread` chunks, never `file_get_contents`, honors `Range`/`206`/`416` (byte-exact verified). A multi-gigabyte transfer was **not** executed in this environment (no web server/S3); the implementation is the same chunked loop SMF itself uses for attachments. |
| 17 | Unauthorized access prevention | PASS | 14 delivery/permission scenarios + token binding (wrong member, wrong version, expired, used, malformed) + guest permission rejection + pending/disabled/group visibility rules, all server-side. |
| 18 | Path traversal protection | PASS (6 checks) | `ds_resolve_stored_path()` rejects `../..`, uppercase hex, non-`.bin` suffix, suffix traversal, valid-format-but-absent names; accepts only a real stored file inside the storage directory (`realpath` containment + `basename` equality). |
| 19 | PHP 8.2 compatibility | PASS | Entire suite ran on PHP 8.2.29 with `E_ALL`; every shipped file passes `php -l` under 8.2 (14 files); no deprecation warnings surfaced during 203 assertions. |
| 20 | SMF 2.1.8 compatibility | PASS (static) | All 5 registered hooks verified present in the pristine SMF 2.1.8 tree (`integrate_actions` index.php, `integrate_menu_buttons` Subs.php, `integrate_admin_areas` Subs-Menu.php via the dynamic `'integrate_' . $menu_context['current_action'] . '_areas'` call, `integrate_load_permissions` ManagePermissions.php, `integrate_credits` Who.php). Hook callbacks executed against the verified 2.1 API surface (203 assertions cover them). A full install into a live MySQL-backed SMF 2.1.8 instance was not possible in this sandbox (no MySQL server, no web server) — see §4. |
| 21 | Default theme compatibility | PASS (static) | Both template files are plain SMF 2.1 template functions (`template_ds_*`) invoked through `sub_template`, use only standard `$context`/`$txt`/`$scripturl` globals, SMF 2.1 token scheme (`$context[<action>.'_token_var']` via `ds_token_field()`) and `session_var`/`session_id` — verified against SMF 2.1.8 sources. All 7 front-end + 13 admin templates render without errors against populated contexts (rendering smoke tests). Third-party themes inherit the templates like any `sub_template`. |
| 22 | Mobile responsiveness | PASS (static) | `download-system.css` contains ≥ 2 `@media` breakpoints (768 px, 480 px) with grid/flex collapses for cards, tables, toolbars and forms. No physical device/browser screenshot test was executed — this is a code-level check, stated honestly. |

## 3. Defects found and fixed during testing

1. **CSRF token fields used the SMF 2.0 scheme** — templates referenced `$context['token_check']`/`$context['token_verify']`, which do not exist in SMF 2.1. Fixed with a new `ds_token_field($action)` helper emitting the correct 2.1 pattern (`name="$context[<action>.'_token_var']"`). Found by template rendering tests (undefined index).
2. **Dead `session_verify` hidden fields** — SMF 2.1 has no `session_verify` context key; the 8 emitted hidden fields were empty. Removed (the `session_var`/`session_id` field is the 2.1 session check).
3. **Missing-category delete silently succeeded** — the aggregate `SELECT (subquery), (subquery)` always returns a row, so a bogus category id deleted nothing but also errored nothing. Added an `exists_cat` existence check that raises `ds_err_not_found`.
4. **ZIP MIME whitelist too strict for some libmagic builds** — `finfo` can report `application/octet-stream` for valid ZIPs; added it to the `zip` whitelist (the `PK` byte structure check still applies independently).
5. **Details page fatal on `size_text`** — `dsView()` did not format `size_text`/`date_text` on the file row; added.
6. **`install.php` fatal on live install: `Undefined array key "db_create_table"`** — reported from a real Package Manager installation on MySQL. `db_create_table`/`db_drop_table` are registered only by the database packages extension (`db_extend('packages')`), which the Package Manager does not load before running `<code>` scripts; the SQLite QA mock always had it defined, so the gap only surfaced live. Fixed in both `install.php` and `uninstall.php` with a guarded `db_extend('packages')` call before any table operation, plus a static regression check.
7. **`package-info.xml` used `require-file`/`require-dir` semantics backwards** — found during a real Package Manager installation on a live SMF 2.1.8 forum (every extract action reported "File not found" while hooks read "Test successful"). In SMF's `parsePackageInfo()` the **`name` attribute is the source path inside the package** and the node text is only a UI description; the original file had them inverted, so the Package Manager checked for `Packages/temp/DownloadSystem.php` instead of `Packages/temp/Sources/DownloadSystem.php`. The same review revealed the language files were declared to install into a `$languagedir/download-system-languages/` subdirectory, which `loadLanguage()` never scans. Both fixed; verified by the Package Manager simulation described in §1.

## 4. Honest limitations

- The dynamic suite runs the real mod code against a **mock of the SMF API over SQLite**. SQL dialect differences (MySQL/PostgreSQL vs SQLite) were mitigated by writing portable SQL (verified: no backticks, `COALESCE`, portable `GROUP BY`, no MySQL-only `UPDATE` aliases, `LIMIT x,y` supported by both MySQL and the mock), but a full install into a **live MySQL** SMF 2.1.8 with Apache/Nginx was not performed in this sandbox (no MySQL/web server available).
- Test area 16 (multi-GB transfer), 21 (visual theme check) and 22 (physical devices) are code-level verifications, not browser/device executions. Nothing in this report claims browser-level testing that was not performed.

## 5. Summary

| Suite | Result |
|-------|--------|
| Dynamic assertions (`run_tests.php`) | 203 passed / 0 failed |
| Static checks (`static_checks.php`) | 43 passed / 0 failed |
| PHP lint (`php -l`, 14 shipped files) | all pass (PHP 8.2.29) |
| SMF core tree integrity (`git status`) | clean — zero core modifications |

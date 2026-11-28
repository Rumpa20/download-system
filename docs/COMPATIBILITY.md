# Compatibility Report — Download System 1.0.0

Developer: Rumpa · https://abruar.online/abruar

## 1. Platform compatibility

| Component | Requirement | Verified against | Result |
|---|---|---|---|
| SMF version | 2.1.x (`for="2.1 - 2.1.99"`) | SMF 2.1.8 source (cloned tag `v2.1.8`) | OK |
| PHP | 8.0+ | Static PHP 8.2.29 CLI (fileinfo, gd, mbstring, pdo_mysql, pdo_sqlite, hash) | OK — `php -l` clean on every file, behavior suite executed on 8.2 |
| Database layer | `$smcFunc` abstraction (MySQL/MariaDB/PostgreSQL) | MySQL column grammar in `DbPackages-mysql.php`; portable SQL rules applied | OK (see 3.2) |

## 2. Hook compatibility (verified in SMF 2.1.8 sources)

| Hook | Call site in SMF 2.1.8 | Used for |
|---|---|---|
| `integrate_actions` | `index.php:422` | `?action=downloads` |
| `integrate_menu_buttons` | `Sources/Subs.php:5607` | main menu button |
| `integrate_admin_areas` | `Sources/Subs-Menu.php:74` | admin section |
| `integrate_load_permissions` | `Sources/ManagePermissions.php:1640` | permission group + 7 permissions |
| `integrate_credits` | `Sources/Subs.php` | credits entry |

All hooks are called with `call_integration_hook()` and resolved through
`add_integration_function`-style entries written by the package
`<hook>` installer tags (`hook`/`function`/`file` attributes parse via
`parse_path`, verified in `Subs-Package.php:1181`). **No invented hooks.**

## 3. API usage verified against SMF 2.1.8

- `smf_db_create_table` column format (`name, type, size, unsigned, auto,
  not_null, default`) per `DbPackages-mysql.php:106`; indexed VARCHAR
  columns ≤190 chars for utf8mb4 indexes.
- `smf_db_insert('insert'|'ignore'|'replace', table, cols, data, keys)` per
  `Subs-Db-mysql.php`.
- `checkSession`, `createToken`, `verifyToken` (`Sources/Security.php`).
- `constructPageIndex` (`Subs.php:560`) for pagination.
- `loadLanguage` / `loadTemplate` / `loadCSSFile` / `loadJavaScriptFile`
  with default-theme fallback for third-party themes.
- Streaming pattern modeled on `ShowAttachments.php:330-440` (chunked
  output + Range).
- No `smf_setCookie` used (does not exist in 2.1.8) — guest dedupe cookie
  set with raw `setcookie()` + `random_bytes`.

## 3.2 Database portability rules applied

- No backticks in mod queries.
- Text columns declared without DEFAULTs (MySQL strict mode safe).
- `COALESCE` instead of `IFNULL`.
- GROUP BY lists all selected non-aggregate columns.
- Date grouping via precomputed `day`/`month` character columns, not
  DB-specific date functions.

## 4. Theme compatibility

- Templates use only `template_*` functions, `$context`, `$txt`,
  `$scripturl`, `$modSettings`, and SMF linktree/helpers; no hardcoded
  colors or layout-critical inline styles — all styling lives in the
  scoped `download-system.css` (`.ds_` prefix).
- `loadTemplate('DownloadSystem')` falls back to the default theme when the
  active theme lacks the templates, so third-party themes work unmodified.
- Responsive CSS uses only widely supported features (flex/grid with
  `auto-fill` fallbacks), matching SMF 2.1's own baseline.

## 5. Conflicts

| Potential conflict | Analysis |
|---|---|
| Other download mods (SMF Downloads, Downloads System by vbgamer45) | Distinct `ds_*` table prefix, distinct `?action=downloads`... **note**: both use `downloads`; installing two download systems on one forum will conflict at the action level. Use only one. |
| Language overlapping keys | All keys prefixed `ds_` / `download_` permissions; collisions unlikely. |
| Core file edits | None — Package Manager will report "no modifications to core files". |

## 6. Server requirements recap

- SMF 2.1.8 (or any 2.1.x), PHP 8.0+ (tested 8.2), MySQL 5.7+/8.0,
  MariaDB 10.2+ or PostgreSQL 9.4+ via SMF's own drivers.
- PHP extensions used: `fileinfo` (bundled by default), `mbstring`
  (required by SMF itself), `gd` optional for screenshot thumbnails
  (feature degrades gracefully), `hash` for token generation.
- `ds_files` directory (or custom path) writable by PHP.

## 7. Test matrix executed

See `docs/TESTING-REPORT.md` for the executed test evidence covering
installation, uninstallation, and all functional areas, plus PHP 8.2 lint
results for every shipped PHP file.

---
© Rumpa · https://abruar.online/abruar

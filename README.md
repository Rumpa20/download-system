# Download System 1.0.0 for SMF 2.1.8

A complete, production-quality download management system for Simple Machines
Forum 2.1.x, integrated **exclusively through hooks** — no SMF core file is
ever modified.

| | |
|---|---|
| **Project** | Download System |
| **Version** | 1.0.0 |
| **Developer** | Rumpa |
| **Website** | https://abruar.online/abruar |
| **Platform** | SMF 2.1.8 (2.1.x compatible) |
| **PHP** | 8.0+ (tested on PHP 8.2) |
| **License / Copyright** | © Rumpa |

## Feature overview

- **Download Center homepage** — welcome section, announcement, search,
  featured / latest / popular / most-downloaded / recently-updated blocks,
  category tiles and live statistics.
- **Category management** — CRUD with one nesting level, ordering, icon
  upload (content-validated image), per-category visibility and upload
  membergroup restrictions, deletion protection when files or
  subcategories exist.
- **File management** — ZIP / APK / PDF / images / audio / video and admin
  approved extensions; metadata editing; binary replacement; enable/disable;
  featuring; thumbnails; screenshots; changelog; requirements,
  compatibility and license fields.
- **Upload validation** — extension whitelist plus hard blocklist (PHP,
  PHAR, CGI, EXE, ... can never be enabled), finfo content sniffing against
  per-type MIME whitelists, structural magic checks (images, `%PDF-`, `PK`),
  size limits, optional external malware-scanner integration. Uploaded
  objects are stored as inert `ds_<40-hex>.bin` and never executed.
- **Secure delivery** — opaque single-viewer tokens (15 min, bound to member
  + file + version), server-side permission re-validation on every byte,
  64 KB chunked streaming with HTTP Range resume support (206/416), no
  direct file paths ever exposed, no whole-file memory loading.
- **Version management** — full version history; new releases never
  overwrite historical binaries; latest-version flagging; per-version
  download links; admin switch for whether old versions stay downloadable.
- **Permissions** — `download_view/submit/rate/comment/report/moderate/manage`
  registered through `integrate_load_permissions` under a dedicated
  "Download System" group, defaults seeded on install, plus per-category
  membergroup visibility/upload lists. All checks re-validated server-side
  at delivery time.
- **Counters** — per-download log rows with `day`/`month` precomputed
  columns; refresh dedupe by member identity or anonymous browser cookie
  hash within a configurable window (never IP-based); daily / monthly /
  total / unique statistics.
- **Reviews & ratings** — 1–5 stars, one review per member (upsert),
  helpful / not-helpful voting (one vote each, atomic counters),
  optional moderator approval, moderation actions.
- **Comments** — threaded replies, edit-own-within-1-hour, reporting,
  optional approval, moderation.
- **Approval workflow** — submissions enter *Pending* when enabled;
  moderators approve (with optional reason) or reject; decisions logged.
- **Reporting** — 6 report types (broken, incorrect, malware, copyright,
  outdated, inappropriate) on files, comments and reviews, with a
  moderation dashboard and resolve/reopen.
- **Admin interface** — 14 sections under Admin ▸ Download Center:
  Dashboard, Downloads, Categories, File Uploads, Version Management,
  Pending Approvals, Reviews, Comments, Reports, Statistics, Activity
  Logs, Permissions, General Settings, About.
- **Member dashboard** — my uploads, pending submissions, my reviews,
  download history, saved downloads.
- **Search** — by name, description, author, version, category; sorts by
  newest / most downloaded / recently updated / alphabetical / rating;
  paginated via SMF's `constructPageIndex`.
- **Activity logs** — searchable, paginated record of uploads, edits,
  deletions, version releases, approvals/rejections, moderation,
  admin actions and blocked attempts.
- **Languages** — complete English and Bengali (বাংলা) strings; Unicode
  file names and content supported throughout.
- **Responsive UI** — desktop / tablet / mobile layouts following SMF
  theme conventions; works with default and third-party themes.

## Architecture

Five verified SMF 2.1.8 hooks and nothing else:

| Hook | File | Purpose |
|---|---|---|
| `integrate_actions` | `Sources/DownloadSystem/DsHooks.php` | registers `?action=downloads` |
| `integrate_menu_buttons` | 〃 | main-menu button + sub-actions |
| `integrate_admin_areas` | 〃 | Admin ▸ Download Center (14 sections) |
| `integrate_load_permissions` | 〃 | permission group + 7 permissions |
| `integrate_credits` | 〃 | credits entry |

`?action=downloads` then dispatches sub-actions (`sa=cat,view,search,submit,
edit,download,media,member,comment,review,vote,report,favorite,interact`)
to dedicated controller files. Data access uses SMF's `$smcFunc` database
abstraction with prepared queries exclusively.

## Directory layout (in the package ZIP)

```
package-info.xml
install.php / uninstall.php
Sources/DownloadSystem.php
Sources/DownloadSystem/{DsHooks,DsSubs,DsAdmin,DsFiles,DsDownload,DsInteract,DsMember}.php
Themes/default/DownloadSystem.template.php
Themes/default/DownloadSystemAdmin.template.php
Themes/default/languages/DownloadSystem.english.php
Themes/default/languages/DownloadSystem.bengali.php
Themes/default/css/download-system.css
Themes/default/scripts/download-system.js
docs/README-INSTALL.txt, README-UNINSTALL.txt, *.md
```

## Installation

1. Package Manager → Download Packages → upload the ZIP.
2. Install. Tables, settings, permissions and the protected storage
   directory (`$boarddir/ds_files` by default) are created automatically.
3. Create categories, review permissions, optionally set a malware scanner.

See `docs/INSTALLATION-GUIDE.md` for details and troubleshooting.

## Uninstallation

Package Manager → Installed Packages → Uninstall. All tables, settings,
hooks and mod files are removed; uploaded files are preserved on disk.

## Security notes

See `docs/SECURITY-AUDIT.md` for the full audit. Highlights: CSRF tokens on
every POST, session checks, prepared SQL only, output escaping through a
single helper, path-traversal-proof storage resolution, extension blocklist
overriding admin settings, MIME + magic-byte validation, rate limiting,
opaque tokenized delivery, and storage directory protected by generated
`.htaccess` + index guards.

## Documentation

- `docs/INSTALLATION-GUIDE.md`
- `docs/UNINSTALLATION-GUIDE.md`
- `docs/FEATURES.md`
- `docs/SECURITY-AUDIT.md`
- `docs/COMPATIBILITY.md`
- `docs/TESTING-REPORT.md`

---
© Rumpa · https://abruar.online/abruar

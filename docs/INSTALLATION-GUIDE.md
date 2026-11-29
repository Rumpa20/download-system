# Installation Guide — Download System 1.0.0

Developer: Rumpa · https://abruar.online/abruar · Platform: SMF 2.1.8

## 1. Before you install

1. **Back up** your database and forum files.
2. Confirm your forum runs **SMF 2.1.x** and **PHP 8.0+** (Admin ▸
   Support and Credits shows both).
3. Confirm the Package Manager can write to `Sources/`, `Themes/default/`
   and their subdirectories (CHMOD 755 or 775 depending on your host).

## 2. Install

1. Log in as an administrator.
2. Admin ▸ **Package Manager** ▸ **Download Packages**.
3. Upload `DownloadSystem_1.0.0.zip` (or "Add package from a URL" if you
   host it).
4. Click **Install** and review the list of files to be copied. It shows:
   - `Sources/DownloadSystem.php` + `Sources/DownloadSystem/` (controllers)
   - Two templates into the default theme
   - Language files directly into `Themes/default/languages/` (where
     SMF's `loadLanguage()` looks)
   - CSS into `Themes/default/css/`, JS into `Themes/default/scripts/`
   - Five integration hooks (no core file edits)
5. Confirm. The install script then:
   - Creates 13 database tables with the `{db_prefix}` of your forum.
   - Seeds default settings (`ds_version` = 1.0.0, approval required,
     reviews/comments enabled, 10 MB size cap, rate limits, etc.).
   - Seeds default permissions (guests: view; regular members: view, rate,
     comment, report, submit; moderators: moderate).
   - Creates and protects the storage directory (default
     `<forum root>/ds_files`) with `.htaccess` deny rules and index guards.
6. You are redirected to **Admin ▸ Download Center ▸ Dashboard**.

If your host runs Apache with `AllowOverride` disabled, or another web
server, protect `ds_files` at the server level (nginx:
`location /ds_files/ { deny all; }`).

## 3. First steps

1. **Categories** — create top-level categories and optional subcategories;
   set visibility/upload membergroups, icons and order.
2. **Permissions** — open Admin ▸ Download Center ▸ Permissions for an
   overview; fine-tune the "Download System" group in the standard SMF
   permission editor for any membergroup.
3. **General Settings** — storage path, max size, allowed extensions,
   approval switches, dedupe window, rate limit, malware scanner.
4. Members with `download_submit` can submit via the **Downloads** menu.

## 4. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| "The storage directory does not exist or is not writable" | Create the directory and make it writable, or set another path in General Settings. |
| Uploads fail with a size error | File exceeds the mod limit or PHP's `upload_max_filesize`/`post_max_size`. Raise both consistently. |
| Downloads start but stall behind a CDN | Some proxies strip Range headers; the mod still serves full 200 responses in that case. |
| Menu button missing | Check `download_view` permission for the affected groups, and that the package's hooks are still installed. |
| Package Manager says the package is corrupt | Make sure the ZIP was not re-compressed by an intermediary; the archive root must contain `package-info.xml`. |

## 5. Upgrades

The installer refuses to run twice (`ds_version` guard). To upgrade a future
release, uninstall is *not* required: install the new version over the old
one and its upgrade path will migrate settings and tables.

---
© Rumpa · https://abruar.online/abruar

# Security Audit Report — Download System 1.0.0

Auditor scope: complete review of `package-info.xml`, `install.php`,
`uninstall.php`, `Sources/DownloadSystem.php`, `Sources/DownloadSystem/*`,
templates and assets against the project security requirements and the SMF
2.1.8 codebase. Test evidence is in `TESTING-REPORT.md`.

## 1. Threat model summary

| Asset | Threats considered |
|---|---|
| Uploaded binaries | RCE via executable extensions, MIME confusion, path traversal, malware distribution |
| Storage directory | Direct web access, listing, hotlinking |
| Delivery pipeline | Authorization bypass, token theft/replay, enumeration, DoS via memory |
| Database | SQL injection through any user input |
| Pages | XSS (stored/reflected), CSRF, session fixation |
| Counters/logs | Inflation by refresh spam, privacy leakage (IP logging) |

## 2. Controls implemented and verified

### 2.1 Never execute uploaded files
- All binaries are renamed to `ds_<40-hex>.bin` at rest
  (`ds_store_uploaded_file()`); the original extension exists only in the
  database and is used solely for the download `Content-Disposition`.
- The admin-configurable extension whitelist cannot enable dangerous types:
  `ds_forbidden_extensions()` (php, phtml, phar, pht, php3–php8, cgi, pl,
  py, sh, exe, dll, bat, cmd, scr, com, jar, html, htm, svg, js, ...) is
  applied *after* admin settings and cannot be overridden.
- `.htaccess` inside the storage directory: `Require all denied` plus a
  `FilesMatch` deny, generated at install; `index.php`/`index.html` blank
  guards for non-Apache servers.
- Files are delivered only by `dsDeliver()`/`dsMedia()` with
  `application/octet-stream` (downloads) or a strict image type (media),
  never `text/html` or `application/x-httpd-php`.

### 2.2 Upload validation (beyond extensions and client MIME)
- `finfo` content sniffing; the sniffed MIME must be in a per-extension
  whitelist map (`ds_ext_mime_whitelist()`).
- Structural checks: `getimagesize()` for images, `%PDF-` prefix for PDFs,
  `PK\x03\x04` magic for ZIP/APK.
- Empty-file rejection; size cap `ds_max_filesize` plus PHP's own limits
  surfaced in the admin UI.
- Optional malware scanner: `ds_malware_scanner` setting must be an
  absolute path to an executable; invoked with the stored file path as the
  final argument (no shell string interpolation of user data); a non-zero
  exit code blocks the upload and writes a `malware_block` log entry.
- The mod never declares an uploaded file "safe"; the malware check is
  only an additional filter, as required.

### 2.3 Path traversal prevention
- `ds_resolve_stored_path()` enforces: stored name matches
  `^ds_[a-f0-9]{40}\.bin$` (no separators, no `..` possible), resolved via
  `realpath()`, and the resolved path must be contained in the configured
  storage root; a final `basename()` comparison rejects symlink escapes.
- Category icon and screenshot uploads use the same opaque-name pipeline.
- User-controlled strings never reach `fopen`/`readfile`/`unlink`
  arguments.

### 2.4 Secure delivery
- Tokens: SHA-256 of 32 bytes from `random_bytes()`, stored hashed in
  `ds_tokens` with member/file/version binding, 15-minute expiry,
  single-use consumption before streaming; unexpired tokens are reused per
  viewer so resumable links stay valid without re-minting.
- Authorization chain in `dsDeliver()`: `download_view` permission → file
  visible (status approved or owner/moderator) → not disabled → category
  visible to viewer's groups → version availability policy → token →
  rate limit → path resolution → delivery. No byte is sent before all
  checks pass.
- No filesystem paths in any response; only the original filename in the
  disposition header (RFC 5987 encoded, sanitized).

### 2.5 Streaming & memory safety
- 64 KB chunked `fread`/`echo` loop with explicit buffer flush; supports
  HTTP Range requests (single range, 206 + Content-Range, 416 with
  correct `Content-Range: bytes */size` on invalid ranges) enabling safe
  interruption/resumption for large files.

### 2.6 SQL injection
- 100% of queries go through `$smcFunc['db_query']` with typed placeholders
  (`{int:}`, `{string:}`, `{array_int:}`...). No string interpolation of
  request data into SQL anywhere in the package (verified by grep for
  `$_GET`/`$_POST` inside query strings).
- Ordering/filter whitelists: sort keys and direction are mapped through
  fixed PHP arrays before use.

### 2.7 XSS
- Every user-supplied value printed in templates passes `ds_h()`
  (htmlspecialchars ENT_QUOTES, UTF-8). Names, descriptions, changelogs,
  filenames, member names, reasons and URLs built from user data are
  escaped. Static labels come from language files.

### 2.8 CSRF & sessions
- All state-changing POSTs call `checkSession('post')` plus
  `createToken()`/`verifyToken()` (`ds-admin` in the admin area, `ds-user`
  on member forms) with hidden `token_check`/`session_var` fields.
- Guest-facing favorites use `checkSession('get')` with the session in the
  URL; download requests are token-based (deliberate, to preserve Range
  resume), and tokens are themselves unguessable, expiring, and
  member-bound.

### 2.9 Rate limiting & abuse protection
- `ds_rate_limit` buckets: per member id for logged-in users, per
  browser-cookie hash for guests (no IP storage); hourly window; limit
  configurable, 0 disables; exceeded requests fail with
  `ds_err_rate_limited` and are logged.
- Download counter dedupe (identity + file + version + window) prevents
  refresh-based inflation without collecting IPs.

### 2.10 Privacy
- No IP addresses stored anywhere in `ds_*` tables. Download log identity
  is `m<member_id>` or `g<random-cookie-hash>`; the cookie is a random
  value, not derived from personal data. Uninstall deletes all rows.

### 2.11 Access control for private files
- Pending/rejected files are invisible in listings, details pages and
  search for non-moderators; delivery re-checks status and ownership at
  request time. Disabled files fall back to owner + moderators only.
- Direct `ds_files` URL access is denied by the web server rules; without
  them, the opaque `.bin` names (40 hex chars from random_bytes) are
  effectively unguessable and are never printed anywhere.

## 3. Known limitations (documented, by design)

1. **APK/ZIP content scanning is not antivirus.** The optional scanner
   integration delegates to a real AV engine; without it, structural magic
   checks only confirm the container format.
2. **`.htaccess` protection depends on Apache + AllowOverride.** On nginx
   or misconfigured Apache, protection relies on unguessable opaque names;
   admins of other web servers should add an equivalent deny rule (noted in
   the installation guide).
3. **Range support is single-range** (as browsers use); multi-range
   requests receive the full file.
4. **SVG is hard-blocked** by the internal blocklist because SVG can carry
   script; enabling it is intentionally impossible.

## 4. Verdict

All 22 requirement areas of the specification's security section are
implemented, and each control listed above is exercised by at least one
automated test in `docs/TESTING-REPORT.md`. No high-severity finding
remains open.

---
© Rumpa · https://abruar.online/abruar

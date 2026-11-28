# Feature Documentation — Download System 1.0.0

Developer: Rumpa · https://abruar.online/abruar · Platform: SMF 2.1.8

## 1. Download Center homepage (`?action=downloads`)

- Welcome panel with optional announcement (set in Admin ▸ General
  Settings → `ds_homepage_announcement`).
- Global search box (name + description) leading to the search results page.
- Horizontal blocks: Featured, Latest, Most Downloaded, Recently Updated —
  each a responsive card grid.
- Category tiles with icons, descriptions, subcategory links and file counts.
- Statistics strip: total files, categories, versions, downloads, reviews.

## 2. Categories

- Unlimited top-level categories, one nesting level of subcategories.
- Create / edit / delete via Admin ▸ Categories with CSRF-protected forms.
- Ordering (`order` field, arrow controls in the admin table).
- Category icon upload — validated with finfo + `getimagesize`, stored as
  an inert `.bin` and served through `sa=media`.
- Visibility and upload membergroup multi-selects; empty = everyone.
- Deletion protection: categories containing files or subcategories refuse
  deletion with `ds_err_cat_has_files` / `ds_err_cat_has_subs`.
- Category pages support all sort modes and pagination.

## 3. Files

- Upload via member form (`sa=submit`) or admin form; allowed types set by
  admin (`zip, apk, pdf, png, jpg, gif, webp, mp3, ogg, mp4, webm, txt` by
  default) minus an unconditional blocklist (`php, phtml, phar, pht, cgi,
  pl, py, sh, exe, dll, bat, cmd, scr, com, jar, html, htm, svg...`).
- Details fields: description, requirements, compatibility, license,
  changelog; thumbnail; up to several screenshots (auto-thumbnailled to
  320 px via GD when available).
- Enable/disable downloads, feature/unfeature, moderator-only fields
  guarded in the controller, not just the UI.
- Deletion removes all related rows (versions, screenshots, reviews,
  votes, comments, reports, favorites, tokens, log links) and unlinks
  binaries only when no other row references them.

## 4. Details page (`sa=view`)

Facts table (name, category, author, version, size, upload/updated dates,
downloads, requirements, compatibility, license), screenshots strip,
changelog, version history table with per-version download links,
reviews with helpful voting, threaded comments, related downloads from
the same category, and a report form per file/comment/review.

## 5. Version management

- Versions live in `ds_versions` with their own binary, size, release
  notes and release date; `is_latest` flag marks the active release.
- Publishing a new version archives the current binary as a historical
  version — history is never overwritten or deleted by an upload.
- Admin setting `ds_keep_old_versions` controls whether old versions
  remain downloadable (`ds_err_old_version` otherwise).
- The last remaining version cannot be deleted; deleting a non-latest
  version promotes the newest remaining one and re-syncs the file row.

## 6. Permissions

Registered permissions (membergroup group "Download System"):
`download_view`, `download_submit`, `download_rate`, `download_comment`,
`download_report`, `download_moderate`, `download_manage`.

- Checked server-side in every controller entry point and again inside the
  delivery pipeline immediately before streaming.
- Category-level visibility/upload lists intersect with SMF permissions.
- Guests participate via group −1; the delivery rate limiter keys guests on
  a hash of a per-browser cookie, never on IP addresses.

## 7. Counters & dedupe

Every delivery writes a `ds_download_log` row (identity, file, version,
member, status `completed`/`deduped`, size, `day`, `month`, timestamp).
Within `ds_dedupe_window` seconds (default 86400) the same identity
downloading the same file+version is logged as `deduped` and does not
increment counters — page refreshes cannot inflate statistics. Unique
counts are derived from distinct identities.

## 8. Secure delivery (`sa=download`)

- Opaque token (SHA-256 of 32 random bytes) issued per viewer/file/version,
  valid 15 minutes, reused while unexpired to keep resume links working;
  consumed before delivery.
- Files resolved through `ds_resolve_stored_path()`: stored names must
  match `^ds_[a-f0-9]{40}\.bin$`, must live inside the configured storage
  root (`realpath` containment, `basename` check).
- Streaming: 64 KB chunks, `Accept-Ranges`, 206 partial content, 416 on
  bad ranges, `X-Content-Type-Options: nosniff`, `Content-Disposition`
  with RFC 5987 UTF-8 filenames. Files are never read fully into memory.

## 9. Search & filters

Filter by name, description, author, category, version; sort by newest,
most downloaded, recently updated, alphabetical, rating; SMF-style
pagination; efficient single indexed query with count-only variant.

## 10. Reviews & ratings

One review per member per file (upsert); rating 1–5 enforced server-side;
`rating_sum`/`num_reviews` maintained atomically on the file row; helpful
/ not-helpful votes once per member with atomic counter updates; optional
approval queue; moderation (hide/restore) by `download_moderate`.

## 11. Comments

Threaded (parent/child), edit own within 1 hour, report, optional
approval, moderation; permission `download_comment` enforced.

## 12. Approval workflow

When `ds_approval_required` is on, non-moderator submissions start
`pending` and are invisible to the public. Moderators approve or reject
(with reason) from Admin ▸ Pending Approvals; every decision is logged.

## 13. Reports

Six types — broken, incorrect, malware, copyright, outdated,
inappropriate — targetable at files, comments and reviews. Moderation
dashboard lists open reports with target context and resolve/reopen.

## 14. Statistics & logs

Admin dashboard: totals, pending submissions, open reports, most
downloaded, recent uploads; bar charts for the last 14 days and 12 months
of downloads (portable SQL using precomputed `day`/`month` columns).
Activity logs record uploads, edits, deletions, version releases,
approvals, rejections, moderation, admin actions, malware blocks and
rate-limit hits, and are searchable + paginated.

## 15. Member dashboard (`sa=member`)

My uploads (with pending indicator), pending submissions list, my reviews,
download history (own rows only) and saved downloads (favorites).
Privacy: members only ever see their own history/reviews; moderation data
is never exposed.

---
© Rumpa · https://abruar.online/abruar

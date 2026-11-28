# Uninstallation Guide — Download System 1.0.0

Developer: Rumpa · https://abruar.online/abruar

## What gets removed

| Item | Fate on uninstall |
|---|---|
| Integration hooks (5) | Removed from the SMF hook registry (reverse hooks). |
| Database tables (13 `ds_*` tables) | Dropped — reviews, comments, reports, logs, statistics are deleted. |
| Settings (`ds_*` rows in `smf_settings`) | Deleted. |
| Permission rows (`download_*` in `smf_permissions`) | Deleted. |
| `Sources/DownloadSystem.php`, `Sources/DownloadSystem/` | Deleted. |
| Templates, language files, CSS, JS | Deleted. |
| **Stored upload files** (`ds_files/` or custom path) | **Preserved on disk.** |

## Steps

1. Admin ▸ **Package Manager** ▸ **Installed Packages**.
2. Download System ▸ **Uninstall**.
3. Review the file list and confirm.
4. Verify the hooks are gone: Admin ▸ Maintenance ▸ Server Settings ▸
   (or inspect `smf_settings` for `integrate_` rows) — no
   `integrate_actions|ds_hook_*` entries should remain.
5. Optionally delete the now-unmanaged storage directory manually.

## Notes

- Uninstallation is **not reversible**: statistics, reviews, comments,
  reports and activity logs are permanently removed.
- Download history privacy: deleting the tables also removes all download
  log entries (member ids, timestamps, statuses) — no personal download
  data survives uninstall.
- Uploaded binaries remain as inert `ds_<hash>.bin` files. They cannot be
  executed or reached from the web after the mod's `.htaccess` remains in
  place; delete the directory if you do not need the content.

---
© Rumpa · https://abruar.online/abruar

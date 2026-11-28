[center][size=15pt][b]Uninstalling Download System 1.0.0[/b][/size]
[url=https://abruar.online/abruar]by Rumpa[/url][/center]

Uninstall the package through Admin > Package Manager > Installed Packages
> Download System > Uninstall.

The uninstall process will:

[list]
[li]Remove all registered integration hooks.[/li]
[li]Drop every download system database table
({db_prefix}ds_categories, ds_files, ds_versions, ds_screenshots,
ds_reviews, ds_review_votes, ds_comments, ds_reports, ds_log,
ds_favorites, ds_download_log, ds_tokens, ds_rate_limit).[/li]
[li]Remove all "ds_*" settings from the SMF settings table.[/li]
[li]Delete the mod's source files, templates, language files and assets.[/li]
[/list]

[b]IMPORTANT - uploaded files are preserved[/b]

The ds_files storage directory (or your custom storage directory) and every
stored file inside it are deliberately [b]not[/b] deleted, so you keep a copy
of all content. If you want to remove them too, delete the storage directory
manually after uninstalling. These files are inert ".bin" objects and cannot
be executed or reached from the web once the mod is gone.

Uninstalling permanently deletes statistics, reviews, comments, reports and
activity logs. This cannot be undone - back up your database first if you
might reinstall later.

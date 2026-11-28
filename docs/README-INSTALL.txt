[center][size=15pt][b]Download System 1.0.0[/b][/size]
[url=https://abruar.online/abruar]by Rumpa[/url] - for SMF 2.1.x[/center]

[b]What this package does[/b]

Adds a complete download center to your forum: categories with
subcategories, secure file delivery with version management, reviews,
comments, an approval workflow, reports, statistics, activity logs and a
member dashboard - all integrated exclusively through SMF 2.1 hooks.
[b]No SMF core file is modified.[/b]

[b]Requirements[/b]

[list]
[li]SMF 2.1.x (developed and tested against 2.1.8)[/li]
[li]PHP 8.0 or newer (tested on PHP 8.2)[/li]
[li]A writable directory for stored files (created automatically)[/li]
[/list]

[b]Installation[/b]

[list]
[li]Upload the package ZIP through Admin > Package Manager > Download Packages.[/li]
[li]Click Install and confirm the modification list.[/li]
[li]The installer creates its database tables, default settings, membergroup
permissions and a protected storage directory (ds_files inside your forum
root by default) with .htaccess protection and index guards.[/li]
[li]You are redirected to Admin > Download Center > Dashboard when finished.[/li]
[/list]

[b]After installation[/b]

[list]
[li]Create categories under Admin > Download Center > Categories.[/li]
[li]Review permissions under Admin > Download Center > Permissions and fine
tune them in the standard SMF permission editor (permission group
"Download System").[/li]
[li]Optionally configure a malware scanner command in General Settings.[/li]
[/list]

[b]Where files are stored[/b]

Uploaded files are stored as opaque "ds_<hash>.bin" objects that can never
be executed or linked to directly. They are delivered only through the
mod's own streaming endpoints after server-side permission checks.

[b]Support[/b]

https://abruar.online/abruar

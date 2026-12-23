# NextRSS (fork)

Fork of [nextcloud/news](https://github.com/nextcloud/news), the RSS/Atom feed reader for Nextcloud. This fork is maintained by [sangtd05](https://github.com/sangtd05) and adds a few workflow and reading features on top of upstream News 30.x: custom feed icons, per-feed refresh intervals, manual drag-and-drop sidebar ordering, hiding empty feeds and folders, per-feed refresh, and the Calino theme. For upstream documentation, see the [News documentation](https://nextcloud.github.io/news/).

## Deploy to a Nextcloud container

Nextcloud in a container named `nextcloud`. The example uses podman; use docker instead if that is what the server runs. Requires Nextcloud 33–35, PHP 8.4+, a supported database (MySQL, PostgreSQL or SQLite), and system cron. Automatic feed updates also need outbound HTTP/HTTPS.

```sh
V=30.0.2
T=/tmp/news.tar.gz
D=/var/www/html/custom_apps/news
curl -fL -o $T https://github.com/sangtd05/nextrss/releases/download/v$V/news.tar.gz
curl -fL -o /tmp/SHA256SUMS.txt https://github.com/sangtd05/nextrss/releases/download/v$V/SHA256SUMS.txt
(cd /tmp && sha256sum -c SHA256SUMS.txt)
podman cp $T nextcloud:/tmp/news.tar.gz
podman exec nextcloud mkdir -p $D
podman exec nextcloud tar -xzf /tmp/news.tar.gz -C $D --strip-components=1
podman exec nextcloud chown -R www-data:www-data $D
podman exec nextcloud rm -f /tmp/news.tar.gz
podman exec -u www-data nextcloud php occ app:enable news
```

- Replace `V=30.0.2` with the release to install (see the [releases page](https://github.com/sangtd05/nextrss/releases)). The tarball is a plain copy of the app folder.
- For a clean overwrite of an existing install, delete everything in the app folder before extracting, then run `occ upgrade` instead of `occ app:enable`.
- News requires a working Nextcloud background job runner. Run `php -f /var/www/html/cron.php` every 5 minutes from cron (or configure the equivalent systemd timer); without it feeds are not refreshed automatically.

## Update

The fork is released from the default branch (`master`) by the build workflow. News also checks its own latest release from `sangtd05/nextrss` and can update itself:

```sh
podman exec -u www-data nextcloud php occ news:self-update --check
podman exec -u www-data nextcloud php occ news:self-update
```

In Administration settings ▸ News the "Update News" button does the same, and "Install new releases automatically" lets the daily background job update News. The app folder must be writable by the web server user (`www-data`) for self-update. Without a GitHub token the server may hit GitHub's 60 requests/hour limit while checking releases. Set a token with no scopes in Administration settings ▸ News, or run `podman exec -u www-data nextcloud php occ config:app:set news github_token --value='<token>'`.

For a manual update, install a newer release with the same deploy commands using the new `V`, replacing the existing app folder before extracting and running `occ upgrade`:

```sh
podman exec -u www-data nextcloud php occ upgrade
```

Updates do not remove your feeds, folders or read state; they live in the Nextcloud database and app data.

## Features added in this fork

- Custom feed icons, stored in app data and used by the favicon endpoints.
- Per-feed refresh interval from 1 to 24 hours in feed settings.
- Drag-and-drop manual ordering of feeds and folders in the sidebar, stored per user in Nextcloud user config.
- Hide feeds and folders without unread articles.
- Refresh a single feed from its action menu.
- Calino dark theme in News settings.
- Self-update from GitHub releases with checksum verification, admin settings button, `occ news:self-update` command, daily background check and optional automatic updates.

## License

AGPL-3.0-or-later, see `COPYING`. Nextcloud News is by [Benjamin Brahmer](https://github.com/Grotax), [Sean Molenaar](https://github.com/SMillerDev), the original authors and contributors; this fork is maintained by [sangtd05](https://github.com/sangtd05).

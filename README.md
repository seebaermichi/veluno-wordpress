# Veluno – Online-Terminbuchung (WordPress plugin)

Shows the online booking of a [Veluno](https://veluno.app) account on a WordPress website: a block ("Veluno Booking") and a shortcode (`[veluno]`), embedded in the page or behind a button. Distributed through wordpress.org, slug `veluno`, licence GPL-2.0-or-later.

What users read is in [`readme.txt`](readme.txt). This file is for working on the plugin.

## Layout

| Path | What |
|---|---|
| `veluno.php` | header, constants, loads the classes and the bundled translation |
| `includes/class-veluno-connection.php` | the three options, the server address, the one-time value of "Connect" |
| `includes/class-veluno-settings.php` | Settings → Veluno: connect, state, default colour, disconnect |
| `includes/class-veluno-offers.php` | list of offers from Veluno (cached), REST route `veluno/v1/offers` |
| `includes/class-veluno-embed.php` | block and shortcode; both print the same element |
| `includes/class-veluno-privacy.php` | suggested text for the privacy policy |
| `blocks/booking/` | `block.json` and the editor script, written by hand |
| `assets/js/loader.js` | the plugin's own copy of Veluno's `embed.js` |
| `uninstall.php` | removes the options and the transient |
| `languages/` | `.pot`, German `.po`/`.mo`/`.json` (generated, see below) |
| `.wordpress-org/` | icon, banners, screenshots for the directory (not part of the plugin) |
| `bin/`, `tools/` | scripts (not part of the plugin) |

There is no build step and no dependency: the files in the repository are the files that run. PHP 7.4 and WordPress 6.3 are the minimum, so no newer syntax.

## The contract with Veluno

The plugin follows the fixed contract in the Veluno app (`plans/umbau/schnittstellen.md`, section "Fester Vertrag nach außen (Sitzung 17)"). In short:

- **Connect:** the browser goes to `<Veluno>/verbinden/wordpress?site=…&return=…&state=…`. `site` is scheme and host only, also when WordPress lives in a subfolder; `return` is built on the same string, lies under `/wp-admin/` and carries a WordPress nonce; `state` is 32 characters from `A–Z a–z 0–9`, stored with the user's id for 15 minutes and used up by the first return. Veluno comes back with `anbieter=<UUID>&state=…`; the id is stored only when nonce, user and `state` match.
- **Offers:** `GET <Veluno>/rahmen/<UUID>/angebote.json` from the WordPress server, cached for 5 minutes (a failure for 1 minute; Veluno allows 60 requests per minute and address). Unknown fields are ignored; `einbinden: false` shows the note about the plan.
- **Frame:** `<Veluno>/rahmen/<UUID>?angebot=…&farbe=…&quelle=embed|button`; the height comes by `postMessage({veluno: 'hoehe', hoehe})` and is accepted only from the Veluno server and the plugin's own frames.

`loader.js` differs from `embed.js` only in where its values come from: the server address is an attribute (`data-veluno-server`) instead of `script.src`, the texts come translated from PHP, and one script serves every booking on the page. When `embed.js` changes in the app, carry the change over.

## Developing

`VELUNO_SERVER` in `wp-config.php` points the plugin at another installation of Veluno:

```php
define( 'VELUNO_SERVER', 'http://127.0.0.1:8014' );
```

A fresh WordPress with the plugin mounted, without Docker ([WordPress Playground](https://developer.wordpress.org/playground/developers/local-development/wp-playground-cli/), Node 24):

```sh
npx @wp-playground/cli@latest server --port=9400 --site-url=http://localhost:9400 --login \
    --mount=.:/wordpress/wp-content/plugins/veluno
```

Use `localhost` for WordPress and `127.0.0.1` for Veluno, so that the frame is a third party as on a real website. Playground logs every visitor in; a logged-out view needs the cookie `playground_auto_login_already_happened=1`. Never delete the plugin through WordPress while the repository is mounted: that deletes the mounted files.

### Translations

Source texts are English. German is written once in `languages/veluno-de_DE.po`, without addressing the reader, so the same text serves `de_DE` and `de_DE_formal`.

```sh
bin/i18n.sh           # refresh .pot, merge into the .po, write the formal copy, .mo and .json
bin/i18n.sh --check   # change nothing; fail when something is stale or untranslated
```

### Releasing

1. Raise the version in `veluno.php` (header and `VELUNO_VERSION`), `readme.txt` (Stable tag, changelog), `blocks/booking/block.json` and `blocks/booking/index.asset.php`.
2. `bin/build.sh` writes `dist/veluno/` and `dist/veluno-<version>.zip`.
3. Install that ZIP in a fresh WordPress together with the plugin "Plugin Check" and run Tools → Plugin Check with every category: it must find nothing.
4. First version: upload the ZIP at <https://wordpress.org/plugins/developers/add/>. Later versions, after approval: `bin/deploy-svn.sh` shows what would go to SVN, `bin/deploy-svn.sh --commit` delivers it.

Icon and banners are rendered from `tools/wporg-assets/` (`npm install`, `npx playwright install chromium`, `node tools/wporg-assets/render.mjs`).

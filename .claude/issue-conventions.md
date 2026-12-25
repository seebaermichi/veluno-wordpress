# Issue conventions

## Non-negotiables

<!-- veluno-wordpress: the WordPress plugin "Veluno – Online-Terminbuchung", slug and
     text domain `veluno`. Authoritative detail: README.md, readme.txt. Issues are filed
     in the Snagio project "Veluno", shared with the app (`../veluno-app`); an issue for
     this repo starts its title with "WordPress-Plugin". Never work on an app issue here. -->

- **This repository is public.** No tokens, account ids, customer data or internal notes in any committed file, plans and logs included.
- **The contract with Veluno is fixed** (README.md, "The contract with Veluno"; source: `../veluno-app/plans/umbau/schnittstellen.md`). Parameter names (`site`, `return`, `state`, `anbieter`, `angebot`, `farbe`, `quelle`) and answer fields do not change here. Unknown fields are ignored.
- **Nothing goes to Veluno before it must:** nothing on activation, nothing in the editor from the browser, the frame only near the window or after the click. Any new request must be described in `readme.txt` under "External services".
- **No remote code.** Scripts and styles ship with the plugin; no libraries from a CDN.
- **WordPress rules.** Escape on output, sanitize on input, nonce and `manage_options` on every admin action, no direct SQL, prefix `veluno` / `Veluno_` on everything global.
- **Leave nothing behind.** A new option or transient is also removed in `uninstall.php` and `Veluno_Connection::forget()`.
- **Block and shortcode print the same element** through `Veluno_Embed::render()`.
- **Commits, tags, pushes, releases, SVN and anything sent to wordpress.org** only with the maintainer's explicit go-ahead. Approving a step (`/approve-step`) counts as the go-ahead for that step's commit, for nothing else.

## Framework correctness

- PHP and WordPress minimum are the ones in the header of `veluno.php`; no newer syntax or functions.
- No build step and no dependencies: the files in the repository are the files that run. `blocks/booking/index.js` is written by hand, without JSX; its dependencies stand in `index.asset.php`.
- Classes expose a static `register()` that only adds hooks. No translation before `init`.
- `assets/js/loader.js` is the plugin's copy of the app's `embed.js`; keep both in step.

## UI / template rules

- Source texts are English, every string goes through the text domain `veluno`.
- German is written once in `languages/veluno-de_DE.po`, without addressing the reader; then run `bin/i18n.sh`. Never edit the other files in `languages/` by hand.
- Notices only on Settings → Veluno, never across the admin (guideline 11 of wordpress.org).

## UI walkthrough

- Browser tooling: Playwright MCP (`mcp__playwright__browser_navigate` / `_click` / `_type` / `_snapshot` / `_evaluate` / `_console_messages`); `browser_snapshot` is the default read.
- Boot: Node 24, then the Playground command from README.md, "Developing", with `--port=9400`. Connecting needs a disposable local Veluno on `http://127.0.0.1:8014` and `VELUNO_SERVER` in `wp-config.php`; never connect to veluno.app in a test. Never delete the plugin in WordPress while the repository is mounted. Stop what you started.
- Base URL / login: `http://localhost:9400`, Playground logs in as administrator; a logged-out view needs the cookie `playground_auto_login_already_happened=1`.
- Surfaces:

  | surface | url | role | how to open |
  |---|---|---|---|
  | settings, not connected | `/wp-admin/options-general.php?page=veluno` | administrator | routed; button "Connect to Veluno" |
  | settings, connected | `/wp-admin/options-general.php?page=veluno` | administrator | after connecting; offers, "Save colour", "Disconnect" |
  | block editor | `/wp-admin/post-new.php?post_type=page` | administrator | insert the block "Veluno Booking"; options in the sidebar |
  | page with booking | the published page | visitor | block or `[veluno]`; frame, or button with overlay (`modus="knopf"`) |
  | privacy guide | `/wp-admin/options-privacy.php?tab=policyguide` | administrator | section "Veluno" |

## Tests & hygiene

- There is no automated test suite. A change is proven by `php -l` on changed PHP files, `bin/i18n.sh --check`, and a walkthrough of the surfaces it touches.
- Plugin Check (all categories) on the ZIP from `bin/build.sh` before a release. Read each check's answer, not only the final message: in Playground the five checks `enqueued_scripts_size`, `enqueued_styles_size`, `enqueued_styles_scope`, `enqueued_scripts_scope` and `non_blocking_scripts` fail with HTTP 400 and the page still says "No errors found."

## Static analysis

- Command: none — no analyser is set up
- Green: not applicable

## Full suite

- Command: none — no automated tests
- Green: not applicable

## Step order

1. Behaviour — `veluno.php`, `includes/`, `uninstall.php` — `php -l`, walkthrough
2. UI — `blocks/`, `assets/js/`, settings page — walkthrough
3. Texts — `languages/`, `readme.txt`, `README.md` — `bin/i18n.sh --check`
4. Release — version in all places, changelog — `bin/build.sh`, Plugin Check on the ZIP

## Commit

- Stage: `by-name`

## Deploy tasks

- Deploy runs automatically: none — a plugin, released by a tag with its ZIP on the GitHub release, after approval also through `bin/deploy-svn.sh`
- Kinds: `auto` the deploy script runs it (say where) · `check` run a command and read its result first (dry runs) · `manual` only a person can do it
- Gate: none — `bash .claude/scripts/deploy-tasks.sh list` is read before every release

## Reconciliation steps (run when resolving an issue)

- When the shipped plugin changed: add it to `== Changelog ==` in `readme.txt` and keep the version equal in `veluno.php` (header and `VELUNO_VERSION`), `readme.txt` (Stable tag), `blocks/booking/block.json` and `blocks/booking/index.asset.php`. An already tagged version is never reused.
- `bin/build.sh` must pass; the ZIP holds only what its `SHIPPED` list names.
- README.md and `readme.txt` say what the plugin now does.

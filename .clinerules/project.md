# Cline rules: APH Prism Highlighter

Goal: make this legacy (2017) WordPress plugin work on **WordPress 7.2** for a **classic theme with the plain-text post editor** (Quicktags). Block editor is out of scope; TinyMCE Visual support was removed on purpose (do not re-add).

Start by reading `UPGRADE.md` (audit, checklist, order) and `CLAUDE.md` (architecture and rules). Do not assume WP 7.2 details; verify against official release notes.

## Must
- Keep the stored markup format `<pre class="lang:php mark:.. gutter:.. start:.. class:..">` unchanged.
- Write PHP 8.x-safe code: `implode(' ', $arr)`, `isset`/`??` for array keys, no `<?=`, no `@`, `ABSPATH` guard in each file.
- Escape output, sanitize input, check capability and nonce on every admin/AJAX handler.
- Use WP APIs: `plugin_dir_path/url(__FILE__)`, `wp_mkdir_p`, Settings API, array deps and real versions in `wp_enqueue_*` (no `?rand=time()`).
- Treat `includes/prism/**` (Prism 1.30.0, refresh with `tools/update-prism.sh`) and `js/taboverride/**` as vendored: don't hand-edit. Language data comes from `components.json` via `includes/aphph-prism.php`.
- Make small, focused changes; tick the matching box in `UPGRADE.md`.
- Release by pushing a branch `release/YYYY.MM.DD`: `.github/workflows/release.yml` builds the zip from `git archive`; dev-only files are excluded in `.gitattributes`.

## Must not
- Rename the plugin, its slug or the `aphph_`/`aphph-` prefix: the rename is undecided, see `REFACTOR.md` and `ROADMAP.md`.
- Add Gutenberg/block code, npm/build tooling, or new dependencies without being asked.
- Rename option keys (`aphph_options`, `aphph_phdata`, ...) or the plugin folder name without a migration.
- Claim WP 7.2 is verified unless you ran it: `tests/run.sh phpunit`, `tests/run.sh phpunit-ms` and `tests/run.sh e2e` (Docker, see `tests/README.md`). PHPCS and Plugin Check are not set up yet.

## Priorities
1. PHP 8 fatals (`join()` arg order in `includes/aphph-front.php`), 2. security hardening, 3. Quicktags editor bugs (`#aphsh-` id typos, stacked click handlers in `js/aphph-admin-editor.js`), 4. API modernisation, 5. Prism refresh, 6. metadata/readme.

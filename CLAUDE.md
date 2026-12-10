# CLAUDE.md

WordPress plugin **APH Prism Highlighter** (2017 original, now calendar-versioned). Goal: support **WordPress 7.2** for a **classic theme using the plain-text post editor** (Quicktags). Not Gutenberg, not Code block. TinyMCE Visual-mode support was removed on purpose; do not re-add it.

Read [UPGRADE.md](UPGRADE.md) first: it lists known breakages and the work order. WordPress 7.2 specifics (min PHP, API changes) were not verified, check official release notes instead of assuming.

## Architecture
- `aph-prism-highlighter.php`: admin → loads notices/build/admin/editor classes; front → `Aphph_Front`.
- `Aphph_Admin` (settings page, defaults `$data_options`, `check_update`), `Aphph_Admin_Editor` (Quicktags dialog markup + enqueue), `Aphph_Prism` (language list, dependency order, id migration from `components.json`), `Aphph_Build` (concatenates Prism core + resolved `includes/prism/components/prism-<lang>.min.js` + plugins + theme CSS into `wp-content/uploads/aphph/aphph-prism-<token>.{js,css}`), `Aphph_Front` (regex-finds `<pre class="lang:...">` in post/comments, enqueues build, rewrites to `<pre class="aphph-container ..."><code class="language-x">`).
- Options: `aphph_options` (incl. `token`, `lang-used`, `theme`, `gutter`…), `aphph_phdata` (language/theme lists), `aphph_plugin_version`, `aphph_notice`.
- Authoring syntax stored in post content: `<pre class="lang:php mark:1,3-4 gutter:true start:5 class:foo">escaped code</pre>`. **Do not change this format**, existing posts and APH/Crayon compatibility depend on it.

## Rules
- Keep content-format backward compatible; never require users to re-edit posts.
- Target modern PHP (8.x): no `join($array, $glue)` (fixed), no undefined indexes, no `<?=`, no `@` suppression, add `ABSPATH` guard to every PHP file.
- Escape on output (`esc_*`), sanitize + capability/nonce check on input. The settings `add-css-value` and commenter-supplied `<pre>` are the riskiest surfaces.
- Use WordPress APIs (`plugin_dir_path`, `wp_mkdir_p`, Settings API, `wp_enqueue_*` with array deps and real versions). No `?rand=time()` cache-busting.
- Don't hand-edit `includes/prism/**`; it is vendored Prism 1.30.0. Update with `tools/update-prism.sh [version]`. Language titles, dependencies and load order come from `includes/prism/components.json` through `includes/aphph-prism.php`; never hard-code a language list.
- Don't add Gutenberg/block code or build tooling unless asked. Plain PHP + jQuery, no npm.
- Version in three places: plugin header, `APHPH_PLUGIN_VERSION`, `readme.txt` stable tag (plus a changelog entry). Versions are **calendar dates `YYYY.MM.DD`** like the release branches; never go back to 1.x (`version_compare` would sort it below 2026.x; a test enforces the format). The `'1.3.0'` check in `Aphph_Admin::check_update` is a migration threshold, not the current version. Keep README.md and readme.txt features in sync.
- Rename/refactor is **undecided**: read `REFACTOR.md` and `ROADMAP.md` before touching names. Do not rename the internal `aphph_`/`aphph-` prefix (stored options and visitor-facing CSS classes) and do not change the slug without being asked.
- Small commits, one UPGRADE.md section per commit. Tick the checkbox in UPGRADE.md when done.
- Release: push a branch named `release/YYYY.MM.DD`. `.github/workflows/release.yml` checks the three versions match, lints PHP 8.3-8.5, builds `aph-prism-highlighter-<version>.zip` with `git archive` and publishes a GitHub Release tagged `YYYY.MM.DD`. Files kept out of the zip are listed in `.gitattributes` (`export-ignore`); add new dev-only files there.

## Verify
Tests live in `tests/` (see `tests/README.md`) and run in Docker only: `tests/run.sh phpunit` (WordPress 7.2 test suite), `tests/run.sh phpunit-ms` (multisite), `tests/run.sh e2e` (Playwright, classic theme, plain-text editor), `tests/run.sh all`. Run them after any change to `includes/`, `js/` or `uninstall.php`. When you fix a bug, add a test and confirm it fails with the bug put back. Still not covered: PHPCS (`WordPress`, `PHPCompatibilityWP`), Plugin Check, the user's real theme, visual check of the 8 themes (UPGRADE.md §7). `tests/` is `export-ignore`d. Say so explicitly if you could not run something.

## Known gotchas
- The front end highlights `is_singular()` views only (posts, pages, CPTs), not archives/home.
- A build with every Prism language is ~570 KB; the default selection is ~45 KB.
- Instruction files for other assistants: `.clinerules/`, `.github/copilot-instructions.md`, keep them consistent with this file.

# CLAUDE.md

WordPress plugin **APH Prism Highlighter** (v1.2, 2017). Goal: support **WordPress 7.2** for a **classic theme using the plain-text post editor** (Quicktags). Not Gutenberg, not Code block, TinyMCE Visual is legacy.

Read [UPGRADE.md](UPGRADE.md) first: it lists known breakages and the work order. WordPress 7.2 specifics (min PHP, API changes) were not verified, check official release notes instead of assuming.

## Architecture
- `aph-prism-highlighter.php`: admin → loads notices/build/admin/editor classes; front → `Aphph_Front`.
- `Aphph_Admin` (settings page, defaults `$data_options`, `check_update`), `Aphph_Admin_Editor` (Quicktags dialog markup + enqueue; legacy TinyMCE button), `Aphph_Build` (concatenates selected `includes/prism/components/prism-<lang>.min.js` + plugins + theme CSS into `wp-content/uploads/aphph/aphph-prism-<token>.{js,css}`), `Aphph_Front` (regex-finds `<pre class="lang:...">` in post/comments, enqueues build, rewrites to `<pre class="aphph-container ..."><code class="language-x">`).
- Options: `aphph_options` (incl. `token`, `lang-used`, `theme`, `gutter`…), `aphph_phdata` (language/theme lists), `aphph_plugin_version`, `aphph_notice`.
- Authoring syntax stored in post content: `<pre class="lang:php mark:1,3-4 gutter:true start:5 class:foo">escaped code</pre>`. **Do not change this format**, existing posts and APH/Crayon compatibility depend on it.

## Rules
- Keep content-format backward compatible; never require users to re-edit posts.
- Target modern PHP (8.x): no `join($array, $glue)` (fixed), no undefined indexes, no `<?=`, no `@` suppression, add `ABSPATH` guard to every PHP file.
- Escape on output (`esc_*`), sanitize + capability/nonce check on input. The settings `add-css-value` and commenter-supplied `<pre>` are the riskiest surfaces.
- Use WordPress APIs (`plugin_dir_path`, `wp_mkdir_p`, Settings API, `wp_enqueue_*` with array deps and real versions). No `?rand=time()` cache-busting.
- Don't hand-edit `includes/prism/**`; it is vendored. Update by replacing from upstream and regenerating lists.
- Don't add Gutenberg/block code or build tooling unless asked. Plain PHP + jQuery, no npm.
- Version in three places: plugin header, `APHPH_PLUGIN_VERSION`, `readme.txt` stable tag. Keep README.md and readme.txt features in sync.
- Small commits, one UPGRADE.md section per commit. Tick the checkbox in UPGRADE.md when done.

## Verify
No test suite exists. Use `php -l <file>`, PHPCS (`WordPress`, `PHPCompatibilityWP`), and manual test in a WP 7.2 site with `WP_DEBUG` on (matrix in UPGRADE.md §7). Say so explicitly if you could not run them.

## Known gotchas
- The front end only highlights `is_single()` views.
- `updated_option` hook currently triggers rebuild on every option update site-wide.
- Several vendored `*.min.js` Prism plugin files are empty (0 bytes).
- Instruction files for other assistants: `.clinerules/`, `.github/copilot-instructions.md`, keep them consistent with this file.

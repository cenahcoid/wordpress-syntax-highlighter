# Copilot instructions: APH Prism Highlighter

WordPress plugin (PHP + jQuery, no build step) that bundles Prism.js. Target: **WordPress 7.2**, **classic theme**, **plain-text post editor with Quicktags** (not Gutenberg; TinyMCE Visual support was removed on purpose). Full context: `CLAUDE.md`; work plan: `UPGRADE.md`.

## Architecture
- `aph-prism-highlighter.php` bootstraps admin classes (`Aphph_Admin`, `Aphph_Admin_Editor`, `Aphph_Build`, `Aphph_Admin_Notices`) or `Aphph_Front` on the front end.
- `Aphph_Build` concatenates the selected Prism files into `wp-content/uploads/aphph/aphph-prism-<token>.{js,css}`.
- `Aphph_Front` finds `<pre class="lang:...">` in posts/comments, enqueues the build only when needed, and rewrites it to `<pre class="aphph-container"><code class="language-x">`.
- Options: `aphph_options`, `aphph_phdata`, `aphph_plugin_version`, `aphph_notice`.

## Conventions
- Rename/refactor is undecided (`REFACTOR.md`, `ROADMAP.md`): don't rename the plugin, slug or the `aphph_`/`aphph-` prefix unasked.
- Tabs for indentation, `Aphph_` class prefix, `aphph_`/`APHPH_` prefixes for options, constants, handles, CSS ids/classes.
- PHP 8.x-compatible: `implode(' ', $arr)`, guard array indexes, no `<?=`, no error suppression. Add `if ( ! defined( 'ABSPATH' ) ) exit;`.
- Escape output (`esc_html`, `esc_attr`, `esc_url`, `wp_json_encode`); sanitize input; verify nonce and `current_user_can()` for admin/AJAX actions.
- Enqueue with array dependencies and real versions; no `?rand=time()`.
- Never change the saved shortcode-like format `lang:php mark:1,3 gutter:true start:5 class:foo`.
- Don't edit `includes/prism/**` (vendored Prism 1.30.0, refresh with `tools/update-prism.sh`) or `js/taboverride/**`. Language data comes from `includes/prism/components.json` via `includes/aphph-prism.php`; don't hard-code language lists.
- Don't suggest block-editor code, npm tooling, or Composer unless asked.
- Tests: `tests/run.sh phpunit|phpunit-ms|e2e|all` (Docker only, see `tests/README.md`). Add a test with every fix.
- Releases: pushing `release/YYYY.MM.DD` runs `.github/workflows/release.yml` (version check, PHP lint, zip via `git archive`, GitHub Release). Exclude dev-only files in `.gitattributes`.

## Known problems (don't copy these patterns)
`join($array, ' ')` in `includes/aphph-front.php`; undefined `$list` / `$lang_key` in `includes/aphph-admin.php`; `#aphsh-*` selectors and stacked click handlers in `js/aphph-admin-editor.js`; unsanitized `$_POST` in `ajax_dismiss_notice`; unescaped regex built from `$pre_tag`.

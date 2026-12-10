# Upgrade plan: WordPress 7.2 support

Status: **audit complete; §2 (PHP 8 fatals) and §3 (security) and §6 (plain-text editor) fixed in code, everything else still open.** Nothing here has been run against a real WP 7.2 install. Confirm the exact minimum PHP/MySQL versions and any API changes against the official WordPress 7.2 release notes before relying on this, those details were not verifiable when this was written.

Scope: classic theme, plain-text post editor (Quicktags), admin comment editor, front-end highlighting. Out of scope: block editor.

## 1. Metadata
- [ ] `aph-prism-highlighter.php` header: add `Requires at least`, `Requires PHP`, `Tested up to`, `License`, `Text Domain`; bump `Version` (suggest 1.3.0 or 2.0.0) and `APHPH_PLUGIN_VERSION` in `includes/aphph-config.php`.
- [ ] `readme.txt`: `Requires at least`, `Tested up to: 7.2`, `Requires PHP`, new changelog entry. Keep in sync with README.md.

## 2. PHP 8.x fatals / errors: DONE (checked with `php -l` and a stubbed smoke test on PHP 8.4; not yet run inside WordPress)
- [x] `includes/aphph-front.php`: `join($array, ' ')` → `implode(' ', $array)` (this was the only real PHP 8 fatal). Also: guarded `$split[1]`, `$attr_class` (block skipped if no class), initialised `$codetag_class`, removed unused `$param_list`, `preg_quote` on the class/tag regexes, replaced the `preg_replace` that built the `<code>` wrapper with `preg_replace_callback` (code containing `$1`/`\1` was being mangled), guarded option reads.
- [x] `includes/aphph-admin.php`: added `get_option()` helper and replaced unguarded `$this->options['x']` reads; removed undefined `$lang_key` in `option_language_list()`; removed unused `$this->options['options']`; `version_compare` in `check_update`; `<?=` → `<?php echo`; `key_exists` → `array_key_exists`.
- [x] `includes/aphph-build.php`: guarded `lang-used`, `max-height`, `add-css`, `add-css-value`.
- [x] `uninstall.php`: `is_dir` guard, `__DIR__` require path.
- [x] `aph-prism-highlighter.php`, `includes/aphph-admin-notices.php`: `require_once __DIR__ …`, removed closing `?>`.
- Corrections to the first audit: `$list` in the Additional CSS select **is** defined; `<?=` is not a PHP 8 error (changed anyway); `Aphph_Admin::build_files()` **does exist** (wrapper around `Aphph_Build`). The `updated_option` rebuild-on-any-option problem is real, see §4.
- Still open from this section: `ABSPATH` guards (do with §3), and the `@` suppressions in `aphph-build.php` (`@$options[...]`) are harmless but can be cleaned up.

## 3. Security hardening: DONE except one open verification (checked with `php -l` and stubbed tests on PHP 8.4; not yet run inside WordPress)
- [x] `ajax_dismiss_notice`: `check_ajax_referer`, `manage_options` capability check, `isset` + `wp_unslash` + `sanitize_text_field`; removed the pointless unauthenticated `wp_ajax_nopriv_` registration.
- [x] `submit_validation`: rewritten as a whitelist. `lang-used` must be known languages (core always first, unique), `theme` must be a known theme, `default-lang` must be a used non-core language, numbers via `absint`, flags are 0/1, `class` limited to `[A-Za-z0-9_- ]`, `add-css-value` passed through `wp_strip_all_tags`. "Restore to Defaults" still works. Requires `manage_options`.
- [x] Output escaping in the settings page and the editor dialog (`esc_attr`, `esc_html`, `esc_textarea`); the options JSON in the hidden `#aphph-json-user-options` span now uses `esc_html( wp_json_encode() )` (it was raw `json_encode`, so a `</span>` in the saved CSS could break out of the span). The JS reads it with `.text()`, so behavior is unchanged.
- [x] Front end: `lang:`/`class:` values limited to `[A-Za-z0-9_-]`, `mark:` to digits, commas and dashes, `start:` through `absint`; final class string goes through `esc_attr`; build token through `absint`.
- [x] Notices: output through `wp_kses_post`.
- [x] Build: `wp_mkdir_p()` instead of `mkdir(…, 0777)`, language ids and theme name must match `^[a-z0-9-]+$` before being used in file paths, token is digits only, an `index.php` guard file is written into `uploads/aphph/`.
- [x] `ABSPATH` guard in every plugin PHP file; the two Prism generator scripts (`includes/prism/generate_*.php`, which write files and were web-reachable) now exit unless run from the CLI. `uninstall.php` already checks `WP_UNINSTALL_PLUGIN`.
- [x] Quicktag dialog: `title` attribute is HTML-escaped (the field does not currently exist in the dialog, so this is defense in depth).
- [ ] **Still to verify in a real site:** the front-end rewrite keeps every other attribute of the original `<pre>` tag untouched (by design). Confirm that comments from low-privilege users are stripped by WordPress's `wp_kses` (including the `class` attribute, which would mean commenters can't trigger highlighting at all) so no `on*` attributes can arrive. If that doesn't hold, rebuild the `<pre>` tag from a whitelist instead of reusing the original.
- Known remaining: `add-css-value` is only tag-stripped, not CSS-parsed; it is written to a public `.css` file by an administrator (`manage_options`), which is acceptable but worth documenting.

## 4. WordPress API modernisation
- [ ] `APHPH_PLUGIN_PATH/URL` built from `WP_PLUGIN_DIR` + hard-coded folder name → use `plugin_dir_path(__FILE__)` / `plugin_dir_url(__FILE__)` (breaks if the folder is renamed or the plugin is a symlink/mu-plugin).
- [ ] `register_activation_hook` is registered inside a class constructed only when `is_admin()` and with a computed path → register from the main file with `__FILE__`.
- [ ] Front-end class is only instantiated when `!is_admin()`; REST/AJAX/feeds are skipped. Decide whether feeds/REST content should be highlighted.
- [x] `aphph-admin-editor` enqueue fixed (array deps, version, footer). Still open: remove `?rand=time()` cache busting in `aphph-admin.php` (defeats caching, use the plugin version) and give other scripts proper array deps.
- [ ] `wp_enqueue_script` for the compiled front-end build has no version; use the build token.
- [ ] Hooks: `updated_option` fires `build_files` on *any* option update on the site (rebuilds constantly); restrict to `option_name === APHPH_OPTION`. 
- [ ] `content_save_pre` callback is registered with 2 accepted args but takes 1; fine, but note `content_save_pre` expects slashed data.
- [ ] `edit_form_after_title` for the modal is fine for classic post screens; verify it still fires on 7.2 and that `QTags` is loaded (`wp_enqueue_script('quicktags')` dependency).
- [ ] `plugin_action_links` filter: use `plugin_action_links_{$basename}` and `admin_url()`; the link points to `admin.php?page=` but the page is registered under Settings (`options-general.php?page=`).
- [ ] Settings page: replace `<h2>` heading with `<h1>`, use the Settings API (`add_settings_section/field`) and `$wp_settings_errors`.
- [ ] Internationalisation: wrap strings in `__()`/`esc_html__()`; add `Text Domain`; load with `load_plugin_textdomain` (not needed for wordpress.org ≥4.6, still needed for self-hosting).
- [ ] Multisite: options are per-site; `uninstall.php` only cleans the current blog.
- [ ] Scoping: `is_single()` only → pages (`is_singular()`), custom post types, and archive/home views with full content are not highlighted. Decide intended behavior.
- [ ] Loads `get_comments()` for every single view just to detect code; cache or check `$post->comment_count` lazily.

## 5. Front-end asset and Prism
- [ ] Vendored Prism is an old 1.x snapshot with several `*.min.js` files that are **0 bytes** (e.g. `plugins/toolbar`, `unescaped-markup`, `wpd`). Replace with a current Prism 1.x release (or switch to its autoloader) and regenerate `components.js`, `components-list.txt`, `themes-list.txt` via `generate_*.php`. Note newer Prism renamed/removed some languages (`jade`→`pug`, `bro`→`zeek`, etc.); keep a migration map so stored `lang-used` options don't break.
- [ ] Keep the Prism license headers.
- [ ] `taboverride` is vendored (MIT/BSD); verify license text and version.
- [ ] Generated build lives in `uploads/aphph/` and is deleted/rebuilt wholesale; ensure it survives object-cache/CDN setups and that the token changes when options change.

## 6. Plain-text editor specifics: code DONE, needs a real-site check
Rewrote `js/aphph-admin-editor.js`. Tested in jsdom with jQuery 3 (selection replace, escaping, options, default language, empty code, reopening the dialog 3 times inserts once); **not yet tested in a real WordPress admin**.
- [x] Fixed the `#aphsh-…` id typos; the dialog now resets correctly each time it opens, and re-selects the configured default language.
- [x] Fixed stacked click handlers: the shared Insert button is now rebound with `.off('click').on('click')` each time the dialog opens (the TinyMCE script uses the same `unbind('click')` pattern, so whichever editor opened the dialog owns the button).
- [x] Insertion uses `setRangeText` on the textarea (selection is replaced, cursor ends after the block) and fires native `input` + `change` events so autosave / dirty-check notice it. Trade-off: the browser's Ctrl+Z history for the textarea does not include the insertion.
- [x] Removed implicit globals and the dead `html-script` / `title` fields; the `class:` and `mark:` values have whitespace stripped (a space would split the token), `start:` only emitted when line numbers are forced on; empty code is ignored instead of inserting an empty block.
- [x] Guards: script does nothing if `QTags` or the dialog markup is missing.
- [x] Unclosed `<button class="aphph-editor-closebtn">` closed.
- [x] Dialog on the admin comments screen was echoed on `current_screen` (before any HTML was sent); now printed on `admin_footer`.
- [x] Editor script is enqueued with `array('jquery','quicktags','aphph-taboverride')`, the plugin version, and in the footer (also ticks that part of §4).
- [ ] Verify in WP 7.2: the "APH Prism" button appears on the Text tab (post/page and Classic Editor), and on the admin Comments reply/edit quicktags.
- [ ] Verify: authors without `unfiltered_html` keep `class="lang:…"` on save (kses may strip it; if so, a filter on `wp_kses_allowed_html` for `pre` is needed).
- [ ] Decision for you: delete the TinyMCE-only code (`js/aphph-tinymce.js`, `css/aphph-tinymce*.css`, `mce_*` filters in `aphph-admin-editor.php`) or keep it. It is currently untouched.

## 7. Test matrix (do before claiming 7.2 support)
1. Fresh install on WP 7.2 with `WP_DEBUG`, `WP_DEBUG_LOG`, `SCRIPT_DEBUG` on, PHP 8.x. No notices/deprecations.
2. Upgrade from 1.2 with existing options (check `check_update` path).
3. Classic theme + plain-text editor: insert via quicktag in a post, save, view on front end; with line numbers, `mark:`, custom class, `adddarkplain`.
4. Author without `unfiltered_html`; commenter-submitted `<pre class="lang:php">`.
5. Settings: save, restore defaults, change theme, add custom CSS, verify rebuilt files and cache busting.
6. Uninstall removes options and `uploads/aphph`.
7. Multisite smoke test.
8. `php -l` on all files; run PHPCS with `WordPress` + `PHPCompatibilityWP` rulesets; Plugin Check plugin.

## Suggested order
1. ~~Section 2 (fatals)~~ done, 2. ~~Section 3 (security)~~ done, 3. ~~Section 6 (editor bugs)~~ done in code, 4. Section 4/5, 5. metadata + tests.

Do these as small commits, one section per commit.

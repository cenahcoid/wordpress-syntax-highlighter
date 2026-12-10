# Upgrade plan: WordPress 7.2 support

Status: **audit complete; §2 (PHP 8 fatals) fixed, everything else still open.** Nothing here has been run against a real WP 7.2 install. Confirm the exact minimum PHP/MySQL versions and any API changes against the official WordPress 7.2 release notes before relying on this, those details were not verifiable when this was written.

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

## 3. Security hardening (required for a modern review)
- [ ] `ajax_dismiss_notice`: `$_POST['nonce']`/`['msg']` unsanitized and unchecked for existence; add `isset`, `wp_unslash`, `sanitize_text_field`, `current_user_can('manage_options')`, `check_ajax_referer`.
- [ ] `submit_validation` (settings sanitize callback): validate every field (whitelist `lang-used` against known languages and `theme` against known themes, `absint` for numbers). `add-css-value` is written verbatim into a public CSS file; sanitize (`wp_strip_all_tags`) and restrict to `manage_options`.
- [ ] Escape all output: `esc_attr`, `esc_html`, `esc_url`, `wp_json_encode` (the `#aphph-json-user-options` span uses raw `json_encode` into HTML).
- [ ] `comment_text` filter rewrites `<pre>` from commenters; confirm the commenter's `class` attribute can only inject allowed tokens (whitelist `lang` values to loaded languages) and survives `wp_kses`.
- [ ] Quicktag dialog: `title` attribute is concatenated without escaping (`aphph-admin-editor.js`).
- [ ] `mkdir($build_path, 0777)` → `wp_mkdir_p()`; use the `WP_Filesystem`/`file_put_contents` with error checks; add `index.php` guard.
- [ ] Add `if ( ! defined( 'ABSPATH' ) ) exit;` to every PHP file.

## 4. WordPress API modernisation
- [ ] `APHPH_PLUGIN_PATH/URL` built from `WP_PLUGIN_DIR` + hard-coded folder name → use `plugin_dir_path(__FILE__)` / `plugin_dir_url(__FILE__)` (breaks if the folder is renamed or the plugin is a symlink/mu-plugin).
- [ ] `register_activation_hook` is registered inside a class constructed only when `is_admin()` and with a computed path → register from the main file with `__FILE__`.
- [ ] Front-end class is only instantiated when `!is_admin()`; REST/AJAX/feeds are skipped. Decide whether feeds/REST content should be highlighted.
- [ ] `wp_enqueue_script('aphph-admin-editor', ..., 'jquery', '')` → deps must be an array `array('jquery','quicktags')`, real version, and `true` for footer if needed. Remove `?rand=time()` cache busting (defeats caching, use the plugin version).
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

## 6. Plain-text editor specifics
- [ ] Verify the "APH Prism" quicktag registers on the classic editor Text tab in 7.2 and in the Classic Editor plugin context.
- [ ] Fix selector typos in `js/aphph-admin-editor.js`: the reset block uses `#aphsh-…` ids (from the APH Syntax Highlighter plugin) instead of `#aphph-…`, so reset never works.
- [ ] `$('#aphph-submit').click(...)` is bound inside the button callback, so each open stacks another handler and inserts code multiple times. Bind once, or `.off('click')` first.
- [ ] Insertion replaces `textarea.val()` directly; prefer `QTags.insertContent()` / `selectionStart` APIs to keep undo history and trigger `input` events (autosave).
- [ ] Remove or isolate the TinyMCE-only code (`js/aphph-tinymce.js`, `css/aphph-tinymce*.css`, `mce_*` filters) if Visual mode is unsupported. Decide: delete vs. keep behind a flag.
- [ ] Escape: dialog encodes `<`, `>`, `&` by DOM `.text().html()`; confirm quotes survive `wp_kses` for users without `unfiltered_html`.
- [ ] Unclosed `<button type="button" class="aphph-editor-closebtn">` in `add_modal_dialog()`.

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
1. ~~Section 2 (fatals)~~ done, 2. Section 3 (security), 3. Section 6 (editor bugs), 4. Section 4/5, 5. metadata + tests.

Do these as small commits, one section per commit.

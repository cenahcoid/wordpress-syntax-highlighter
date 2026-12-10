# Upgrade plan: WordPress 7.2 support

Status: **§2 PHP 8 fatals, §3 security, §4 API, §5 Prism refresh and §6 plain-text editor are done in code (version is now 1.3.0); §1 header fields, i18n and real-site testing are still open.** Nothing here has been run against a real WP 7.2 install. Confirm the exact minimum PHP/MySQL versions and any API changes against the official WordPress 7.2 release notes before relying on this, those details were not verifiable when this was written.

Scope: classic theme, plain-text post editor (Quicktags), admin comment editor, front-end highlighting. Out of scope: block editor.

## 1. Metadata
- [ ] `aph-prism-highlighter.php` header: add `Requires at least`, `Requires PHP`, `Tested up to`, `License`, `Text Domain`; (`Version` and `APHPH_PLUGIN_VERSION` are already 1.3.0.)
- [ ] `readme.txt`: `Requires at least`, `Tested up to: 7.2`, `Requires PHP` (the 1.3.0 changelog entry and stable tag are done). Keep in sync with README.md.

## 2. PHP 8.x fatals / errors: DONE (checked with `php -l` and a stubbed smoke test on PHP 8.4; later run in WordPress 7.2 via Docker, see end of file)
- [x] `includes/aphph-front.php`: `join($array, ' ')` → `implode(' ', $array)` (this was the only real PHP 8 fatal). Also: guarded `$split[1]`, `$attr_class` (block skipped if no class), initialised `$codetag_class`, removed unused `$param_list`, `preg_quote` on the class/tag regexes, replaced the `preg_replace` that built the `<code>` wrapper with `preg_replace_callback` (code containing `$1`/`\1` was being mangled), guarded option reads.
- [x] `includes/aphph-admin.php`: added `get_option()` helper and replaced unguarded `$this->options['x']` reads; removed undefined `$lang_key` in `option_language_list()`; removed unused `$this->options['options']`; `version_compare` in `check_update`; `<?=` → `<?php echo`; `key_exists` → `array_key_exists`.
- [x] `includes/aphph-build.php`: guarded `lang-used`, `max-height`, `add-css`, `add-css-value`.
- [x] `uninstall.php`: `is_dir` guard, `__DIR__` require path.
- [x] `aph-prism-highlighter.php`, `includes/aphph-admin-notices.php`: `require_once __DIR__ …`, removed closing `?>`.
- Corrections to the first audit: `$list` in the Additional CSS select **is** defined; `<?=` is not a PHP 8 error (changed anyway); `Aphph_Admin::build_files()` **does exist** (wrapper around `Aphph_Build`). The `updated_option` rebuild-on-any-option problem is real, see §4.
- Still open from this section: `ABSPATH` guards (do with §3), and the `@` suppressions in `aphph-build.php` (`@$options[...]`) are harmless but can be cleaned up.

## 3. Security hardening: DONE (stub tests on PHP 8.4, then verified in WordPress 7.2 via Docker, see end of file)
- [x] `ajax_dismiss_notice`: `check_ajax_referer`, `manage_options` capability check, `isset` + `wp_unslash` + `sanitize_text_field`; removed the pointless unauthenticated `wp_ajax_nopriv_` registration.
- [x] `submit_validation`: rewritten as a whitelist. `lang-used` must be known languages (core always first, unique), `theme` must be a known theme, `default-lang` must be a used non-core language, numbers via `absint`, flags are 0/1, `class` limited to `[A-Za-z0-9_- ]`, `add-css-value` passed through `wp_strip_all_tags`. "Restore to Defaults" still works. Requires `manage_options`.
- [x] Output escaping in the settings page and the editor dialog (`esc_attr`, `esc_html`, `esc_textarea`); the options JSON in the hidden `#aphph-json-user-options` span now uses `esc_html( wp_json_encode() )` (it was raw `json_encode`, so a `</span>` in the saved CSS could break out of the span). The JS reads it with `.text()`, so behavior is unchanged.
- [x] Front end: `lang:`/`class:` values limited to `[A-Za-z0-9_-]`, `mark:` to digits, commas and dashes, `start:` through `absint`; final class string goes through `esc_attr`; build token through `absint`.
- [x] Notices: output through `wp_kses_post`.
- [x] Build: `wp_mkdir_p()` instead of `mkdir(…, 0777)`, language ids and theme name must match `^[a-z0-9-]+$` before being used in file paths, token is digits only, an `index.php` guard file is written into `uploads/aphph/`.
- [x] `ABSPATH` guard in every plugin PHP file; the two Prism generator scripts (`includes/prism/generate_*.php`, which write files and were web-reachable) now exit unless run from the CLI. `uninstall.php` already checks `WP_UNINSTALL_PLUGIN`.
- [x] Quicktag dialog: `title` attribute is HTML-escaped (the field does not currently exist in the dialog, so this is defense in depth).
- [x] Verified on WordPress 7.2 / PHP 8.3 (Docker): the front-end rewrite keeps other attributes of the `<pre>` tag by design, but `wp_kses` already strips `on*` attributes for authors/contributors (no `unfiltered_html`), and anonymous commenters lose `<pre>` entirely (not in the default comment allowlist). Admins/editors keep `on*` attributes, which is normal WordPress trust. No whitelist rebuild needed.
- Known remaining: `add-css-value` is only tag-stripped, not CSS-parsed; it is written to a public `.css` file by an administrator (`manage_options`), which is acceptable but worth documenting.

## 4. WordPress API modernisation: DONE (stub-tested on PHP 8.4, then run in Docker on WordPress 7.2 / PHP 8.3 with `WP_DEBUG`; see "Docker test flight" at the end)
- [x] Paths/URLs: `APHPH_PLUGIN_PATH/URL/BASENAME` now come from `plugin_dir_path/url` and `plugin_basename` of the real plugin file, so a renamed folder, symlink or different `WP_PLUGIN_DIR` works. `APHPH_PLUGIN_DIR_NAME` is now only the settings-page slug.
- [x] Activation hook registered in the main plugin file (`aphph_activate_plugin`), not inside a class built with a guessed path. First activation now writes a fresh `token`, a `default-lang`, and builds the files immediately (the old `add_action('wp_head', …)` inside the activation request never ran).
- [x] `updated_option` (every option on the site) → `update_option_aphph_options`: rebuild only when our own option changes.
- [x] `plugin_action_links_{basename}` + `admin_url('options-general.php?page=…')`: the Settings link pointed at `admin.php?page=` which does not exist for a page registered under Settings.
- [x] Enqueues: no `?rand=time()` (it defeated caching), array dependencies, plugin version everywhere; front-end build gets its token as version and loads in the footer; handles renamed from `aphsh-prism-*` (collision risk with the APH Syntax Highlighter plugin) to `aphph-prism-*`.
- [x] `register_setting` uses the array form (`sanitize_callback`); settings page title is a single `<h1>` (WordPress places notices after it; the hidden `<h2>` hack is gone).
- [x] Front end now uses `is_singular()` (posts **and pages** and CPTs; previously `is_single()` excluded pages although the docs promise them), matches `<pre>` blocks in the content it is actually given instead of the main post's, does not crash when `$post`/options are missing, runs the comment query once.
- [x] Multisite: `uninstall.php` removes options and build files for every site.
- [ ] Internationalisation: wrap strings in `__()`/`esc_html__()`, add `Text Domain`, `load_plugin_textdomain`. Not started (large mechanical change to the settings HTML).
- [ ] Settings page still uses a hand-written form + one sanitize callback instead of `add_settings_section/field`. Works on current WordPress; refactor only if desired.
- [ ] Decide: highlight in feeds / REST / archive views with full content (currently singular views only).
- [ ] Network activation on multisite only initialises the site it is run from; other sites self-initialise on first admin load via `check_update`, but default options are not created for them (front end then sees no token and does nothing). Verify.
- [x] Verified (WP 7.2 + Classic Editor plugin, Text tab): `edit_form_after_title` prints the dialog, the **APH Prism** Quicktag appears and Insert writes `<pre class="lang:php">` into the textarea. Also verified in the admin comment reply box.

## 5. Front-end asset and Prism: DONE in code (bundled Prism 1.30.0; tested by running real Prism in jsdom; not yet in a browser/WordPress)
- [x] Replaced the 2017 Prism snapshot with **Prism 1.30.0** using `tools/update-prism.sh` (re-run it with a version argument to update later; it rebuilds `includes/prism` from the official npm package). Only what the plugin can use is kept: all 297 language `*.min.js`, core, the 8 themes, 7 plugins (autolinker, file-highlight, line-highlight, line-numbers, show-invisibles, show-language, toolbar), `components.json`, `LICENSE` (MIT, Prism) and a `VERSION` file. Removed the demo `index.html` pages, unused plugins, un-minified sources, `components.js`, `components-list.txt`, `themes-list.txt`, `generate_*.php`. `includes/prism` went from ~244 component files + demos to 1.5 MB.
- Correction to the first audit: the "0-byte `*.min.js`" claim was wrong (`wc -l` reports 0 lines for a one-line minified file). Nothing was empty.
- [x] New `includes/aphph-prism.php` (`Aphph_Prism`): language list and titles come from `components.json` (was a 120-line hard-coded array in `aphph-admin.php`); dependency-aware load order (`require`, `optional`, `modify`); `migrate()` renames `jade` → `pug` and drops unknown ids.
- [x] `Aphph_Build`: always loads core first, then `Aphph_Prism::resolve()` order; dependencies the user did not pick are added automatically (this matters: PHP now requires `markup-templating`, which requires `markup`; the old builder would have produced broken PHP highlighting with the new files). Plugin order fixed: `autolinker` before `show-invisibles`, `toolbar` before `show-language` (show-language did not work without toolbar).
- [x] Admin: settings page and Quicktags dialog use `Aphph_Prism`; the `aphph_phdata` option is no longer used (deleted on upgrade, still removed on uninstall); `js/aphph-admin.js` handles array `require` values and languages without an entry; requirements are passed from PHP (`prism_components`) instead of a customised `components.js`.
- [x] Upgrade from 1.2 (version bumped to 1.3.0, then to the calendar version **2026.12.10**; `check_update` → `upgrade_to_1_3_0` runs for stored versions below 1.3.0 only): migrates `lang-used`/`default-lang`, validates the theme, new `token` so browsers and caches fetch the new build, rebuilds, shows a dismissible notice. Tested with a stubbed 1.2 option set.
- [x] Front end: custom plain-text ids are detected by the `add` *prefix* (was a substring match).
- Test evidence: with the default language set and every plugin on, PHP/CSS/JS/HTML/SQL blocks are tokenized, line numbers, language label (toolbar) and line highlight render, no errors. A build with **all 300 languages** loads with no errors (569 KB, so users should still pick only what they need).
- [ ] `taboverride` (vendored in `js/taboverride`): verify version and license text.
- [ ] Browser check of each theme's look on a real post (CSS was swapped for the 1.30 theme files; selectors are `pre[class*="language-"]`, which Prism adds at highlight time).
- [ ] Decide whether to keep the always-on `file-highlight` plugin (it fetches `pre[data-src]` URLs; the plugin itself never generates `data-src`, so it is only reachable by hand-written HTML).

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
- [x] Verified: authors/contributors keep `class="lang:… mark:… gutter:… start:… class:…"` on save; no `wp_kses_allowed_html` filter needed.
- [x] TinyMCE-only code deleted (decision: delete): `js/aphph-tinymce.js`, `css/aphph-tinymce.css`, `css/aphph-tinymce-editor.css`, `js/img/aphph-button.png`, the `mce_*` filters, `aphph_button/add_buttons/register_buttons`, `aphph_tinymce_editor_css`, and the `content_save_pre` `clean_tag` filter (it only removed a class the TinyMCE script added). Also removed the bare `pre { … !important }` rule from `css/aphph-code-editor.css`, which restyled every `<pre>` on the post-editor and comments admin screens.

## 7. Test matrix (do before claiming 7.2 support)
1. Fresh install on WP 7.2 with `WP_DEBUG`, `WP_DEBUG_LOG`, `SCRIPT_DEBUG` on, PHP 8.x. No notices/deprecations.
2. Upgrade from 1.2 with existing options (check `check_update` path).
3. Classic theme + plain-text editor: insert via quicktag in a post, save, view on front end; with line numbers, `mark:`, custom class, `adddarkplain`.
4. Author without `unfiltered_html`; commenter-submitted `<pre class="lang:php">`.
5. Settings: save, restore defaults, change theme, add custom CSS, verify rebuilt files and cache busting.
6. Uninstall removes options and `uploads/aphph`.
7. Multisite smoke test.
8. `php -l` on all files; run PHPCS with `WordPress` + `PHPCompatibilityWP` rulesets; Plugin Check plugin.

Automated in `tests/` (`tests/run.sh all`, also CI): 1 (WP_DEBUG on, display on, PHP 8.3 to 8.5), 2, 3 (classic theme + Text tab), 4, 5, 6, 7 (multisite uninstall), `php -l` equivalent. Still manual or not set up: PHPCS, Plugin Check, `SCRIPT_DEBUG`, the real theme, a visual look at the 8 color themes.

## Suggested order
1. ~~Section 2 (fatals)~~ done, 2. ~~Section 3 (security)~~ done, 3. ~~Section 6 (editor bugs)~~ done in code, 4. ~~Section 4~~ done (except i18n), 5. ~~Section 5 (Prism refresh)~~ done, 6. metadata (§1) + tests (§7).

Do these as small commits, one section per commit.

## Docker test flight (WordPress 7.2, PHP 8.3, `WP_DEBUG` on)
Throwaway stack: `wordpress:latest` + MariaDB + `wordpress:cli`, plugin mounted read-only, headless Chromium from the Playwright image. Passed: activation (1.3.0 build + `index.php` guard), settings page render and save (rebuild with new token, old files removed), adding Python/Ruby (highlighted, language label), front-end rewrite with `mark`/`gutter`/`start`/`class`, Quicktag + Insert on the Text tab and in the admin comment reply box, trusted comment rewrite (classic and block theme), kses behaviour per role, `debug.log` empty.
Bugs found and fixed by this run:
- `esc_htmlAphph_Prism::title(...)` typo in `Aphph_Admin::option_default_language()` made the settings page fatal. `php -l` and the stub tests missed it because it only fails at runtime.
- `Aphph_Front::filter_comments()` depended on `match_comment` set in `wp_enqueue_scripts`, which has not run yet in block themes, so comments were not rewritten there. It now matches the text it is given.
Not covered: the user's own theme, the 8 colour themes in a browser, multisite, PHPCS, Plugin Check.

## Automated tests (added after the Docker test flight)
`tests/` holds 106 PHPUnit tests (single site and multisite) and 25 Playwright tests; `tests/README.md` lists what each file covers. They were mutation-checked against the bugs found by the test flight (settings page typo, comments in block themes, build ignoring dependency order, no rebuild on save): each makes the relevant test fail. PHP support decision: **minimum PHP 8.3** (`Requires PHP: 8.3` in the plugin header and readme.txt, checked by a test), tested on 8.3, 8.4 and 8.5; the code has no PHP-version-specific syntax, so newer versions should work too, but only versions that have a `wordpress:7.2-php<ver>-apache` image can be tested (8.6 does not exist yet). PHPUnit, multisite and e2e were run on 8.5.13 with no deprecation from the plugin. There is no `wordpress:7.2-php8.1-apache` image, which fits that decision; whether WP 7.2 itself dropped 8.1 was not verified, check its official requirements.

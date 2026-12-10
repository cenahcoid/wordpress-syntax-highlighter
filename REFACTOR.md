# REFACTOR.md: rename and refactor analysis

Status: **analysis only, nothing decided, nothing changed.** Written 2026-12-11 against plugin version 2026.12.10. The idea is tracked in [ROADMAP.md](ROADMAP.md).

## 1. The idea

Rename the plugin from **"APH Prism Syntax Highlighter"** (the 2017 original by Agus Prawoto Hadi, upstream `agus-prawoto/aph-prism-highlighter`) to **"WordPress Classic Syntax Highlighter"**, and possibly refactor the code at the same time.

Why: the plugin now targets exactly one setup, **Classic Editor / plain-text editor (Quicktags) on a classic theme**. The block editor and TinyMCE Visual mode are deliberately unsupported. The old name says nothing about that and carries the original author's initials.

## 2. Opinion on the name

- **"Classic" is right.** It states what the plugin supports and doesn't promise Gutenberg.
- **"WordPress" at the front is redundant**, and putting the WordPress name in a plugin name can be a problem if the plugin is ever submitted to wordpress.org (trademark and naming rules). **Not verified here:** read the current plugin guidelines before submitting.
- **Prism disappears from the title**, and "Prism" is a search keyword. Keep it in the tagline/description.
- Candidates (undecided):
  1. **Classic Syntax Highlighter** (short, no trademark prefix) *recommended*
  2. **Classic Prism Highlighter** (keeps the engine name)
  3. **WordPress Classic Syntax Highlighter** (the original proposal)
- Tagline idea: *Prism syntax highlighting for the classic editor and classic themes.*

## 3. What a rename touches

Counted on 2026-12-11, excluding vendored Prism, `tests/vendor`, `node_modules`, icomoon, lock files.

| Layer | Hits | Files | Risk |
|---|---|---|---|
| **A. Display name** ("APH Prism …" in plugin header, readme title, settings menu/page title, editor button, notices, docs) | 24 | 14 | None. No stored data changes. |
| **B. Slug** (`aph-prism-highlighter`: main file, plugin folder, settings page slug, zip name, workflow/test paths) | 38 | 18 | Medium. See 3.1. |
| **C. Internal prefix** (`aphph_` / `APHPH_`: 262 hits in 33 files; `aphph-`: 464 in 36; `Aphph_` classes: 116 in 21) | ~840 | ~36 | High, no user-visible benefit. See 3.2. |

Unaffected whatever is chosen: the **stored post format** (`<pre class="lang:php mark:… gutter:… start:… class:…">`). It has no prefix and must not change (see CLAUDE.md).

### 3.1 Layer B: changing the slug / main file name
- WordPress stores active plugins as `folder/file.php`. Renaming the main file or folder **deactivates the plugin** on an in-place update; the user has to reactivate. For a personal site that is a one-click step. For other users it is a support issue.
- The settings page URL (`options-general.php?page=aph-prism-highlighter`) changes; the "Settings" link on the plugins list is built from it (`APHPH_PLUGIN_DIR_NAME`).
- The activation hook, `plugin_action_links_<basename>` and uninstall are derived from the file location, so they follow automatically (this was done in UPGRADE.md §4).
- Places that hard-code the slug and must be updated together: `.github/workflows/release.yml` (`PLUGIN_SLUG`, zip name, smoke test), `tests/docker-compose.yml` (plugin mount path), `tests/phpunit/bootstrap.php` and `ProjectRulesTest`, e2e specs that look for the plugin row/links, `.gitattributes` comments, README/CLAUDE.md/readme.txt.
- Today the repository is `wordpress-syntax-highlighter` but the plugin's own slug is `aph-prism-highlighter`; the user's dev site installs it as `wordpress-syntax-highlighter/`. Both work because paths come from `plugin_dir_*`. A slug rename would end that mismatch.
- If other sites already run the old slug, consider a tiny stub main file with the old name that forwards to the new one, or document "deactivate, replace, activate".

### 3.2 Layer C: renaming the internal prefix. **Recommendation: don't.**
- **Stored options** `aphph_options`, `aphph_plugin_version`, `aphph_notice`, `aphph_phdata` would need a one-time migration, read-fallback, and a uninstall that removes both generations.
- **Visitor-facing CSS classes** `aphph-container`, `aphph-adddarkplain`, `aphph-addlightplain` are written into every page. Users' own CSS and the settings "Additional CSS" may target them. Renaming breaks styling silently.
- **Uploads folder** `uploads/aphph/` and token file names, AJAX action `aphph-dismiss-notice`, script/style handles, element ids used by `js/*.js` and `css/*.css`: all internal, all changeable, all with zero user benefit.
- If a clean prefix is ever wanted: new prefix for code (functions, classes, constants, ids), **keep the old CSS classes** (or emit both for a few releases), migrate options with a fallback read, and let the existing tests prove nothing else moved.

## 4. Refactor scope (what is worth doing)

The test suite (PHPUnit single site + multisite, Playwright e2e; `tests/run.sh all`) makes refactoring safe, and the mutation-check habit (put the bug back, see the test fail) should continue.

Worth doing:
- **i18n:** only 5 translation calls today and no text domain. Add `Text Domain` + `Domain Path`, wrap strings, load the textdomain. (UPGRADE.md §4 leftover.)
- **Settings page:** `Aphph_Admin::admin_setting_page()` and the `option_*` methods are ~500 lines of HTML inside PHP. Move to the Settings API (`add_settings_section` / `add_settings_field`) or to template partials. (UPGRADE.md §4 leftover.)
- **Split `includes/aphph-admin.php`** (settings page, defaults, upgrade/migration, AJAX) into smaller files/classes along those lines.
- **Plugin header and readme metadata** (UPGRADE.md §1): `Requires at least`, `Tested up to`, `License`, `Text Domain`. Do this in the same change as the display rename.

Not worth it (and against the project rules, which say no build tooling unless asked): namespaces, a Composer autoloader, a JS build step.

## 5. Attribution and license (do alongside any rename)

- The code is derived from the original by **Agus Prawoto Hadi** (`upstream` remote). A renamed fork is fine under the GPL, but **keep the copyright/author credit** and add "based on APH Prism Syntax Highlighter" to the plugin header and readme. Keep the `upstream` remote and `Contributors` line.
- **Inconsistency to fix:** `LICENSE` is GPL v3, `readme.txt` says "GPLv2 or later", and the plugin header has no `License` field. Decide, then make all three agree.
- `js/taboverride` carries its own MIT license file (Bill Bryant, 2015): keep it. Its version is still unverified (UPGRADE.md §5).
- This is not legal advice; check the license terms yourself before publishing under a new name.

## 6. Proposed order if the rename goes ahead

1. Decide the name (section 2) and whether any other site runs the old slug.
2. **Layer A** (display name, tagline, header/readme metadata, license consistency, attribution). One commit. Version bump + changelog entry as usual (calendar version).
3. **Refactor items** from section 4 (i18n, settings page, split admin file), one commit each, tests green each time.
4. **Layer B** (slug) last, only if wanted, with the checklist in 3.1 and a decision on the old-slug stub.
5. **Layer C**: only with a clear reason; see 3.2.

After each step: `tests/run.sh all` (and `PHP_VERSION=8.5 tests/run.sh phpunit`), and look at the settings page and Text-tab editor once in a browser.

## 7. Open questions

- Final name: 1, 2 or 3 in section 2, or another?
- Is the plugin used anywhere besides the maintainer's own sites? (Decides the migration/stub effort in 3.1.)
- What does "refactor" include for you: only section 4, or more?
- Is wordpress.org submission a goal? (Decides how careful the name and the license/readme metadata must be.)
- Show Prism language **aliases** (e.g. "Bash (alias: sh, shell)") in the settings page and editor dialog? Proposed after the `lang:shell` finding (`shell` is an alias of Bash, so it only highlights when Bash is selected). Not decided; tracked in ROADMAP.md.

## 8. Decision log

| Date | Decision |
|---|---|
| 2026-12-11 | Analysis written. No decision yet. |

# Roadmap

Plain list of what is planned or being considered. Details live in [UPGRADE.md](UPGRADE.md) (compatibility work) and [REFACTOR.md](REFACTOR.md) (rename and refactor analysis). Status words: **open** (agreed, not done), **idea** (not decided).

## Done
- WordPress 7.2 / PHP 8.3 to 8.5 compatibility, security hardening, Prism 1.30.0, plain-text editor fixes (UPGRADE.md §2 to §6).
- Automated tests: PHPUnit (single site and multisite) and Playwright, all in Docker (`tests/run.sh all`), plus a GitHub Actions workflow.
- Release pipeline: push `release/YYYY.MM.DD` to build the zip and a GitHub Release. Calendar versions (`2026.12.10`).

## Open
- Plugin header and `readme.txt` metadata: `Requires at least`, `Tested up to: 7.2`, `License`, `Text Domain` (UPGRADE.md §1). Make `LICENSE` (GPL v3), `readme.txt` and the header agree.
- i18n: text domain and translatable strings (UPGRADE.md §4).
- Settings page on the Settings API instead of echoed HTML (UPGRADE.md §4).
- PHPCS (`WordPress`, `PHPCompatibilityWP`) and the Plugin Check plugin (UPGRADE.md §7).
- Verify `js/taboverride` version and license; look at the 8 themes in a browser; decide whether `file-highlight` stays always on (UPGRADE.md §5).

## Ideas (not decided)
- **Rename to "Classic Syntax Highlighter" / "WordPress Classic Syntax Highlighter"** and refactor. Analysis, options, risks and a proposed order are in [REFACTOR.md](REFACTOR.md). Current leaning: change the display name (layer A) and do the refactor items; slug change only if wanted; **do not** rename the internal `aphph_` / `aphph-` prefix (stored options and visitor-facing CSS classes depend on it). Needs: final name, whether other sites use the old slug, and what "refactor" includes.
- Show Prism language **aliases** next to the language name in the settings page and editor dialog (e.g. "Bash (alias: sh, shell)"), because `lang:shell` only highlights when Bash is selected.
- Allow highlighting beyond single views (archives, feeds, REST) if there is demand. Today only `is_singular()` views are highlighted.
- Keep adding a CI PHP matrix entry when a new `wordpress:7.2-php<ver>-apache` image appears (8.6 does not exist yet).

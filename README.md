# APH Prism Highlighter

Prism.js syntax highlighting for WordPress, built for **classic themes that use the plain-text ("Text"/Quicktags) post editor**.

> **Compatibility target: WordPress 7.2.** The plugin was written in 2016–2017 (1.2, tested up to WP 4.7; versions are dates since 2026.12.10). Making it work on 7.2 is in progress; see [UPGRADE.md](UPGRADE.md) for the audit, known breakages, and the checklist. Until that checklist is done, treat 7.2 support as *targeted, not verified*.

## Who this is for

| Setup | Supported? |
|---|---|
| Classic theme + plain-text editor (Classic Editor plugin / block editor disabled, Visual mode off) | **Yes. This is the primary target.** |
| Quicktags toolbar button ("APH Prism") on post/page and admin comment screens | **Yes** |
| Gutenberg block editor / Code block | No. Not a goal. |
| TinyMCE Visual mode | Removed. The Visual-mode button and its scripts/styles were deleted; Visual mode is not supported |

## Features

- Prism.js 1.30.0 with ~300 languages (dependencies loaded automatically), 8 themes, custom build (only the languages you choose are shipped to visitors)
- Assets are loaded only on single posts that actually contain a highlighted `<pre>`
- Insert dialog (Quicktags button) with language, highlighted lines, extra class, line-number override
- Per-block options override the global ones; line numbers, line highlight, auto-links, show-language, show-invisibles
- Max height and custom CSS for the code container
- Tab / Shift+Tab support inside the code textarea
- Markup is compatible with APH Syntax Highlighter and Crayon (`<pre class="lang:php ...">`)

## Installation

1. Copy this folder to `wp-content/plugins/aph-prism-highlighter/`, or upload a release zip under **Plugins → Add New → Upload Plugin**.
2. Activate it, then open **Settings → Prism Highlighter** and choose languages, theme and options.
3. Make sure the web server can write to `wp-content/uploads/` (the compiled `aphph/aphph-prism-<token>.js|css` goes there).

## Usage

In the post editor's **Text** tab click the **APH Prism** quicktag, paste your code, pick a language and Insert. The plugin emits HTML-escaped code inside:

```html
<pre class="lang:php mark:2,4-6 gutter:true start:10 class:my-class">...escaped code...</pre>
```

At render time the `<pre>` is rewritten to `<pre class="aphph-container ..."><code class="language-php">…</code></pre>`.

| Token | Meaning |
|---|---|
| `lang:<id>` | Prism language id (`php`, `javascript`, `adddarkplain`, `addlightplain`, …) |
| `mark:1,3-5` | Highlight lines (disables line numbers for that block) |
| `gutter:true|false` | Override line numbers |
| `start:N` | First line number |
| `class:foo` | Extra class on the `<pre>` |

## Layout

```
aph-prism-highlighter.php   bootstrap (admin vs. front)
uninstall.php               removes options + uploads/aphph
includes/aphph-config.php   constants (option names, paths)
includes/aphph-admin.php    settings page, defaults, update check
includes/aphph-admin-editor.php  Quicktags dialog
includes/aphph-build.php    concatenates chosen Prism files into uploads/aphph
includes/aphph-front.php    detects <pre class="lang:..">, enqueues build, rewrites markup
includes/aphph-prism.php    language list, dependencies and load order (from components.json)
includes/prism/             vendored Prism 1.30.0 (refresh: tools/update-prism.sh)
js/ css/                    admin UI assets
```

## Tests

PHPUnit on the real WordPress 7.2 test suite and Playwright end-to-end tests, all in throwaway Docker containers (nothing installed on the host):

```bash
tests/run.sh phpunit      # also: phpunit-ms (multisite), e2e, all, down
PHP_VERSION=8.5 tests/run.sh phpunit
```

Details and what is covered: [tests/README.md](tests/README.md). CI runs them on every push to `master` and on pull requests (`.github/workflows/tests.yml`).

## Releasing

Push a branch named `release/YYYY.MM.DD` (for example `release/2026.12.11`). `.github/workflows/release.yml` then:

1. checks the version is identical in the plugin header, `APHPH_PLUGIN_VERSION` and the `readme.txt` stable tag,
2. runs `php -l` on PHP 8.3 to 8.5,
3. builds `aph-prism-highlighter-<version>.zip` with `git archive` (dev-only files are excluded in `.gitattributes`),
4. publishes a GitHub Release tagged `YYYY.MM.DD` with the zip attached. Pushing again to the same branch replaces that day's release.

## Development notes for AI assistants

Project instructions live in [CLAUDE.md](CLAUDE.md), [.clinerules/](.clinerules/) (Cline) and [.github/copilot-instructions.md](.github/copilot-instructions.md) (Copilot). Keep them in sync.

## License

GPLv2 or later, see [LICENSE](LICENSE). Original author: Agus Prawoto Hadi.

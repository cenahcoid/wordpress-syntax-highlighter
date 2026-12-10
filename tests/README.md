# Tests

Everything runs in throwaway Docker containers (Docker + Docker Compose only; nothing is installed on the host and no real site is touched). `tests/` is `export-ignore`d, so it never ships in the release zip.

```bash
tests/run.sh phpunit        # PHPUnit on the WordPress 7.2 test suite, single site   (~20 s)
tests/run.sh phpunit-ms     # the same on a multisite network
tests/run.sh e2e            # Playwright in headless Chromium against a seeded WordPress 7.2   (~1 min)
tests/run.sh all
tests/run.sh down           # remove containers and volumes

PHP_VERSION=8.5 tests/run.sh phpunit     # 8.3 (default, the minimum), 8.4 or 8.5
tests/run.sh phpunit --filter BuildTest  # extra arguments go to PHPUnit / Playwright
tests/run.sh e2e -g "settings"
```

## PHPUnit (`tests/phpunit/`)

Real WordPress (`wordpress:7.2-php<ver>-apache`, `wp-phpunit` 7.2) with its own `wp_test` database, so it cannot touch the e2e site. The plugin is loaded the way WordPress loads it.

| File | Covers |
|---|---|
| `PrismTest` | language list from `components.json`, dependency order for **every** language, id migration (`jade` → `pug`) |
| `BuildTest` | compiled `.js`/`.css`: byte-exact source files in the right order, themes, plugin options, token cleanup, hostile ids |
| `FrontRewriteTest` | `<pre class="lang:…">` → Prism markup, the stored-format contract, sanitising, comments, `is_singular()` only |
| `FrontEnqueueTest` | when the compiled files are enqueued, lazy build, approved vs unapproved comments |
| `AdminSettingsTest` | settings whitelist, restore defaults, activation, upgrade from 1.2, the settings page renders |
| `EditorDialogTest` | Quicktags dialog markup on the post and comments screens |
| `AjaxDismissTest` | notice dismissal: nonce, capability, no logged-out handler |
| `RoleSecurityTest` | what core's kses lets through per role |
| `ProjectRulesTest` | versions agree, every PHP file parses and has an `ABSPATH` guard, banned patterns, release excludes |
| `UninstallTest` | options and `uploads/aphph` removed, on every site of a network |

## End-to-end (`tests/e2e/`)

`docker-compose.yml` starts WordPress 7.2 with a minimal **classic theme** and the **plain-text editor** (`fixtures/mu-plugins/aphph-e2e.php` also blocks outbound HTTP), `seed.sh` resets the plugin and content, Playwright drives Chromium. `?e2e_theme=block` shows the same site with a block theme.

| Spec | Covers |
|---|---|
| `1-front` | tokens, line numbers, `mark`, `start`, plain-text blocks, no-JS fallback, compiled assets, comments (classic and block theme), visitor cannot post `<pre>` |
| `2-editor` | Text tab + Quicktag button, dialog insert/cancel/selection, publish and view, comment reply box |
| `3-roles` | contributor: `lang:` class kept, `on*` stripped, no settings access |
| `4-settings` | page renders, add Python/Ruby + theme + language label, rebuild and new token, Restore to Defaults |

Site for manual poking: `docker compose --profile e2e up -d wordpress` then `docker compose --profile e2e run --rm cli sh /seed.sh`; the site is only reachable inside the Compose network as `http://wordpress` (admin / admin).

## What these tests do not cover

A real production theme, the eight color themes visually, PHPCS and Plugin Check (UPGRADE.md §7), and WordPress.org-only checks. A passing run says the plugin behaves on WordPress 7.2 in this fixture, not that every theme is fine.

## Adding a test

Tests are mutation-checked: when you fix a bug, add the test, then temporarily reintroduce the bug and confirm the test fails.

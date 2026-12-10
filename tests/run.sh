#!/usr/bin/env bash
# Runs the plugin's tests in throwaway Docker containers. Nothing is installed on the host and no real site is touched.
#
#   tests/run.sh phpunit [phpunit args]     PHPUnit on the WordPress 7.2 test suite (single site)
#   tests/run.sh phpunit-ms [phpunit args]  the same on a multisite network
#   tests/run.sh e2e [playwright args]      Playwright against a seeded WordPress 7.2 with a classic theme
#   tests/run.sh all                        phpunit, phpunit-ms, e2e
#   tests/run.sh down                       remove containers, volumes and the e2e database
#
# PHP_VERSION=8.5 tests/run.sh phpunit      pick the PHP minor version (8.3 default, 8.4, 8.5)
set -euo pipefail
SELF="$(cd "$(dirname "$0")" && pwd)/$(basename "$0")"
cd "$(dirname "$SELF")"

export LOCAL_USER="$(id -u):$(id -g)"
dc() { docker compose "$@"; }

ensure_composer() {
	if [ ! -f vendor/bin/phpunit ]; then
		dc run --rm composer
	fi
}

cmd="${1:-all}"
shift || true

case "$cmd" in
	phpunit)
		ensure_composer
		dc run --rm phpunit "$@"
		;;
	phpunit-ms)
		ensure_composer
		dc run --rm -e WP_MULTISITE=1 phpunit "$@"
		;;
	e2e)
		dc --profile e2e up -d --wait db
		dc --profile e2e up -d wordpress
		dc --profile e2e run --rm cli sh /seed.sh
		dc --profile e2e run --rm playwright sh -c 'npm install --no-audit --no-fund --loglevel=error && npx playwright test "$@"' sh "$@"
		;;
	all)
		"$SELF" phpunit
		"$SELF" phpunit-ms
		"$SELF" e2e
		;;
	down)
		dc --profile e2e --profile phpunit --profile tools down -v --remove-orphans
		;;
	*)
		sed -n '2,13p' "$0"
		exit 2
		;;
esac

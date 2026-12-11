#!/usr/bin/env bash
set -euo pipefail

# Run on the disposable CI runner. The database service lives on loopback.
cc_test_root="$RUNNER_TEMP/comic-calendar"
cc_wordpress="$cc_test_root/wordpress"
cc_legacy="$cc_test_root/2.5.2"
cc_base="http://127.0.0.1:3021"
cc_password="$(openssl rand -hex 24)"
echo "::add-mask::$cc_password"
mkdir -p "$cc_wordpress" "$cc_legacy"
git archive 88f5d986c74371b0945cc579279f50aa54ebe78b | tar -x -C "$cc_legacy"

wp --path="$cc_wordpress" core download --version="$CC_WP_VERSION"
wp --path="$cc_wordpress" config create --dbname=comic_calendar --dbuser=comic_calendar --dbpass=comic-calendar-ci --dbhost=127.0.0.1:3306 --extra-php <<'PHP'
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_DEBUG_LOG', true );
PHP
wp --path="$cc_wordpress" core install --url="$cc_base" --title="Comic Calendar Review" --admin_user=editor_test --admin_email=editor@example.test --admin_password="$cc_password" --skip-email
wp --path="$cc_wordpress" option update home "$cc_base"
wp --path="$cc_wordpress" option update siteurl "$cc_base"
wp --path="$cc_wordpress" option update timezone_string America/New_York
wp --path="$cc_wordpress" option update permalink_structure /%postname%/
ln -s "$cc_legacy" "$cc_wordpress/wp-content/plugins/comic-calendar"
wp --path="$cc_wordpress" plugin activate comic-calendar
CC_SEED_TEST_FIXTURES=1 wp --path="$cc_wordpress" eval-file tests/fixtures.php
wp --path="$cc_wordpress" rewrite flush

bash "$GITHUB_WORKSPACE/tests/serve.sh"

{
    printf 'CC_WORDPRESS=%s\n' "$cc_wordpress"
    printf 'CC_LEGACY=%s\n' "$cc_legacy"
    printf 'CC_TEST_WP=wp --path=%s\n' "$cc_wordpress"
    printf 'CC_BASE_URL=%s\n' "$cc_base"
    printf 'CC_TEST_ADMIN=editor_test\n'
    printf 'CC_TEST_PASSWORD=%s\n' "$cc_password"
} >> "$GITHUB_ENV"

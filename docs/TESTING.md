# Verification

## Runtime matrix

| Environment | Coverage |
| --- | --- |
| WordPress 7.2, PHP 8.4.27, MariaDB 10.11 | In-place 2.5.2 upgrade and current HTTP integration suite |
| WordPress 5.8, PHP 7.4.33, MariaDB 10.11 | Fresh install and current HTTP integration suite |
| Chromium 156 | Keyboard and touch lightbox, Gallery history, responsive images and layouts at 320–1,440 pixels, settings and reader interaction |
| Yoast SEO 29.0 and Rank Math 1.0.284 | Comic canonicals and single Open Graph and Twitter metadata sets, Gallery noindex, and collection metadata |
| WP Super Cache 3.1.7 | Cached comic and library responses, uncached rotation and appreciation, and invalidation when a published comic became password-protected |

The PHP syntax suite runs against both PHP versions. JavaScript syntax is checked with Node. WordPress Coding Standards uses the Core and Extra rules and the repository’s documented exceptions for bounded query patterns and audited HTML renderers.

## Scenarios exercised

- In-place replacement of 2.5.2 and the legacy monthly, annual and numeric comic routes. The upgrade snapshot compares post IDs, dates, slugs, status, attachment IDs, featured metadata, display page, title and saved widget instance options.
- All three library views and the legacy month and comic query parameters. Checks cover numeric redirects, plain permalinks, identical timestamps, leap day, empty months and years, future dates and invalid IDs.
- Gallery search across title, caption, transcript, body, excerpt and terms. Checks combine filters, ordering and paging, preserve multiple shortcode URL states, verify curated reading order, and reject hidden collections and restricted comics.
- Archive options, related comics, book promotion and editorial content. An archive day spanning the spring daylight saving change lasts 23 hours in the tested WordPress timezone.
- Public vote visibility, same-browser duplicates, six parallel votes, cross-origin requests, requests without a session, rate caps, current favorite totals and Gallery favorites ordering.
- Browser checks exercised native color pickers and resets, contrast warnings, WordPress Screen Options-compatible list columns, featured bulk changes, a contributor's comic-level AJAX permission, and the confirmed appreciation reset.
- Correct MIME type and canonical links in previews, filtered robots directives, native comic sitemaps and the native curated-collection sitemap.
- With 2,500 generated comics, the Gallery returned one 24-item page and the monthly query returned only its 28 requested dates. The fixture script removed its generated comics after the run.

The editorial Tools suite exercises CSV and ZIP downloads, taxonomy exports, column mapping, dry runs, approvals, selective updates, conflict handling and rollback through WordPress. The CSV files are checked with a standards-compliant parser. Desktop Excel and Google Sheets were not opened during automated validation.

## Run the suites

Install WordPress on a disposable local database and set `WP_ENVIRONMENT_TYPE` to `local` or `development`. Set pretty permalinks and the site timezone. Activate Comic Calendar then seed the test site and flush rewrites.

```sh
CC_SEED_TEST_FIXTURES=1 wp eval-file tests/fixtures.php
wp rewrite flush
CC_BASE_URL=http://127.0.0.1:3000 CC_TEST_WP=wp python tests/integration.py
```

Serve WordPress with Apache, Nginx or the PHP development server using `tests/router.php`. For a PHP development server, configure several `PHP_CLI_SERVER_WORKERS` to exercise concurrent requests. The HTTP harness expects the WordPress home and site URL to use the specified loopback address.

Install Playwright for Python and Chromium, then run the browser suite on the same configured fixture site. Supply the local administrator credentials through `CC_TEST_ADMIN` and `CC_TEST_PASSWORD`. Supply an axe-core script path through `CC_AXE_JS` to include automated accessibility testing. Set `CC_TEST_SCREENSHOTS` to capture the library components. Run the deployment package command from a committed source revision.

```sh
composer install
composer lint
python tests/browser.py
python tests/editorial_tools.py
CC_SEED_TEST_FIXTURES=1 wp eval-file tests/scale.php
bash scripts/package.sh /path/to/comic-calendar.zip
```

The CI workflow creates disposable databases and reruns upgrade and HTTP checks at the minimum and current versions. It runs Chromium and coding standards on the current stack and creates a ZIP artifact after verification.

The three browsing views and all three appearance palettes were captured on the Twenty Twenty-Four theme. [Screenshot index](screenshots/README.md)

## Checks for publisher staging

The Fox Magazine theme, a production-like cache configuration, and manual assistive-technology sessions were unavailable for this review. Automated accessibility findings and keyboard tests cover the plugin components on the fixture theme. Verify theme-specific templates, licensed integrations, actual assistive-technology announcements and publisher cache rules on staging before production approval. [Architecture and known limitations](ARCHITECTURE.md)

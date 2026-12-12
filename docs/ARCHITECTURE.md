# Architecture and decisions

## Data and public query rules

Comics remain `cc_comic` posts. Editor’s Picks membership is stored in the collection taxonomy and mirrored to `cc_featured` for existing widgets and featured queries. Caption, transcript, visibility and attribution use additive post meta. Comic categories, tags and curated collections use dedicated taxonomies. Collections use the native term name, slug and description with term meta for visibility, cover, featured rank and manual order. Books are private editorial posts displayed through an enabled library component.

Library queries require published, password-free comics. A restricted or invalid comic ID on the configured display page returns HTTP 404. Collection term lookups and discovery queries enforce explicit Published visibility, and collection management remains in the authenticated WordPress editor.

Front-end Gallery state is carried in GET parameters. Named shortcode instances scope those parameters independently. Numeric comic URLs stay canonical even when a gallery return link preserves reading context. The WordPress XML sitemap uses canonical comic links and includes an enabled curated-collection index. Yoast SEO and Rank Math keep their own sitemap providers and receive public comic entries and canonical URLs through their filters.

## Appearance and media

Preset and custom settings store only validated colors and bounded layout values. Component CSS uses scoped custom properties. Responsive variants are used only when their dimensions match the original image proportions. The native WordPress image element supplies the artwork alternative text, dimensions and available source sizes.

Calendar queries read a selected month or year. Same-timestamp navigation uses the post ID as a tie-breaker. The legacy calendar keeps its existing pager and compact month presentation. Today is calculated in the WordPress timezone.

## Discovery and page caching

Gallery search uses indexed post IDs and correlated matches for caption, transcript and terms, so each post appears once. Post and term changes invalidate the WordPress query cache. Featured, caption, transcript and collection visibility changes also advance the appropriate cache generation after direct metadata edits.

Random navigation resolves on click through a cache-disabled redirect. Random widgets and shortcodes render a server-side result and can refresh through an uncached endpoint. The archive period uses site-local calendar days. Pages kept open past the expiry and cached pages opened after expiry request a fresh archive selection when JavaScript is available.

Configure full-page caching to honor no-store responses for `/wp-json/comic-calendar/v1/` and the `cc_random` query. WP Super Cache receives targeted display-page and comic invalidation, including immediate withdrawal when a comic becomes restricted. Other cache integrations can use the `cc_public_urls_changed` action. Purge cached view variants when changing editorial settings, visibility or content on hosts that cache arbitrary query URLs. Readers without JavaScript see the server-rendered selection until that page is regenerated.

## Reader appreciation

A per-site table enforces uniqueness on comic ID and a keyed, pseudonymous reader token. A database insert guarded by the public comic’s status records a vote atomically. Counts are computed from the stored vote rows. A second table stores rate-window counters and expires those records through WordPress scheduled cleanup.

A first-party signed cookie is set when the reader requests a voting session. It expires after one year. The database stores keyed identifiers and vote records. Vote traffic stays on the WordPress site. A keyed network identifier bounds write requests to 30 per ten minutes for the immediate peer. Hosts using a trusted reverse proxy can supply its validated client address through the `cc_appreciation_rate_peer` filter.

Anonymous totals are approximate. Clearing cookies or using a different browser can create a new reader session. Readers behind a shared network may encounter the common rate limit. Administrators can reset a comic’s count. Disabling Reader Favorites stops public recording and leaves its data available for reactivation.

## Known limitations

- Gallery enlargement navigates the artwork on the current filtered results page. The normal Gallery pager moves between result pages.
- Built-in sitemap collections appear when WordPress core owns the sitemap. Third-party SEO providers include the numeric comic URLs through their own supported filters.
- A plugin or theme with its own unmanaged social metadata output can require configuration on the publishing site.
- The preservation of older shortcode markup and theme defaults can affect spacing and colors outside the editorial library. Verify the chosen appearance on the publishing theme.
- The Fox Magazine theme and production cache configuration require publisher staging access to verify directly. [Verification coverage](TESTING.md)

# Comic Calendar 3.0 implementation tracker

Draft PR [#18](https://github.com/michaelbud/comic-calendar/pull/18) tracks the `feature/comic-calendar-3.0` branch. The numbered sections in the [specification](SPECIFICATION-3.0.md) define acceptance. Issue bodies contain dependencies, acceptance criteria and verification steps.

## Starting-point audit

The branch started at `00d176a`, nine development commits above the 2.5.2 release at `88f5d98`. The draft shipped an optional three-view shell, basic settings, a native caption editor and a first Gallery search query. Its review and check run lists were empty.

- Legacy rendering loaded every comic ID and resolved one post per date. Calendar state styling also treated the selected comic date as today on some paths. Date-scoped queries and explicit per-day comic links now cover both calendar implementations.
- Numeric URLs relied on a query variable and a fallback path parse. Rewrite scope, malformed IDs, plain permalinks and the behavior of the configured display page now have explicit entry points.
- Gallery filtering targeted the configured page even when used by another shortcode. The shared query now supports separately named Gallery instances and return links from a comic.
- The initial color picker had no per-field reset or preview. The settings page put all fields into one form. Separate tabs preserve existing option keys while validating individual settings.
- The original draft had no collection model, archive rotation, related comics, reader appreciation, books, or release test suite.

## Milestones

Each tested row records the verification performed on the disposable sites. Publisher staging checks and approval remain open. [Verification coverage](TESTING.md)

### Editorial Library Foundation

[Milestone 1](https://github.com/michaelbud/comic-calendar/milestone/1)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Preserve 2.5.2 data, legacy routes and calendar behavior (#19)](https://github.com/michaelbud/comic-calendar/issues/19) | 1–3, 5, 8, 24, 27 | Tested | Fresh and upgraded WordPress, both legacy views, restricted URLs, same saved widget and rollback exercised. |
| [Complete appearance presets and calendar state accessibility (#20)](https://github.com/michaelbud/comic-calendar/issues/20) | 3–4, 8, 23 | Tested | Classic, Monochrome and Custom palettes, native pickers, resets, contrast warnings and calendar state labels verified. |
| [Complete the integrated reader and searchable Gallery (#21)](https://github.com/michaelbud/comic-calendar/issues/21) | 5–11, 21–23 | Tested | Three views, chronological boundaries, multi-field search, URL history, pagination and independent shortcodes verified. |

### Content Discovery

[Milestone 2](https://github.com/michaelbud/comic-calendar/milestone/2)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Add public and hidden curated collections (#22)](https://github.com/michaelbud/comic-calendar/issues/22) | 7, 9, 12, 18, 21, 24 | Tested | Published and hidden routes, curated order, search visibility and collection sitemap exercised. |
| [Add archive rotation and related comic recommendations (#23)](https://github.com/michaelbud/comic-calendar/issues/23) | 13, 15, 21–22, 25 | Tested | Archive eligibility, stable window, DST, hidden restriction and related sections verified. |
| [Extend widget modes and provide discovery shortcodes (#24)](https://github.com/michaelbud/comic-calendar/issues/24) | 16–17, 21–23 | Tested | Saved widget settings, discovery shortcodes, share links, focus restoration, arrow navigation and touch swipe exercised. |

### Reader Engagement

[Milestone 3](https://github.com/michaelbud/comic-calendar/milestone/3)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Implement anonymous appreciation, favorites and reporting (#25)](https://github.com/michaelbud/comic-calendar/issues/25) | 14, 19, 25–27 | Tested | Concurrent and duplicate votes, origin and session checks, rate limit, favorites sort, reporting and confirmed reset verified. |
| [Add optional book and editorial content sections (#26)](https://github.com/michaelbud/comic-calendar/issues/26) | 19–22, 26 | Tested | Multiple books, the book shortcode, ordered display and editorial footer verified against fixtures. |

### Administration and Publishing Workflow

[Milestone 4](https://github.com/michaelbud/comic-calendar/milestone/4)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Organize settings and complete comic management (#27)](https://github.com/michaelbud/comic-calendar/issues/27) | 4, 10–12, 18–19, 26–27 | Tested | Settings saves, media-oriented fields, featured bulk edits and contributor post-level authorization exercised. |

### Security, SEO, Accessibility and Performance

[Milestone 5](https://github.com/michaelbud/comic-calendar/milestone/5)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Verify canonical URLs, social previews and indexability (#28)](https://github.com/michaelbud/comic-calendar/issues/28) | 16, 24, 26–28 | Tested | Core, Yoast SEO and Rank Math canonicals and metadata checked. Numeric and restricted sitemap entries verified. |
| [Check WCAG, search scale, caching and administrative security (#29)](https://github.com/michaelbud/comic-calendar/issues/29) | 3–4, 23, 25–28 | Tested within scope | Passed axe and responsive checks, WordPress coding standards, WP Super Cache withdrawal and a 2,500-comic smoke test. Manual assistive technology and Fox Magazine remain staging checks. |

### Regression Testing, Documentation and Release Packaging

[Milestone 6](https://github.com/michaelbud/comic-calendar/milestone/6)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Build repeatable WordPress integration and browser suites (#30)](https://github.com/michaelbud/comic-calendar/issues/30) | 26–29, 31 | Tested | Local WordPress 5.8/PHP 7.4 and WordPress 7.2/PHP 8.4 suites passed. CI runs the same workflows from the branch. |
| [Prepare documentation, screenshots and a release-candidate ZIP (#31)](https://github.com/michaelbud/comic-calendar/issues/31) | 27–31 | Candidate prepared | Documentation and screenshots are checked in. The release ZIP is generated from the candidate revision. Michael Bud’s review remains pending. |


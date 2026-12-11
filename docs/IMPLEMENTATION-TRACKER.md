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

**Implemented** means code is present. **Runtime sampled** records a targeted functional check. **Partial**, **incomplete** and **blocked** work remains open. The final test report will carry the release verification status.

### Editorial Library Foundation

[Milestone 1](https://github.com/michaelbud/comic-calendar/milestone/1)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Preserve 2.5.2 data, legacy routes and calendar behavior (#19)](https://github.com/michaelbud/comic-calendar/issues/19) | 1–3, 5, 8, 24, 27 | Runtime sampled | In-place 2.5.2 file upgrade, saved widget options, numeric URLs, both legacy modes and restricted-ID 404s checked on the modern stack. Full rollback and minimum-version pass pending. |
| [Complete appearance presets and calendar state accessibility (#20)](https://github.com/michaelbud/comic-calendar/issues/20) | 3–4, 8, 23 | Implemented | Presets, color validation, reset controls, preview and state labels are wired. Browser and contrast verification pending. |
| [Complete the integrated reader and searchable Gallery (#21)](https://github.com/michaelbud/comic-calendar/issues/21) | 5–11, 21–23 | Runtime sampled | Integrated views, multi-field search, pagination and separate shortcode namespaces checked with fixtures. Full view/history and edge-case coverage pending. |

### Content Discovery

[Milestone 2](https://github.com/michaelbud/comic-calendar/milestone/2)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Add public and hidden curated collections (#22)](https://github.com/michaelbud/comic-calendar/issues/22) | 7, 9, 12, 18, 21, 24 | Runtime sampled | Published filtered route and hidden route rejection checked. Verify visibility changes, admin editing and cache propagation. |
| [Add archive rotation and related comic recommendations (#23)](https://github.com/michaelbud/comic-calendar/issues/23) | 13, 15, 21–22, 25 | Implemented | Site-local selection window, configurable restrictions and term-based related grid are wired. Run seeded and cached-page checks. |
| [Extend widget modes and provide discovery shortcodes (#24)](https://github.com/michaelbud/comic-calendar/issues/24) | 16–17, 21–23 | Partial | Existing widget preserved and discovery modes wired. Finish sharing and lightbox, then exercise shortcode and widget variants. |

### Reader Engagement

[Milestone 3](https://github.com/michaelbud/comic-calendar/milestone/3)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Implement anonymous appreciation, favorites and reporting (#25)](https://github.com/michaelbud/comic-calendar/issues/25) | 14, 19, 25–27 | Incomplete | Implement anonymous appreciation storage, rate limits, reporting and favorites controls. |
| [Add optional book and editorial content sections (#26)](https://github.com/michaelbud/comic-calendar/issues/26) | 19–22, 26 | Incomplete | Implement books and render configured editorial sections. |

### Administration and Publishing Workflow

[Milestone 4](https://github.com/michaelbud/comic-calendar/milestone/4)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Organize settings and complete comic management (#27)](https://github.com/michaelbud/comic-calendar/issues/27) | 4, 10–12, 18–19, 26–27 | Partial | Settings tabs and appearance media fields are wired. Finish comic list filters, metadata and bulk workflow. |

### Security, SEO, Accessibility and Performance

[Milestone 5](https://github.com/michaelbud/comic-calendar/milestone/5)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Verify canonical URLs, social previews and indexability (#28)](https://github.com/michaelbud/comic-calendar/issues/28) | 16, 24, 26–28 | Partial | Core numeric and standalone URL behavior retained. Complete canonical, filtered robots and third-party SEO integrations. |
| [Check WCAG, search scale, caching and administrative security (#29)](https://github.com/michaelbud/comic-calendar/issues/29) | 3–4, 23, 25–28 | Partial | Public-query limits and date-scoped calendars implemented. Test caching, responsive behavior, accessibility, large fixtures and coding standards. |

### Regression Testing, Documentation and Release Packaging

[Milestone 6](https://github.com/michaelbud/comic-calendar/milestone/6)

| Issue | Spec sections | Status | Verification or next work |
| --- | --- | --- | --- |
| [Build repeatable WordPress integration and browser suites (#30)](https://github.com/michaelbud/comic-calendar/issues/30) | 26–29, 31 | Partial | Installed WordPress 7.2, PHP 8.4 and MariaDB locally and ran a targeted HTTP smoke test. Add repeatable integration, browser and CI coverage. |
| [Prepare documentation, screenshots and a release-candidate ZIP (#31)](https://github.com/michaelbud/comic-calendar/issues/31) | 27–31 | Incomplete | Prepare admin and release documents, screenshots and package after verification. |


# Changelog

## 3.1.2

- Gave today an outline in the library Calendar and kept the filled highlight for the selected comic.
- Added gray smileys for future days and an optional date-only indicator for scheduled comics.
- Removed the Collections dropdown from the Calendar. Collections remain available in the Gallery filter.
- Eliminated the immediate second request from Random and Star sidebar widgets.

## 3.1.1

- Kept Share menu text readable and gave links and buttons the same hover and keyboard-focus highlight.

## 3.1.0

- Consolidated Copy Link, LinkedIn, Facebook, email, and device sharing into one Share menu beside the comic reactions.
- Standardized the accessible Laugh reaction label and removed its separate Discovery setting.
- Removed the standalone Editor’s Picks link beneath comics when From the Archives is unavailable. Editor’s Picks remains a Gallery filter.

## 3.0.4

- Made Editor’s Picks a Comic Collection, carried over existing stars, and kept the star as a membership shortcut.
- Added published collections to Calendar browsing and moved the Gallery’s collection selector into Filters & sort.
- Added removable Gallery filter chips and refreshed the library header, navigation, search, and filter controls.
- Enlarged individual comic reaction icons to 3.375rem and their counts to 1.25rem.

## 3.0.3

- Fixed CSV imports of categories and tags containing ampersands by matching their readable and WordPress-stored forms.
- Made the library Calendar year-only and kept older library month links working for the corresponding year.

## 3.0.2

- Simplified CSV imports to one approval after the preview, including the creation of new terms.
- Displayed individual reaction counts and added a copy-link icon below each comic.
- Limited Gallery and reading-view artwork to the viewport height while preserving its proportions.
- Used a single star for Editor’s Choice in the Calendar.

## 3.0.1

- Added Comics → Tools with filtered CSV and artwork export, taxonomy management, previewed metadata imports, reports, and field-level rollback.
- Added four reader reactions below the comic and carried earlier appreciation votes forward as laugh reactions.
- Refined Gallery metadata sizing, Calendar navigation and published dates, library branding, and copyright presentation.

## 3.0.0

### Library and editorial presentation

- Added an opt-in library with bookmarkable Latest Comic, Gallery, and Calendar views.
- Added Classic Comic Calendar, Monochrome Editorial and Custom colors with native color pickers, field resets, contrast warnings, a preview, and controls for artwork width and component spacing.
- Added chronological navigation with deterministic ordering for identical timestamps and a refreshable Random Laugh link.
- Preserved original artwork proportions, added responsive uncropped sizes, and improved calendar labels, date states and access to every comic published on the same day.

### Discovery and engagement

- Added paginated Gallery search through titles, contents, excerpts, captions, transcripts and public terms. Readers can combine filters and sorting and return to their prior Gallery results.
- Grouped Gallery filters, sorting and collections into expandable controls and aligned artwork and titles across the responsive grid.
- Added Comic Categories, Comic Tags, curated collections, dynamic Editor’s Picks, related comics and a timezone-aware From the Archives rotation.
- Extended the existing widget and added reusable shortcodes for discovery and book promotion.
- Added canonical sharing links and an enhanced artwork lightbox with keyboard navigation, touch gestures and focus restoration.
- Added optional first-party reader appreciation with concurrent vote protection, Gallery favorites, reporting and confirmed resets.

### Publishing and compatibility

- Organized settings into seven sections. Added per-comic caption visibility, attribution, collection editing, artwork and caption list columns, filters and featured bulk actions.
- Added private book entries and configurable editorial content sections.
- Kept the display page, comic IDs, stored settings and widget instances. Preserved monthly and annual shortcodes, numeric and legacy routes, and social metadata behavior.
- Added canonical and sitemap handling for public comics, indexing rules for filtered discovery, and integrations for Yoast SEO and Rank Math.
- Added PHP and browser test workflows and guarded fixtures for disposable installations.

## 2.5.2

Production baseline synchronized in commit `88f5d986c74371b0945cc579279f50aa54ebe78b`. Includes the original display shortcode, monthly and annual calendars, starred comics, existing widget, numeric links and artwork lightbox.

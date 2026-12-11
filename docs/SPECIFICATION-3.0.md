# Comic Calendar 3.0 — The Editorial Library Update

## 1. Project overview

Upgrade the existing Comic Calendar WordPress plugin into a comprehensive editorial cartoon publishing, management and discovery platform.

**GitHub repository:**  
https://github.com/michaelbud/comic-calendar

**Production implementation:**  
https://financialexecutivesjournal.com/cents-of-humor/

**Plugin author:** Michael Bud  
**Current version:** 2.5.2  
**Target version:** 3.0.0

Comic Calendar currently powers Cents of Humor, the editorial cartoon collection published by the Financial Executives Journal (FEJ).

The objective is to evolve the existing chronological comic calendar into a sophisticated, searchable cartoon library while preserving all existing functionality, content, settings, URLs and SEO equity.

Comic Calendar must remain a universal WordPress plugin suitable for other cartoonists, publishers and editorial websites. The Financial Executives Journal is its flagship implementation, but its branding must not be hardcoded into the plugin.

This is an enhancement of the existing plugin, not a replacement.

## 2. Review the existing architecture

Before making changes, thoroughly evaluate the latest version of the GitHub repository and understand the existing implementation.

Pay particular attention to:

- `comic-calendar.php`
- `includes/cc-shortcodes.php`
- `includes/cc-helpers.php`
- `includes/cc-cpt.php`
- `includes/cc-rewrites.php`
- `includes/cc-seo.php`
- `includes/cc-assets.php`
- `includes/cc-widget-random.php`
- `admin/cc-settings.php`
- `admin/cc-featured.php`
- `admin/cc-featured.js`
- `assets/css/cc-public.css`
- `assets/js/cc-lightbox.js`
- `uninstall.php`

Preserve the existing:

- `cc_comic` custom post type.
- `cc_featured` metadata.
- `[comic_calendar]` shortcode.
- Existing shortcode attributes.
- Configured comic display page.
- Monthly and annual calendars.
- Featured comic functionality.
- Missed-comic face icons.
- Lightbox functionality.
- Widgets and saved widget configurations.
- Rewrite rules.
- Published comic URLs.
- SEO and social-sharing metadata.

Reuse existing functions and components wherever appropriate. Refactor when necessary to improve maintainability, but avoid unnecessary architectural changes.

## 3. Design philosophy

Comic Calendar should feel like a sophisticated editorial cartoon library rather than a software dashboard, generic WordPress plugin or comic book website.

The design should draw inspiration from the editorial sophistication of The Wall Street Journal, The New York Times and The New Yorker.

### General visual principles

- Inherit typography from the active WordPress theme.
- Use typographic scale, weight, contrast and spacing to establish hierarchy.
- Use thin editorial rules and dividers.
- Favor square or minimally rounded corners.
- Avoid gradients.
- Avoid decorative shadows.
- Avoid unnecessary containers.
- Avoid oversized cards and pill-shaped filters.
- Avoid brightly colored emojis and reaction graphics.
- Use restrained line icons.
- Provide generous but purposeful white space.
- Preserve the original colors and proportions of uploaded comic artwork.
- Never crop artwork in a way that obscures illustrations or punchlines.
- Never apply grayscale filters or color treatments to uploaded content.

The artwork must remain the primary visual focus.

Scope all plugin CSS to the plugin's own components. Do not modify global WordPress theme styling.

Ensure compatibility with the FEJ's Fox Magazine WordPress theme.

## 4. Appearance settings and configurable colors

Add a dedicated Appearance section under Comics > Settings.

The plugin must allow publishers to customize its interface colors without editing CSS.

Use the native WordPress color picker for configurable color fields.

### Default color settings

| Setting | Default color |
|---|---|
| Month title color | Red `#C0392B` |
| Current day highlight background | Green `#2D6A0A` |
| Current day highlight text | White `#FFFFFF` |
| Selected comic date background | Preserve existing stylesheet default |
| Selected comic date text | Preserve existing stylesheet default |
| Published comic date background | Black `#000000`, where applicable |
| Published comic date text | White `#FFFFFF`, where applicable |
| Editor's Choice star | Black `#000000` |
| Missed-comic icon | Gray `#AAAAAA` |
| Active navigation indicator | Black `#000000` |
| Divider and border color | Light gray `#DDDDDD` |
| Secondary text color | Gray `#666666` |
| Primary text color | Inherit theme |
| Background color | Inherit theme |

Audit the existing stylesheet to identify the precise purpose of each existing color declaration.

Preserve the original red month titles and green current-day highlight as the default appearance.

If existing CSS applies green to multiple calendar states, separate those states into independently configurable settings.

Do not unintentionally change the existing calendar appearance during an upgrade.

### Appearance presets

Provide three appearance presets.

**Classic Comic Calendar**

Preserves the existing Comic Calendar appearance, including:

- Red month titles.
- Green current-day highlight.
- Existing calendar state styling.
- Existing visual personality.

This is the default preset for new installations and existing installations that have not customized their appearance.

**Monochrome Editorial**

Designed for sophisticated editorial publications such as the Financial Executives Journal.

- Black month titles.
- Black current-day highlight.
- White current-day highlight text.
- Black Editor's Choice stars.
- Black active navigation indicators.
- Neutral grayscale secondary elements.
- No chromatic interface accents.

The entire plugin interface should be black, white and neutral grayscale when this preset is selected.

**Custom**

Allows administrators to independently configure each available color setting.

Selecting a preset should populate the corresponding color fields. Administrators may then modify individual values.

When a preset is modified, identify the resulting configuration as Custom.

Provide:

- Native WordPress color pickers.
- Reset to Defaults functionality.
- Reset individual color fields.
- A live appearance preview, if practical.
- Clear descriptions of what each setting affects.

### Calendar state distinctions

Ensure that the following states remain visually distinguishable even when their configured colors are identical:

- Today's actual calendar date.
- Currently displayed comic.
- Dates containing published comics.
- Editor's Choice comics.
- Past dates without a comic.
- Future dates.

Use outlines, symbols, typography and other accessible visual indicators in addition to color.

Do not confuse today's date with the publication date of the latest comic.

### Technical implementation

- Store appearance settings using the WordPress Settings API.
- Sanitize and validate all color values.
- Implement configurable colors through scoped CSS custom properties.
- Replace hardcoded interface color declarations with appropriate CSS variables.
- Preserve existing theme typography.
- Ensure accessible foreground and background contrast.
- Warn administrators when custom color combinations create poor contrast.
- Do not modify global theme styling.
- Do not recolor uploaded comic artwork.

### Additional appearance controls

Provide administrator-configurable settings for:

- Maximum comic display width.
- Gallery column count.
- Gallery spacing.
- Section spacing.
- Calendar spacing.
- Navigation alignment.
- Inherit theme typography.

Avoid introducing a complicated page builder or excessive design controls.

### Financial Executives Journal implementation

The Financial Executives Journal is an independent editorial brand, visually distinct from The Financial Executives Networking Group.

The FEJ deliberately maintains a strict black-and-white identity so editorial photography, article thumbnails and illustrations never conflict with the surrounding website.

For the FEJ implementation, the administrator will select the Monochrome Editorial preset.

Do not use FENG green or other FENG branding within the FEJ implementation.

Do not hardcode FEJ-specific branding, typography or appearance settings into the plugin.

## 5. Three primary browsing experiences

Introduce three integrated browsing views:

1. Latest Comic
2. Gallery
3. Calendar

Display these as a simple horizontal editorial navigation menu.

Use a thin underline or similarly restrained treatment to indicate the active view.

The navigation must be responsive, accessible and usable without JavaScript.

Use URL-based navigation so each view can be bookmarked, shared and accessed through browser history.

Allow administrators to:

- Enable or disable individual views.
- Select the default view.
- Customize view labels.

For new configurations, default to Latest Comic.

Preserve existing shortcode configurations and behavior on upgraded installations until the administrator explicitly enables the new library experience.

When an individual comic URL is requested, display that comic regardless of the configured default view.

## 6. View A: Latest Comic

Create an immersive single-comic reading experience.

The layout should include:

- Comic title.
- Publication date.
- Comic artwork.
- Caption or transcript, where appropriate.
- Optional author attribution.
- Editor's Choice designation, where applicable.
- Comic navigation.
- Sharing controls.
- Optional related comics.
- Optional From the Archives feature.

Display the artwork prominently and centered within the available content area.

Preserve its native aspect ratio. Never crop the artwork or punchline.

Many existing comics have captions embedded directly in the artwork. Do not automatically duplicate those captions beneath the image.

Provide an administrator-controlled option to display a separately stored caption when appropriate.

### Comic navigation

Place navigation immediately beneath the artwork and any displayed caption.

Use the following default labels:

First | Previous | Random Laugh | Next | Latest

Allow administrators to customize these labels.

Random Laugh should be visually prominent without overwhelming the artwork.

Random selection should exclude the currently displayed comic whenever alternatives exist.

Use proper disabled states when the reader reaches the beginning or end of the collection.

Navigation must follow chronological publication order and handle multiple comics published on the same date.

Use a deterministic secondary ordering, such as post ID, when publication timestamps are identical.

The Latest button must always display the most recently published comic, even when no comic was published today.

Preserve compatibility with existing navigation links.

## 7. View B: Gallery

Create a visually browsable thumbnail gallery of the entire published comic collection.

Use a traditional editorial grid rather than individually decorated cards.

### Default responsive layout

- Desktop: three columns.
- Tablet: two columns.
- Mobile: one column.

Allow administrators to configure the desktop column count.

Each gallery item should include:

- Comic thumbnail.
- Comic title.
- Optional publication date.
- Optional Editor's Choice star.
- Optional discreet enlargement control.

Maintain consistent alignment and visual rhythm while preserving the complete original artwork.

Do not use forced cropping or fixed image heights that obscure captions.

Use contained image sizing and thoughtful spacing to accommodate different artwork aspect ratios.

Clicking a gallery item should open its existing individual comic URL.

Use responsive WordPress image sizes and lazy loading.

### Gallery sorting

Provide the following sorting options:

- Newest first.
- Oldest first.
- Title A–Z.
- Reader Favorites, when enabled.

Default to newest first.

Provide configurable pagination, with a default of 24 comics per page.

Display a discreet result count.

For example:

"Showing 1–24 of 286 comics"

Do not load the entire collection of images at once.

### Gallery filtering

Allow filtering by:

- Comic category.
- Comic tag.
- Curated collection.
- Editor's Picks.
- Publication year.
- Reader Favorites, where appropriate.

Allow search and filters to be combined.

Provide a Clear Filters option.

Use restrained editorial text navigation or accessible dropdowns rather than decorative filter chips.

Preserve search, filtering, sorting and pagination settings in the URL.

When returning from an individual comic to the Gallery, restore the previous browsing state where practical.

## 8. View C: Calendar

Retain and improve the existing calendar functionality.

The annual calendar is a distinctive feature of Comic Calendar and must remain available.

Preserve both annual and monthly views.

Allow readers to switch between them.

### Annual calendar layout

- Desktop: four months per row.
- Tablet: three months per row.
- Small tablet: two months per row.
- Mobile: one or two months per row, depending on available width.

Provide simple previous-year and next-year navigation.

### Monthly calendar layout

Preserve the existing month pager and calendar grid.

Provide intuitive previous-month and next-month navigation.

Clearly display the current month and year.

Month titles must use the administrator-configured Month Title Color, which defaults to red.

### Calendar states

Use the administrator-configured appearance settings for:

- Published comic dates.
- Currently selected comic.
- Today's actual date.
- Editor's Choice comics.
- Past dates without a comic.
- Future dates.

The current-day highlight must default to the existing green color.

The selected comic and today's date must remain distinguishable from each other.

Preserve the existing missed-comic face icon for past dates without a published comic.

Do not display missed-comic icons for future dates.

Preserve the personality of this feature.

Allow administrators to enable or disable missed-comic icons.

Do not communicate calendar states through color alone.

Provide accessible labels and an optional discreet calendar legend.

Dates containing multiple comics should allow access to all comics published on that date.

Allow year and month navigation without unexpectedly switching the reader to an unrelated comic.

Calendar browsing should not require loading the artwork of every comic in the library.

## 9. Search functionality

Introduce a dedicated comic search experience within the Gallery view.

Search across:

- Comic title.
- Caption.
- Transcript.
- Post content.
- Excerpt.
- Comic categories.
- Comic tags.
- Collection names.

Use a simple editorial search field with the placeholder:

"Search comics, captions and topics..."

Support combined search, filtering, sorting and pagination.

Preserve these settings in the URL.

Search only published, publicly accessible comics.

Display a useful empty-results message with a Clear Filters option.

If an existing comic contains its caption only within an image, allow administrators to enter the caption as searchable text.

Do not introduce external OCR services or AI dependencies.

Ensure custom metadata and taxonomy terms are genuinely included in search results. Do not assume WordPress's default search automatically indexes them.

Avoid duplicate search results when comics match multiple fields or taxonomy terms.

## 10. Comic categories and tags

Introduce dedicated WordPress taxonomies for comic categories and comic tags.

Keep these separate from the publication's standard article categories and tags.

Allow comics to belong to multiple categories.

Provide an optional initial category set:

- Accounting & Finance
- Artificial Intelligence
- Corporate Life
- Management & Leadership
- Job Search & Networking
- Excel & Technology
- Economics & Markets
- Puns & Wordplay
- Holidays & Special Occasions

These are suggested categories for the FEJ implementation.

All categories must be fully editable.

Do not hardcode them into the presentation layer.

Do not automatically create these categories or categorize existing comics without administrator approval.

The plugin must remain suitable for other publishers beyond the FEJ.

Add category and tag management to the Comics administration menu.

Provide bulk editing and filtering capabilities in the WordPress comic management screen.

Provide appropriate taxonomy URLs or filtered Gallery links.

## 11. Editor's Choice and Editor's Picks

Build upon the existing `cc_featured` metadata and star-management functionality.

Do not introduce a duplicate featured-comic field.

Use existing featured status to power a dedicated Editor's Picks filter and dynamic collection.

The public-facing designation should be configurable, with Editor's Choice as the default.

Use a solid star icon with its color controlled through Appearance settings.

Allow readers to browse featured comics independently of the calendar.

Maintain the existing ability to mark and unmark featured comics directly from the WordPress Comics list.

Support bulk marking and unmarking.

Preserve existing featured-comic widgets and settings.

Allow administrators to define the title of the Editor's Picks collection.

The universal default should be "Editor's Picks."

For the FEJ implementation, the administrator will configure the title as:

"The Best of Cents of Humor"

The collection should automatically update whenever a comic's featured status changes.

## 12. Curated comic collections

Introduce an additional taxonomy or appropriate native WordPress content structure for editorially curated collections.

Collections should allow editors to group comics around a particular theme, regardless of publication date.

Example FEJ collections:

- The Best of Cents of Humor
- The Lighter Side of AI
- You Might Be a CFO If...
- Accounting for Humor
- Corporate Absurdities
- The Excel Files

Collections must support:

- Collection name.
- Description.
- Optional cover image.
- Unique URL.
- Multiple assigned comics.
- Optional custom comic ordering.
- Published or hidden status.
- Optional featured collection designation.

A comic may belong to multiple collections.

Provide a clean editorial collection browsing experience within the Gallery view.

Do not automatically create the example collections on existing installations unless the administrator explicitly requests them.

The Editor's Picks collection should dynamically reflect existing featured metadata rather than require duplicate manual assignments.

Hidden collections must not appear in public navigation, search or collection browsing.

Collections should also support future use for printed cartoon anthologies.

## 13. From the Archives

Introduce an optional From the Archives feature.

This component should automatically surface an older published comic.

Default eligibility should be comics published at least 90 days ago, with an administrator-configurable age threshold.

The selected comic should remain consistent for a configurable period, such as one calendar day, based on the WordPress site's configured timezone.

Do not select the comic currently being displayed.

Display:

- Configurable section heading.
- Comic thumbnail.
- Comic title.
- Original publication date.
- Link to the original comic.

Keep the presentation understated.

Allow administrators to:

- Enable or disable this feature.
- Customize the section heading.
- Define the minimum comic age.
- Define how frequently the selection changes.
- Restrict selection to Editor's Choice comics.
- Restrict selection to specific categories or collections.

Provide an additional shortcode and widget option for inserting this feature elsewhere on the website.

If no eligible comics exist, omit the section gracefully.

## 14. Reader Favorites

Introduce an optional reader appreciation system.

Use a simple button with a restrained icon and the default label:

"Made Me Laugh"

Allow administrators to customize the label.

Readers should be able to appreciate a comic without creating an account.

Allow administrators to:

- Enable or disable the feature.
- Choose whether public appreciation counts are displayed.
- View appreciation statistics.
- Sort comics by appreciation count.
- Reset counts when necessary, with appropriate confirmation.

Use reasonable protections against duplicate voting, automated abuse and excessive requests.

Do not require invasive visitor tracking, fingerprinting or third-party services.

Store aggregate appreciation counts securely and handle concurrent requests without losing votes.

Document the limitations of anonymous voting.

Provide an administrative view of the most appreciated comics.

When enabled, allow the Gallery to be sorted by Reader Favorites.

Clearly distinguish Reader Favorites from editorially selected Editor's Choice comics.

Reader Favorites must remain optional and disabled by default.

## 15. Related comics

Introduce an optional related-comics section beneath the primary comic.

Select related comics based on shared categories, tags and collections.

Exclude the currently displayed comic.

Display no more than three comics by default.

Use a simple editorial thumbnail grid.

Provide configurable settings for:

- Whether the feature is enabled.
- Section heading.
- Number of related comics.
- Whether thumbnails and publication dates are displayed.

Do not display the section when there are insufficient relevant results.

Avoid repeatedly displaying the same comic across multiple discovery sections on a single page.

## 16. Social sharing

Enhance the existing SEO and social-sharing architecture.

Provide simple sharing controls:

- LinkedIn.
- Facebook.
- Email.
- Copy Link.
- Native device sharing, where supported.

Allow administrators to enable or disable individual sharing options.

Use restrained monochromatic icons by default, with any applicable interface colors controlled by Appearance settings.

Avoid external social-sharing JavaScript libraries.

Every sharing control must reference the individual comic's existing canonical URL.

Do not share a generic library URL when a specific comic is being viewed.

Preserve and improve existing Open Graph and Twitter Card metadata.

Ensure the correct comic image, title and description are displayed in social previews.

Provide collection-specific and Gallery-specific metadata where appropriate.

Provide accessible feedback when a comic URL has been copied successfully.

## 17. Lightbox improvements

Enhance the existing dependency-free lightbox in `assets/js/cc-lightbox.js`.

Support:

- Full-size artwork.
- Keyboard arrow navigation between comics.
- Escape-to-close functionality.
- Mobile swipe navigation.
- Touch-friendly navigation controls.
- Accessible focus management.
- Proper focus trapping.
- Restoration of focus when closed.
- Optional comic title.
- Optional publication date.
- Optional Editor's Choice designation.
- Access to the comic's permanent URL.
- Optional sharing controls.

Use a restrained black or white background.

Ensure the complete artwork remains visible without unnecessary cropping.

Gallery-based lightbox navigation should respect the currently selected filters and sorting order.

Individual comic navigation should follow chronological order.

When navigating within the lightbox, update the comic title, image, permalink and sharing controls consistently.

Do not introduce unnecessary JavaScript dependencies.

Maintain existing lightbox functionality when JavaScript is unavailable by allowing the original image link to work normally.

## 18. Comic metadata and publishing workflow

Enhance the existing comic editor without unnecessarily complicating the publishing experience.

Support the following fields:

- Title.
- Featured image.
- Publication date.
- Caption or punchline.
- Transcript or accessible description.
- Optional author attribution.
- Categories.
- Tags.
- Collections.
- Existing featured comic status.

Use existing WordPress fields where appropriate.

Add custom metadata only when required.

Provide a dedicated searchable caption field for comics with captions embedded in their artwork.

Provide a per-comic display setting that allows the administrator to inherit the global caption preference or explicitly show or hide the caption.

Caption visibility must not affect searchability.

Existing comic images, post titles, descriptions and dates must remain untouched during upgrades.

Where appropriate, use existing post content and excerpts as fallback searchable text.

Do not fabricate missing captions or transcripts.

Provide clear field descriptions explaining the difference between:

- Caption or punchline.
- Comic transcript.
- Image alternative text.
- Editorial description.

### Comic management screen

Enhance the existing WordPress Comics list with appropriate optional columns and filters for:

- Featured image thumbnail.
- Comic title.
- Publication date.
- Categories.
- Tags.
- Collections.
- Editor's Choice status.
- Caption availability.
- Reader appreciation count, when enabled.

Preserve existing administrative functionality.

Allow administrators to use native WordPress Screen Options to manage column visibility where appropriate.

Provide bulk editing for categories, collections and featured status.

## 19. WordPress administration

Expand the existing Comics administration interface.

Organize settings into intuitive tabs or sections.

Avoid displaying every setting on one excessively long page.

### General

- Comic display page.
- Calendar title.
- Optional library masthead.
- Optional library subtitle.
- Optional default author attribution.
- Enable the new library experience.
- Default browsing view.
- Enabled browsing views.
- Navigation labels.

### Appearance

- Classic Comic Calendar preset.
- Monochrome Editorial preset.
- Custom appearance.
- Individual configurable color fields.
- Native WordPress color pickers.
- Reset to Defaults.
- Inherit active theme typography.
- Maximum comic display width.
- Gallery spacing.
- Section spacing.
- Calendar spacing.
- Navigation alignment.
- Optional live preview.

### Gallery

- Enable or disable Gallery.
- Comics per page.
- Desktop column count.
- Default sorting.
- Display publication dates.
- Enable category filters.
- Enable tag filters.
- Enable collection filters.
- Enable year filters.
- Enable search.
- Display result count.

### Calendar

- Enable or disable Calendar.
- Default calendar view.
- Annual and monthly view switching.
- Display missed-comic icons.
- Display calendar legend.
- Calendar title.

### Comic display

- Display comic title.
- Display publication date.
- Display author attribution.
- Display caption.
- Display editorial description.
- Enable lightbox.
- Enable sharing controls.
- Configure sharing platforms.
- Enable related comics.
- Number of related comics.

### Discovery

- Enable Editor's Picks.
- Editor's Picks collection title.
- Editor's Choice designation.
- Enable curated collections.
- Enable From the Archives.
- Archive age threshold.
- Archive selection frequency.
- Enable Reader Favorites.
- Display appreciation counts.
- Reader appreciation button label.

### Additional content

Provide optional configurable sections for:

- Comic collection books.
- Copyright notices.
- Author attribution.
- Publication disclaimers.
- External links.

Allow administrators to control section headings, text, images and destination links.

These sections should not display unless configured.

Keep copyright notices and disclaimers discreet.

Allow appropriate sanitization and limited safe HTML for editorial content.

> The companion [Bulk Editorial Management, CSV Import and Export specification](SPECIFICATION-IMPORT-EXPORT.md) extends WordPress administration with Comics → Tools.

## 20. Book promotion and printed collections

Introduce an optional book promotion component.

This will allow cartoonists and publishers to promote printed cartoon anthologies without manually modifying the plugin's templates.

Each book entry should support:

- Book title.
- Cover image.
- Short description.
- Optional purchase link.
- Configurable button label.
- Optional publication date.
- Display order.

Support multiple books.

Provide a restrained editorial presentation that complements the comic library.

Do not display the component unless books have been configured.

Allow this component to be inserted through a shortcode.

For the FEJ, this feature will support existing and future Cents of Humor book collections, including potential themed anthologies.

Do not hardcode any particular book title or product into the plugin.

## 21. Widgets and shortcodes

Preserve the existing comic widget and all saved widget configurations.

Extend widget capabilities to support:

- Latest comic.
- Random comic.
- Editor's Choice.
- From the Archives.
- Reader Favorites.
- Specific comic category.
- Specific comic tag.
- Specific curated collection.

Preserve existing comic-count and spacing settings.

Ensure widget thumbnails link to the correct individual comic URLs.

Maintain backward compatibility with the existing `[comic_calendar]` shortcode and all supported attributes.

Introduce additional shortcodes where appropriate.

Examples:

`[comic_calendar]`

`[comic_calendar view="library"]`

`[comic_calendar view="month"]`

`[comic_calendar view="year"]`

`[comic_gallery]`

`[comic_latest]`

`[comic_random]`

`[comic_editors_picks]`

`[comic_from_archives]`

`[comic_collection slug="the-excel-files"]`

`[comic_reader_favorites]`

`[comic_books]`

Support useful attributes for filtering, display counts, sorting and presentation where appropriate.

All shortcodes should reuse shared rendering and query functions rather than duplicate implementation logic.

Document all supported attributes and examples.

Ensure multiple shortcodes on the same page do not create conflicting HTML IDs, JavaScript state or navigation behavior.

## 22. Recommended editorial page composition

The default modern library experience should follow this general hierarchy:

1. Optional library masthead.
2. Optional subtitle.
3. Latest Comic | Gallery | Calendar navigation.
4. Primary content for the selected view.
5. Comic navigation and sharing, when applicable.
6. Related Comics.
7. Editor's Picks or From the Archives.
8. Optional book promotion.
9. Discreet copyright and attribution information.

For the Financial Executives Journal, the masthead will be Cents of Humor and the subtitle may be The Fiscal Funny Section.

These values must be configurable rather than hardcoded.

Only display sections that contain relevant content and have been enabled by the administrator.

Avoid redundant headings when the WordPress page or active theme already supplies the masthead.

Avoid repeated descriptions and excessive vertical spacing.

Ensure the plugin works within full-width WordPress pages as well as narrower editorial content areas.

Do not forcibly remove or modify the active theme's sidebar.

Document how to configure a full-width page through the active WordPress theme.

## 23. Responsive design and accessibility

Design for desktop, tablet and mobile.

Use available container width rather than assuming the full browser width is available.

Aim to meet WCAG 2.2 AA accessibility standards.

Ensure:

- Keyboard-accessible navigation.
- Visible focus indicators.
- Appropriate text contrast.
- Semantic HTML.
- Accessible calendar labels.
- Accessible form controls.
- Screen reader compatibility.
- Appropriate image alternative text.
- Accessible lightbox controls.
- Touch-friendly interaction targets.
- Responsive typography.
- No horizontal overflow.
- Support for reduced-motion preferences.
- Accessible active, selected and disabled states.

Do not rely exclusively on icons, hover interactions or color distinctions.

Where practical, core browsing functionality must work without JavaScript.

Ensure the Classic, Monochrome Editorial and Custom appearance configurations remain accessible.

## 24. SEO and URL preservation

This is a critical requirement.

Preserve all existing comic URLs, including the current numeric pretty URL structure.

Example:

`/cents-of-humor/123/`

Maintain support for existing query parameters, including legacy comic ID and month navigation parameters.

Preserve existing redirects from standalone comic post URLs.

Do not change existing comic IDs, slugs, publication dates or media references.

Ensure:

- Correct canonical URLs.
- Correct document titles.
- Accurate Open Graph metadata.
- Accurate Twitter Card metadata.
- Appropriate Gallery pagination URLs.
- Unique collection URLs.
- Appropriate indexing rules for filtered search results.
- Compatibility with existing SEO plugins.
- No duplicate or conflicting metadata.
- Accurate metadata for individual comics regardless of the default browsing view.

Prevent arbitrary invalid comic IDs from silently resolving to unrelated comics.

Return an appropriate not-found response when an individual comic does not exist or is not publicly accessible.

Do not expose draft, private, trashed, password-protected or scheduled comics through unauthorized public browsing, search, random selection, widgets or sharing.

Do not flush WordPress rewrite rules on every request.

Use the configured comic display page dynamically. Do not hardcode the `/cents-of-humor/` path.

Ensure appropriate compatibility with WordPress XML sitemaps and third-party SEO sitemap generation.

## 25. Performance and scalability

The plugin should comfortably support thousands of comics.

Avoid loading the entire comic collection for every page request.

Review the existing `cc_all_ids` transient and associated cache invalidation logic.

Use appropriately scoped WordPress queries, pagination, efficient taxonomy queries and targeted caching.

Optimize calendar queries to retrieve only the dates and metadata required for the selected month or year.

Invalidate relevant caches when:

- A comic is published or updated.
- A comic is deleted or trashed.
- Publication dates change.
- Featured status changes.
- Categories or tags change.
- Collection membership changes.
- Appreciation counts change, where relevant.
- Appearance settings change, where relevant.

Load only the scripts and styles required by active plugin components.

Use native WordPress responsive image handling.

Lazy-load artwork below the fold.

Avoid lazy-loading the primary above-the-fold comic when doing so would delay its display.

Avoid unnecessary database queries, external dependencies and third-party API requests.

Optimize random comic selection for larger collections.

Review the interaction between random selection, From the Archives and full-page caching.

Ensure randomized features do not become permanently fixed because of cached page responses.

Avoid premature optimization that makes the plugin unnecessarily complicated.

## 26. Security and WordPress development standards

Follow WordPress coding standards and security best practices.

Use:

- Appropriate capability checks.
- Nonce verification for administrative actions.
- Input sanitization.
- Output escaping.
- Prepared database queries where required.
- Safe redirect handling.
- Registered and validated settings.
- Proper REST API permission callbacks if applicable.
- Internationalization using the existing `comic-calendar` text domain.

Review existing administrative AJAX handlers.

Ensure users have permission to edit the specific comic being modified, rather than checking only general post-editing permissions.

Protect public appreciation endpoints against abuse.

Ensure user-configured CSS values cannot introduce executable code or arbitrary CSS injection.

Sanitize external book links and other administrator-configured URLs.

Keep the plugin dependency-light.

Preserve compatibility with the currently documented WordPress and PHP minimum requirements unless a higher requirement is technically necessary and explicitly documented.

Maintain GPLv3 licensing.

Do not introduce paid services, external APIs, tracking systems or required third-party subscriptions.

## 27. Backward compatibility and migration

Existing installations must be upgradeable without losing content or requiring manual reconfiguration.

Preserve:

- All existing comics.
- All media attachments.
- Existing comic IDs.
- Publication dates.
- Featured comic designations.
- Saved plugin settings.
- Widget instances.
- Existing shortcodes.
- Existing shortcode attributes.
- Existing pretty URLs.
- Existing SEO functionality.
- Existing calendar functionality.
- Existing default appearance.

The Classic Comic Calendar appearance must preserve the original red month titles and green current-day highlighting.

Do not automatically apply the Monochrome Editorial preset to existing installations.

Introduce new settings using safe defaults.

Use versioned, idempotent migration routines where necessary.

Do not modify or delete existing data unnecessarily.

Do not perform destructive migrations.

Provide a documented rollback procedure.

Existing installations should retain their current presentation until an administrator enables the new library experience.

Once the new library experience is enabled, the three-view navigation, Gallery, search and calendar enhancements should work together immediately.

Newly introduced optional features such as Reader Favorites, related comics, book promotion and From the Archives should remain disabled until explicitly enabled.

Do not automatically populate production content with demonstration comics, categories, collections or placeholder images.

Review uninstall behavior.

Deactivating the plugin must never delete comic content.

Any permanent deletion of plugin data during uninstall must be clearly documented and appropriately controlled.

## 28. Testing requirements

Before considering the upgrade complete, test the following.

### Installation and migration

- Fresh WordPress installation.
- Upgrade from Comic Calendar 2.5.2.
- Existing monthly shortcode configurations.
- Existing annual shortcode configurations.
- Existing widget instances.
- Preservation of existing metadata.
- Preservation of existing plugin settings.
- Plugin deactivation and reactivation.
- Documented rollback procedure.

### Appearance

- Classic Comic Calendar preset.
- Original red month titles.
- Original green current-day highlight.
- Monochrome Editorial preset.
- Custom appearance settings.
- Native WordPress color pickers.
- Reset to Defaults.
- Color value sanitization.
- Accessible contrast.
- Calendar state distinctions when colors are identical.
- Theme typography inheritance.
- No global theme styling conflicts.

### Browsing and discovery

- Latest Comic view.
- Gallery view.
- Calendar view.
- View switching.
- Browser history.
- Search across captions, metadata and taxonomies.
- Combined filters.
- Pagination.
- Category and tag management.
- Editor's Picks.
- Curated collections.
- Random comic selection.
- Reader Favorites.
- From the Archives.
- Related comics.
- Book promotion.
- Additional shortcodes.

### Calendar edge cases

- Multiple comics published on one date.
- Leap years.
- Dates without published comics.
- Empty months.
- Empty years.
- Today's date without a published comic.
- Future dates.
- First and last comic boundaries.
- WordPress timezone differences.

### Content and security

- Empty comic libraries.
- Missing featured images.
- Legacy URLs.
- Invalid comic IDs.
- Draft and private comic protection.
- Password-protected content.
- Scheduled comics.
- Administrative permission checks.
- Anonymous appreciation abuse prevention.
- Sanitization and escaping.
- Hidden collections.

### Presentation and accessibility

- Desktop and mobile layouts.
- Tablet layouts.
- Full-width and narrow content areas.
- Different comic image aspect ratios.
- Mobile and desktop lightboxes.
- Keyboard-only navigation.
- Mobile swipe navigation.
- Screen reader compatibility.
- JavaScript-disabled browsing.
- Visible focus indicators.
- Reduced-motion preferences.

### SEO and performance

- Social sharing metadata.
- Individual comic canonical URLs.
- Collection URLs.
- Gallery pagination.
- Compatibility with common WordPress caching plugins.
- Compatibility with common WordPress SEO plugins.
- Compatibility with the Fox Magazine theme, where available.
- Performance with a large comic collection.
- Correct cache invalidation.
- Multiple shortcodes on one page.

Run available automated tests, PHP syntax checks and WordPress coding-standard checks.

Clearly document any tests that could not be performed.

Do not claim that a feature has been tested if it has only been reviewed statically.

## 29. Implementation strategy

Implement this upgrade in manageable phases.

### Phase 1: Editorial Library Foundation

- Repository audit.
- Configurable appearance system.
- Native WordPress color pickers.
- Classic Comic Calendar preset.
- Monochrome Editorial preset.
- Custom appearance preset.
- Three-view navigation.
- Improved individual comic presentation.
- Gallery.
- Searchable captions.
- Categories and tags.
- Enhanced annual and monthly calendars.
- Editor's Picks.
- Backward compatibility and migration.

### Phase 2: Content Discovery

- Curated collections.
- From the Archives.
- Related comics.
- Enhanced widgets.
- Additional shortcodes.
- Social sharing improvements.
- Enhanced lightbox.
- Administrative publishing improvements.

### Phase 3: Reader Engagement and Refinement

- Reader Favorites.
- Administrative appreciation reporting.
- Optional book promotion.
- Performance optimization.
- Accessibility refinement.
- Final regression testing.
- Documentation and release packaging.

Maintain a functional plugin after each phase.

Create a dedicated development branch:

`feature/comic-calendar-3.0`

Make logical, well-documented commits.

Do not directly modify the main branch.

Do not deploy to the production website.

Do not publish a production release or merge the development branch without approval.

If implementation reveals a significant architectural conflict, document the issue and choose the safest backward-compatible solution.

## 30. Final deliverables

Deliver:

- Complete updated plugin source code.
- Installable WordPress plugin ZIP, if the environment supports packaging.
- Updated version number.
- Updated README.
- Detailed changelog.
- Installation instructions.
- Upgrade instructions.
- Administrator documentation.
- Appearance customization documentation.
- Shortcode documentation.
- Widget documentation.
- Migration and rollback instructions.
- Testing results.
- Summary of architectural decisions.
- List of known limitations.
- Screenshots of the three primary browsing views, where a functional WordPress testing environment is available.
- Screenshots of the Classic Comic Calendar and Monochrome Editorial presets, where possible.

Create a pull request for review before merging, if repository permissions and available tools support doing so.

Clearly identify any changes that require manual WordPress configuration after installation.

## 31. Acceptance criteria

Comic Calendar 3.0 is ready for release when:

- Existing comics and URLs remain intact.
- Existing installations retain their current presentation unless the new library experience is enabled.
- The original red month titles and green current-day highlights remain the defaults.
- Administrators can configure appearance colors without editing CSS.
- The Monochrome Editorial preset provides a genuinely black-and-white interface.
- Latest Comic, Gallery and Calendar function as integrated browsing experiences.
- Readers can search captions, titles and topics.
- Existing featured comics automatically populate Editor's Picks.
- Comics can be organized into categories, tags and curated collections.
- Artwork remains uncropped and readable.
- The plugin functions across desktop, tablet and mobile.
- Optional features can be independently enabled or disabled.
- Existing SEO functionality is preserved.
- The plugin remains suitable for publishers beyond the FEJ.
- No production deployment occurs without approval.

## Final objective

Comic Calendar 3.0 should become a mature editorial cartoon library management system.

It should serve readers who want a quick laugh, readers who want to explore the archive and editors who need to manage a growing collection of original cartoons.

For the Financial Executives Journal, Cents of Humor should feel like an established editorial publication within the larger journal.

For other publishers, Comic Calendar should provide the same sophisticated functionality with the flexibility to accommodate their own visual identities.

Sophisticated. Understated. Intuitive. Configurable.

Above all, the interface should get out of the way of the humor.

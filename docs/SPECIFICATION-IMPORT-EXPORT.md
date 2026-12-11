# Comic Calendar 3.0 — Bulk Editorial Management, CSV Import and Export

> The [editorial tools guide](EDITORIAL-TOOLS.md) documents the revised import workflow. One approval covers the preview, including new terms. Edit the CSV and upload it again to revise the preview.

## Project overview

Extend the existing Comic Calendar WordPress plugin with a comprehensive CSV import and export system for bulk editorial management.

**Repository:**
https://github.com/michaelbud/comic-calendar

**Production implementation:**
https://financialexecutivesjournal.com/cents-of-humor/

This feature is an extension of the Comic Calendar 3.0 specification. Review the current repository, active development branch and existing specification before implementing changes.

Do not replace, duplicate or remove functionality already implemented.

The immediate use case is to export the entire Cents of Humor comic library, review and categorize the comics externally using AI-assisted editorial tools, and import the updated metadata back into WordPress.

The broader objective is to provide publishers with a safe, flexible and reusable bulk content management tool.

## 1. WordPress administration interface

Add a new submenu:

**Comics > Tools**

Organize the interface into four tabs:

- Export Comics
- Import Comics
- Taxonomy Management
- Import History

Follow native WordPress administration design conventions.

Provide clear instructions and contextual help without overwhelming the administrator.

Restrict access to authorized administrators or users with appropriate comic management capabilities.

## 2. Export Comics

Allow administrators to export comic records as a UTF-8 CSV file compatible with Microsoft Excel, Google Sheets and AI-assisted editorial tools.

### Exportable fields

| CSV column | Description |
|---|---|
| comic_id | Unique WordPress post ID |
| title | Comic title |
| slug | Existing post slug |
| publication_date | Original publication date |
| publication_time | Original publication time |
| status | WordPress publication status |
| image_url | Full-resolution comic artwork URL |
| thumbnail_url | Comic thumbnail URL |
| image_attachment_id | WordPress media attachment ID |
| comic_url | Canonical individual comic URL |
| caption | Comic caption or punchline |
| transcript | Accessible comic transcript |
| image_alt_text | Existing image alternative text |
| description | Existing editorial description |
| excerpt | Existing post excerpt |
| author | Comic author attribution |
| categories | Assigned comic categories |
| tags | Assigned comic tags |
| collections | Assigned curated collections |
| editors_choice | Existing featured comic status |
| caption_display | Caption visibility preference |
| reader_favorites_count | Appreciation count, where available |
| last_modified | Last modification timestamp |

Audit the current Comic Calendar implementation to identify the actual metadata keys, taxonomy names and field structures.

Map CSV columns to the existing data architecture. Do not create duplicate metadata fields.

### Export filters

Allow administrators to export:

- All comics.
- Published comics only.
- Draft comics.
- Comics within a publication date range.
- Comics from selected years.
- Comics from selected categories.
- Comics with selected tags.
- Comics from selected collections.
- Editor's Choice comics.
- Uncategorized comics.
- Untagged comics.
- Comics missing captions.
- Comics missing transcripts.
- Comics missing alternative text.
- Individually selected comics.

Allow compatible filters to be combined.

Display the number of matching comics before exporting.

### Export presets

Provide the following presets:

**Complete Library**

Includes all available comic fields.

**Editorial Categorization**

Includes comic ID, title, image URL, thumbnail URL, comic URL, publication date, caption, categories, tags and collections.

**Accessibility Review**

Includes comic ID, title, image URL, caption, transcript and image alternative text.

**Metadata Review**

Includes comic ID, title, description, excerpt, author attribution and available metadata.

**Custom Export**

Allows administrators to select the desired columns.

Always include the unique comic ID in every export.

### Export formatting

- Use UTF-8 encoding.
- Include a UTF-8 BOM where appropriate for Excel compatibility.
- Follow standard CSV escaping conventions.
- Preserve punctuation, quotation marks, apostrophes and multiline captions.
- Preserve Unicode characters.
- Use ISO 8601 dates and timestamps where appropriate.
- Use the configured WordPress timezone.
- Protect against spreadsheet formula injection while ensuring values can be safely round-tripped.
- Use a consistent and documented delimiter for multiple taxonomy values.
- Preserve readable taxonomy names rather than exporting only numerical term IDs.

Use a pipe character as the default separator for multiple taxonomy values.

Example:

`Accounting & Finance | Corporate Life | Puns & Wordplay`

Document how literal delimiter characters within taxonomy names are escaped.

### Export filenames

Use descriptive filenames.

Examples:

`comic-calendar-editorial-export-2026-12-11.csv`

`comic-calendar-complete-library-2026-12-11.csv`

`comic-calendar-accessibility-export-2026-12-11.csv`

## 3. Export with artwork

Provide an optional ZIP export for offline editorial and AI-assisted review.

The ZIP should contain:

- The exported CSV file.
- Comic artwork files.
- A manifest linking each comic ID to its corresponding image.
- A README explaining the export format.

Organize images into a dedicated folder.

Use predictable filenames based on the unique comic ID and sanitized comic slug.

For example:

`images/123-extracting-financial-advice.jpg`

Allow administrators to select:

- Thumbnails.
- Medium-resolution images.
- Large images.
- Original-resolution artwork.

Default to large images suitable for reading embedded captions without unnecessarily increasing file size.

Include the relative image filename in the CSV export.

Do not modify original media attachments.

Provide an estimated export size where practical.

For large libraries, use batching or another memory-efficient approach.

If some images cannot be included, complete the export where possible and provide a list of missing files.

## 4. Import Comics

Allow administrators to upload a previously exported or independently prepared CSV file.

The primary purpose of this feature is to update metadata for existing comics.

Do not create new comic posts through the initial version of the importer.

Do not require every exported field to be present in the import file.

### Record matching

Match existing comics using the `comic_id` column.

The WordPress post ID must be the authoritative identifier.

Do not match records solely by title, filename, publication date or slug.

Validate that every supplied ID belongs to the Comic Calendar custom post type.

Reject or skip invalid records and report them clearly.

Detect duplicate comic IDs within the import file.

Do not silently apply conflicting updates.

### Importable fields

Support updating:

- Caption.
- Transcript.
- Image alternative text.
- Editorial description.
- Excerpt.
- Author attribution.
- Categories.
- Tags.
- Curated collections.
- Editor's Choice status.
- Caption display preference.

### Protected fields

The standard editorial importer must never modify:

- Comic ID.
- Post slug.
- Publication date.
- Publication time.
- Publication status.
- Original artwork.
- Media attachment associations.
- Comic URL.
- Canonical URL.
- SEO settings.
- Reader appreciation counts.

Comic titles should also remain protected by default.

If title editing is supported, require a separate explicit administrator selection and clearly identify title changes in the import preview.

## 5. Selective field updates

After uploading a CSV, allow administrators to select exactly which fields should be updated.

For example:

- Update Categories.
- Update Tags.
- Update Collections.
- Update Captions.
- Update Transcripts.
- Update Alternative Text.
- Update Editorial Descriptions.
- Update Excerpts.
- Update Author Attribution.
- Update Editor's Choice.
- Update Caption Display Preferences.

Only enable fields that are present in the uploaded CSV.

For the Editorial Categorization workflow, administrators should be able to update categories and tags without touching any other comic metadata.

All unselected fields must remain unchanged.

## 6. Taxonomy import behavior

Provide independently configurable import modes for categories, tags and collections.

### Append

Add imported taxonomy terms to existing assignments.

Do not remove existing terms.

### Replace

Replace existing assignments with the imported taxonomy terms.

Require explicit confirmation when existing terms will be removed.

### Fill missing only

Populate taxonomy assignments only when the comic currently has no assigned terms for that taxonomy.

### Ignore

Do not modify the taxonomy.

Default to Append for categories, tags and collections.

### Missing taxonomy terms

When an imported taxonomy term does not already exist, allow administrators to choose between:

- Automatically create the missing term.
- Skip the missing term.
- Map the imported term to an existing term.
- Reject the affected record.

Default to requiring administrator approval before creating new terms.

Display all proposed new taxonomy terms before executing the import.

### Duplicate prevention

Normalize taxonomy names for comparison.

Account for:

- Capitalization differences.
- Leading and trailing whitespace.
- Duplicate separators.
- Exact duplicate terms.
- Existing term slugs.

Do not automatically merge semantically similar but distinct terms.

For example, flag AI and Artificial Intelligence as potential duplicates for administrator review rather than silently merging them.

Preserve existing taxonomy relationships.

## 7. Empty field handling

Empty values must never accidentally erase existing content.

Provide two explicit behaviors:

**Ignore empty values — Default**

If an imported field is blank, preserve the existing value.

**Clear existing values**

An administrator may explicitly enable this behavior for selected fields.

Clearly identify all proposed removals in the import preview.

Distinguish between an absent CSV column and a present but empty value.

An absent column must never modify existing data.

## 8. Import workflow

Implement a guided, multi-step import process.

### Step 1: Upload

Upload a CSV file.

Validate:

- File type.
- File size.
- Encoding.
- Column headers.
- CSV structure.
- Required comic ID column.

Provide a downloadable sample import file.

### Step 2: Map columns

Automatically recognize standard Comic Calendar CSV headers.

Allow administrators to manually map unfamiliar column headers to supported fields.

For example:

- ID → comic_id
- Comic Categories → categories
- Punchline → caption

Allow unsupported columns to be ignored.

### Step 3: Configure updates

Select:

- Fields to update.
- Taxonomy import behavior.
- Missing-term behavior.
- Empty-field behavior.
- Conflict-handling preferences.

### Step 4: Preview changes

Perform a complete dry run without modifying the database.

Display:

- Total records.
- Valid records.
- Invalid records.
- Unchanged records.
- Records with proposed changes.
- Proposed taxonomy assignments.
- Proposed new categories.
- Proposed new tags.
- Proposed new collections.
- Fields that would be overwritten.
- Fields that would be cleared.
- Errors and warnings.

Provide a detailed comic-by-comic comparison.

Example:

| Comic | Field | Existing value | Proposed value |
|---|---|---|---|
| Extracting Financial Advice | Categories | Uncategorized | Accounting & Finance |
| Extracting Financial Advice | Tags | None | CFO, Dentist, Accrual Accounting |
| CookedBooks | Categories | Accounting & Finance | Accounting & Finance, Puns & Wordplay |

Allow administrators to filter the preview to show only changed records, warnings or errors.

Allow individual records to be excluded from the import.

Provide a downloadable dry-run report.

### Step 5: Confirm and execute

Require explicit administrator confirmation before applying changes.

Revalidate permissions, input data and affected records before execution.

Do not trust previously submitted preview data without server-side validation.

Process updates in manageable batches.

Display progress and provide meaningful error reporting.

Avoid browser timeouts and excessive server resource usage.

### Step 6: Import results

Display:

- Successfully updated comics.
- Unchanged comics.
- Skipped comics.
- Failed updates.
- Newly created taxonomy terms.
- Removed taxonomy relationships.
- Total fields updated.

Provide a downloadable results report.

## 9. Conflict detection

Use the exported `last_modified` timestamp, where available, to identify comics that may have changed since the export.

If a comic has been modified after the export, flag the record during preview.

Allow administrators to:

- Skip conflicting records.
- Review conflicts individually.
- Explicitly proceed with the imported values.

Default to skipping unresolved conflicts.

Because WordPress taxonomy and metadata changes may not always update the post modification timestamp, consider including a field-level metadata fingerprint in exports.

Use this fingerprint to improve conflict detection for editorial metadata.

Revalidate the affected fields immediately before applying each update.

Never silently overwrite editorial changes made after an import preview.

## 10. Import history and rollback

Maintain an import history under Comics > Tools > Import History.

For each completed import, record:

- Import date and time.
- Administrator who initiated the import.
- Original filename.
- Import configuration.
- Number of affected comics.
- Successful updates.
- Failed updates.
- Created taxonomy terms.
- Previous values of modified fields.
- Applied values.
- Import status.

Generate a pre-import backup of all fields that will be modified.

Provide an option to download this backup as a CSV.

Where technically practical, provide a Roll Back Import action.

Rollback must:

- Restore only fields modified by that import.
- Restore previous taxonomy assignments.
- Preserve unrelated changes.
- Detect subsequent edits.
- Warn administrators before overwriting later changes.
- Avoid deleting taxonomy terms that have subsequently been assigned elsewhere.
- Be protected by appropriate capability checks and confirmation.

If an automatic rollback cannot safely restore a field, report the conflict and allow manual recovery.

Provide configurable retention limits for import history and backups.

Do not retain uploaded files indefinitely.

## 11. Taxonomy management

Add a Taxonomy Management tab.

This should supplement native WordPress taxonomy management rather than unnecessarily duplicate it.

Display:

- Comic categories and assigned comic counts.
- Comic tags and assigned comic counts.
- Curated collections and assigned comic counts.
- Unused taxonomy terms.
- Potential duplicate terms.
- Comics without categories.
- Comics without tags.
- Comics without collections.

Provide appropriate administrative actions for:

- Creating terms.
- Renaming terms.
- Merging selected terms.
- Removing unused terms.
- Bulk assigning terms.
- Exporting the taxonomy dictionary.

Require previews and confirmation for destructive operations.

When merging terms, preserve all associated comic relationships.

Do not remove existing terms automatically.

### Taxonomy dictionary export

Allow administrators to export the approved editorial taxonomy as a separate CSV.

Include:

- Taxonomy type.
- Term ID.
- Term name.
- Slug.
- Description.
- Parent term, if applicable.
- Assigned comic count.

This will allow external editorial tools to reuse existing categories and tags rather than inventing unnecessary alternatives.

## 12. Optional suggested starter categories

Provide an optional administrator-controlled starter taxonomy.

Do not automatically install these categories.

Suggested finance and business categories include:

- Accounting & Finance
- Artificial Intelligence
- Corporate Life
- Management & Leadership
- Job Search & Networking
- Excel & Technology
- Economics & Markets
- Puns & Wordplay
- Holidays & Special Occasions

These categories are appropriate for Cents of Humor and similar financial publications.

Allow other publishers to define their own taxonomy.

Do not hardcode finance-specific categories into the plugin's core functionality.

## 13. AI-assisted editorial workflow

The export and import system should support external editorial analysis without requiring direct access to WordPress.

The intended workflow is:

1. Administrator exports the comic library.
2. Administrator optionally exports comic artwork.
3. Administrator exports the existing taxonomy dictionary.
4. External editorial tools review the artwork, captions and titles.
5. Appropriate categories and tags are assigned.
6. Searchable captions and accessibility metadata are prepared where necessary.
7. An updated CSV is returned.
8. Administrator uploads the CSV.
9. Administrator reviews proposed changes.
10. Approved changes are applied in bulk.

Do not introduce an AI API, external AI subscription or automated AI categorization service into Comic Calendar itself.

The plugin should remain independent of any particular AI platform.

### Sample editorial import CSV

Provide a sample file using the following structure:

```csv
comic_id,title,categories,tags,caption
123,Extracting Financial Advice,Accounting & Finance,CFO | Dentist | Accrual Accounting,"At what point would you recommend transitioning from cash-basis to accrual accounting?"
124,CookedBooks,Accounting & Finance | Puns & Wordplay,QuickBooks | Accounting Software | Profitability,"We switched from QuickBooks to CookedBooks, and profitability improved almost immediately."
```

These IDs are illustrative examples only.

Never insert sample records into the production library.

The importer should also accept a minimal CSV containing only:

```csv
comic_id,categories,tags
```

## 14. Security

Follow WordPress security and coding standards.

Implement:

- Appropriate capability checks.
- Per-comic editing permission checks.
- Nonce verification.
- Secure file upload handling.
- File type and size validation.
- CSV header validation.
- Input sanitization.
- Output escaping.
- Prepared database queries where required.
- Protection against spreadsheet formula injection.
- Safe handling of temporary files.
- Protection against unauthorized export access.
- Protection against cross-site request forgery.
- Protection against path traversal in ZIP filenames.
- Secure handling of import history and backups.

Do not store temporary CSV files, ZIP archives or backups in publicly accessible directories without access protection.

Do not expose draft, private or password-protected comic information to unauthorized users.

When exporting images, use existing authorized media attachments rather than fetching arbitrary URLs supplied by users.

Do not require external services.

Ensure compatibility with the plugin's existing minimum WordPress and PHP requirements unless a necessary change is documented.

## 15. Performance and scalability

The system must support libraries containing thousands of comics.

Avoid loading every comic and full-resolution image into memory simultaneously.

Use:

- Batched database queries.
- Streaming CSV generation where practical.
- Memory-efficient ZIP creation.
- Batched import processing.
- Resumable processing where practical.
- Targeted cache invalidation.
- WordPress-native APIs.

Prevent concurrent imports from modifying the same comic metadata without appropriate safeguards.

Provide meaningful handling for interrupted imports.

Ensure interrupted or repeated imports do not create duplicate taxonomy assignments or duplicate terms.

Avoid unnecessarily invalidating unrelated WordPress caches.

## 16. Backward compatibility

Preserve all existing Comic Calendar functionality.

Do not modify existing comic IDs, images, publication dates, URLs or SEO metadata.

Do not introduce duplicate custom post types, taxonomies or featured comic fields.

Reuse the existing `cc_comic` post type and `cc_featured` metadata.

Reuse the category, tag and collection taxonomies introduced in Comic Calendar 3.0.

Ensure imported metadata is immediately reflected in:

- Gallery filters.
- Comic search.
- Editor's Picks.
- Curated collections.
- Related comics.
- Calendar views.
- Widgets.
- Individual comic pages.

The new tools must not change the public-facing presentation or appearance settings.

## 17. Testing requirements

Test:

- Complete library exports.
- Selective exports.
- Filtered exports.
- CSV files containing Unicode.
- Captions containing quotation marks and commas.
- Multiline captions.
- Multiple taxonomy values.
- ZIP artwork exports.
- Missing artwork.
- Large artwork files.
- Large comic libraries.
- Excel compatibility.
- Google Sheets compatibility.
- Export and reimport without changes.
- Minimal CSV imports.
- Custom column mapping.
- Append mode.
- Replace mode.
- Fill missing only mode.
- Empty-field preservation.
- Explicit field clearing.
- Missing taxonomy terms.
- Duplicate taxonomy terms.
- Duplicate comic IDs.
- Invalid comic IDs.
- Protected field handling.
- Import previews.
- Selective record exclusion.
- Conflict detection.
- Import history.
- Interrupted imports.
- Concurrent updates.
- Rollback.
- Unauthorized access attempts.
- Spreadsheet formula injection.
- Temporary file cleanup.
- Search and gallery updates after importing.

Verify that the import preview accurately reflects the changes ultimately applied.

Run available PHP syntax checks, automated tests and WordPress coding-standard checks.

Document any tests that could not be performed.

## 18. Documentation

Update the plugin documentation with:

- Export instructions.
- Import instructions.
- CSV column definitions.
- Supported import fields.
- Protected fields.
- Taxonomy separator conventions.
- Taxonomy import modes.
- Empty-field behavior.
- Conflict detection.
- Artwork export instructions.
- Import history.
- Backup and rollback instructions.
- Sample CSV files.
- AI-assisted editorial workflow examples.
- Security considerations.
- Known limitations.

Include an example demonstrating how to categorize an entire existing comic library without modifying its artwork, titles, publication dates or URLs.

## 19. GitHub development requirements

Review the current Comic Calendar 3.0 development status before starting.

Integrate this feature into the existing development workflow.

If a Comic Calendar 3.0 development branch already exists, use that branch or create an appropriately scoped feature branch from it.

Suggested feature branch:

`feature/comic-library-import-export`

Add this specification to:

`docs/SPECIFICATION-IMPORT-EXPORT.md`

Update the primary Comic Calendar 3.0 specification to reference this feature.

Make logical, documented commits.

Do not overwrite unrelated changes.

Do not merge directly into the main branch without approval.

Do not deploy to the production website.

Provide an updated installable WordPress plugin ZIP upon completion, where the environment supports packaging.

## 20. Acceptance criteria

This feature is complete when an administrator can:

1. Export the entire comic library as a CSV.
2. Optionally export the corresponding comic artwork in a ZIP.
3. Export the existing taxonomy dictionary.
4. Categorize and tag comics externally.
5. Import a CSV containing comic IDs, categories and tags.
6. Preview every proposed change.
7. Approve or reject newly proposed taxonomy terms.
8. Select which fields and records to update.
9. Apply the approved changes in bulk.
10. Review the results.
11. Recover previous metadata if necessary.

Existing comic artwork, titles, publication dates, URLs, SEO settings and unrelated metadata must remain unchanged unless explicitly selected and supported by the importer.

The entire process must be safe, repeatable and suitable for nontechnical WordPress administrators.

## Final objective

Comic Calendar should provide publishers with a complete editorial workflow, including publishing, organizing, discovering and maintaining large comic libraries.

Bulk editorial management should eliminate the need to manually edit hundreds of individual comic posts.

The system should be flexible enough to support spreadsheet-based workflows, professional editorial teams and AI-assisted content management without sacrificing data integrity or editorial control.

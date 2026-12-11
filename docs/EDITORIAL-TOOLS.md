# Bulk editorial management

Open **Comics → Tools** as a WordPress administrator. The tools use the current site’s records and timezone. Each comic is checked individually for read and edit permission.

## Export

On **Export Comics**, choose Complete Library, Editorial Categorization, Accessibility Review, Metadata Review, or Custom Export. Comic ID is always included. Combine the status, date, year, taxonomy, Editor’s Choice, missing metadata, and comic ID filters as needed. **Count matches** previews the scope. **Download export** downloads the CSV with those filters. All Comics covers published, draft, pending, scheduled, and private comics the current account can edit. Trash and automatic drafts are excluded.

For offline artwork review, choose a ZIP size. **Large** is the first artwork option and is suitable for reading most embedded captions. Thumbnail and Medium use existing WordPress derivatives, falling back to an already small local original where appropriate. Original includes the original local upload when available. The ZIP includes the CSV, an `images/` folder, a README and `artwork-manifest.csv`. The CSV’s `artwork_file` is relative to the archive. The manifest marks unavailable artwork as missing. Remote-only media is listed as missing. ZIP exporting requires the PHP ZIP extension and temporary disk space. The size estimate covers the files before compression.

Use **Taxonomy Management → Download taxonomy dictionary CSV** to share approved term names, slugs, descriptions, parent IDs, and assigned comic counts.

### CSV columns

| Column | Meaning | Editable through import |
| --- | --- | --- |
| `comic_id` | WordPress comic post ID and required identifier | No |
| `title`, `slug`, `status` | Stored title, slug, and WordPress status | No |
| `publication_date`, `publication_time` | Original local publication date and time | No |
| `image_url`, `thumbnail_url`, `image_attachment_id` | Artwork URLs and WordPress attachment ID | No |
| `comic_url`, `artwork_file` | Canonical comic link and optional relative ZIP path | No |
| `caption`, `transcript` | Plain-text caption and accessible transcript | Yes |
| `image_alt_text` | Featured attachment’s alternative text | Yes. Shared attachments use the same alt text. |
| `description`, `excerpt` | WordPress comic content and excerpt. Safe editorial HTML is supported. | Yes |
| `author` | Stored per-comic byline | Yes |
| `categories`, `tags`, `collections` | Existing taxonomy names separated by pipes | Yes |
| `editors_choice` | Featured designation, represented by 1 or 0 | Yes |
| `caption_display` | `inherit`, `show`, or `hide` | Yes |
| `reader_favorites_count` | Laugh reactions, including earlier appreciation votes | No |
| `last_modified` | ISO 8601 WordPress modification timestamp | No. Used for conflict detection. |
| `metadata_fingerprint` | Hash of editable values and artwork association | No. Used for conflict detection. |

CSV is UTF-8 with a BOM for Excel. Fields containing commas, line breaks or quotation marks use standard CSV quoting. Keep the ID column as whole numbers. Other identifiers and dates can be treated as text when importing into a spreadsheet. Formula-like values receive a leading apostrophe on export. An existing leading apostrophe is doubled. Comic Calendar removes this protection when it imports the CSV, so preserve these prefixes if your spreadsheet displays or rewrites them.

Taxonomy values have the form `Accounting & Finance | Puns & Wordplay`. Escape a literal pipe as `\|` and a literal backslash as `\\`. Names are matched without regard to case and spacing. Exact existing slugs are also accepted. The tools flag possible duplicates such as acronyms without merging them.

## Import

1. Upload a UTF-8 **.csv** from **Import Comics**. Use the [sample](samples/editorial-import.csv) as a template. Its IDs are examples. A file with just the three headers `comic_id,categories,tags` also works.
2. Map the ID column and any editable columns. Standard export headers map automatically. Alternate headers can be mapped manually. Tick only the fields you want to update. Protected fields such as titles, dates, slugs, status, image assignments, URLs, and reaction counts stay out of the import.
3. Choose taxonomy and blank-value behavior. **Append** adds terms and preserves current assignments. **Replace** substitutes the proposed assignments and needs confirmation before removing any existing ones. **Fill missing only** applies when there are no current assignments. **Ignore** skips the taxonomy. For unfamiliar terms, approve new terms individually, skip them, supply mappings, or reject affected records. Mappings use one `Incoming name = existing-slug-or-ID` line at a time.
4. Build the dry-run preview. The table shows the current and proposed values along with warnings. Use the filters to find changes and errors. Save exclusions and approvals for each page before navigating away. Unselected fields and missing columns are left alone. Blank values are ignored unless **Clear** is enabled for that field. Review the proposed backup CSV before applying.
5. Approve new terms as needed and confirm the import. An unapproved required term skips its record. Batches can run automatically while the page is open. Pause automatic processing or resume the job from **Import History**.
6. Review the results and download the CSV report and backup. The results list partial failures and skipped records. Fix those records and prepare a fresh preview before trying them again.

A complete export includes a modification timestamp and a fingerprint. Keep both in the edited CSV to catch changes made after the export, including taxonomy and metadata edits that leave the WordPress timestamp unchanged. An export conflict can be approved individually. Any change detected between preview and execution causes a skip and requires a fresh preview. Duplicate IDs block every occurrence. The importer updates existing comics only.

## Backup and rollback

Each import retains its source filename, administrator, settings, status, and the previous and applied values. Download its backup from **Import History**. The backup is a field-by-field journal, with the old IDs for taxonomy assignments. For manual recovery, copy the desired previous values into a new CSV with the corresponding editable column names and run another dry run.

Confirm **Start rollback** to restore fields that still match the applied values. Later edits are kept and listed as conflicts. A term created during import remains available after rollback, even if it becomes unused. Remove unused terms through the taxonomy screen after reviewing their relationships. If an import stops abruptly after attempting some fields, resume the job to record the interruption and use the backup or rollback for recovery.

History retains 20 completed jobs for up to 30 days by default. Adjust both limits under Import History. The daily WordPress cleanup also removes unconfirmed uploads left inactive for 24 hours. Uploaded files are parsed from temporary storage, and staged rows are stored in site-scoped database tables. On completion the staged input cells are discarded, with the editorial journal retained for recovery. Keep any longer-term backup offline.

## Review the entire library with an external editorial tool

1. Export **Editorial Categorization** and, if needed, the large-artwork ZIP. Also export the taxonomy dictionary.
2. Ask the reviewer to keep each `comic_id`, reuse approved terms from the dictionary, and return `comic_id,categories,tags`. Keep `last_modified` and `metadata_fingerprint` too if you included them through Custom Export.
3. Map the three columns and select only Categories and Tags. Use Append, review unfamiliar terms, and download the dry run before confirming.
4. Check the resulting Gallery filters and download the import report. The comic artwork, titles, publication dates, and URLs are preserved throughout the process.

Use standard WordPress term screens to create and rename terms. The Tools taxonomy tab adds assignment counts, unassigned counts, possible duplicates, previewed bulk assignments, merge into an existing term, and unused-term removal. Merge assigns the destination before removing the sources. Category suggestions are available as an [optional list](samples/starter-categories.txt), with a preview before creation.

## Limits and security

- CSV uploads are limited to 16 MiB, 15,000 records, 100 columns, and 256 KiB per logical record. Split larger files by ID or date range and review each batch separately.
- Records with permissions or metadata conflicts are reported. Editorial batches cooperate through a site-scoped database lock. A standard WordPress editor or another plugin may write directly outside that lock, so avoid simultaneous edits to the same comics during a batch.
- Artwork archives are generated from authorized local Media Library files in system temporary storage. Large ZIP downloads still depend on the web server’s request timeout and available disk space. Split artwork downloads by year if the host’s limits require it.
- ZIP entries are sanitized and confined to the `images/` folder. Import forms and reports require permissions and WordPress nonces. The workflow requires no external services.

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

Taxonomy values have the form `Accounting & Finance | Puns & Wordplay`. Escape a literal pipe as `\|` and a literal backslash as `\\`. Names are matched without regard to case and spacing. The CSV can use either `Accounting & Finance` or `Accounting &amp; Finance` for the same term. Exact existing slugs are also accepted. The tools flag possible duplicates such as acronyms without merging them.

## Import

1. Choose a UTF-8 **.csv** in **Import Comics** and click **Preview CSV**. Standard headers map automatically. Include the editable columns you want to import. The [sample](samples/editorial-import.csv) uses example IDs. A file with just `comic_id,categories,tags` also works.
2. Review the proposed values, new terms, and warnings. The preview and its downloadable CSV show the changes across all records. If you need to revise the data, edit your spreadsheet and choose **Upload a revised CSV**.
3. Select **Approve and import** once for the entire preview. It includes the new terms and any changes to assignments shown there. Batches run while the page stays open, and you can resume from **Import History**. The results and backup are available to download.

By default, blank cells keep existing values and taxonomy values add to existing assignments. Use **Import options** before uploading or **Advanced import options** on the preview if you need custom mappings, to clear fields, or to replace assignments. For term mappings, enter one `Incoming name = existing-slug-or-ID` line at a time. The importer updates existing comics only. Titles, dates, slugs, status, image assignments, URLs, and reaction counts are protected.

Keep the export timestamp and fingerprint if you want the preview to flag rows changed since export. Review those warnings before approval or use the advanced option to skip them. Comics changed after the preview are skipped. Duplicate IDs block every occurrence.

## Backup and rollback

Each import retains its source filename, administrator, settings, status, and the previous and applied values. Download its backup from **Import History**. The backup is a field-by-field journal, with the old IDs for taxonomy assignments. For manual recovery, copy the desired previous values into a new CSV with the corresponding editable column names and run another dry run.

Confirm **Start rollback** to restore fields that still match the applied values. Later edits are kept and listed as conflicts. A term created during import remains available after rollback, even if it becomes unused. Remove unused terms through the taxonomy screen after reviewing their relationships. If an import stops abruptly after attempting some fields, resume the job to record the interruption and use the backup or rollback for recovery.

History retains 20 completed jobs for up to 30 days by default. Adjust both limits under Import History. The daily WordPress cleanup also removes unconfirmed uploads left inactive for 24 hours. Uploaded files are parsed from temporary storage, and staged rows are stored in site-scoped database tables. On completion the staged input cells are discarded, with the editorial journal retained for recovery. Keep any longer-term backup offline.

## Review the entire library with an external editorial tool

1. Export **Editorial Categorization** and, if needed, the large-artwork ZIP. Also export the taxonomy dictionary.
2. Ask the reviewer to keep each `comic_id`, reuse approved terms from the dictionary, and return `comic_id,categories,tags`. Keep `last_modified` and `metadata_fingerprint` too if you included them through Custom Export.
3. Upload the three-column CSV and select **Preview CSV**. Review unfamiliar terms and select **Approve and import**. By default these taxonomy assignments are added to the existing ones.
4. Check the resulting Gallery filters and download the import report. The comic artwork, titles, publication dates, and URLs are preserved throughout the process.

Use standard WordPress term screens to create and rename terms. The Tools taxonomy tab adds assignment counts, unassigned counts, possible duplicates, previewed bulk assignments, merge into an existing term, and unused-term removal. Merge assigns the destination before removing the sources. Category suggestions are available as an [optional list](samples/starter-categories.txt), with a preview before creation.

## Limits and security

- CSV uploads are limited to 16 MiB, 15,000 records, 100 columns, and 256 KiB per logical record. Split larger files by ID or date range and review each batch separately.
- Records with permissions or metadata conflicts are reported. Editorial batches cooperate through a site-scoped database lock. A standard WordPress editor or another plugin may write directly outside that lock, so avoid simultaneous edits to the same comics during a batch.
- Artwork archives are generated from authorized local Media Library files in system temporary storage. Large ZIP downloads still depend on the web server’s request timeout and available disk space. Split artwork downloads by year if the host’s limits require it.
- ZIP entries are sanitized and confined to the `images/` folder. Import forms and reports require permissions and WordPress nonces. The workflow requires no external services.

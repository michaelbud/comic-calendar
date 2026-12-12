# Administrator guide

## Set up the library

Choose a published page under **Comics → Settings → General → Comic display page**. Put `[comic_calendar]` on that page. The page’s URL is the base for individual comics. Preserve its slug and parent if the site already has shared comic links.

Enable **the editorial library** in General to add Latest Comic, Gallery and Calendar to plain shortcodes. Change tab and comic navigation labels here. Latest Comic is the default view when the library is enabled. An individual comic URL opens that comic regardless of the landing view. The masthead and subtitle are optional. Leave the masthead blank if the page template already displays the heading you want.

For a wider layout, select the theme’s full-width page template in the page editor or Site Editor. Comic Calendar uses the available content width and inherits the theme’s font by default.

## Appearance

Go to **Comics → Settings → Appearance**. Select a preset, review the calendar preview, and save.

| Preset | Calendar and library |
| --- | --- |
| Classic Comic Calendar | Red month titles, a green outline for today in the library, and the original selected-day colors. The explicit legacy monthly layout retains its dark month heading. |
| Monochrome Editorial | Neutral interface surfaces, black titles and current-date highlights, and white highlight text. |
| Custom | Individually editable colors. Changing a preset color identifies the saved palette as Custom. |

Calendar colors distinguish today, the selected date and dates with comics. Outlines, underlines and the calendar key distinguish states when colors match. Featured dates carry a star. Past dates without a comic can display the original missed-comic face. Future dates show a gray smiley. Under Calendar, enable **Show scheduled comic dates on the public Calendar** to show muted day numbers for upcoming scheduled comics. Readers see the date only. The comic becomes clickable after it is published.

The color pickers include a separate Reset per field. **Reset to defaults** restores Classic colors, typography and spacing. Color warnings report text pairs below 4.5:1 against the configured background. If the background inherits from the theme, preview the colors on the actual page and check contrast there.

Set maximum artwork width, desktop Gallery columns, Gallery and calendar spacing, section spacing, navigation alignment and theme font inheritance under Appearance. Gallery and Calendar change columns in narrow content areas. Uploaded art always keeps its colors and proportions.

## Publish comics

Use the native title, featured image, publication date, post body and excerpt. Give the artwork concise alternative text in the Media Library.

- **Caption or punchline** holds the wording that readers see in the art. It remains searchable with any visibility setting. Enable the global caption setting for work with separate captions or set a per-comic Show or Hide override.
- **Transcript** describes the action and includes dialogue in reading order. Readers can open it under the comic.
- **Editorial description** uses the excerpt or post body. The Comic display tab controls whether it appears.
- **Comic author attribution** uses the full byline from the comic, with the General setting as its fallback. Show or hide the byline under Comic display.

Use the star in **Comics → All Comics** or the comic editor to mark Editor’s Choice. Select several comics and use **Mark as featured** or **Remove featured status** to update them together. The star adds or removes the comic from Editor’s Picks. Existing stars are carried into the collection on upgrade. Rename it under **Comics → Comic Collections** and set the featured designation under Discovery.

Manage categories, tags and collections from the Comics menu. To add a category or collection to several comics, select them in All Comics and use the native **Edit** bulk action. Filter the list by taxonomy or featured state. Use **Screen Options** to show or hide columns.

Publishers who want the specification’s suggested starter categories can enter Accounting & Finance, Artificial Intelligence, Corporate Life, Management & Leadership, Job Search & Networking, Excel & Technology, Economics & Markets, Puns & Wordplay, or Holidays & Special Occasions. Each term is optional and editable. Comic Calendar sets up the taxonomy without creating terms or assigning comics.

## Configure discovery

- **Gallery** controls page size and default sort and displays optional dates, the result count and artwork enlargement. Turn off individual search and filter controls as needed. Readers can share filtered URLs.
- **Calendar** controls the missed-comic face and the calendar key. The library shows a full year, with arrows to browse other years.
- **Curated collections** require **Enable public curated collections** in Discovery. Create a collection under **Comics → Comic Collections**, enter its description, choose an optional cover and set visibility to Published when ready. The edit screen supplies its Gallery URL. Published collections with public comics appear in the Gallery’s Collections filter. Editor’s Picks comes first when enabled, followed by featured collections. To set a reading order, enter comma-separated comic IDs. Remaining assigned comics use reverse publication order.
- **From the Archives** defaults to comics at least 90 days old and rotates daily using the site’s timezone. Change the age and cadence in Discovery, or restrict the pool by category slug, public collection slug or featured status.
- **Related comics** use shared categories, tags and public collections. Set the heading, count, thumbnail display and date display under Comic display.
- **Sharing** is configured under Comic display. Enable the individual LinkedIn, Facebook, email, Copy Link and device share controls. Enabled options appear in the Share menu beside the reactions. Copy Link can also appear when reactions are enabled and other sharing options are off. The lightbox can show the full set of enabled sharing controls.

## Reader appreciation

Enable **Reader Favorites** under Discovery to show emoji reactions below each comic. Readers can choose, change, or clear one anonymous reaction per comic. Enable **Show public reaction counts** to display each total beneath its emoji. Laugh reactions, including existing Made Me Laugh votes, drive the Reader Favorites Gallery sort and filter.

Under **Comics → Reader Appreciation**, administrators can review the count for each reaction and confirm a reset for an individual comic. The All Comics screen can sort by laugh count. Turning off the feature keeps the recorded reactions. [Storage, rate limiting, and privacy](ARCHITECTURE.md)

## Bulk editorial management

Open **Comics → Tools** to export comics or artwork, preview and apply a metadata CSV, manage the taxonomy, and recover from the import history. [Editorial tools guide](EDITORIAL-TOOLS.md)

## Books and editorial content

Enable **Book promotion** in Additional content. In **Comics → Books**, create entries with a title, short description, featured cover, purchase link and button label. Publication date is optional. Use the native Order field to arrange the titles, with lower values first.

The Additional content tab also supports copyright, attribution, disclaimer and external link sections. Use the fields for optional headings, text, images and links. A section appears when it has text, an image or a destination. The editor accepts safe WordPress HTML.

Use shortcodes to place discovery features or books elsewhere on the site. [Shortcodes and widgets](SHORTCODES-AND-WIDGETS.md)

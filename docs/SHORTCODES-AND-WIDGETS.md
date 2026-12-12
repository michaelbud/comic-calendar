# Shortcodes and widgets

## Library and calendars

| Shortcode | Behavior |
| --- | --- |
| `[comic_calendar]` | The existing monthly calendar by default. Uses the three-view library when enabled under Comics → Settings → General. |
| `[comic_calendar view="library"]` | The configured library regardless of the site-wide opt-in setting. |
| `[comic_calendar view="month"]` | The legacy monthly layout and original month query parameter. |
| `[comic_calendar view="year"]` | The legacy annual layout with twelve months and year paging. |
| `[comic_latest]` | The newest public comic with chronological navigation and enabled reader features. |

Choose the primary display page under **Comics → Settings**. Individual comics link to that page’s original numeric URL. Sites with plain permalinks use `?page_id=PAGE_ID&cc_comic_id=COMIC_ID`. The display page also accepts legacy `?comic=COMIC_ID`, monthly `?cc_month=YYYY-MM`, and annual `?cc_year=YYYY` links.

## Galleries and collections

| Shortcode | Supported attributes |
| --- | --- |
| `[comic_gallery]` | `count`, `category`, `tag`, `collection`, `featured`, `sort`, `year`, `dates`, `enlarge`, `filters`, `instance` |
| `[comic_editors_picks]` | The Gallery attributes above with `featured` set to `1` |
| `[comic_collection slug="example-collection"]` | `slug` plus the Gallery attributes above. The supplied slug determines the collection. |

- Use term slugs for `category`, `tag`, `collection`, and `slug`. Collections must be published and enabled in Discovery.
- `count` sets the page size from 1 to 100. When omitted, the Gallery setting applies.
- `sort` accepts `newest`, `oldest`, `title`, `curated` for a collection with manual order, and `favorites` when enabled.
- `year` restricts the publication year. `featured="1"` selects Editor’s Choice comics.
- Use `dates="1"` or `"0"` to override Gallery date visibility. Use `enlarge="1"` or `"0"` to override its artwork links. Enlargement requires the lightbox setting.
- Use `filters="0"` to hide the form. `instance` is a short, unique label for the shortcode’s URL filter state. For stable shared links, give each standalone Gallery a distinct instance. Comic Calendar assigns one when omitted.

For example, `[comic_gallery instance="finance" category="finance" count="12" sort="oldest"]` places a paginated Gallery for one category. Adjacent Gallery shortcodes keep their own filter state when forms submit.

## Other discovery and books

| Shortcode | Supported attributes |
| --- | --- |
| `[comic_random]` | `count` from 1 to 12, `category`, `tag`, `collection`, `title`, and `dates` |
| `[comic_from_archives]` | `count` from 1 to 12, `title`, `age` in days, `category`, `collection`, and `featured="1"` |
| `[comic_reader_favorites]` | `count` from 1 to 24, `title`, and `dates`. Shows comics with recorded appreciation. |
| `[comic_books]` | `count` from 1 to 100, or omit it to include all books. `title` overrides the section heading. |

Archive and favorite shortcodes require their features to be enabled. Book promotion must also be enabled. A date override of `"0"` hides the date. The Archive shortcode supplements the Discovery restrictions. Comma-separated category and collection slugs in those restrictions allow multiple eligible terms.

## The Random Comic widget

Add **Random Comic** in a widget area or use the theme’s Legacy Widget block. The widget supports Latest, Random, Star, From the Archives, Reader Favorites, Comic Category, Comic Tag and Curated Collection. For a taxonomy mode, enter the term slug. The count supports 1–10 comics and the spacing is measured in pixels.

Earlier instances retain the saved title, random/latest/star selection, count and spacing. Thumbnails open the individual comic URL. Random and Star widgets pick a comic when the page is rendered. A cached page keeps that pick until its HTML is refreshed. Archive, favorites and collection modes respect their Discovery settings. [Administrator guide](ADMINISTRATOR.md)

# Comic Calendar

Comic Calendar is a WordPress plugin for publishing and browsing editorial cartoons. It keeps each comic at a stable URL and brings Latest Comic, Gallery, and Calendar together in an optional editorial library.

Version 3.0.1 is the publisher review build.

## Requirements

WordPress 5.8 or later and PHP 7.4 or later. Licensed under GPLv3.

## Set up Comic Calendar

1. Install and activate the Comic Calendar ZIP from **Plugins → Add New → Upload Plugin**.
2. Create a WordPress page containing `[comic_calendar]`. Select it in **Comics → Settings → General → Comic display page**.
3. Under **Comics → Add New**, enter a title, set a featured image, and publish the comic. WordPress supplies its publication date.
4. To enable the three-view library, select **Enable the editorial library** in General. Choose the Classic or Monochrome preset under **Appearance**. The default library view is Latest Comic.
5. Use **Gallery**, **Calendar**, **Comic display**, and **Discovery** to configure the controls readers can use. Book promotion and reader appreciation are independently enabled.

On an existing site, back up the database and the 2.5.2 plugin directory before replacing the plugin. Existing monthly and annual shortcodes, widgets, comics and numeric URLs remain compatible. [Installation, upgrade and rollback](docs/UPGRADE.md)

## Documentation

- Configure appearance, calendar states, discovery and publishing. [Administrator guide](docs/ADMINISTRATOR.md)
- Export comics and artwork, import reviewed metadata, and manage the taxonomy. [Editorial tools guide](docs/EDITORIAL-TOOLS.md)
- Insert library views, collections and books, or configure the Random Comic widget. [Shortcodes and widgets](docs/SHORTCODES-AND-WIDGETS.md)
- See how URL routing, anonymous votes, caches and upgrade compatibility work. [Architecture and known limitations](docs/ARCHITECTURE.md)
- Review changes and verification. [Changelog](CHANGELOG.md) · [Test results](docs/TESTING.md) · [Implementation tracker](docs/IMPLEMENTATION-TRACKER.md)

## Development

Use a disposable WordPress site for fixtures and automated tests. The test suite supports the minimum WordPress/PHP versions and a current stack. [Test setup and commands](docs/TESTING.md)

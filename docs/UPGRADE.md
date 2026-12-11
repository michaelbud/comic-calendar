# Installation, upgrade and rollback

## Fresh installation

1. Check that the staging site uses WordPress 5.8+ and PHP 7.4+. Upload the ZIP in **Plugins → Add New → Upload Plugin** and activate it.
2. Create a published page with `[comic_calendar]` and select it under **Comics → Settings → General**.
3. Publish a comic with its featured image. Open the display page and one individual comic URL.
4. Enable the editorial library in General to use the three-view experience. Visit Appearance and choose the palette. Configure optional Discovery and Additional content features as needed.

## Upgrade from 2.5.2

1. Back up the WordPress database and existing `wp-content/plugins/comic-calendar` directory. Rehearse the upgrade on a staging copy first.
2. Replace the existing plugin with the ZIP, retaining the `comic-calendar` directory name. Use the WordPress replace-current prompt or upload the plugin files through your normal staging process.
3. Visit **Comics → Settings**. Preserve the display page and confirm the existing monthly and annual pages, featured comics, widgets, individual numeric links and sharing previews. If rewrite rules need refreshing, open **Settings → Permalinks** and save.
4. Enable new views and optional features when ready. Clear cached copies of the display page, its view and filter variants, and individual comic pages when changing shared presentation settings.

The upgrade preserves post IDs, images, dates, metadata, settings and widget instances. The plugin creates the two progressive appreciation tables only when Reader Favorites is enabled. Example content is created only by the explicit fixture command on a disposable test site.

## Roll back

1. For a presentation-only rollback, turn off the editorial library under General and select Classic under Appearance. Update any new pages that explicitly use `view="library"` and clear the page cache.
2. For a code rollback, restore the backed-up 2.5.2 directory, keeping the same plugin directory name. Activate it if needed and save **Settings → Permalinks**. Verify existing numeric links, shortcodes and widget instances.
3. New settings, terms and appreciation data can remain in the database for future reactivation. Restore the pre-upgrade database only if you intend to revert the whole staging or production database to that point in time, including changes made after the backup.

Deactivation clears the plugin’s scheduled cleanup and refreshes rewrite state. Uninstall clears plugin-specific cache entries and the cleanup schedule. Comics, attachments, settings, terms, books and appreciation records are retained.

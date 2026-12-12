"""Playwright verification and optional component screenshots for the fixture site."""

import json
import os
from pathlib import Path
import secrets
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright

from integration import BASE, LIBRARY, detail, wp

GALLERY = LIBRARY + "?cc_view=gallery"
CALENDAR = LIBRARY + "?cc_view=calendar&cc_year=2024"
SETTINGS = "/wp-admin/edit.php?post_type=cc_comic&page=cc-settings&tab="


def browser_open(page, path):
    return page.goto(BASE + path, wait_until="domcontentloaded")


def image_ratios(page, selector=".cc-library img"):
    failures = page.locator(selector).evaluate_all("""images => images
        .filter(image => image.complete && image.naturalWidth && image.getBoundingClientRect().height)
        .filter(image => {
            const rect = image.getBoundingClientRect();
            return Math.abs((rect.width / rect.height) / (image.naturalWidth / image.naturalHeight) - 1) > .025;
        })
        .map(image => image.src)""")
    assert not failures, failures


def gallery_artwork_fits_viewport(page, ids):
    page.set_viewport_size({"width": 390, "height": 220})
    browser_open(page, GALLERY)
    frame = page.locator(".cc-gallery-artwork").first
    expect(frame).to_be_visible()
    assert frame.bounding_box()["height"] <= 220
    expect(frame.locator("img")).to_have_css("object-fit", "contain")

    page.set_viewport_size({"width": 1280, "height": 650})
    browser_open(page, detail(ids["latest"]) + "?cc_sort=newest&cc_from_gallery=1")
    image = page.locator(".cc-library-reading figure img")
    image.evaluate("""async image => {
        const artwork = document.createElement('canvas');
        artwork.width = 1122;
        artwork.height = 1402;
        image.removeAttribute('srcset');
        image.setAttribute('width', artwork.width);
        image.setAttribute('height', artwork.height);
        image.src = artwork.toDataURL();
        await image.decode();
    }""")
    for width, height in ((1280, 650), (390, 300)):
        page.set_viewport_size({"width": width, "height": height})
        assert image.bounding_box()["height"] <= height
        image_ratios(page, ".cc-library-reading figure img")


def axe_check(page):
    asset = os.getenv("CC_AXE_JS")
    if not asset:
        return
    page.add_script_tag(path=asset)
    violations = page.evaluate("""async () => (await axe.run(document.querySelector('.cc-library'), {
        runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']}
    })).violations.map(entry => [entry.id, entry.nodes.map(n => n.target)])""")
    assert not violations, violations


def screenshots(page, destination):
    if destination:
        destination.mkdir(parents=True, exist_ok=True)
        for name, route in (
            ("latest-comic", LIBRARY),
            ("gallery", GALLERY + "&cc_gallery_page=1"),
            ("classic-calendar", CALENDAR),
        ):
            browser_open(page, route)
            page.locator(".cc-library").screenshot(path=destination / f"{name}.png", animations="disabled")


def gallery_and_reader(page, ids):
    browser_open(page, GALLERY + "&cc_filter_year=2024")
    triggers = page.locator("[data-cc-lightbox]")
    expect(triggers).to_have_count(2)
    triggers.first.focus()
    page.keyboard.press("Enter")
    modal = page.get_by_role("dialog")
    expect(modal).to_be_visible()
    expect(modal.locator(".cc-lightbox-title")).to_have_text("A Balanced Approach")
    close = modal.get_by_role("button", name="Close enlarged comic")
    expect(close).to_be_focused()
    page.keyboard.press("Shift+Tab")
    expect(modal.get_by_role("button", name="Next comic")).to_be_focused()
    page.keyboard.press("Tab")
    expect(close).to_be_focused()
    page.keyboard.press("ArrowRight")
    expect(modal.locator(".cc-lightbox-title")).to_have_text("The Leap Day Ledger")
    expect(modal.get_by_role("button", name="Next comic")).to_be_disabled()
    expect(modal.get_by_role("link", name="View comic page")).to_have_attribute("href", BASE + detail(ids["leap_one"]))
    page.keyboard.press("Escape")
    expect(modal).to_have_count(0)
    expect(triggers.first).to_be_focused()

    page.locator(".cc-library-tile-link").first.click()
    expect(page.locator(".cc-library-reading h2")).to_have_text("A Balanced Approach")
    gallery = page.get_by_role("navigation", name="Comic library").get_by_role("link", name="Gallery")
    assert "cc_filter_year=2024" in gallery.get_attribute("href")
    page.go_back(wait_until="domcontentloaded")
    expect(page.locator(".cc-library-gallery .cc-library-tile")).to_have_count(2)
    page.go_forward(wait_until="domcontentloaded")
    expect(page.locator(".cc-library-reading h2")).to_have_text("A Balanced Approach")

    browser_open(page, LIBRARY)
    page.locator(".cc-library-reading [data-cc-lightbox]").click()
    page.keyboard.press("ArrowLeft")
    expect(modal.locator(".cc-lightbox-title")).to_have_text("Forecast, with Cloud Cover")
    page.keyboard.press("Escape")
    actions = page.locator(".cc-comic-actions")
    assert actions.locator(".cc-comic-share").count() == 1
    actions.get_by_text("Share", exact=True).press("Enter")
    copy = actions.get_by_role("button", name="Copy Link", exact=True)
    copy.press("Enter")
    expect(actions.get_by_role("status").filter(has_text="Link copied to clipboard.")).to_be_visible()
    assert page.evaluate("navigator.clipboard.readText()") == BASE + detail(ids["latest"])
    reactions = page.get_by_role("group", name="React to this comic")
    expect(reactions.get_by_role("button")).to_have_count(4)
    expect(reactions.locator("[data-cc-vote-count]")).to_have_count(4)
    expect(page.locator(".cc-library-reading figure + .cc-comic-actions + nav")).to_have_count(1)
    vote = reactions.get_by_role("button", name="Laugh", exact=True)
    laughs = vote.locator("[data-cc-vote-count]")
    eyebrow = reactions.get_by_role("button", name="Raised eyebrow")
    eyebrows = eyebrow.locator("[data-cc-vote-count]")
    initial_laughs = int(laughs.inner_text().replace(",", ""))
    initial_eyebrows = int(eyebrows.inner_text().replace(",", ""))
    vote.press("Enter")
    expect(vote).to_have_attribute("aria-pressed", "true")
    expect(laughs).to_have_text(f"{initial_laughs + 1:,}")
    page.reload(wait_until="domcontentloaded")
    expect(vote).to_have_attribute("aria-pressed", "true")
    expect(laughs).to_have_text(f"{initial_laughs + 1:,}")
    eyebrow.click()
    expect(eyebrow).to_have_attribute("aria-pressed", "true")
    expect(vote).to_have_attribute("aria-pressed", "false")
    expect(laughs).to_have_text(f"{initial_laughs:,}")
    expect(eyebrows).to_have_text(f"{initial_eyebrows + 1:,}")
    eyebrow.click()
    expect(eyebrow).to_have_attribute("aria-pressed", "false")
    expect(eyebrows).to_have_text(f"{initial_eyebrows:,}")

    browser_open(page, LIBRARY + "?cc_view=calendar&cc_month=2024-02&cc_calendar_mode=month&cc_selected=" + str(ids["leap_two"]))
    calendar = page.get_by_role("navigation", name="Calendar navigation")
    expect(calendar.get_by_role("link")).to_have_count(2)
    expect(calendar.get_by_role("link", name="Previous year")).to_have_text("←")
    expect(calendar.get_by_role("link", name="Next year")).to_have_text("→")
    expect(calendar.locator(".cc-calendar-period")).to_have_text("2024")
    dates = page.locator(".cc-library-months")
    expect(dates.locator(".cc-library-month")).to_have_count(12)
    starred = dates.get_by_role("link", name="February 29, 2024 — A Balanced Approach — Editor's Choice")
    expect(starred).to_have_text("★")
    expect(starred).to_have_attribute("aria-current", "page")
    expect(dates.get_by_role("link", name="February 29, 2024 — The Leap Day Ledger")).to_have_text("29")
    calendar.get_by_role("link", name="Previous year").click()
    expect(calendar.locator(".cc-calendar-period")).to_have_text("2023")
    calendar.get_by_role("link", name="Next year").click()
    expect(starred).to_have_text("★")

    for width in (1280, 800, 500, 375, 320):
        page.set_viewport_size({"width": width, "height": 850})
        for route in (LIBRARY, GALLERY, CALENDAR):
            browser_open(page, route)
            component = page.locator(".cc-library")
            assert component.evaluate("(node) => node.scrollWidth <= node.clientWidth + 1"), (route, width)
            image_ratios(page)
    page.set_viewport_size({"width": 1180, "height": 900})
    for route in (LIBRARY, GALLERY, CALENDAR):
        browser_open(page, route)
        if route == GALLERY:
            page.get_by_text("Filters & sort", exact=True).press("Enter")
        axe_check(page)


def touch_and_no_script(browser, device):
    mobile = browser.new_context(**device, reduced_motion="reduce")
    page = mobile.new_page()
    browser_open(page, GALLERY + "&cc_filter_year=2024")
    page.locator("[data-cc-lightbox]").first.tap()
    page.locator(".cc-lightbox-artwork").evaluate("""art => {
        const touch = (x) => new Touch({identifier: 1, target: art, clientX: x, clientY: 140});
        art.dispatchEvent(new TouchEvent('touchstart', {touches: [touch(210)]}));
        art.dispatchEvent(new TouchEvent('touchend', {changedTouches: [touch(75)]}));
    }""")
    expect(page.locator(".cc-lightbox-title")).to_have_text("The Leap Day Ledger")
    mobile.close()

    static = browser.new_context(java_script_enabled=False, viewport={"width": 390, "height": 820})
    page = static.new_page()
    browser_open(page, LIBRARY)
    page.get_by_role("navigation", name="Comic library").get_by_role("link", name="Gallery").press("Enter")
    gallery = page.locator(".cc-library-gallery")
    search = gallery.get_by_role("searchbox")
    filters = gallery.get_by_text("Filters & sort", exact=True)
    year = gallery.get_by_label("Year", exact=True)
    expect(year).to_be_hidden()
    search.fill("magnolia")
    search.press("Enter")
    expect(gallery.locator(".cc-library-tile h3")).to_have_text("The Leap Day Ledger")
    assert ".png" in gallery.locator("[data-cc-lightbox]").first.get_attribute("href")

    filters.press("Enter")
    expect(year).to_be_visible()
    year.fill("2024")
    gallery.get_by_label("Sort by", exact=True).select_option("oldest")
    gallery.get_by_role("button", name="Apply filters").press("Enter")
    expect(gallery.locator(".cc-library-tile h3")).to_have_text("The Leap Day Ledger")
    assert "cc_search=magnolia" in page.url and "cc_filter_year=2024" in page.url and "cc_sort=oldest" in page.url
    gallery.get_by_role("link", name="Clear filters").press("Enter")

    collections = gallery.get_by_label("Collections", exact=True)
    expect(collections).to_be_hidden()
    filters.press("Enter")
    expect(year).to_be_visible()
    expect(collections).to_be_visible()
    collections.select_option("test-desk")
    year.fill("2024")
    gallery.get_by_role("button", name="Apply filters").press("Enter")
    assert "cc_collection=test-desk" in page.url
    expect(gallery.get_by_role("heading", name="Published Collection")).to_be_visible()
    gallery.get_by_role("link", name="Remove filter: Published Collection", exact=True).press("Enter")
    assert "cc_collection=" not in page.url and "cc_filter_year=2024" in page.url
    expect(gallery.get_by_role("link", name="Remove filter: 2024", exact=True)).to_be_visible()
    page.get_by_role("navigation", name="Comic library").get_by_role("link", name="Calendar").press("Enter")
    expect(page.locator(".cc-library-month").first).to_be_visible()
    static.close()


def admin(page, ids, destination):
    username = os.environ["CC_TEST_ADMIN"]
    password = os.environ["CC_TEST_PASSWORD"]
    browser_open(page, "/wp-login.php")
    page.locator("#user_login").fill(username)
    page.locator("#user_pass").fill(password)
    page.locator("#wp-submit").click()
    expect(page.locator("#wpadminbar")).to_be_visible()
    browser_open(page, SETTINGS + "appearance")
    expect(page.locator(".wp-color-result").first).to_be_visible()
    page.locator("#cc-preset").select_option("monochrome")
    expect(page.locator("#cc-color-today_bg")).to_have_value("#000000")
    page.locator("#submit").click()
    expect(page.locator("#cc-preset")).to_have_value("monochrome")

    browser_open(page, CALENDAR)
    expect(page.locator(".cc-calendar-period")).to_have_css("color", "rgb(0, 0, 0)")
    axe_check(page)
    if destination:
        page.locator(".cc-library").screenshot(path=destination / "monochrome-calendar.png", animations="disabled")

    browser_open(page, SETTINGS + "appearance")
    page.locator("#cc-color-today_bg").evaluate("""input => {
        input.value = '#FFFFFF';
        input.dispatchEvent(new Event('input', {bubbles: true}));
    }""")
    expect(page.locator("#cc-preset")).to_have_value("custom")
    page.locator("#submit").click()
    expect(page.get_by_text("Today falls below 4.5:1", exact=False)).to_be_visible()
    page.locator('#cc-reset-colors').click()
    expect(page.locator("#cc-color-today_bg")).to_have_value("#2D6A0A")
    page.locator("#submit").click()
    expect(page.locator("#cc-preset")).to_have_value("classic")

    browser_open(page, SETTINGS + "gallery")
    expect(page.locator("#cc-setting-per_page")).to_have_value("2")
    browser_open(page, "/wp-admin/edit.php?post_type=cc_comic&page=cc-appreciation")
    report = page.get_by_role("row").filter(has_text="Forecast, with Cloud Cover")
    expect(report).to_be_visible()
    report.get_by_role("link", name="Reset…").click()
    expect(page.get_by_role("button", name="Confirm reset")).to_be_visible()
    page.get_by_role("link", name="Cancel").click()
    expect(report).to_be_visible()
    report.get_by_role("link", name="Reset…").click()
    page.get_by_role("button", name="Confirm reset").click()
    expect(page.get_by_text("Appreciation was reset.")).to_be_visible()
    expect(report).to_have_count(0)

    browser_open(page, "/wp-admin/edit.php?post_type=cc_comic")
    item = page.locator("#post-" + str(ids["oldest"]))
    expect(item.locator(".cc-featured-toggle")).to_have_attribute("aria-pressed", "false")
    for action, status in (("cc_mark_featured", "true"), ("cc_unmark_featured", "false")):
        item.locator('input[type="checkbox"]').check()
        page.locator("#bulk-action-selector-top").select_option(action)
        page.locator("#doaction").click()
        expect(item.locator(".cc-featured-toggle")).to_have_attribute("aria-pressed", status)


def contributor_check(browser, ids):
    username = "cc_contributor"
    password = secrets.token_hex(20)
    existing = json.loads(wp("user", "list", "--search=cc_contributor", "--format=json"))
    if existing:
        wp("user", "update", username, "--user_pass=" + password)
    else:
        wp("user", "create", username, "contributor@example.test", "--role=contributor", "--user_pass=" + password)
    page = browser.new_page()
    browser_open(page, "/wp-login.php")
    page.locator("#user_login").fill(username)
    page.locator("#user_pass").fill(password)
    page.locator("#wp-submit").click()
    expect(page.locator("#wpadminbar")).to_be_visible()
    browser_open(page, "/wp-admin/edit.php?post_type=cc_comic")
    nonce = page.evaluate("ccFeatured.nonce")
    reply = page.request.post(BASE + "/wp-admin/admin-ajax.php", form={
        "action": "cc_toggle_featured", "nonce": nonce, "postId": str(ids["latest"]), "featured": "0"
    })
    assert reply.status == 403 and not reply.json()["success"]
    assert wp("post", "meta", "get", str(ids["latest"]), "cc_featured") == "1"
    page.close()


def main():
    assert urlparse(BASE).hostname in {"127.0.0.1", "localhost"}
    ids = json.loads(wp("option", "get", "cc_test_fixtures", "--format=json"))
    destination = Path(os.environ["CC_TEST_SCREENSHOTS"]) if os.getenv("CC_TEST_SCREENSHOTS") else None
    options = {"executable_path": os.environ["CC_CHROMIUM_PATH"]} if os.getenv("CC_CHROMIUM_PATH") else {}
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(**options)
        context = browser.new_context(viewport={"width": 1180, "height": 900}, permissions=["clipboard-read", "clipboard-write"])
        page = context.new_page()
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        gallery_artwork_fits_viewport(page, ids)
        page.set_viewport_size({"width": 1180, "height": 900})
        print("PASS tall Gallery artwork fits the viewport")
        gallery_and_reader(page, ids)
        print("PASS keyboard lightbox, copy, voting, viewport and axe checks")
        touch_and_no_script(browser, playwright.devices["Pixel 7"])
        print("PASS touch navigation and JavaScript-disabled browsing")
        screenshots(page, destination)
        admin(page, ids, destination)
        contributor_check(browser, ids)
        assert not errors, errors
        browser.close()
        print("PASS browser history, keyboard and touch, no-JS views, layouts, presets, sharing and administration")


if __name__ == "__main__":
    main()

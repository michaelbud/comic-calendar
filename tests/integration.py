"""HTTP, data-preservation and REST checks against a disposable WordPress site."""

import argparse
from concurrent.futures import ThreadPoolExecutor
from html.parser import HTMLParser
from http.cookiejar import CookieJar
import json
import os
from pathlib import Path
import shlex
import subprocess
from urllib.error import HTTPError
from urllib.parse import urlencode, urlparse
from urllib.request import (
    HTTPCookieProcessor, HTTPRedirectHandler, Request, build_opener,
)

BASE = os.getenv("CC_BASE_URL", "http://127.0.0.1:3000").rstrip("/")
WP = shlex.split(os.getenv("CC_TEST_WP", "wp"))
API = "/wp-json/comic-calendar/v1"
LIBRARY = "/comic-library/"


def wp(*args):
    return subprocess.check_output([*WP, *args], text=True).strip()


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def request(path, status=200, client=None, write=False, origin=BASE, redirects=True, payload=None):
    client = client or build_opener(*([] if redirects else [NoRedirect()]))
    headers = {}
    if write:
        headers = {"Content-Type": "application/json", "X-CC-Appreciation": "1", "Origin": origin}
    try:
        data = json.dumps(payload or {}).encode() if write else None
        response = client.open(Request(BASE + path, data=data, headers=headers), timeout=20)
    except HTTPError as error:
        response = error
    with response:
        body = response.read().decode()
        assert response.code == status, (path, response.code, status, body[:150])
        return body, response.headers


def html(path, *parts):
    page, _ = request(path)
    for part in parts:
        assert part in page, (path, part)
    return page


def detail(post_id):
    return LIBRARY + str(post_id) + "/"


class Metadata(HTMLParser):
    def __init__(self, page):
        super().__init__()
        self.tags = {}
        self.feed(page.split("</head>")[0])

    def handle_starttag(self, tag, properties):
        attrs = dict(properties)
        if tag == "meta" and ("name" in attrs or "property" in attrs):
            self.tags.setdefault(attrs.get("name", attrs.get("property")), []).append(attrs.get("content"))
        if tag == "link" and attrs.get("rel") == "canonical":
            self.tags.setdefault("canonical", []).append(attrs.get("href"))


def snapshot(ids):
    return json.loads(wp("eval", """
        $out = array( 'calendar' => get_option( 'cc_calendar_title' ),
            'page' => get_option( 'cc_comic_page_id' ),
            'widget' => get_option( 'widget_cc_random_comic_widget' ) );
        foreach ( get_option( 'cc_test_fixtures' ) as $key => $id ) {
            $post = get_post( $id );
            if ( 'cc_comic' === $post->post_type ) {
                $out['comics'][$id] = array( $post->post_date, $post->post_status,
                    $post->post_name, get_post_thumbnail_id( $id ), get_post_meta( $id, 'cc_featured', true ) );
            }
        }
        echo wp_json_encode( $out );
    """))


def legacy(ids, save=None, compare=None):
    html(LIBRARY, "cc-controls-container", "cc-calendar-grid")
    html(detail(ids["latest"]), "cc-controls-container", "data-cc-lightbox")
    html("/monthly-samples/", "cc-calendar-grid")
    html("/annual-samples/", "cc-mini-cal")
    if save:
        save.write_text(json.dumps(snapshot(ids), indent=2))
    if compare:
        assert snapshot(ids) == json.loads(compare.read_text()), "2.5.2 data or settings changed"
    print("PASS legacy calendar, numeric comic URL and persisted content")


def set_library(**changes):
    settings = json.loads(wp("option", "get", "cc_library_options", "--format=json")) if changes.pop("merge", False) else {}
    settings.update(changes)
    wp("option", "update", "cc_library_options", json.dumps(settings), "--format=json")


def browsing(ids):
    html(LIBRARY, "cc-library-tabs", "cc-library-reading", "The Last Word", "Random Laugh")
    html(LIBRARY + "?cc_view=gallery", "Showing 1–2 of 6 comics", "Next page")
    html(LIBRARY + "?cc_view=gallery&cc_gallery_page=2", "Showing 3–4 of 6 comics", "Previous page")
    html(LIBRARY + "?cc_view=gallery&cc_picks=1", "Showing 1–2 of 2 comics", "The Last Word", "A Balanced Approach")
    html(LIBRARY + "?cc_view=gallery", "cc_collection=editors-picks", "cc_collection=test-desk")
    html(LIBRARY + "?cc_view=gallery&cc_collection=editors-picks", "Showing 1–2 of 2 comics", "The Last Word", "A Balanced Approach")
    for search, title in (
        ("magnolia", "The Leap Day Ledger"),
        ("periwinkle deadline", "A Balanced Approach"),
        ("tungsten", "Forecast, with Cloud Cover"),
        ("zephyr", "Artwork Pending"),
        ("forecast desk", "Forecast, with Cloud Cover"),
        ("Paper Trail", "The Paper Trail"),
    ):
        html(LIBRARY + "?" + urlencode({"cc_view": "gallery", "cc_search": search}), title)
    html(LIBRARY + "?cc_view=gallery&cc_search=protected+term", "No comics match")
    html(LIBRARY + "?cc_view=gallery&cc_search=hidden+collection", "No comics match")
    html(LIBRARY + "?cc_view=gallery&cc_search=published+collection", "Showing 1–2 of 2 comics")
    curated = html(LIBRARY + "?cc_view=gallery&cc_collection=test-desk", "Published Collection", "Curated order")
    assert curated.index("A Balanced Approach") < curated.index("The Leap Day Ledger")
    html(LIBRARY + "?cc_view=gallery&cc_category=deadline-department&cc_sort=oldest&cc_filter_year=2024", "Showing 1–2 of 2 comics")
    html(LIBRARY + "?cc_view=gallery&cc_gallery_page=30", "No comics match", "Previous page")
    annual = html(LIBRARY + "?cc_view=calendar&cc_month=2024-02&cc_calendar_mode=month", "The Leap Day Ledger", "A Balanced Approach", "Calendar key")
    assert annual.count('class="cc-library-month"') == 12
    assert "cc_collection=editors-picks" in annual and "cc_collection=test-desk" in annual
    picks = html(LIBRARY + "?cc_view=calendar&cc_year=2024&cc_collection=editors-picks", "A Balanced Approach", "All comics")
    assert "The Leap Day Ledger" not in picks and "cc-missed-date" not in picks
    request(LIBRARY + "?cc_view=calendar&cc_collection=hidden-annual", 404)
    html(LIBRARY + "?cc_view=calendar&cc_selected=" + str(ids["leap_two"]), 'class="cc-calendar-period">2024</strong>', "cc-library-selected")
    html(LIBRARY + "?cc_view=calendar&cc_year=1901", "January", "December")
    html(LIBRARY + "?cc_view=calendar&cc_month=2020-05", "May", "No comic published")
    assert 'class="cc-missed-date"' not in html(LIBRARY + "?cc_view=calendar&cc_year=2999")
    html(LIBRARY + "?cc_view=calendar&cc_month=2024-02&cc_selected=" + str(ids["leap_two"]), "cc-library-selected")
    html(LIBRARY + "?cc_month=2024-02", "cc-library-reading", "The Leap Day Ledger")
    html("/comic-samples/?cc_portrait_search=magnolia", 'id="cc-gallery-portrait"', 'id="cc-gallery-landscape"', 'name="cc_portrait_search"', 'name="cc_landscape_search"')
    html(detail(ids["oldest"]), 'aria-disabled="true" aria-label="Previous"')
    html(detail(ids["latest"]), 'aria-disabled="true" aria-label="Latest"')
    html(detail(ids["leap_one"]), detail(ids["leap_two"]))
    html(LIBRARY + "?comic=" + str(ids["latest"]), "The Last Word")
    _, headers = request("/comic-strip/the-last-word/", 301, redirects=False)
    assert headers["Location"].endswith(detail(ids["latest"]))
    _, headers = request(LIBRARY + "?cc_random=1&cc_exclude=" + str(ids["latest"]), 302, redirects=False)
    assert not headers["Location"].endswith(detail(ids["latest"])) and "no-cache" in headers["Cache-Control"]
    for key in ("draft", "private", "password", "future", "trash"):
        request(detail(ids[key]), 404)
        request(LIBRARY + "?comic=" + str(ids[key]), 404)
    for query in ("?comic=0", "?comic%5B%5D=3", "?comic=invalid", "?cc_comic_id=999999999999999999999"):
        request(LIBRARY + query, 404)
    request(detail(999999), 404)
    request(LIBRARY + "?cc_view=gallery&cc_collection=hidden-annual", 404)
    print("PASS views, search, pagination, collections, calendar edges and visibility")


def branding(ids):
    original = wp("option", "get", "cc_library_options", "--format=json")
    try:
        set_library(merge=True, masthead="Comic Library", subtitle="The Fiscal Funny Section", default_author="by Michael Bud")
        html(detail(ids["square"]), 'class="cc-library-masthead">Comic Library</h2>',
             'class="cc-library-subtitle">The Fiscal Funny Section</p>', 'class="cc-comic-author">by Michael Bud</span>')
        html(detail(ids["latest"]), 'class="cc-comic-author">Test Cartoonist</span>')
        set_library(merge=True, show_author=0)
        assert 'class="cc-comic-author"' not in html(detail(ids["square"]))
    finally:
        wp("option", "update", "cc_library_options", original, "--format=json")
    print("PASS matching page title, saved subtitle, default and per-comic bylines, and explicit author visibility")


def seo(ids):
    page = Metadata(html(detail(ids["latest"]))).tags
    assert page["canonical"] == [BASE + detail(ids["latest"])]
    assert page["og:image:type"] == ["image/png"] and page["og:url"] == [BASE + detail(ids["latest"])]
    assert page["og:title"] == ["Comic Library | The Last Word"]
    gallery = Metadata(html(LIBRARY + "?cc_view=gallery&cc_search=ledger")).tags
    assert len(gallery["robots"]) == 1 and "noindex" in gallery["robots"][0], gallery
    collection = Metadata(html(LIBRARY + "?cc_view=gallery&cc_collection=test-desk")).tags
    assert collection["og:title"] == ["Published Collection | Comic Library"]
    assert "cc_collection=test-desk" in collection["canonical"][0]
    sitemap = html("/wp-sitemap-posts-cc_comic-1.xml", detail(ids["latest"]))
    assert detail(ids["password"]) not in sitemap and detail(ids["private"]) not in sitemap
    collection_sitemap = html("/wp-sitemap-comiccollections-1.xml", "cc_collection=test-desk")
    assert "hidden-annual" not in collection_sitemap
    print("PASS canonical, share metadata, robots and native sitemaps")


def engagement(ids):
    target = API + "/appreciation/" + str(ids["square"])

    def open_reader():
        client = build_opener(HTTPCookieProcessor(CookieJar()))
        body, headers = request(target + "?session=1", client=client)
        assert "no-store" in headers["Cache-Control"] and headers.get("Set-Cookie")
        return client, json.loads(body)["count"]

    initial, count = open_reader()
    request(target, 403, client=initial, write=True, origin="https://other.example")
    request(target, 403, client=build_opener(), write=True)
    first = json.loads(request(target, client=initial, write=True)[0])
    again = json.loads(request(target, client=initial, write=True)[0])
    assert first == again and first["voted"] and first["count"] == count + 1
    assert set(first["counts"]) == {"laugh", "eye_roll", "straight", "eyebrow"}
    assert first["counts"]["laugh"] == first["count"]

    clients = [open_reader()[0] for _ in range(6)]
    with ThreadPoolExecutor(max_workers=len(clients)) as pool:
        list(pool.map(lambda client: request(target, client=client, write=True), clients))
    new = json.loads(request(target, client=initial)[0])
    assert new["count"] == first["count"] + len(clients)
    request(target, 400, client=initial, write=True, payload={"reaction": "invalid"})
    changed = json.loads(request(target, client=initial, write=True, payload={"reaction": "eye_roll"})[0])
    assert changed == {
        "voted": False, "reaction": "eye_roll", "count": new["count"] - 1,
        "counts": {**new["counts"], "laugh": new["count"] - 1, "eye_roll": new["counts"]["eye_roll"] + 1},
    }
    cleared = json.loads(request(target, client=initial, write=True, payload={"reaction": None})[0])
    assert cleared == {**changed, "reaction": None, "counts": {**new["counts"], "laugh": new["count"] - 1}}
    other = API + "/appreciation/" + str(ids["leap_one"])
    before = json.loads(request(other, client=initial)[0])
    straight = json.loads(request(other, client=initial, write=True, payload={"reaction": "straight"})[0])
    assert straight["counts"]["straight"] == before["counts"]["straight"] + 1
    request(API + "/appreciation/" + str(ids["password"]), 404, client=initial)
    request(API + "/artwork/" + str(ids["private"]), 404)
    artwork = json.loads(request(API + "/artwork/" + str(ids["latest"]))[0])
    assert artwork["permalink"] == BASE + detail(ids["latest"])
    assert artwork["previous"].endswith("/" + str(ids["square"]))
    favorites = html(LIBRARY + "?cc_view=gallery&cc_sort=favorites&cc_only_favorites=1", "Forecast, with Cloud Cover")
    assert "The Leap Day Ledger" not in favorites

    # Saturate a disposable peer bucket, then clear the test rate state for browser checks.
    for _ in range(30 - 5 - len(clients)):
        request(target, client=initial, write=True)
    request(target, 429, client=initial, write=True)
    wp("eval", "global $wpdb; list( , $table ) = cc_appreciation_tables(); $wpdb->query( \"DELETE FROM $table\" );")
    print("PASS anonymous reactions, changing and clearing, concurrency, cross-origin, Favorites and rate checks")


def discovery(ids):
    html(LIBRARY, "Related Comics", "From the Archives", "Books", "Proof Copy", "Sample copyright")
    archive = API + "/rotation?mode=archive&exclude=" + str(ids["latest"])
    first, headers = request(archive)
    second, _ = request(archive)
    assert first == second and "no-store" in headers["Cache-Control"] and "The Last Word" not in first
    assert json.loads(first)["expires"] > 0
    hidden = json.loads(request(API + "/rotation?mode=archive&collection=hidden-annual")[0])
    assert hidden["html"] == ""
    results = wp("eval", """
        $tz = new DateTimeZone( 'America/New_York' );
        list( $start, $end ) = cc_archive_window( new DateTimeImmutable( '2024-03-10 12:00:00', $tz ), 1 );
        echo $end->getTimestamp() - $start->getTimestamp();
    """)
    assert results == str(23 * 60 * 60), results
    print("PASS related comics, archive restrictions and DST, books and editorial footer")


def embedded_components(ids):
    observed = json.loads(wp("eval", '''
        $out = array();
        foreach ( array(
            'latest' => '[comic_latest]',
            'random' => '[comic_random count="2"]',
            'picks' => '[comic_editors_picks]',
            'archive' => '[comic_from_archives]',
            'collection' => '[comic_collection slug="test-desk"]',
            'hidden' => '[comic_collection slug="hidden-annual"]',
            'favorites' => '[comic_reader_favorites]',
            'books' => '[comic_books]',
        ) as $name => $shortcode ) {
            $out[$name] = do_shortcode( $shortcode );
        }
        ob_start();
        the_widget( 'CC_Random_Comic_Widget', array( 'comic_selection' => 'featured',
            'comic_count' => 2, 'comic_spacing' => 13, 'title' => 'Widget fixture' ) );
        $out['widget'] = ob_get_clean();
        echo wp_json_encode( $out );
    '''))
    for name, markup in {
        "latest": "The Last Word", "random": "cc-discovery-section", "picks": "A Balanced Approach",
        "archive": "From the Archives", "collection": "Published Collection",
        "favorites": "Forecast, with Cloud Cover", "books": "Proof Copy", "widget": "gap:13px",
    }.items():
        assert markup in observed[name], name
    assert observed["hidden"] == "" and detail(ids["leap_two"]) in observed["widget"]
    print("PASS additional shortcodes, collection visibility and existing widget count and spacing")


def plain_permalinks(ids):
    wp("option", "update", "permalink_structure", "")
    wp("rewrite", "flush")
    try:
        path = "/?" + urlencode({"page_id": ids["library"], "cc_comic_id": ids["latest"]})
        page = Metadata(html(path, "The Last Word")).tags
        assert page["canonical"] == [BASE + path]
        request("/?" + urlencode({"page_id": ids["library"], "cc_comic_id": ids["private"]}), 404)
    finally:
        wp("option", "update", "permalink_structure", "/%postname%/")
        wp("rewrite", "flush")
    print("PASS plain permalinks")


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--legacy", action="store_true")
    parser.add_argument("--save", type=Path)
    parser.add_argument("--compare", type=Path)
    args = parser.parse_args()
    assert urlparse(BASE).hostname in {"127.0.0.1", "localhost"}, "Use a disposable local test site"
    assert wp("eval", "echo wp_get_environment_type();") in {"local", "development"}
    ids = json.loads(wp("option", "get", "cc_test_fixtures", "--format=json"))

    if args.legacy:
        legacy(ids, args.save, args.compare)
        return

    # The fixture site is disposable and uses the configured Comic Library WordPress page.
    wp("option", "update", "blog_public", "1")
    set_library(
        enabled=1, collections=1, calendar_legend=1, per_page=2, gallery_enlarge=1,
        archive=1, related=1, sharing=1, lightbox_share=1, favorites=1, favorites_counts=1,
        books=1, copyright_text="Sample copyright",
    )
    saved = json.loads(wp("option", "get", "cc_library_options", "--format=json"))
    assert saved["enabled"] == 1, "The fixture site's Editorial Library setting did not persist"
    wp("eval", "global $wpdb; list( , $table ) = cc_appreciation_tables(); $wpdb->query( \"DELETE FROM $table\" );")
    browsing(ids)
    branding(ids)
    seo(ids)
    discovery(ids)
    engagement(ids)
    embedded_components(ids)
    plain_permalinks(ids)


if __name__ == "__main__":
    main()

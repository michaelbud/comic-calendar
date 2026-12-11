"""Editorial Tools end-to-end checks on a disposable WordPress installation."""

import csv
from html import unescape
import io
import json
import os
from pathlib import Path
from urllib.parse import parse_qs, urlparse
from zipfile import ZipFile

from playwright.sync_api import expect, sync_playwright

from integration import BASE, LIBRARY, wp

TOOLS = BASE + "/wp-admin/edit.php?post_type=cc_comic&page=cc-editorial-tools"
POST = BASE + "/wp-admin/admin-post.php"


def csv_bytes(headers, rows):
    stream = io.StringIO(newline="")
    writer = csv.writer(stream)
    writer.writerow(headers)
    writer.writerows(rows)
    return stream.getvalue().encode("utf-8-sig")


def csv_records(data):
    return list(csv.DictReader(io.StringIO(data.decode("utf-8-sig"), newline="")))


def download(page, button):
    with page.expect_download() as pending:
        page.get_by_role("button", name=button, exact=True).click()
    return Path(pending.value.path()).read_bytes()


def export(page, ids, preset="complete-library", artwork="", columns=(), status=""):
    page.goto(TOOLS)
    page.locator("#cc-export-preset").select_option(preset)
    page.locator('[name="filters[ids]"]').fill(",".join(map(str, ids)))
    page.locator("#cc-artwork-size").select_option(artwork)
    page.locator("#cc-export-status").select_option(status)
    for column in columns:
        page.locator(f'[name="filters[columns][]"][value="{column}"]').check()
    page.get_by_role("button", name="Count matches").click()
    return download(page, "Download export")


def upload(page, content, filename="editorial-test.csv", custom=False):
    page.goto(TOOLS + "&tab=import")
    page.locator('input[name=editorial_csv]').set_input_files(
        {"name": filename, "mimeType": "text/csv", "buffer": content}
    )
    if custom:
        page.get_by_text("Import options", exact=True).click()
        page.get_by_role("checkbox", name="Set custom column mappings", exact=False).check()
    page.get_by_role("button", name="Preview CSV").click()
    return int(parse_qs(urlparse(page.url).query).get("job", ["0"])[0])


def configure(page, fields, clear=(), modes=None, missing=None):
    checked_fields = page.locator('[name="update[]"]:enabled:checked')
    while checked_fields.count():
        checked_fields.first.uncheck()
    for index, field in fields.items():
        page.locator(f"#cc-map-{index}").select_option(field)
        page.locator(f'[name="update[]"][value="{index}"]').check()
        if index in clear:
            page.locator(f'[name="clear[]"][value="{index}"]').check()
    for field, mode in (modes or {}).items():
        page.locator(f'[name="modes[{field}]"]').select_option(mode)
    for field, mode in (missing or {}).items():
        page.locator(f'[name="missing[{field}]"]').select_option(mode)
    page.get_by_role("button", name="Build dry-run preview").click()
    expect(page.get_by_role("heading", name="Dry-run preview", exact=True)).to_be_visible(timeout=30000)


def confirm(page):
    page.get_by_role("button", name="Approve and import").click()
    expect(page.get_by_role("heading", name="Import results", exact=True)).to_be_visible(timeout=45000)


def rollback(page):
    page.get_by_label("Restore recorded previous values", exact=False).check()
    page.get_by_role("button", name="Start rollback").click()
    expect(page.get_by_role("heading", name="Rollback results", exact=True)).to_be_visible(timeout=30000)


def log_in(page, user, password):
    page.goto(BASE + "/wp-login.php")
    page.locator("#user_login").fill(user)
    page.locator("#user_pass").fill(password)
    page.locator("#wp-submit").click()
    expect(page.locator("#wpadminbar")).to_be_visible()


def assert_protected(post_id, expected):
    post = json.loads(wp("post", "get", str(post_id), "--format=json"))
    assert all(post[key] == value for key, value in expected.items()), post


def terms(post_id, taxonomy):
    return {term["name"] for term in json.loads(wp("post", "term", "list", str(post_id), taxonomy, "--format=json"))}


def fixtures():
    return json.loads(wp("eval", """
    $id = wp_insert_post( array( 'post_type' => 'cc_comic', 'post_status' => 'publish',
        'post_title' => '=Editorial, "Test" 📰', 'post_name' => 'cc-editorial-tools-fixture', 'post_date' => '2021-07-18 12:34:00',
        'post_content' => '<p>Prior description</p>', 'post_excerpt' => 'Prior excerpt' ) );
    $draft = wp_insert_post( array( 'post_type' => 'cc_comic', 'post_status' => 'draft',
        'post_title' => 'Editorial draft fixture', 'post_date' => '2022-01-02 12:00:00' ) );
    $term = wp_insert_term( wp_slash( 'Tools Original | slash ' . chr(92) ), 'cc_category' );
    $related = wp_insert_term( 'Tools Existing Tag', 'cc_tag' );
    wp_set_object_terms( $id, array( $term['term_id'] ), 'cc_category' );
    wp_set_object_terms( $id, array( $related['term_id'] ), 'cc_tag' );
    update_post_meta( $id, 'cc_caption', 'Before, "a quote"' . chr(10) . 'Deuxième ligne 東京' );
    update_post_meta( $id, 'cc_transcript', 'Existing transcript' );
    update_post_meta( $id, 'cc_author', 'Existing author' );
    $fixtures = get_option( 'cc_test_fixtures' );
    $source = get_attached_file( get_post_thumbnail_id( $fixtures['latest'] ) );
    $type = wp_check_filetype( $source );
    $upload = wp_upload_bits( 'cc-large-artwork-fixture.' . $type['ext'], null, file_get_contents( $source ) . random_bytes( 5 * MB_IN_BYTES ) );
    if ( $upload['error'] ) {
        throw new RuntimeException( $upload['error'] );
    }
    $attachment = wp_insert_attachment( array( 'post_mime_type' => $type['type'], 'post_title' => 'Large editorial test artwork' ), $upload['file'] );
    set_post_thumbnail( $id, $attachment );
    echo wp_json_encode( array( 'comic' => $id, 'draft' => $draft, 'page' => $fixtures['library'], 'attachment' => $attachment ) );
    """))


def run(page, ids):
    comic, draft = ids["comic"], ids["draft"]
    protected_fields = ("ID", "post_title", "post_name", "post_date", "post_date_gmt", "post_status", "post_password")
    original = json.loads(wp("post", "get", str(comic), "--format=json"))
    protected = {key: original[key] for key in protected_fields}
    original_caption = 'Before, "a quote"\nDeuxième ligne 東京'

    data = export(page, [comic, draft])
    assert data.startswith(b"\xef\xbb\xbf")
    records = csv_records(data)
    first = records[0]
    assert first["title"].startswith("'=")
    assert first["caption"] == original_caption
    assert first["publication_date"] == "2021-07-18"
    assert first["publication_time"] == "12:34:00"
    assert len(first["metadata_fingerprint"]) == 64
    assert first["image_attachment_id"]
    assert first["categories"] == r"Tools Original \| slash \\"
    assert {item["status"] for item in records} == {"publish", "draft"}
    selective = csv_records(export(page, [comic, draft], "custom-export", columns=("title", "caption"), status="draft"))
    assert len(selective) == 1 and set(selective[0]) == {"comic_id", "title", "caption"}
    assert selective[0]["comic_id"] == str(draft)
    if page.locator("#cc-artwork-size").is_enabled():
        artwork = export(page, [comic, draft], "editorial-export", "original")
        with ZipFile(io.BytesIO(artwork)) as archive:
            assert archive.testzip() is None
            inventory = csv_records(archive.read("artwork-manifest.csv"))
            assert inventory[0]["artwork_file"].startswith(f"images/{comic}-cc-editorial-tools-fixture.")
            assert archive.getinfo(inventory[0]["artwork_file"]).file_size > 5 * 1024 * 1024
            assert inventory[1]["status"] == "missing"
            assert "README.txt" in archive.namelist()
    page.goto(TOOLS + "&tab=taxonomy")
    dictionary = csv_records(download(page, "Download taxonomy dictionary CSV"))
    assert any(row["name"] == "Tools Existing Tag" and row["assigned_comic_count"] == "1" for row in dictionary)
    print("PASS CSV formatting, full and custom exports, status filtering, artwork manifest, and taxonomy dictionary")

    upload(page, data)
    expect(page.get_by_role("heading", name="Dry-run preview", exact=True)).to_be_visible(timeout=30000)
    expect(page.get_by_text("Unchanged · 2", exact=True)).to_be_visible()
    print("PASS complete CSV round-trip with Unicode, quotes, multiline text, and escaped terms")

    upload(
        page,
        csv_bytes(
            ["ID", "Comic Categories", "Custom Tag Header", "Punchline", "transcript", "title", "last_modified"],
            [
                [comic, "Tools New Category | tools new category", "Tools Existing Tag | Tools New Tag", "Revised caption", "", "Protected title", ""],
                [ids["page"], "Invalid", "", "", "", "", ""],
            ],
        ),
        custom=True,
    )
    configure(page, {1: "categories", 2: "tags", 3: "caption", 4: "transcript"})
    expect(page.get_by_text("Invalid · 1", exact=True)).to_be_visible()
    assert wp("post", "meta", "get", str(comic), "cc_caption") == original_caption
    plan = csv_records(download(page, "Download dry-run CSV"))
    assert any(row["field"] == "caption" and row["previous_value"] == original_caption and row["applied_or_proposed_value"] == "Revised caption" for row in plan)
    expect(page.locator('.wrap input[type="checkbox"]')).to_have_count(0)
    confirm(page)
    expect(page.get_by_text("Fields updated · 3", exact=True)).to_be_visible()
    assert wp("post", "meta", "get", str(comic), "cc_transcript") == "Existing transcript"
    assert terms(comic, "cc_category") == {"Tools Original | slash \\", "Tools New Category"}
    assert terms(comic, "cc_tag") == {"Tools Existing Tag", "Tools New Tag"}
    assert not terms(draft, "cc_category")
    assert_protected(comic, protected)
    backup = csv_records(download(page, "Download backup CSV"))
    assert any(row["field"] == "caption" and row["previous_value"] == original_caption for row in backup)
    page.goto(BASE + LIBRARY + "?cc_view=gallery&cc_search=Revised+caption")
    expect(page.locator(".cc-library-tile h3").filter(has_text="Editorial")).to_be_visible()
    page.go_back()
    wp("post", "meta", "update", str(comic), "cc_caption", "Later editor caption")
    rollback(page)
    expect(page.get_by_text("Rollback conflict · 1", exact=True)).to_be_visible()
    assert wp("post", "meta", "get", str(comic), "cc_caption") == "Later editor caption"
    assert terms(comic, "cc_category") == {"Tools Original | slash \\"}
    assert terms(comic, "cc_tag") == {"Tools Existing Tag"}
    print("PASS mapping, selection, approvals, append, empty preservation, search, history, backup, and selective rollback")

    upload(page, csv_bytes(["comic_id", "categories", "caption"], [[comic, "Tools New Category", ""], [draft, "Tools New Category", ""]]), custom=True)
    configure(page, {1: "categories", 2: "caption"}, clear=(2,), modes={"categories": "fill"})
    confirm(page)
    assert terms(comic, "cc_category") == {"Tools Original | slash \\"}
    assert terms(draft, "cc_category") == {"Tools New Category"}
    assert json.loads(wp("eval", f"echo wp_json_encode( get_post_meta( {comic}, 'cc_caption', true ) );")) == ""
    rollback(page)

    upload(page, csv_bytes(["comic_id", "categories", "description"], [[comic, "Tools New Category", "<p>New description</p>"], [draft, "Tools New Category", "<p>Draft description</p>"]]), custom=True)
    configure(page, {1: "categories", 2: "description"}, modes={"categories": "replace"})
    draft_original = json.loads(wp("post", "get", str(draft), "--format=json"))
    confirm(page)
    expect(page.get_by_text("Taxonomy relationships removed · 1", exact=True)).to_be_visible()
    assert terms(comic, "cc_category") == {"Tools New Category"}
    assert_protected(draft, {key: draft_original[key] for key in protected_fields})
    assert_protected(comic, protected)
    rollback(page)

    upload(page, csv_bytes(["comic_id", "last_modified", "caption"], [[comic, "2001-01-01T01:00:00Z", "Conflict"], [draft, "", "Competing edit"]]))
    expect(page.get_by_role("heading", name="Dry-run preview", exact=True)).to_be_visible(timeout=30000)
    expect(page.get_by_text("This comic changed after the CSV was exported.")).to_be_visible()
    wp("post", "meta", "update", str(draft), "cc_caption", "After preview")
    confirm(page)
    expect(page.get_by_text("Skipped · 1", exact=True)).to_be_visible()
    assert wp("post", "meta", "get", str(comic), "cc_caption") == "Conflict"
    assert wp("post", "meta", "get", str(draft), "cc_caption") == "After preview"

    upload(page, csv_bytes(["comic_id", "categories"], [[comic, "One"], [comic, "Two"]]))
    expect(page.get_by_text("Invalid · 2", exact=True)).to_be_visible(timeout=30000)
    assert upload(page, b'comic_id,caption\n123,"broken\n') == 0
    expect(page.get_by_text("Invalid CSV quoting", exact=False)).to_be_visible()
    print("PASS fill, replace, clear, protected draft dates, stale previews, duplicate IDs, and malformed uploads")
    original_tags = terms(comic, "cc_tag")
    new_tags = {f"Tools Bulk Tag {number:03d}" for number in range(1, 301)}
    upload(page, csv_bytes(["comic_id", "last_modified", "tags"], [[comic, "2001-01-01T01:00:00Z", " | ".join(sorted(new_tags))]]))
    expect(page.get_by_text("300 new terms proposed", exact=True)).to_be_visible(timeout=30000)
    expect(page.get_by_text("This comic changed after the CSV was exported.")).to_be_visible()
    expect(page.locator('.wrap input[type="checkbox"]')).to_have_count(0)
    assert terms(comic, "cc_tag") == original_tags
    assert json.loads(wp("term", "list", "cc_tag", "--search=Tools Bulk Tag", "--format=json")) == []
    confirm(page)
    expect(page.get_by_text("Taxonomy terms created · 300", exact=True)).to_be_visible()
    assert terms(comic, "cc_tag") == original_tags | new_tags
    rollback(page)
    assert terms(comic, "cc_tag") == original_tags
    print("PASS CSV to preview to one approval with 300 new terms, and rollback")

    ampersand_terms(page, comic, draft)
    taxonomy_management(page, comic, draft)


def ampersand_terms(page, comic, draft):
    original_tags = terms(comic, "cc_tag")
    original_categories = terms(comic, "cc_category")
    tag_export = csv_bytes(
        ["comic_id", "categories", "tags"],
        [[comic, "Tools Finance & Accounting", "Tools Audit & Tax"],
         [draft, "Tools Finance &amp; Accounting", "Tools Audit & Tax | Tools Audit &amp; Tax"]],
    )
    upload(page, tag_export)
    confirm(page)
    expect(page.get_by_text("Updated · 2", exact=True)).to_be_visible()
    expect(page.get_by_text("Taxonomy terms created · 2", exact=True)).to_be_visible()
    for identifier in (comic, draft):
        assert "Tools Finance & Accounting" in {unescape(name) for name in terms(identifier, "cc_category")}
        assert "Tools Audit & Tax" in {unescape(name) for name in terms(identifier, "cc_tag")}
    rollback(page)
    assert terms(comic, "cc_category") == original_categories
    assert terms(comic, "cc_tag") == original_tags
    print("PASS raw and encoded ampersands reuse taxonomy terms across comics")


def taxonomy_management(page, comic, draft):
    original = json.loads(wp("term", "list", "cc_category", "--search=Tools Original", "--format=json"))[0]
    destination = json.loads(wp("term", "list", "cc_category", "--search=Tools New Category", "--format=json"))[0]
    page.goto(TOOLS + "&tab=taxonomy")
    expect(page.get_by_role("heading", name="Taxonomy management", exact=True)).to_be_visible()
    page.locator(f'[name="terms[]"][value="{original["term_id"]}"]').check()
    page.locator('[name="comic_ids"]').fill(str(draft))
    page.get_by_role("button", name="Preview taxonomy changes").click()
    expect(page.get_by_role("heading", name="Taxonomy preview · Add assignments")).to_be_visible()
    assert not terms(draft, "cc_category")
    approval = page.get_by_label("Apply the taxonomy changes shown above.")
    approval.press("Space")
    expect(approval).to_be_checked()
    page.get_by_role("button", name="Apply taxonomy changes").press("Enter")
    assert terms(draft, "cc_category") == {original["name"]}

    page.locator(f'[name="terms[]"][value="{original["term_id"]}"]').check()
    page.locator('select[name="task"]').select_option("merge")
    page.locator('[name="target"]').fill(str(destination["term_id"]))
    page.get_by_role("button", name="Preview taxonomy changes").click()
    expect(page.get_by_role("heading", name="Taxonomy preview · Merge terms")).to_be_visible()
    approval = page.get_by_label("Apply the taxonomy changes shown above.")
    approval.press("Space")
    expect(approval).to_be_checked()
    page.get_by_role("button", name="Apply taxonomy changes").press("Enter")
    assert terms(comic, "cc_category") == {destination["name"]}
    assert terms(draft, "cc_category") == {destination["name"]}

    page.locator(f'[name="terms[]"][value="{destination["term_id"]}"]').check()
    page.locator('select[name="task"]').select_option("delete")
    page.get_by_role("button", name="Preview taxonomy changes").click()
    expect(page.get_by_text("Remove only unused terms that have no child terms.")).to_be_visible()
    print("PASS previewed assignments and merges preserve comic relationships and block used-term removal")


def main():
    assert urlparse(BASE).hostname in {"127.0.0.1", "localhost"}
    assert wp("eval", "echo wp_get_environment_type();") in {"local", "development"}
    ids = fixtures()
    try:
        with sync_playwright() as playwright:
            launch = {"executable_path": os.environ["CC_CHROMIUM_PATH"]} if os.getenv("CC_CHROMIUM_PATH") else {}
            browser = playwright.chromium.launch(**launch)
            page = browser.new_page(accept_downloads=True)
            public = browser.new_context()
            assert public.request.post(POST, form={"action": "cc_editorial_tools"}).status in {400, 403}
            log_in(page, os.environ["CC_TEST_ADMIN"], os.environ["CC_TEST_PASSWORD"])
            assert page.request.post(POST, form={"action": "cc_editorial_tools", "operation": "export"}).status == 403
            run(page, ids)
    finally:
        wp("post", "delete", str(ids["comic"]), str(ids["draft"]), str(ids["attachment"]), "--force")
        wp("eval", """
        foreach ( cc_tools_taxonomies() as $taxonomy ) {
            foreach ( get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'search' => 'Tools ' ) ) as $term ) {
                if ( 0 === strpos( $term->name, 'Tools ' ) ) {
                    wp_delete_term( $term->term_id, $taxonomy );
                }
            }
        }
        """, "--context=admin")


if __name__ == "__main__":
    main()

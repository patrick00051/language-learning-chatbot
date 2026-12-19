"""Run on a disposable local test database after users.sql and tutor.sql."""
import os
import secrets
import tempfile
from urllib.parse import urlsplit

from playwright.sync_api import expect, sync_playwright

BASE = os.getenv("TUTOR_TEST_URL", "http://127.0.0.1:8076").rstrip("/")
if urlsplit(BASE).hostname not in {"127.0.0.1", "localhost", "::1"}:
    raise ValueError("Tests require a local server")
API = BASE + "/index.php?route="
HEADERS = {"X-LinguaFlow-Request": "1"}


def check(response, expected=200):
    if response.status != expected:
        raise AssertionError(f"{response.url}: expected {expected}, got {response.status}")
    return response.json().get("data")


def run(browser):
    accounts = []

    def signup(role):
        page = browser.new_page()
        page.set_default_timeout(6000)
        password = secrets.token_hex(16)
        payload = dict(name="Tutor Test", email=secrets.token_hex(10) + "@example.com",
                       password=password, confirmPassword=password, role=role)
        check(page.request.post(API + "auth/signup", data=payload, headers=HEADERS), 201)
        accounts.append((page, password))
        return page

    try:
        page = signup("tutor")
        other = signup("tutor")
        student = signup("student")
        check(student.request.get(API + "tutor/resources"), 403)
        check(other.request.get(API + "tutor/update"), 405)
        for name, selector in [("Dashboard", ".tutor-stat strong"), ("Students", "#student-empty"),
                               ("Forum", "#forum-empty"), ("Resources", "#resource-empty")]:
            path = {"Dashboard": "index", "Students": "studentsList"}.get(name, name.lower())
            page.goto(BASE + "/tutor/" + path + ".html")
            if name == "Dashboard":
                expect(page.locator(selector)).to_have_text(["0"] * 4)
            else:
                expect(page.locator(selector)).to_be_visible()
        print("PASS dashboard and empty lists")
        expect(page.locator("#total-resources")).to_have_text("0")
        page.click("#open-resource")
        page.fill("#new-title", "Original")
        page.click("#resource-form [type=submit]")
        expect(page.locator("#new-file:invalid")).to_have_count(1)  # PDF resources need a file
        sample = tempfile.NamedTemporaryFile(suffix=".pdf", delete=False)
        sample.write(b"%PDF-1.4\n%%EOF\n")
        sample.close()
        page.set_input_files("#new-file", sample.name)
        page.click("#resource-form [type=submit]")
        expect(page.locator("#total-resources")).to_have_text("1")
        original, = check(page.request.get(API + "tutor/resources"))
        resource_id = int(original["id"])
        if (original.get("file") or {}).get("kind") != "pdf":
            raise AssertionError("PDF was not attached")
        pdf = page.request.get(API + f"tutor/file&id={resource_id}")
        if pdf.status != 200 or not pdf.body().startswith(b"%PDF-"):
            raise AssertionError("Attached PDF could not be opened")
        os.unlink(sample.name)
        print("PASS create, read, role and method checks")

        page.click(".resource-edit-btn")
        expect(page.locator("#new-title")).to_have_value("Original")
        page.fill("#new-title", "Discarded")
        page.click(".resource-cancel-btn")
        page.click(".resource-edit-btn")
        expect(page.locator("#new-title")).to_have_value("Original")
        page.fill("#new-title", "   ")
        page.click("#resource-form [type=submit]")
        expect(page.locator("#new-title:invalid")).to_have_count(1)
        edited = dict(id=resource_id, title="Grammar <b>2</b>", language="Spanish",
                      level="Advanced", type="Video", description="مراجعة • today's lesson")
        page.fill("#new-title", edited["title"])
        page.fill("#new-description", edited["description"])
        for key in ("language", "level", "type"):
            page.select_option("#new-" + key, edited[key])
        page.click("#resource-form [type=submit]")
        expect(page.locator("#video-resources")).to_have_text("1")
        page.reload()
        expect(page.locator(".resource-item h3")).to_have_text(edited["title"])
        expect(page.locator(".resource-item h3 b")).to_have_count(0)
        expect(page.locator("#pdf-resources")).to_have_text("0")
        expect(page.locator("#total-resources")).to_have_text("1")
        page.click(".resource-edit-btn")
        for key in edited.keys() - {"id"}:
            expect(page.locator("#new-" + key)).to_have_value(edited[key])
        page.keyboard.press("Escape")
        expect(page.locator("#resource-form")).to_have_count(0)
        print("PASS prefill, cancel, validation, update, counters, reload, escaping and Escape")

        update = API + "tutor/update"
        check(page.request.put(update, data=edited, headers=HEADERS))
        check(page.request.put(update, data=edited), 403)
        check(other.request.put(update, data={**edited, "title": "Wrong"}, headers=HEADERS), 404)
        check(other.request.post(API + "tutor/delete", data={"id": resource_id}, headers=HEADERS), 404)
        for key, bad in [("title", " "), ("title", "x"*181), ("language", "Unknown"),
                         ("level", None), ("type", []), ("description", "x"*2001),
                         ("id", 0), ("id", "1"), ("id", 4294967296)]:
            check(page.request.put(update, data={**edited, key: bad}, headers=HEADERS), 400)
        actual, = check(page.request.get(API + "tutor/resources"))
        actual["id"] = int(actual["id"])
        if actual.pop("file") is not None:
            raise AssertionError("Video resource kept a file")
        if actual != edited:
            raise AssertionError("Saved record changed unexpectedly")
        page.once("dialog", lambda dialog: dialog.dismiss())
        page.click(".resource-delete-btn")
        expect(page.locator(".resource-item")).to_have_count(1)
        page.once("dialog", lambda dialog: dialog.accept())
        page.click(".resource-delete-btn")
        expect(page.locator("#total-resources")).to_have_text("0")
        page.reload()
        expect(page.locator("#resource-empty")).to_be_visible()
        check(page.request.put(update, data=edited, headers=HEADERS), 404)
        print("PASS unchanged save, ownership, bad inputs, write header, delete and missing record")
    finally:
        for account, password in reversed(accounts):
            check(account.request.delete(API + "profile", data={"password": password}, headers=HEADERS))


if __name__ == "__main__":
    with sync_playwright() as driver:
        browser = driver.chromium.launch(executable_path=os.getenv("TUTOR_TEST_CHROME"))
        try:
            run(browser)
        finally:
            browser.close()
    print("PASS test account cleanup")

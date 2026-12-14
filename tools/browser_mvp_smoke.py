import json
import os

from playwright.sync_api import sync_playwright


BASE_URL = os.environ.get("BROWSER_MVP_BASE_URL", "http://127.0.0.1:8088").rstrip("/")


def inspect_page(page, path: str) -> dict:
    response = page.goto(f"{BASE_URL}{path}", wait_until="domcontentloaded")
    page.wait_for_load_state("networkidle")
    if response is None or response.status != 200:
        raise AssertionError(f"{path} returned {response.status if response else 'no response'}")
    if page.locator("a.skip-link").count() != 1:
        raise AssertionError(f"{path} is missing the single skip link")
    if page.locator("main[tabindex='-1']").count() != 1:
        raise AssertionError(f"{path} is missing one focusable main target")

    skip_target = page.locator("a.skip-link").get_attribute("href")
    page.locator("a.skip-link").focus()
    page.keyboard.press("Enter")
    focused_id = page.evaluate("document.activeElement ? document.activeElement.id : null")
    if skip_target != f"#{focused_id}":
        raise AssertionError(f"{path} skip link focused {focused_id!r}, expected {skip_target!r}")

    result = {
        "path": path,
        "status": response.status,
        "title": page.title(),
        "main_count": page.locator("main[tabindex='-1']").count(),
        "skip_link_count": page.locator("a.skip-link").count(),
        "skip_target": skip_target,
        "focused_target": f"#{focused_id}",
        "body_text": page.locator("body").inner_text()[:1200],
    }
    if path == "/":
        result["named_module_count"] = sum(
            page.get_by_text(label, exact=True).count()
            for label in ("Resepsionis", "Kesantrian", "SDM")
        )
    if path == "/daftar":
        result["form_count"] = page.locator("form").count()
        lead_form = page.locator("form").filter(has=page.locator("input[name='organization']"))
        result["lead_form_count"] = lead_form.count()
        result["organization_field_count"] = lead_form.locator("input[name='organization']").count()
    return result


PAGES = {
    "home": "/",
    "register": "/daftar",
    "platform": "/platform",
    "explore": "/jelajahi-platform",
    "about": "/tentang",
    "contact": "/kontak",
    "blog": "/blog",
    "privacy": "/privasi",
    "terms": "/ketentuan",
    "accessibility": "/aksesibilitas",
    "chat": "/chat",
    "core": "/core",
    "cms": "/cms",
    "ai": "/ai",
}

VIEWPORTS = {
    "desktop": {"width": 1440, "height": 900},
    "mobile": {"width": 390, "height": 844},
}


with sync_playwright() as playwright:
    browser = playwright.chromium.launch(headless=True)
    viewport_results = {}
    console_errors = []

    for viewport_name, viewport in VIEWPORTS.items():
        page = browser.new_page(viewport=viewport)
        viewport_console_errors = []
        page.on(
            "console",
            lambda message: viewport_console_errors.append(message.text)
            if message.type == "error"
            else None,
        )
        results = {name: inspect_page(page, path) for name, path in PAGES.items()}

        register = results["register"]
        if register["lead_form_count"] != 1 or register["organization_field_count"] != 1:
            raise AssertionError(
                f"/daftar is missing the expected lead form at {viewport_name} viewport"
            )

        viewport_results[viewport_name] = results
        console_errors.extend(
            f"{viewport_name}: {message}" for message in viewport_console_errors
        )
        page.close()

    print(
        json.dumps(
            {"viewports": viewport_results, "console_errors": console_errors},
            ensure_ascii=True,
        )
    )
    browser.close()

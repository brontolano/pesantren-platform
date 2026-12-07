import json

from playwright.sync_api import sync_playwright


def inspect_page(page, path: str) -> dict:
    response = page.goto(f"http://127.0.0.1:8088{path}", wait_until="domcontentloaded")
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
        result["organization_field_count"] = page.locator("input[name='organization']").count()
    return result


with sync_playwright() as playwright:
    browser = playwright.chromium.launch(headless=True)
    page = browser.new_page(viewport={"width": 1280, "height": 800})
    console_errors = []
    page.on("console", lambda message: console_errors.append(message.text) if message.type == "error" else None)

    pages = {
        "home": "/",
        "register": "/daftar",
        "platform": "/platform",
        "explore": "/jelajahi-platform",
        "about": "/tentang",
        "contact": "/kontak",
        "blog": "/blog",
        "services": "/layanan",
        "how": "/cara-kerja",
        "audience": "/untuk-lembaga",
        "status": "/status",
        "help": "/bantuan",
        "privacy": "/privasi",
        "terms": "/ketentuan",
        "accessibility": "/aksesibilitas",
    }
    results = {name: inspect_page(page, path) for name, path in pages.items()}

    register = results["register"]
    if register["form_count"] != 1 or register["organization_field_count"] != 1:
        raise AssertionError("/daftar is missing the expected lead form")

    print(json.dumps({"pages": results, "console_errors": console_errors}, ensure_ascii=True))
    browser.close()

from __future__ import annotations

import argparse
import json

from playwright.sync_api import sync_playwright


MODULES = [
    "core", "kesantrian", "keuangan", "notifikasi", "cms", "ppdb", "portal_wali",
    "ledger", "pajak", "payroll", "pembiayaan", "pengadaan", "akademik", "asrama",
    "tahfidz", "kesehatan", "kegiatan", "mutu", "crm", "koperasi", "file_storage", "ai",
]
PUBLIC_ROUTES = [
    "/",
    "/jelajahi-platform",
    "/chat",
    "/blog",
    "/tentang",
    "/kontak",
    "/privasi",
    "/ketentuan",
    "/aksesibilitas",
    "/daftar",
    "/v3",
    *[f"/modul/{module}" for module in MODULES],
]
VIEWPORTS = [(1440, 900), (390, 844)]


def element_at(page, box):
    return page.evaluate(
        """({x, y}) => {
            const element = document.elementFromPoint(x, y);
            return element ? {tag: element.tagName, cls: element.className, text: element.textContent?.trim()} : null;
        }""",
        {"x": box["x"] + box["width"] / 2, "y": box["y"] + box["height"] / 2},
    )


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--base-url", default="http://127.0.0.1:8000")
    args = parser.parse_args()

    results: list[dict[str, object]] = []
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True)
        context = browser.new_context()
        page = context.new_page()
        console_errors: list[str] = []
        page.on("console", lambda message: console_errors.append(message.text) if message.type == "error" else None)

        for width, height in VIEWPORTS:
            page.set_viewport_size({"width": width, "height": height})
            for route in PUBLIC_ROUTES:
                console_errors.clear()
                page.goto(args.base_url.rstrip("/") + route, wait_until="domcontentloaded")
                page.wait_for_timeout(900)
                widget = page.locator("[data-central-chat]")
                is_full_page = route == "/chat"
                expects_widget = route != "/v3"

                if not expects_widget:
                    results.append({
                        "route": route,
                        "viewport": f"{width}x{height}",
                        "status": "pass" if widget.count() == 0 and not console_errors else "fail",
                        "widget_count": widget.count(),
                        "console_errors": console_errors[:3],
                    })
                    continue

                if widget.count() != 1:
                    results.append({
                        "route": route,
                        "viewport": f"{width}x{height}",
                        "status": "fail",
                        "widget_count": widget.count(),
                        "console_errors": console_errors[:3],
                    })
                    continue

                panel = page.locator("[data-chat-panel]")
                if is_full_page:
                    page.keyboard.press("Escape")
                    page.wait_for_timeout(100)
                    full_page_ok = panel.get_attribute("hidden") is None and page.locator("[data-chat-toggle]").count() == 0
                    results.append({
                        "route": route,
                        "viewport": f"{width}x{height}",
                        "status": "pass" if full_page_ok and not console_errors else "fail",
                        "full_page_open": full_page_ok,
                        "console_errors": console_errors[:3],
                    })
                    continue

                toggle = page.locator("[data-chat-toggle]")
                close = page.locator("[data-chat-close]")
                toggle.click()
                page.wait_for_timeout(100)
                opened = panel.get_attribute("hidden") is None
                close_box = close.bounding_box()
                stage = page.locator(".central-chat-mascot-stage")
                path = page.locator(".khadim-path")
                if close_box and stage.count() == 1 and path.count() == 1:
                    path_box = path.bounding_box()
                    stage_box = stage.bounding_box()
                    if path_box and stage_box:
                        stage.evaluate(
                            """(node, values) => {
                                node.style.left = `${values.x}px`;
                                node.style.top = `${values.y}px`;
                            }""",
                            {
                                "x": close_box["x"] + close_box["width"] / 2 - path_box["x"] - stage_box["width"] / 2,
                                "y": close_box["y"] + close_box["height"] / 2 - path_box["y"] - stage_box["height"] / 2,
                            },
                        )
                        page.wait_for_timeout(100)
                hit_target = element_at(page, close_box) if close_box else None
                close.click()
                page.wait_for_timeout(100)
                closed_by_button = panel.get_attribute("hidden") is not None

                toggle.click()
                page.wait_for_timeout(100)
                page.keyboard.press("Escape")
                page.wait_for_timeout(100)
                closed_by_escape = panel.get_attribute("hidden") is not None
                results.append({
                    "route": route,
                    "viewport": f"{width}x{height}",
                    "status": "pass" if opened and closed_by_button and closed_by_escape and not console_errors else "fail",
                    "opened": opened,
                    "closed_by_button": closed_by_button,
                    "closed_by_escape": closed_by_escape,
                    "hit_target": hit_target,
                    "console_errors": console_errors[:3],
                })

        context.close()
        browser.close()

    print(json.dumps(results, ensure_ascii=False, indent=2))
    return 0 if all(result.get("status") == "pass" for result in results) else 1


if __name__ == "__main__":
    raise SystemExit(main())

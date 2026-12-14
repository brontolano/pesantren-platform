"""Small browser acceptance check for the central public chat surfaces."""

import json
import os
import sys
from urllib.parse import urljoin

from playwright.sync_api import sync_playwright


BASE_URL = os.environ.get("BROWSER_MVP_BASE_URL", "http://127.0.0.1:8088").rstrip("/")
EXPECT_AI = os.environ.get("BROWSER_MVP_EXPECT_AI", "false").lower() == "true"


def main() -> int:
    errors = []
    results = []

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True)
        context = browser.new_context()
        page = context.new_page()
        page.on("console", lambda message: errors.append(f"console:{message.type}:{message.text}")
                if message.type == "error" else None)
        page.on("pageerror", lambda exception: errors.append(f"pageerror:{exception}"))

        for path in ("/", "/daftar", "/chat"):
            response = page.goto(urljoin(BASE_URL + "/", path.lstrip("/")), wait_until="networkidle")
            if response is None or response.status != 200:
                raise AssertionError(f"{path} tidak merespons 200")
            chat = page.locator("[data-central-chat]")
            if chat.count() != 1:
                raise AssertionError(f"{path} tidak memuat satu widget chat")
            results.append({"path": path, "status": response.status, "widget": True})

        page.goto(urljoin(BASE_URL + "/", "chat"), wait_until="networkidle")
        assert page.locator("[data-chat-consent-submit]").count() == 0
        assert page.locator(".chat-processing-note").is_visible()
        page.locator("[data-chat-form]").wait_for(state="visible")
        page.locator("[data-chat-input]").fill("Halo, apa itu Pesantren.online?")
        with page.expect_response(
            lambda response: response.request.method == "POST"
            and response.url.rstrip("/").endswith("/chat/central/message")
        ) as message_response:
            page.locator("[data-chat-form]").locator("button[type=submit]").click()
        response = message_response.value
        payload = response.json()
        if response.status != 200 or payload.get("guest", {}).get("text") != "Halo, apa itu Pesantren.online?":
            raise AssertionError("endpoint message tidak menerima pesan yang dikirim")
        if EXPECT_AI:
            reply = payload.get("reply") or {}
            reply_text = reply.get("text") or ""
            if reply.get("sender") != "ai" or not reply_text.strip():
                raise AssertionError("provider AI pusat tidak menghasilkan balasan AI")
        page.locator("[data-chat-messages]").wait_for(state="visible")
        if page.locator("[data-chat-messages] .central-chat-message").count() < 1:
            raise AssertionError("chat tidak menampilkan pesan setelah submit")
        results.append({
            "path": "/chat",
            "direct_start": True,
            "message_submit": True,
            "ai_runtime": "compatible" if EXPECT_AI else "disabled-or-configured",
        })

        browser.close()

    if errors:
        raise AssertionError("; ".join(errors))

    print(json.dumps({"base_url": BASE_URL, "results": results, "errors": []}, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except Exception as exception:
        print(json.dumps({"base_url": BASE_URL, "error": str(exception)}, ensure_ascii=False))
        raise

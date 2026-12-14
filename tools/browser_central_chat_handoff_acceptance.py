"""Browser acceptance for the central-to-demo Chat handoff."""

import json
import os
from urllib.parse import urljoin

from playwright.sync_api import TimeoutError as PlaywrightTimeoutError
from playwright.sync_api import sync_playwright


CENTRAL_URL = os.environ.get("BROWSER_MVP_BASE_URL", "http://127.0.0.1:8088").rstrip("/")
DEMO_URL = os.environ.get("BROWSER_DEMO_BASE_URL", "http://demo-chat.localhost:8088").rstrip("/")


def main() -> int:
    errors = []
    network = []
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True)
        context = browser.new_context()
        page = context.new_page()

        def capture_console(message):
            if message.type == "error":
                errors.append(f"console:{message.type}:{message.text}")

        page.on("console", capture_console)
        page.on("pageerror", lambda exception: errors.append(f"pageerror:{exception}"))

        def capture_response(response):
            if "/chat/central/handoff/" not in response.url:
                return
            network.append({"url": response.url, "status": response.status})

        page.on("response", capture_response)

        response = page.goto(urljoin(CENTRAL_URL + "/", "chat"), wait_until="networkidle")
        if response is None or response.status != 200:
            raise AssertionError("halaman Chat pusat tidak merespons 200")

        page.locator("[data-chat-input]").fill("Halo")
        with page.expect_response(lambda response: response.url.endswith("/chat/central/message")):
            page.locator("[data-chat-send]").click()
        page.locator("[data-chat-form]").wait_for(state="visible")
        central_token = page.evaluate("window.localStorage.getItem('pesantren.central_chat.session')")
        if not central_token:
            raise AssertionError("session Chat pusat tidak tersimpan")
        chat_data = page.locator("[data-central-chat]").evaluate(
            "element => ({demoUrl: element.dataset.demoUrl, issueUrl: element.dataset.handoffIssueUrl})"
        )
        if chat_data["demoUrl"] != DEMO_URL or not chat_data["issueUrl"]:
            raise AssertionError(f"konfigurasi handoff browser tidak aktif: {chat_data}")
        source_csrf = page.locator("[data-central-chat]").get_attribute("data-csrf") or ""
        direct_issue = page.evaluate(
            """async ({url, sessionToken, destinationUrl, csrf}) => {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf || '',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({session_token: sessionToken, destination_url: destinationUrl}),
                });
                return {status: response.status, body: await response.json()};
            }""",
            {
                "url": chat_data["issueUrl"],
                "sessionToken": central_token,
                "destinationUrl": DEMO_URL + "/chat",
                "csrf": source_csrf,
            },
        )
        if direct_issue["status"] != 200 or not direct_issue["body"].get("handoff_token"):
            raise AssertionError(f"endpoint issue gagal: status={direct_issue['status']}")
        handoff_url = f"{DEMO_URL}/chat#chat_handoff={direct_issue['body']['handoff_token']}"
        response = page.goto(handoff_url, wait_until="networkidle")
        if response is None or response.status != 200:
            raise AssertionError(f"halaman demo handoff tidak merespons 200: {response.status if response else None}")

        try:
            page.wait_for_function(
                "() => !window.location.hash.includes('chat_handoff=')",
                timeout=10000,
            )
        except PlaywrightTimeoutError:
            demo_data = page.locator("[data-central-chat]").evaluate(
                "element => ({acceptUrl: element.dataset.handoffAcceptUrl, sessionUrl: element.dataset.sessionUrl, host: location.host})"
            ) if page.locator("[data-central-chat]").count() else None
            raise AssertionError(
                f"fragment handoff tidak dibersihkan: url={page.url}; widget={page.locator('[data-central-chat]').count()}; "
                f"data={demo_data}; responses={network}; errors={errors}"
            )
        if page.url != DEMO_URL + "/chat":
            raise AssertionError(f"fragment handoff tidak dibersihkan: {page.url}")
        if page.locator("[data-central-chat]").count() != 1:
            raise AssertionError("widget Chat demo tidak tersedia")
        demo_token = page.evaluate("window.localStorage.getItem('pesantren.central_chat.session')")
        if demo_token != central_token:
            raise AssertionError("session Chat demo tidak sama dengan session pusat")

        browser.close()

    if errors:
        raise AssertionError("; ".join(errors))

    print(json.dumps({
        "central_url": CENTRAL_URL,
        "demo_url": DEMO_URL,
        "handoff_fragment_seen": "#chat_handoff=" in handoff_url,
        "fragment_cleared": True,
        "session_preserved": True,
        "errors": [],
    }, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except Exception as exception:
        print(json.dumps({"central_url": CENTRAL_URL, "demo_url": DEMO_URL, "error": str(exception)}, ensure_ascii=False))
        raise

"""Smoke test for the central platform dashboard.

Authenticated checks are opt-in via PLATFORM_BROWSER_EMAIL and
PLATFORM_BROWSER_PASSWORD; credentials are never written to disk or output.
"""

import os
import re
import json
import time
from pathlib import Path
from urllib.parse import urlsplit

from playwright.sync_api import sync_playwright


BASE_URL = os.environ.get("BROWSER_MVP_BASE_URL", "http://127.0.0.1:8000").rstrip("/")
EMAIL = os.environ.get("PLATFORM_BROWSER_EMAIL")
PASSWORD = os.environ.get("PLATFORM_BROWSER_PASSWORD")
AUTH_PATHS = tuple(
    path.strip()
    for path in os.environ.get(
        "PLATFORM_BROWSER_PATHS",
        "/platform,/platform/server,/platform/ai-platform,/platform/platform-ai-provider-configs",
    ).split(",")
    if path.strip()
)
EDITORIAL_ACCEPTANCE = os.environ.get("PLATFORM_BROWSER_EDITOR", "0").lower() in {
    "1",
    "true",
    "yes",
}
EDITORIAL_INTERACTIONS = os.environ.get("PLATFORM_BROWSER_EDITOR_INTERACTIONS", "0").lower() in {
    "1",
    "true",
    "yes",
}
ARTICLE_ID = os.environ.get("PLATFORM_BROWSER_ARTICLE_ID")
MEDIA_FILE = os.environ.get("PLATFORM_BROWSER_MEDIA_FILE")
MEDIA_FILES = tuple(
    path.strip()
    for path in os.environ.get("PLATFORM_BROWSER_MEDIA_FILES", "").split(os.pathsep)
    if path.strip()
) or ((MEDIA_FILE,) if MEDIA_FILE else ())
RECOVERY_MEDIA_FILE = os.environ.get("PLATFORM_BROWSER_RECOVERY_MEDIA_FILE")
PARTIAL_FAILURE_MEDIA_FILES = tuple(
    path.strip()
    for path in os.environ.get("PLATFORM_BROWSER_PARTIAL_FAILURE_MEDIA_FILES", "").split(os.pathsep)
    if path.strip()
)
RETRY_MEDIA_NAME = os.environ.get("PLATFORM_BROWSER_RETRY_MEDIA_NAME")
PERMANENT_MEDIA_NAME = os.environ.get("PLATFORM_BROWSER_PERMANENT_MEDIA_NAME")
TRACE_ENABLED = os.environ.get("PLATFORM_BROWSER_TRACE", "0").lower() in {
    "1",
    "true",
    "yes",
}
TRACE_OUTPUT = Path(
    os.environ.get(
        "PLATFORM_BROWSER_TRACE_OUTPUT",
        "storage/framework/testing/platform-dashboard-trace.json",
    )
)
NAVIGATION_TRACE: list[dict] = []


def viewport_from_environment() -> dict[str, int]:
    raw_viewport = os.environ.get("PLATFORM_BROWSER_VIEWPORT", "1440x900")
    try:
        width, height = (int(value) for value in raw_viewport.lower().split("x", 1))
    except ValueError as exception:
        raise AssertionError(
            "PLATFORM_BROWSER_VIEWPORT harus berbentuk WIDTHxHEIGHT, misalnya 390x844"
        ) from exception

    if width < 320 or height < 480:
        raise AssertionError("Viewport browser terlalu kecil untuk acceptance")

    return {"width": width, "height": height}


def wait_for_page(page, path: str) -> None:
    # Filament pages can render a large navigation tree and several Livewire
    # assets on a cold local PHP server. DOM readiness is the acceptance point;
    # waiting for network idle makes a healthy page look hung on this stack.
    started_at = time.perf_counter()
    page.evaluate("performance.clearResourceTimings()")
    response = page.goto(BASE_URL + path, wait_until="domcontentloaded", timeout=120_000)
    if response is None or response.status >= 500:
        raise AssertionError(f"HTTP gagal untuk {path}: {response.status if response else 'none'}")

    # Platform routes are Inertia surfaces. A successful HTTP response alone is
    # not enough: wait until the shared shell is attached so a slow/hydration
    # failure cannot be reported as a false-positive blank page.
    if "/platform/login" not in page.url:
        page.locator(".platform-app").wait_for(state="attached", timeout=120_000)

    if TRACE_ENABLED:
        resources = page.evaluate(
            """
            () => performance.getEntriesByType('resource').map((entry) => ({
                path: new URL(entry.name, window.location.origin).pathname,
                duration_ms: Math.round(entry.duration),
                transfer_bytes: entry.transferSize || 0,
            }))
            """
        )
        NAVIGATION_TRACE.append(
            {
                "requested_path": path,
                "final_path": urlsplit(page.url).path,
                "status": response.status,
                "elapsed_ms": round((time.perf_counter() - started_at) * 1000),
                "resource_count": len(resources),
                "resource_duration_ms": round(
                    sum(resource["duration_ms"] for resource in resources)
                ),
                "resources": resources,
            }
        )


def assert_mobile_layout(page, path: str, viewport: dict[str, int]) -> None:
    if viewport["width"] > 700:
        return

    layout = page.evaluate(
        """
        () => ({
            viewport_width: window.innerWidth,
            document_width: document.documentElement.scrollWidth,
            body_width: document.body.scrollWidth,
            populated_tables: [...document.querySelectorAll('table')]
                .map(table => ({
                    rows: [...table.querySelectorAll('tbody tr')]
                        .filter(row => !row.querySelector('td[colspan]')
                            && !row.classList.contains('platform-table-empty')
                            && !row.classList.contains('platform-response-empty-row')).length,
                    labelled_cells: table.querySelectorAll('tbody [data-label]').length,
                }))
                .filter(table => table.rows.length),
            overflowing_nodes: [...document.querySelectorAll('body *')]
                .map(element => {
                    const rect = element.getBoundingClientRect();
                    return {
                        tag: element.tagName.toLowerCase(),
                        class_name: element.className?.toString?.().slice(0, 120) || '',
                        left: Math.round(rect.left),
                        right: Math.round(rect.right),
                        width: Math.round(rect.width),
                    };
                })
                .filter(item => item.right > window.innerWidth + 1)
                .slice(0, 12),
        })
        """
    )
    if (
        layout["document_width"] > layout["viewport_width"] + 1
        or layout["body_width"] > layout["viewport_width"] + 1
    ):
        raise AssertionError(f"Layout mobile melebar pada {path}: {layout}")

    for table in layout["populated_tables"]:
        if table["labelled_cells"] < table["rows"]:
            raise AssertionError(f"Tabel mobile belum memiliki label kartu pada {path}: {layout}")

    print(f"mobile layout: {path} tidak overflow dan tabel berlabel OK")


def main() -> None:
    if MEDIA_FILES and PARTIAL_FAILURE_MEDIA_FILES:
        raise AssertionError(
            "Gunakan PLATFORM_BROWSER_MEDIA_FILES atau "
            "PLATFORM_BROWSER_PARTIAL_FAILURE_MEDIA_FILES, bukan keduanya"
        )

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True)
        viewport = viewport_from_environment()
        page = browser.new_page(viewport=viewport)
        console_errors = []
        page_errors = []
        livewire_failures = []
        http_failures = []
        upload_requests = []
        expected_recovery_upload_urls = set()
        page.on("console", lambda message: console_errors.append(message.text) if message.type == "error" else None)
        page.on(
            "pageerror",
            lambda error: page_errors.append(getattr(error, "stack", None) or str(error)),
        )
        page.on(
            "response",
            lambda response: livewire_failures.append((response.status, response.url))
            if "livewire" in response.url and response.status >= 400
            else None,
        )
        page.on(
            "request",
            lambda request: upload_requests.append(request.url)
            if "upload" in request.url.lower()
            else None,
        )
        page.on(
            "response",
            lambda response: http_failures.append((response.status, response.url))
            if response.status >= 400
            else None,
        )

        wait_for_page(page, "/platform/login")
        assert page.locator("input[type=email]").count() == 1
        assert page.locator("input[type=password]").count() == 1
        print("public: /platform/login OK")

        wait_for_page(page, "/platform")
        assert "/platform/login" in page.url
        print("auth guard: /platform redirects to login OK")

        if EMAIL and PASSWORD:
            wait_for_page(page, "/platform/login")
            page.locator("input[type=email]").fill(EMAIL)
            page.locator("input[type=password]").fill(PASSWORD)
            with page.expect_response(lambda response: "livewire" in response.url) as login_response_info:
                page.get_by_role("button", name="Masuk").click()
            login_response = login_response_info.value
            try:
                page.wait_for_url(re.compile(r"/platform(?:$|/(?!login))"), timeout=120_000)
            except Exception:
                # Keep the validation message below useful when Livewire returns
                # a normal 200 response but authentication remains on the form.
                pass
            if "/platform" not in page.url or "/login" in page.url:
                alerts = (
                    page.locator('[role="alert"]').all_inner_texts()
                    + page.locator('.platform-login-error').all_inner_texts()
                )
                raise AssertionError(
                    f"Login browser gagal; URL akhir {page.url}; pesan: {alerts}; "
                    f"respons Livewire: {login_response.status}; "
                    f"respons Livewire gagal: {livewire_failures}"
                )

            for path in AUTH_PATHS:
                wait_for_page(page, path)
                assert "/login" not in page.url
                assert_mobile_layout(page, path, viewport)
                print(f"authenticated: {path} OK")

                if path == "/platform":
                    assert page.get_by_text("Peta mitra", exact=True).count() >= 1, (
                        "Section Peta mitra tidak ditemukan pada dashboard"
                    )
                    assert page.get_by_text("Kondisi layanan", exact=True).count() >= 1, (
                        "Section Kondisi layanan tidak ditemukan pada dashboard"
                    )
                    print("dashboard Theme 1: Peta mitra/Kondisi layanan OK")

                if path == "/platform/server":
                    assert page.get_by_text("Kunjungan situs pusat", exact=True).count() >= 1, (
                        f"Seri metrik pusat tidak ditemukan pada {path}"
                    )
                    assert page.get_by_text("Kunjungan seluruh situs mitra", exact=True).count() >= 1, (
                        f"Seri metrik tenant tidak ditemukan pada {path}"
                    )
                    print(f"traffic series: {path} central/tenant labels OK")

                if path == "/platform/platform-ai-provider-configs":
                    assert page.get_by_text("Provider AI tenant", exact=False).count() >= 1, (
                        "Heading resource Provider AI tenant tidak ditemukan"
                    )
                    assert page.get_by_text("Buat provider", exact=True).count() >= 1, (
                        "Tombol buat provider tidak ditemukan"
                    )
                    print("provider AI tenant: halaman list dan tombol buat OK")

            if EDITORIAL_ACCEPTANCE:
                editorial_paths = (
                    "/platform/central-articles",
                    "/platform/central-articles/create",
                    "/platform/central-media-files",
                )
                for path in editorial_paths:
                    wait_for_page(page, path)
                    assert "/login" not in page.url
                    print(f"editorial: {path} OK")

                assert page.locator("#brand-assets-title").count() == 0, (
                    "Katalog brand tidak boleh ikut dirender di brandLogo Filament"
                )

                headings = page.locator("h1, h2").all_inner_texts()
                assert any(
                    "media" in heading.lower() or "unggah" in heading.lower()
                    for heading in headings
                ), f"Heading pustaka media tidak ditemukan: {headings}"
                print("editorial: Blog Pusat, editor artikel, dan Pustaka Media OK")

                if EDITORIAL_INTERACTIONS and ARTICLE_ID:
                    wait_for_page(page, f"/platform/central-articles/{ARTICLE_ID}/edit")
                    summary = page.get_by_label("Ringkasan")
                    assert summary.count() == 1, "Field Ringkasan tidak ditemukan pada editor"
                    summary.fill("Browser acceptance autosave")
                    saved = page.locator("p").filter(has_text="Draf tersimpan pukul")
                    saved.last.wait_for(state="visible", timeout=45_000)
                    print("editorial interaction: autosave OK")

                if MEDIA_FILES:
                    wait_for_page(page, "/platform/central-media-files/create")
                    file_input = page.locator("input[type=file]").last
                    file_input.set_input_files(
                        list(MEDIA_FILES) if len(MEDIA_FILES) > 1 else MEDIA_FILES[0]
                    )
                    page.wait_for_function(
                        """
                        expected => {
                            const statuses = [...document.querySelectorAll('.filepond--file-status-main')];
                            return statuses.length >= expected
                                && statuses.slice(0, expected).every(status =>
                                    status.textContent.includes('Upload complete')
                                );
                        }
                        """,
                        arg=len(MEDIA_FILES),
                        timeout=120_000,
                    )
                    print(
                        f"editorial interaction: media upload transfer OK ({len(MEDIA_FILES)} file(s))"
                    )

                    # Filament renders both "Create" and "Create & create another".
                    # Use the exact submit action so the browser acceptance verifies
                    # registration of the uploaded path, not only FilePond transfer.
                    create = page.get_by_role(
                        "button", name=re.compile(r"^(Create|Buat)$", re.IGNORECASE)
                    )
                    assert create.count() == 1, "Tombol submit Create tidak unik"
                    with page.expect_response(
                        lambda response: "livewire" in response.url
                        and response.request.method == "POST",
                        timeout=120_000,
                    ) as create_response_info:
                        create.click()
                    create_response = create_response_info.value
                    assert create_response.status < 400, (
                        f"Registrasi media gagal: HTTP {create_response.status}"
                    )

                    wait_for_page(page, "/platform/central-media-files")
                    for media_file in MEDIA_FILES:
                        media_name = Path(media_file).name
                        assert page.get_by_text(media_name, exact=True).count() >= 1, (
                            f"Record media {media_name} tidak ditemukan di Pustaka Media"
                        )
                    print(
                        f"editorial interaction: media registration OK ({len(MEDIA_FILES)} file(s))"
                    )

                if PARTIAL_FAILURE_MEDIA_FILES:
                    if len(PARTIAL_FAILURE_MEDIA_FILES) < 2:
                        raise AssertionError(
                            "Partial failure browser memerlukan sedikitnya dua berkas"
                        )

                    wait_for_page(page, "/platform/central-media-files/create")
                    partial_state = {"failed": False, "requests": 0}
                    expected_partial_upload_urls = set()

                    def fail_last_upload(route) -> None:
                        if "/upload-file" not in route.request.url:
                            route.continue_()
                            return

                        partial_state["requests"] += 1
                        if (
                            partial_state["requests"] == len(PARTIAL_FAILURE_MEDIA_FILES)
                            and not partial_state["failed"]
                        ):
                            partial_state["failed"] = True
                            expected_partial_upload_urls.add(route.request.url)
                            route.fulfill(
                                status=503,
                                content_type="application/json",
                                body='{"message":"Simulated partial upload failure"}',
                            )
                            return

                        route.continue_()

                    page.route("**/upload-file*", fail_last_upload)
                    page.locator("input[type=file]").last.set_input_files(
                        list(PARTIAL_FAILURE_MEDIA_FILES)
                    )
                    try:
                        page.wait_for_function(
                            """
                            expected => {
                                const statuses = [...document.querySelectorAll('.filepond--file-status-main')];
                                const completed = statuses.filter(status =>
                                    status.textContent.includes('Upload complete')
                                ).length;
                                return completed >= expected - 1;
                            }
                            """,
                            arg=len(PARTIAL_FAILURE_MEDIA_FILES),
                            timeout=120_000,
                        )
                        retry = page.locator(
                            ".filepond--action-retry-item-processing:not([disabled])"
                        )
                        retry.wait_for(state="visible", timeout=30_000)
                        assert partial_state["failed"], (
                            "Partial failure browser tidak menemukan request upload yang gagal"
                        )
                        completed = page.locator(".filepond--file-status-main").filter(
                            has_text="Upload complete"
                        )
                        assert completed.count() >= len(PARTIAL_FAILURE_MEDIA_FILES) - 1, (
                            "Upload yang berhasil tidak tetap terlihat saat satu item gagal"
                        )
                        print(
                            "editorial interaction: partial upload failure state OK "
                            f"({len(PARTIAL_FAILURE_MEDIA_FILES) - 1} berhasil, 1 retry)"
                        )
                    finally:
                        page.unroute("**/upload-file*", fail_last_upload)

                    console_errors[:] = [
                        error for error in console_errors
                        if "503 (Service Unavailable)" not in error
                    ]
                    http_failures[:] = [
                        failure for failure in http_failures
                        if failure[1] not in expected_partial_upload_urls
                    ]

                if RECOVERY_MEDIA_FILE:
                    wait_for_page(page, "/platform/central-media-files/create")
                    failed_once = {"value": False}

                    def fail_first_upload(route) -> None:
                        if not failed_once["value"] and "/upload-file" in route.request.url:
                            failed_once["value"] = True
                            expected_recovery_upload_urls.add(route.request.url)
                            # FilePond treats an aborted XHR as a user cancel and
                            # keeps its retry action hidden. A transient HTTP 503
                            # exercises the actual processing-error/retry state.
                            route.fulfill(
                                status=503,
                                content_type="application/json",
                                body='{"message":"Simulated transient upload failure"}',
                            )
                            return
                        route.continue_()

                    page.route("**/upload-file*", fail_first_upload)
                    page.locator("input[type=file]").last.set_input_files(RECOVERY_MEDIA_FILE)
                    retry = page.locator(".filepond--action-retry-item-processing")
                    page.wait_for_timeout(5_000)
                    if not failed_once["value"]:
                        raise AssertionError(
                            f"Simulasi recovery tidak menemukan request upload; request: {upload_requests}"
                        )
                    try:
                        retry.wait_for(state="visible", timeout=15_000)
                    except Exception as exception:
                        statuses = page.locator(".filepond--file-status-main").all_inner_texts()
                        substatuses = page.locator(".filepond--file-status-sub").all_inner_texts()
                        raise AssertionError(
                            {
                                "message": "Request upload sudah gagal tetapi FilePond tidak menampilkan retry",
                                "statuses": statuses,
                                "substatuses": substatuses,
                                "retry_disabled": retry.get_attribute("disabled"),
                                "requests": upload_requests,
                            }
                        ) from exception
                    assert failed_once["value"], "Simulasi koneksi gagal tidak memutus upload FilePond"
                    page.unroute("**/upload-file*", fail_first_upload)
                    retry.click()
                    page.wait_for_function(
                        """
                        () => [...document.querySelectorAll('.filepond--file-status-main')]
                            .some(status => status.textContent.includes('Upload complete'))
                        """,
                        timeout=120_000,
                    )
                    # The 503 and its browser resource warning are intentional
                    # in this mode. Keep all other console/page/HTTP failures
                    # subject to the normal acceptance assertion.
                    console_errors[:] = [
                        error for error in console_errors
                        if "503 (Service Unavailable)" not in error
                    ]
                    http_failures[:] = [
                        failure for failure in http_failures
                        if failure[1] not in expected_recovery_upload_urls
                    ]
                    print("editorial interaction: upload recovery after transient connection failure OK")

                if RETRY_MEDIA_NAME:
                    wait_for_page(page, "/platform/central-media-upload-attempts")
                    failed_media = page.get_by_text(RETRY_MEDIA_NAME, exact=True)
                    assert failed_media.count() >= 1, (
                        f"Attempt gagal {RETRY_MEDIA_NAME} tidak ditemukan"
                    )
                    retry = page.get_by_role(
                        "button", name=re.compile(r"^Coba lagi$", re.IGNORECASE)
                    )
                    assert retry.count() == 1, "Aksi Coba lagi tidak unik"
                    retry.click()
                    confirm = page.get_by_role(
                        "button", name=re.compile(r"^(Confirm|Konfirmasi)$", re.IGNORECASE)
                    )
                    confirm.wait_for(state="visible", timeout=30_000)
                    confirm.click()
                    failed_media.wait_for(state="detached", timeout=120_000)
                    wait_for_page(page, "/platform/central-media-files")
                    assert page.get_by_text(RETRY_MEDIA_NAME, exact=True).count() >= 1, (
                        f"Media hasil retry {RETRY_MEDIA_NAME} tidak ditemukan di Pustaka Media"
                    )
                    print("editorial interaction: media retry registration OK")

                if PERMANENT_MEDIA_NAME:
                    wait_for_page(page, "/platform/central-media-upload-attempts")
                    permanent_media = page.get_by_text(PERMANENT_MEDIA_NAME, exact=True)
                    assert permanent_media.count() >= 1, (
                        f"Attempt gagal permanen {PERMANENT_MEDIA_NAME} tidak ditemukan"
                    )
                    permanent_row = page.get_by_role("row").filter(has_text=PERMANENT_MEDIA_NAME)
                    assert permanent_row.count() == 1, "Baris gagal permanen tidak unik"
                    assert permanent_row.get_by_role(
                        "button", name=re.compile(r"^Coba lagi$", re.IGNORECASE)
                    ).count() == 0, "Gagal permanen tidak boleh menawarkan retry"
                    assert permanent_row.get_by_text(
                        re.compile(r"Gagal permanen|Batas retry tercapai", re.IGNORECASE)
                    ).count() == 1, "Status gagal permanen tidak terlihat"
                    print("editorial interaction: permanent media failure state OK")

            screenshot = Path("storage/framework/testing/platform-dashboard-smoke.png")
            screenshot.parent.mkdir(parents=True, exist_ok=True)
            page.screenshot(path=str(screenshot), full_page=True)
            print(f"screenshot: {screenshot}")
        else:
            print("authenticated: SKIPPED (set PLATFORM_BROWSER_EMAIL/PASSWORD to run)")

        if console_errors or page_errors:
            raise AssertionError({
                "console_errors": console_errors,
                "page_errors": page_errors,
                "http_failures": http_failures,
            })

        if TRACE_ENABLED:
            TRACE_OUTPUT.parent.mkdir(parents=True, exist_ok=True)
            TRACE_OUTPUT.write_text(
                json.dumps(
                    {
                        "base_url": BASE_URL,
                        "viewport": viewport,
                        "cache": "fresh browser context",
                        "navigations": NAVIGATION_TRACE,
                    },
                    ensure_ascii=False,
                    indent=2,
                ),
                encoding="utf-8",
            )
            print(f"trace: {TRACE_OUTPUT}")

        browser.close()


if __name__ == "__main__":
    main()

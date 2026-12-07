from pathlib import Path
from base64 import b64decode
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1] / "public/assets/brand/icons/modules"
names = sorted(root.glob("*.svg"))

with sync_playwright() as playwright:
    browser = playwright.chromium.launch(
        executable_path="C:/Program Files/Google/Chrome/Application/chrome.exe",
        headless=True,
        args=["--no-sandbox"],
    )
    page = browser.new_page()
    for svg_path in names:
        svg = svg_path.read_text(encoding="utf-8")
        page.set_content(f'<div id="icon" style="width:256px;height:256px">{svg}</div>')
        page.locator("#icon").screenshot(path=str(root / f"{svg_path.stem}.png"), omit_background=True)
    browser.close()

print(f"Rendered {len(names)} module mascot PNG files.")

from pathlib import Path
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1] / 'public/assets/brand/icons/300'
svg_root = root / 'svg'
png_root = root / 'png/256'
png_root.mkdir(parents=True, exist_ok=True)
files = list(svg_root.glob('*/*.svg'))
with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)
    page = browser.new_page(viewport={'width': 256, 'height': 256}, device_scale_factor=1)
    for svg in files:
        markup = svg.read_text(encoding='utf-8')
        page.set_content(f'''<style>html,body{{margin:0;width:256px;height:256px;background:transparent;display:grid;place-items:center}}svg{{width:232px;height:232px;display:block;overflow:visible}}</style><div id="canvas">{markup}</div>''')
        (png_root / svg.parent.name).mkdir(parents=True, exist_ok=True)
        page.screenshot(path=str(png_root / svg.parent.name / f'{svg.stem}.png'), omit_background=True)
    browser.close()
print(f'Rendered {len(files)} PNG icons')

import base64
import sys
from pathlib import Path
from playwright.sync_api import sync_playwright

source = Path(sys.argv[1])
theme = sys.argv[2]
root = Path(__file__).resolve().parents[1] / 'public/assets/brand/icons/300/png/256' / theme
keys = sorted(p.stem for p in (Path(__file__).resolve().parents[1] / 'public/assets/brand/icons/300/svg' / theme).glob('*.svg'))
with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)
    page = browser.new_page()
    page.goto(source.as_uri())
    page.wait_for_function('document.images[0].complete')
    for i, key in enumerate(keys[:50]):
        data = page.evaluate('''([index]) => { const img=document.images[0], c=document.createElement('canvas'); c.width=256;c.height=256; const x=c.getContext('2d'); const sw=img.naturalWidth/5, sh=img.naturalHeight/10; const pad=Math.min(sw,sh)*0.08; const sx=(index%5)*sw-pad, sy=Math.floor(index/5)*sh-pad; x.drawImage(img,sx,sy,sw+pad*2,sh+pad*2,0,0,256,256); return c.toDataURL('image/png'); }''', [i])
        root.mkdir(parents=True, exist_ok=True)
        (root / f'{key}.png').write_bytes(base64.b64decode(data.split(',',1)[1]))
    browser.close()
print(f'Generated {min(50,len(keys))} PNGs for {theme}')

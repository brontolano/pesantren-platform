from pathlib import Path
import base64
from playwright.sync_api import sync_playwright

source = Path(r'C:\Users\User\.codex\generated_images\01a24ba5-7679-76c3-b23c-e103e3f59fa0\exec-322b39fa-0911-4616-b8ca-c86ca7c1e7d5.png')
output = Path(__file__).resolve().parents[1] / 'public/assets/brand/icons/modules'
keys = [
    'core','kesantrian','keuangan','notifikasi','cms','ppdb','portal_wali','ledger',
    'pajak','payroll','pembiayaan','pengadaan','akademik','asrama','tahfidz','kesehatan',
    'kegiatan','mutu','crm','koperasi','file_storage','ai','voice','broadcast',
]
with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)
    page = browser.new_page()
    page.goto(source.as_uri())
    page.wait_for_function('document.images[0].complete')
    for index, key in enumerate(keys):
        data = page.evaluate('''([index]) => {
          const img = document.images[0], cols = 4, rows = 6;
          const sw = img.naturalWidth / cols, sh = img.naturalHeight / rows;
          const c = document.createElement('canvas'); c.width = 512; c.height = 512;
          const ctx = c.getContext('2d'); ctx.clearRect(0,0,512,512);
          const sx = (index % cols) * sw, sy = Math.floor(index / cols) * sh;
          const pad = 20, size = Math.min(sw, sh) - pad * 2;
          ctx.drawImage(img, sx, sy, sw, sh, pad, pad, size, size);
          const d = ctx.getImageData(0,0,512,512), px = d.data;
          for (let i=0;i<px.length;i+=4) {
            const r=px[i],g=px[i+1],b=px[i+2];
            if (g > r*1.06 && g > b*1.02 && r < 190 && b < 150) px[i+3]=0;
          }
          ctx.putImageData(d,0,0); return c.toDataURL('image/png');
        }''', [index])
        (output / f'{key}.png').write_bytes(base64.b64decode(data.split(',', 1)[1]))
    browser.close()
print(f'Generated {len(keys)} module mascot PNGs')

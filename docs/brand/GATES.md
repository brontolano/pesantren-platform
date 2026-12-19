# Gates: raster icon system

OWNS: public/assets/brand/icons/300/png/**, public/assets/brand/icons/modules/**, resources/views/brand/index.blade.php, tools/crop-theme-sheet.py, docs/brand/BRAND-MODULE-MASCOTS.md

Scope: production PNG icon themes and mascot module assets are present and the brand page references raster theme icons.

- [x] G1: six theme directories each contain 50 PNG icons
  CHECK: node -e "const fs=require('fs'); const p='public/assets/brand/icons/300/png/256'; const themes=fs.readdirSync(p).filter(x=>fs.statSync(p+'/'+x).isDirectory()); if(themes.length!==6) process.exit(1); for(const t of themes){const n=fs.readdirSync(p+'/'+t).filter(x=>x.endsWith('.png')).length; if(n<50) process.exit(1)} console.log('theme PNG verification passed')"
  EXPECT: theme PNG verification passed
  EVIDENCE: automatic-evidence=v1; definition-sha256=e2d7fea1ce027836b48948b714336d701339fac16e1034fe37e53b70fc3259dd; exit=0; EXPECT=matched; output-sha256=8dd6e432caf9fbb4e51ddf2654d1ce54469a4b0a15d86cb68cc13f5db9026782; output-bytes=30; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\GitHub_Brontolano\pesantren-platform; path=7238db398fb9/43 entries

- [ ] G2: module mascot PNG set and brand page raster references are valid
  CHECK: node -e "const fs=require('fs'); const m=JSON.parse(fs.readFileSync('public/assets/brand/icons/modules/manifest.json')); if(m.length!==22) process.exit(1); for(const x of m){if(!fs.existsSync('public/assets/brand/icons/modules/'+x.key+'.png')) process.exit(1)} const v=fs.readFileSync('resources/views/brand/index.blade.php','utf8'); if(!v.includes('assets/brand/icons/300/png/256/')) process.exit(1); console.log('raster integration verification passed')"
  EXPECT: raster integration verification passed
  EVIDENCE: pending

- [x] G3: brand route responds successfully
  CHECK: node -e "fetch('http://127.0.0.1:8088/brand').then(r=>{if(r.status!==200)process.exit(1); console.log('brand route verification passed')}).catch(()=>process.exit(1))"
  EXPECT: brand route verification passed
  EVIDENCE: automatic-evidence=v1; definition-sha256=448e8ba490b6c7517613e563a7086d8e31258ab5db1ca8af392b195fea5bc66a; exit=0; EXPECT=matched; output-sha256=baae6b28b9134923dd05e63c6a8ad3e28a6f5b0f79bdb543874f4e75d72800c7; output-bytes=32; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\GitHub_Brontolano\pesantren-platform; path=7238db398fb9/43 entries

- [ ] G4: brand page documents reusable PNG assets
  CHECK: node -e "const fs=require('fs'); const v=fs.readFileSync('resources/views/brand/index.blade.php','utf8'); if(!v.includes('Asset siap reuse')||!v.includes('manifest.json')||!v.includes('png/256')) process.exit(1); console.log('brand documentation verification passed')"
  EXPECT: brand documentation verification passed
  EVIDENCE: pending

- [ ] G5: icon labels come from the canonical CSV catalog
  CHECK: node -e "const fs=require('fs'); const v=fs.readFileSync('resources/views/brand/index.blade.php','utf8'); if(!v.includes('katalog.csv')||!v.includes('catalogNames')) process.exit(1); console.log('catalog naming verification passed')"
  EXPECT: catalog naming verification passed
  EVIDENCE: pending

- [x] G6: public About and Contact pages use dedicated views and the footer About link targets the named route
  CHECK: node -e "const fs=require('fs'); const c=fs.readFileSync('app/Http/Controllers/PublicPlatformController.php','utf8'); const f=fs.readFileSync('resources/views/partials/public-footer.blade.php','utf8'); if(!c.includes(\"public.'.($page === 'tentang' ? 'about' : 'contact')\")||!f.includes(\"route('public.about')\")) process.exit(1); console.log('public page routing verification passed')"
  EXPECT: public page routing verification passed
  EVIDENCE: automatic-evidence=v1; definition-sha256=615270d7e1f3b6d8edf72cdc881bed6e8358b9792102ae21b1288890b026c8e2; exit=0; EXPECT=matched; output-sha256=586486f267a661ba5aca78064a27ca505b6b23fef27f9067e75129a7a1a02899; output-bytes=40; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\GitHub_Brontolano\pesantren-platform; path=7238db398fb9/43 entries

- [x] G7: Contact page preserves the supplied Google Maps source and an embeddable map
  CHECK: node -e "const fs=require('fs'); const v=fs.readFileSync('resources/views/public/contact.blade.php','utf8'); if(!v.includes('share.google/Z2tWZIdp6XLGVYUVR')||!v.includes('google.com/maps?q=')||!v.includes('<iframe')) process.exit(1); console.log('contact map verification passed')"
  EXPECT: contact map verification passed
  EVIDENCE: automatic-evidence=v1; definition-sha256=7fa96fb20c9f0b978daf2a8465f5fcc2acebf76d82e514f5db142c60312cc1fe; exit=0; EXPECT=matched; output-sha256=9126a181827b818d9104a6d4bddf1ef6b4c0c1e2a59da0c267a1d3fbd63daf06; output-bytes=32; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\GitHub_Brontolano\pesantren-platform; path=7238db398fb9/43 entries

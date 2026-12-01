# Loop Engineering di Pesantren.online v2

Loop Engineering dikonfigurasi untuk Codex dengan pola **Daily Triage**, **L1 report-only**.

## Otomatis saat mulai tugas kode

Pada setiap tugas baru yang akan memeriksa, meninjau, atau mengubah kode di repo ini, `AGENTS.md` menginstruksikan Codex untuk menjalankan satu preflight lokal: membaca constraints, memeriksa bukti lokal yang aman, melaporkan temuan singkat, lalu melanjutkan tugas. Preflight tidak mengubah source, `STATE.md`, atau run log, dan tidak diulang pada pesan lanjutan dalam tugas yang sama.

## Pemeriksaan CLI manual

Di PowerShell, jalankan dari root repo:

```powershell
cd "C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2"
npx loop doctor .
```

Jangan menjalankan `npx loop` dari folder induk `PESANTREN ONLINE`, karena npm dapat mengambil paket berbeda yang kebetulan bernama `loop`.

## Batas keamanan

- Tidak ada Codex Automation atau jadwal berulang; trigger hanya saat Codex mulai tugas kode baru.
- Tidak ada network/MCP, subagent, source edits, tests/builds, commits, messages, database changes, atau deployment dalam triage.
- Sesi manual triage dapat memperbarui hanya `STATE.md` dan `loop-run-log.md` setelah diminta.
- Perubahan pada akses, isolasi tenant, provisioning, migrasi, donasi/rekening bank, data pribadi, dependensi, dan infrastruktur memerlukan persetujuan manusia.
- `gate.yaml` meminta eskalasi untuk jalur sensitif dan menolak auto-merge saat diperiksa dengan `loop-gate`; kebijakan ini bersifat advisory.

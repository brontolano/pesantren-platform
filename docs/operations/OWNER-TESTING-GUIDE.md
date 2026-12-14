# Panduan Pemilik Produk — Pengujian Pesantren.online

## Jawaban singkat

Untuk pengujian sekarang, cukup gunakan **Docker Desktop + localhost**.

- **Docker Desktop** adalah mesin lokal yang menjalankan aplikasi, database,
  Redis, worker, dan layanan pendukung.
- **localhost** adalah alamat aplikasi di komputer sendiri.
- **Staging** adalah server terpisah melalui internet, dengan database dan
  kredensial yang tidak bercampur dengan production.

Jadi, `http://localhost:8000` adalah lingkungan lokal, bukan staging dan bukan
production.

## Cara mulai menguji

1. Pastikan Docker Desktop terbuka dan Docker Engine berstatus `Running`.
2. Buka alamat berikut di browser:

   - Panel pusat: <http://localhost:8000/platform/login>
   - Website resmi: <http://localhost:8000/>
   - Live Chat: <http://localhost:8000/chat>

3. Gunakan akun uji lokal, bukan akun production atau akun tenant Asy-Syifaa.
4. Untuk menguji toggle sidebar, masuk ke panel pusat lalu klik tombol menu
   pada bar atas. Sidebar dapat diciutkan menjadi ikon dan dilebarkan kembali.
   Muat ulang halaman untuk memastikan pilihannya tersimpan.

Jika akun uji belum tersedia, jalankan perintah berikut di PowerShell dari
folder repository. Perintah akan meminta password secara interaktif; password
tidak perlu dikirim melalui chat dan tidak boleh dimasukkan ke file repository.

```powershell
.\scripts\start-local.ps1 -Port 8088 -CreateSuperAdmin
```

Kemudian buka <http://127.0.0.1:8088/platform/login>. Port `8088` hanya dipakai
untuk preview lokal alternatif jika port `8000` sedang dipakai.

## Status lokal yang sudah disiapkan

Pada pemeriksaan terakhir:

- `/up`, `/`, `/chat`, dan `/platform/login` merespons HTTP 200.
- PostgreSQL, Redis, scheduler, worker, worker AI, worker broadcast, dan
  ClamAV updater berjalan di Docker Compose.
- Live Chat pusat aktif.
- Provider AI compatible lokal aktif dan menyediakan model untuk pemeriksaan.
- Provider Ollama tidak tersedia di komputer lokal; ini tidak menghalangi jalur
  Chat karena provider compatible menjadi provider aktif.

## Apa itu staging?

Staging baru diperlukan setelah alur localhost disetujui. Staging minimal
memerlukan:

- server atau VPS terpisah dari production;
- subdomain, misalnya `stage.pesantren.online`;
- database, storage, secret, dan provider AI khusus staging;
- DNS/TLS dan egress yang dapat diverifikasi;
- tenant disposable atau pilot yang memang disetujui;
- pengujian notifikasi dan worker tanpa memakai tenant production.

Staging **bukan** Docker Desktop dan **bukan** `localhost`, walaupun staging
juga biasanya menjalankan Docker di servernya.

## Batas keamanan

- Jangan memasukkan akun, password, API key, atau data tenant production ke
  localhost.
- Jangan menguji dengan tenant Asy-Syifaa yang sedang aktif.
- Jangan menjalankan deployment atau mengubah VPS sebelum target staging,
  subdomain, dan database staging disepakati.

Urutan yang disarankan adalah: **localhost → review pemilik produk → staging
terisolasi → approval release → production**.

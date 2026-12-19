@extends('legal.layout')
@section('title', 'Syarat & Ketentuan Layanan')
@section('content')

<h1>Syarat & Ketentuan Layanan</h1>
<p class="updated">Terakhir diperbarui: 19 Desember 2026</p>

<p>Syarat dan ketentuan ini mengatur penggunaan layanan pesantren.online ("Platform") yang disediakan oleh PT Rojo Bronto Lano ("Penyedia"). Dengan menggunakan Platform, Anda menyetujui syarat berikut.</p>

<h2>1. Definisi</h2>
<ul>
    <li><strong>Platform:</strong> Sistem administrasi pesantren berbasis cloud di pesantren.online</li>
    <li><strong>Pengguna:</strong> Lembaga atau orang yang memperoleh akses ke layanan Platform</li>
    <li><strong>Pengguna akhir:</strong> Staf, guru, wali santri, atau pihak lain yang diberi akses oleh lembaga</li>
    <li><strong>Data Tenant:</strong> Semua data yang dimasukkan oleh Pengguna ke dalam Platform</li>
</ul>

<h2>2. Hak dan Pengelolaan Data</h2>
<div class="info-box">
    Hak, tanggung jawab, dan peran para pihak atas data mengikuti ketentuan hukum yang berlaku serta kesepakatan tertulis untuk layanan yang digunakan.
</div>
<p>Format ekspor, masa retensi, pemindahan, dan penghapusan data ditetapkan sesuai jenis layanan, ketentuan hukum, dan kesepakatan para pihak. Halaman ini tidak menetapkan jangka waktu atau format ekspor tertentu.</p>

<h2>3. Lingkup Layanan</h2>
<p>Platform menyediakan situs dan ruang kerja digital dengan kemampuan sesuai modul yang tersedia serta ruang lingkup yang disepakati untuk lembaga Anda.</p>
<ul>
    <li>Informasi dan layanan digital sesuai modul yang dipilih</li>
    <li>Pengelolaan akses sesuai peran yang ditetapkan</li>
    <li>Informasi bantuan melalui kanal kontak resmi</li>
</ul>

<h2>4. Kewajiban Pengguna</h2>
<ul>
    <li>Menjaga kerahasiaan kredensial login</li>
    <li>Tidak menggunakan Platform untuk tujuan melanggar hukum</li>
    <li>Memastikan data yang dimasukkan akurat dan sah</li>
</ul>

<h2>5. Larangan Penggunaan</h2>
<p>Pengguna dilarang:</p>
<ul>
    <li>Menyalin, memodifikasi, atau mendistribusikan kode sumber Platform</li>
    <li>Menggunakan Platform untuk menyimpan konten ilegal</li>
    <li>Mencoba mengakses data pesantren (tenant) lain</li>
    <li>Melakukan tindakan yang membahayakan keamanan atau ketersediaan Platform</li>
</ul>

<h2>6. Ruang Lingkup Kerja Sama</h2>
<p>Halaman ini tidak menetapkan harga, tagihan, metode pembayaran, atau syarat komersial. Jika suatu kerja sama mencakup ketentuan tersebut, rinciannya harus disepakati secara tertulis sebelum layanan terkait digunakan.</p>

<h2>7. Ketersediaan Layanan</h2>
<p>Ketersediaan dapat dipengaruhi pemeliharaan, jaringan, penyedia infrastruktur, atau keadaan lain di luar kendali kami. Halaman ini tidak menjanjikan angka uptime, waktu pemberitahuan, atau tingkat layanan tertentu.</p>

<h2>8. Batasan Tanggung Jawab</h2>
<p>PT Rojo Bronto Lano tidak bertanggung jawab atas:</p>
<ul>
    <li>Kerugian tidak langsung yang timbul dari penggunaan Platform</li>
    <li>Kehilangan data akibat kelalaian Pengguna</li>
    <li>Gangguan layanan akibat pihak ketiga (ISP, penyedia infrastruktur)</li>
</ul>
<p>Pembagian tanggung jawab mengikuti ketentuan hukum yang berlaku dan kesepakatan tertulis yang relevan. Halaman ini tidak menetapkan batas nominal atau periode tertentu.</p>

<h2>9. Penghentian Layanan</h2>
<ul>
    <li>Penghentian layanan mengikuti ruang lingkup dan kesepakatan tertulis yang berlaku.</li>
    <li>Akses, pemindahan, retensi, dan penghapusan data setelah layanan berakhir mengikuti jenis data, ketentuan hukum, dan kesepakatan para pihak.</li>
</ul>

<h2>10. Hukum yang Berlaku</h2>
<p>Syarat dan ketentuan ini tunduk pada hukum Republik Indonesia. Sengketa diselesaikan secara musyawarah, dan jika tidak tercapai, melalui Pengadilan Negeri Sumedang.</p>

<h2>11. Kontak</h2>
<p>Pertanyaan tentang syarat layanan: <a href="mailto:admin@brontolano.com">admin@brontolano.com</a> atau halaman <a href="{{ route('public.contact') }}">Kontak</a>.</p>

@endsection

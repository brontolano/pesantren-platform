@extends('legal.layout')
@section('title', 'Kebijakan Privasi')
@section('content')

<h1>Kebijakan Privasi</h1>
<p class="updated">Terakhir diperbarui: 19 Desember 2026</p>

<p>pesantren.online ("kami", "Platform") yang dikelola oleh PT Rojo Bronto Lano berkomitmen melindungi privasi pengguna. Kebijakan ini menjelaskan bagaimana kami mengumpulkan, menggunakan, dan melindungi data pribadi Anda sesuai dengan Undang-Undang Pelindungan Data Pribadi (UU PDP) No. 27 Tahun 2022.</p>

<h2>1. Data yang Kami Kumpulkan</h2>
<p>Jenis data yang diproses bergantung pada layanan yang digunakan dan informasi yang diberikan oleh pengguna atau lembaga. Data dapat mencakup:</p>
<ul>
    <li><strong>Data akun dan kontak:</strong> informasi yang diperlukan untuk mengenali pengguna dan menindaklanjuti permintaan.</li>
    <li><strong>Data lembaga:</strong> informasi yang dimasukkan lembaga ke ruang kerja sesuai layanan yang digunakan.</li>
    <li><strong>Data teknis:</strong> informasi penggunaan yang diperlukan untuk menjalankan layanan dan meninjau kendala.</li>
</ul>
<p>Rincian data untuk setiap fitur dan peran para pihak perlu ditetapkan sebelum data tersebut digunakan dalam layanan terkait.</p>

<h2>2. Tujuan Penggunaan Data</h2>
<ul>
    <li>Menyediakan layanan administrasi pesantren sesuai kontrak</li>
    <li>Menanggapi permintaan dan menyampaikan informasi terkait layanan yang digunakan</li>
    <li>Memelihara keamanan dan integritas sistem</li>
    <li>Memenuhi kewajiban hukum yang berlaku</li>
</ul>

<h2>3. Perlindungan Data Anak</h2>
<div class="info-box">
    Data santri dapat mencakup data anak. Sebelum data tersebut dimasukkan, lembaga dan pihak terkait perlu menetapkan tujuan, dasar pemrosesan, persetujuan yang diperlukan, akses, serta tanggung jawab masing-masing sesuai ketentuan yang berlaku. Rincian ini harus disepakati untuk layanan dan fitur terkait.
</div>

<h2>4. Isolasi & Keamanan Data</h2>
<p>Pengamanan teknis dan prosedural mengikuti kemampuan layanan serta konfigurasi yang berlaku. Detail kontrol, pembagian tanggung jawab, dan tata cara pemulihan perlu dijelaskan untuk layanan yang digunakan. Website ini tidak menyatakan sertifikasi atau audit keamanan eksternal.</p>

<h2>5. Pembagian Data dengan Pihak Ketiga</h2>
<p>Kami <strong>tidak menjual</strong> data pribadi Anda. Data hanya dibagikan kepada:</p>
<ul>
    <li>Penyedia layanan yang diperlukan untuk menjalankan fitur yang digunakan</li>
    <li>Pihak berwenang jika diwajibkan oleh hukum</li>
</ul>

<h2>6. Hak Subjek Data</h2>
<p>Sesuai UU PDP, Anda berhak:</p>
<ul>
    <li>Mengakses dan mendapatkan salinan data pribadi Anda</li>
    <li>Meminta perbaikan data yang tidak akurat</li>
    <li>Meminta penghapusan data (dengan batasan kontraktual dan hukum)</li>
    <li>Menarik persetujuan pemrosesan data</li>
    <li>Mengajukan keberatan atas pemrosesan data</li>
</ul>

<h2>7. Penyimpanan & Penghapusan Data</h2>
<p>Masa penyimpanan, pencadangan, pemindahan, dan penghapusan ditentukan berdasarkan jenis data, tujuan pemrosesan, ketentuan hukum, serta kesepakatan yang berlaku. Website ini tidak menetapkan jangka waktu retensi umum.</p>
<p>Permintaan terkait akses, koreksi, atau penghapusan data dapat disampaikan melalui kanal pada halaman <a href="{{ route('legal.account-deletion') }}">Penghapusan Akun &amp; Data</a>. Permintaan akan ditinjau sesuai peran para pihak dan ketentuan yang berlaku.</p>

<h2>8. Cookie</h2>
<p>Platform menggunakan cookie esensial untuk fungsi login dan keamanan. Lihat <a href="{{ route('legal.cookies') }}">Cookie Policy</a> kami untuk detail lengkap.</p>

<h2>9. Perubahan Kebijakan</h2>
<p>Kami dapat memperbarui kebijakan ini sewaktu-waktu. Perubahan material akan diinformasikan melalui email atau notifikasi di Platform.</p>

<h2>10. Kontak</h2>
<p>Untuk pertanyaan terkait privasi data, hubungi kami di <a href="mailto:admin@brontolano.com">admin@brontolano.com</a> atau kunjungi halaman <a href="{{ route('public.contact') }}">Kontak</a>.</p>

@endsection

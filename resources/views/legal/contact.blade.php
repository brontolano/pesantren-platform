@extends('legal.layout')
@section('title', 'Kontak')
@section('content')

<h1>Hubungi Kami</h1>
<p class="updated">pesantren.online oleh PT Rojo Bronto Lano</p>

<p>Silakan hubungi tim kami melalui kanal berikut sesuai kebutuhan lembaga Anda:</p>

<h2>Informasi kontak</h2>

<div style="background: #fff; border: 1px solid var(--line, #cfe0da); border-radius: 16px; padding: 2rem; margin: 1.5rem 0;">
    <p style="margin-bottom: 1.25rem;">
        <strong style="display: block; color: var(--ink, #102b3a); margin-bottom: 0.25rem;">Email</strong>
        <a href="mailto:admin@brontolano.com">admin@brontolano.com</a>
    </p>
    <p style="margin-bottom: 1.25rem;">
        <strong style="display: block; color: var(--ink, #102b3a); margin-bottom: 0.25rem;">WhatsApp</strong>
        <a href="https://wa.me/628557271197" target="_blank" rel="noopener">+62 855-7271-197</a>
    </p>
</div>

<h2>Kebutuhan yang dapat dihubungi</h2>
<ul>
    <li><strong>Konsultasi kebutuhan:</strong> memetakan pekerjaan lembaga dan urutan langkah awal</li>
    <li><strong>Dukungan teknis:</strong> kendala saat memakai layanan yang aktif</li>
    <li><strong>Model kerja sama:</strong> diskusi skema penggunaan dan cakupan modul sesuai tahap kesiapan</li>
    <li><strong>Kemitraan:</strong> peluang kolaborasi lintas lembaga atau komunitas</li>
    <li><strong>Privasi data:</strong> pertanyaan dan permintaan terkait data pribadi sesuai UU PDP</li>
</ul>

<h2>Perusahaan</h2>
<p><strong>PT Rojo Bronto Lano</strong><br>
Website: <a href="https://brontolano.com" target="_blank" rel="noopener">brontolano.com</a></p>

<div style="margin-top: 2rem;">
    <a href="https://wa.me/628557271197?text=Assalamu'alaikum,%20saya%20ingin%20berkonsultasi%20tentang%20pesantren.online" target="_blank" rel="noopener" style="display: inline-flex; align-items: center; gap: 0.5rem; background: var(--emerald, #087a58); color: #fff; padding: 0.75rem 1.5rem; border-radius: 10px; font-weight: 700; font-size: 0.95rem; text-decoration: none;">Chat via WhatsApp</a>
</div>

@endsection

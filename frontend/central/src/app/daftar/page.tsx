"use client";

import { useEffect, useState } from "react";

export default function PublicRegisterPage() {
  const [idempotencyKey, setIdempotencyKey] = useState("");
  useEffect(() => setIdempotencyKey(crypto.randomUUID()), []);
  return (
    <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
      <section className="dashboard-content" style={{ maxWidth: 720, margin: "0 auto", width: "100%" }}>
        <a href="/">← Kembali ke Pesantren.Online</a>
        <div className="dashboard-panel" style={{ marginTop: 16 }}>
          <p className="dashboard-eyebrow">MULAI BERSAMA</p>
          <h1>Konsultasikan kebutuhan lembaga</h1>
          <p>Isi data singkat berikut. Tim Pesantren.Online akan menghubungi Anda untuk langkah berikutnya.</p>
          <form method="post" action="/daftar" style={{ display: "grid", gap: 12, marginTop: 24 }}>
            <input type="hidden" name="idempotency_key" value={idempotencyKey} required />
            <label>Nama lembaga<input name="organization" required maxLength={180} /></label>
            <label>Jenis lembaga<input name="institution_type" required maxLength={80} placeholder="Pesantren, madrasah, sekolah…" /></label>
            <label>Nama kontak<input name="contact_name" required maxLength={120} /></label>
            <label>Email<input name="email" type="email" required maxLength={180} /></label>
            <label>WhatsApp<input name="whatsapp" maxLength={30} /></label>
            <label>Lokasi<input name="location" maxLength={255} /></label>
            <label>Kebutuhan lembaga<textarea name="need" required maxLength={2000} rows={5} /></label>
            <label><input type="checkbox" name="consent" value="1" required /> Saya menyetujui kebijakan privasi.</label>
            <button className="button-primary" type="submit">Kirim permintaan</button>
          </form>
        </div>
      </section>
    </main>
  );
}

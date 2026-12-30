"use client";

import { useEffect, useState } from "react";

export default function PublicActivationPage() {
  const [token, setToken] = useState("");
  useEffect(() => setToken(new URLSearchParams(window.location.search).get("token") ?? ""), []);
  return (
    <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
      <section className="dashboard-content" style={{ maxWidth: 560, margin: "0 auto", width: "100%" }}>
        <a href="/">← Kembali ke Pesantren.Online</a>
        <div className="dashboard-panel" style={{ marginTop: 16 }}>
          <p className="dashboard-eyebrow">AKTIVASI RUANG KERJA</p>
          <h1>Aktifkan akun lembaga</h1>
          <p>Gunakan token pada email aktivasi untuk membuat password administrator.</p>
          <form method="post" action="/aktivasi" style={{ display: "grid", gap: 12, marginTop: 24 }}>
            <label>Token aktivasi<input name="token" value={token} onChange={(event) => setToken(event.target.value)} required maxLength={64} /></label>
            <label>Password baru<input name="password" type="password" required minLength={12} maxLength={72} autoComplete="new-password" /></label>
            <label>Ulangi password<input name="password_confirmation" type="password" required minLength={12} maxLength={72} autoComplete="new-password" /></label>
            <button className="button-primary" type="submit">Aktifkan ruang kerja</button>
          </form>
        </div>
      </section>
    </main>
  );
}

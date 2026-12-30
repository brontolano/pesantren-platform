"use client";

import { FormEvent, useEffect, useState } from "react";

export default function PlatformLogin() {
  const [email, setEmail] = useState(""), [password, setPassword] = useState(""), [token, setToken] = useState(""), [busy, setBusy] = useState(false);
  useEffect(() => setToken(document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ""), []);
  const submit = (event: FormEvent<HTMLFormElement>) => { setBusy(true); const form = event.currentTarget; if (!form.checkValidity()) { event.preventDefault(); setBusy(false); } };
  return <main className="dashboard-shell" style={{ minHeight: "100vh", display: "grid", placeItems: "center" }}><section className="dashboard-panel dashboard-form" style={{ width: "min(100% - 2rem, 28rem)" }}><p className="dashboard-eyebrow">PESANTREN.ONLINE</p><h1>Masuk ruang kendali</h1><p>Kelola operasional pusat dengan aman melalui dashboard Pesantren.Online.</p><form method="post" action="/platform/login" onSubmit={submit}><input type="hidden" name="_token" value={token} /><label>Email<input name="email" type="email" autoComplete="username" required value={email} onChange={e => setEmail(e.target.value)} /></label><label>Kata sandi<input name="password" type="password" autoComplete="current-password" required value={password} onChange={e => setPassword(e.target.value)} /></label><button className="dashboard-button primary" disabled={busy}>{busy ? "Memeriksa…" : "Masuk"}</button></form></section></main>;
}

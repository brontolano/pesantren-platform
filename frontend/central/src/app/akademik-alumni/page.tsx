"use client";

import { FormEvent, useEffect, useState } from "react";

type Alumni = { id: number | string; nama: string | null; nis: string | null; tahun: number | string | null; lembaga: string | null; lanjutan: string | null };

export default function AlumniPage() {
    const [query, setQuery] = useState("");
    const [items, setItems] = useState<Alumni[]>([]);
    const [loading, setLoading] = useState(true);
    const load = async (value = query) => { setLoading(true); const response = await fetch(`/akademik-app/alumni/data?q=${encodeURIComponent(value)}`, { credentials: "same-origin" }); if (response.ok) setItems((await response.json()).daftar ?? []); setLoading(false); };
    useEffect(() => { void load(""); }, []);
    const submit = (event: FormEvent) => { event.preventDefault(); void load(); };
    return <main className="dashboard-shell" style={{ minHeight: "100vh" }}><section className="dashboard-content" style={{ maxWidth: 860, margin: "0 auto", width: "100%" }}>
        <a href="/" style={{ display: "inline-block", marginBottom: 16 }}>← Kembali</a>
        <div className="dashboard-panel" style={{ marginBottom: 16 }}><p className="dashboard-eyebrow">AKADEMIK</p><h1>Alumni</h1><p>Rujukan alumni dengan akses baca-saja.</p></div>
        <form onSubmit={submit} className="dashboard-panel" style={{ display: "flex", gap: 10, marginBottom: 16 }}><label htmlFor="alumni-search" className="sr-only">Cari alumni</label><input id="alumni-search" type="search" value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Cari nama alumni…" style={{ flex: 1 }} /><button className="dashboard-button primary" type="submit">Cari</button></form>
        <section className="dashboard-panel" aria-live="polite"><h2>Daftar Alumni</h2><p>{loading ? "Memuat data…" : `${items.length} ditampilkan`}</p>{!loading && items.length === 0 && <p>Tidak ada alumni yang cocok.</p>}{!loading && items.length > 0 && <div style={{ display: "grid", gap: 8, marginTop: 16 }}>{items.map((item) => <article key={item.id} style={{ padding: "12px 0", borderBottom: "1px solid var(--line, #e5e7eb)" }}><strong>{item.nama || "Tanpa nama"}</strong><div>{[item.nis, item.tahun, item.lembaga].filter(Boolean).join(" · ")}</div>{item.lanjutan && <small>{item.lanjutan}</small>}</article>)}</div>}</section>
    </section></main>;
}

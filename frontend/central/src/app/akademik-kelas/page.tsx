"use client";

import { useEffect, useState } from "react";

type ClassItem = { id: number | string; nama: string; tingkat: string | null; jurusan: string | null; kapasitas: number | null; jumlah: number; wali: string | null };

export default function ClassesPage() {
    const [items, setItems] = useState<ClassItem[]>([]);
    const [loading, setLoading] = useState(true);
    useEffect(() => { fetch("/akademik-app/kelas/data", { credentials: "same-origin" }).then((response) => response.ok ? response.json() : Promise.reject(response.status)).then((payload) => setItems(payload.daftar ?? [])).finally(() => setLoading(false)); }, []);
    return <main className="dashboard-shell" style={{ minHeight: "100vh" }}><section className="dashboard-content" style={{ maxWidth: 860, margin: "0 auto", width: "100%" }}>
        <a href="/" style={{ display: "inline-block", marginBottom: 16 }}>← Kembali</a>
        <div className="dashboard-panel" style={{ marginBottom: 16 }}><p className="dashboard-eyebrow">MASTER AKADEMIK</p><h1>Daftar Kelas</h1><p>Ketuk kelas untuk melihat isi santrinya.</p></div>
        <section className="dashboard-panel" aria-live="polite"><h2>Kelas</h2><p>{loading ? "Memuat data…" : `${items.length} kelas`}</p>{!loading && items.length === 0 && <p>Belum ada kelas. Kelas yang dibuat akan tampil di sini.</p>}{!loading && items.length > 0 && <div style={{ display: "grid", gap: 8, marginTop: 16 }}>{items.map((item) => <a key={item.id} href={`/akademik-app/kelas/${item.id}`} style={{ display: "flex", alignItems: "center", gap: 12, padding: "12px 0", borderBottom: "1px solid var(--line, #e5e7eb)" }}><div style={{ flex: 1 }}><strong>{item.nama}</strong><div>{[item.tingkat && `Tingkat ${item.tingkat}`, item.jurusan, item.wali && `Wali: ${item.wali}`].filter(Boolean).join(" · ")}</div></div><span>{item.jumlah}{item.kapasitas ? `/${item.kapasitas}` : ""}</span></a>)}</div>}</section>
    </section></main>;
}

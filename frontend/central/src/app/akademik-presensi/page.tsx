"use client";
import { useEffect, useState } from "react";
type Row = { id: number | string; nis: string | null; nama: string | null; kelas: string | null; status: string | null };
type Payload = { tanggal: string; ringkas: Record<string, number>; rows: Row[] };
export default function AttendancePage() {
    const [date, setDate] = useState(new Date().toISOString().slice(0, 10)); const [data, setData] = useState<Payload | null>(null); const [loading, setLoading] = useState(false);
    useEffect(() => { setLoading(true); fetch(`/akademik-app/presensi/data?tanggal=${encodeURIComponent(date)}`, { credentials: "same-origin" }).then((r) => r.ok ? r.json() : Promise.reject(r.status)).then(setData).finally(() => setLoading(false)); }, [date]);
    return <main className="dashboard-shell" style={{ minHeight: "100vh" }}><section className="dashboard-content" style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}>
        <a href="/" style={{ display: "inline-block", marginBottom: 16 }}>← Kembali</a><div className="dashboard-panel" style={{ marginBottom: 16 }}><p className="dashboard-eyebrow">MASTER AKADEMIK</p><h1>Rekap presensi santri</h1><p>Ringkasan kehadiran berdasarkan tanggal.</p><label htmlFor="attendance-date">Tanggal</label><input id="attendance-date" type="date" value={date} onChange={(e) => setDate(e.target.value)} style={{ display: "block", marginTop: 8 }} /></div>
        <section className="dashboard-panel" aria-live="polite"><h2>{loading ? "Memuat…" : `${data?.rows.length ?? 0} catatan`}</h2>{data && <p>{Object.entries(data.ringkas).map(([key, value]) => `${key}: ${value}`).join(" · ")}</p>}{data?.rows.length === 0 && <p>Belum ada catatan presensi pada tanggal ini.</p>}{data?.rows.length ? <div style={{ display: "grid", gap: 8, marginTop: 16 }}>{data.rows.map((row) => <div key={row.id} style={{ display: "flex", gap: 12, padding: "12px 0", borderBottom: "1px solid var(--line, #e5e7eb)" }}><div style={{ flex: 1 }}><strong>{row.nama || "Tanpa nama"}</strong><div>{[row.nis, row.kelas].filter(Boolean).join(" · ")}</div></div><span>{row.status || "-"}</span></div>)}</div> : null}</section>
    </section></main>;
}

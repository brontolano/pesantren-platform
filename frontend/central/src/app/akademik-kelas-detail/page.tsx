"use client";
import { useEffect, useState } from "react";
type Student = { id: number | string; nis: string | null; nama: string; status: string | null };
type Detail = { kelas: { id: number | string; nama: string; tingkat: string | null; wali: string | null }; santri: Student[] };
export default function ClassDetailPage() {
    const [data, setData] = useState<Detail | null>(null); const [error, setError] = useState(false);
    const id = typeof window === "undefined" ? null : (new URLSearchParams(window.location.search).get("id") ?? window.location.pathname.match(/\/kelas\/([^/]+)/)?.[1] ?? null);
    useEffect(() => { if (!id) return setError(true); fetch(`/akademik-app/kelas/${encodeURIComponent(id)}/data`, { credentials: "same-origin" }).then((r) => r.ok ? r.json() : Promise.reject(r.status)).then(setData).catch(() => setError(true)); }, [id]);
    return <main className="dashboard-shell" style={{ minHeight: "100vh" }}><section className="dashboard-content" style={{ maxWidth: 860, margin: "0 auto", width: "100%" }}>
        <a href="/akademik-app/kelas" style={{ display: "inline-block", marginBottom: 16 }}>← Daftar kelas</a>
        <div className="dashboard-panel" style={{ marginBottom: 16 }}><p className="dashboard-eyebrow">MASTER AKADEMIK</p><h1>{data?.kelas.nama ?? (error ? "Kelas tidak ditemukan" : "Memuat kelas…")}</h1>{data && <p>{[data.kelas.tingkat && `Tingkat ${data.kelas.tingkat}`, data.kelas.wali && `Wali: ${data.kelas.wali}`].filter(Boolean).join(" · ")}</p>}</div>
        <section className="dashboard-panel" aria-live="polite"><h2>Daftar santri</h2>{data && <p>{data.santri.length} santri terdaftar</p>}{data?.santri.length === 0 && <p>Belum ada santri di kelas ini.</p>}{data?.santri.length ? <div style={{ display: "grid", gap: 8, marginTop: 16 }}>{data.santri.map((student) => <div key={student.id} style={{ display: "flex", alignItems: "center", gap: 12, padding: "12px 0", borderBottom: "1px solid var(--line, #e5e7eb)" }}><div style={{ flex: 1 }}><strong>{student.nama}</strong><div>{student.nis || "NIS belum tersedia"}</div></div><span>{student.status || "Aktif"}</span></div>)}</div> : null}</section>
    </section></main>;
}

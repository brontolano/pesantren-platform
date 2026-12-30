"use client";
import { useEffect, useState } from "react";
type Session = {
    id: number | string;
    santri: string | null;
    topik: string;
    tanggal: string | null;
};
type Payload = {
    stats: { terjadwal: number; selesai_bulan_ini: number };
    sesiTerdekat: Session[];
};
export default function CounselorPage() {
    const [data, setData] = useState<Payload | null>(null);
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        fetch("/konselor/data", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
            .then((response) => {
                if (!response.ok) throw new Error(`API konselor gagal (${response.status})`);
                return response.json() as Promise<Payload>;
            })
            .then((payload) => { if (!cancelled) setData(payload); })
            .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Data konselor belum tersedia."); });
        return () => { cancelled = true; };
    }, [retry]);
    if (error)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <div className="dashboard-panel" role="alert">
                        <p className="dashboard-eyebrow">KONSELOR</p>
                        <h1>Data belum dapat dimuat</h1>
                        <p>{error}</p>
                        <button className="dashboard-button primary" type="button" onClick={() => { setData(null); setRetry((value) => value + 1); }}>Coba lagi</button>
                    </div>
                </section>
            </main>
        );
    if (!data)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <p>Memuat konselor…</p>
                </section>
            </main>
        );
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Kembali
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">KONSELOR</p>
                    <h1>Ringkasan Konseling</h1>
                    <p>Kelola sesi konseling santri.</p>
                </div>
                <section className="dashboard-stats">
                    <div>
                        <small>Terjadwal</small>
                        <strong>{data.stats.terjadwal}</strong>
                    </div>
                    <div>
                        <small>Selesai bulan ini</small>
                        <strong>{data.stats.selesai_bulan_ini}</strong>
                    </div>
                </section>
                <section className="dashboard-panel">
                    <p className="dashboard-eyebrow">SESI TERDEKAT</p>
                    <h2>Agenda konseling</h2>
                    {data.sesiTerdekat.length === 0 ? (
                        <p>Tidak ada sesi terjadwal.</p>
                    ) : (
                        data.sesiTerdekat.map((s) => (
                            <div
                                key={s.id}
                                style={{
                                    display: "flex",
                                    justifyContent: "space-between",
                                    gap: 12,
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <div>
                                    <strong>{s.santri || "—"}</strong>
                                    <div>{s.topik}</div>
                                </div>
                                <span>{s.tanggal || "—"}</span>
                            </div>
                        ))
                    )}
                </section>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
type Visit = {
    id: number | string;
    nama: string;
    kelas: string;
    keluhan: string;
    status: string;
    jam: string;
};
type Payload = {
    stats: { key: string; label: string; value: string; hint: string }[];
    kunjunganTerbaru: Visit[];
};
export default function UksPage() {
    const [data, setData] = useState<Payload | null>(null);
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        fetch("/uks/data", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
            .then((response) => {
                if (!response.ok) throw new Error(`API UKS gagal (${response.status})`);
                return response.json() as Promise<Payload>;
            })
            .then((payload) => { if (!cancelled) setData(payload); })
            .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Data UKS belum tersedia."); });
        return () => { cancelled = true; };
    }, [retry]);
    if (error)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <div className="dashboard-panel" role="alert">
                        <p className="dashboard-eyebrow">KESEHATAN UKS</p>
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
                    <p>Memuat UKS…</p>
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
                    <p className="dashboard-eyebrow">KESEHATAN UKS</p>
                    <h1>Ringkasan UKS</h1>
                    <p>Poliklinik dan layanan kesehatan santri hari ini.</p>
                </div>
                <section className="dashboard-stats">
                    {data.stats.map((s) => (
                        <div key={s.key}>
                            <small>{s.label}</small>
                            <strong>{s.value}</strong>
                            <span>{s.hint}</span>
                        </div>
                    ))}
                </section>
                <section className="dashboard-panel">
                    <p className="dashboard-eyebrow">HARI INI</p>
                    <h2>Kunjungan terbaru</h2>
                    {data.kunjunganTerbaru.length === 0 ? (
                        <p>Belum ada kunjungan hari ini.</p>
                    ) : (
                        data.kunjunganTerbaru.map((v) => (
                            <div
                                key={v.id}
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
                                    <strong>{v.nama}</strong>
                                    <div>
                                        {v.kelas} · {v.keluhan}
                                    </div>
                                </div>
                                <div style={{ textAlign: "right" }}>
                                    <div>{v.status}</div>
                                    <span>{v.jam}</span>
                                </div>
                            </div>
                        ))
                    )}
                </section>
                <a
                    href="/uks/kunjungan"
                    style={{ display: "inline-block", marginTop: 16 }}
                >
                    Lihat semua kunjungan
                </a>
            </section>
        </main>
    );
}

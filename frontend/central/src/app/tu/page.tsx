"use client";
import { useEffect, useState } from "react";
type Payload = {
    stats: { key: string; label: string; value: string; hint: string }[];
    pintasan: { key: string; label: string; href: string }[];
    agendaTerbaru: {
        no: string;
        perihal: string;
        dari: string;
        arah: string;
        tanggal: string;
    }[];
};
export default function TuPage() {
    const [data, setData] = useState<Payload | null>(null);
    useEffect(() => {
        const controller = new AbortController();
        fetch("/tu/data", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
            signal: controller.signal,
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setData)
            .catch(() => {
                if (!controller.signal.aborted)
                    setData({ stats: [], pintasan: [], agendaTerbaru: [] });
            });
        return () => controller.abort();
    }, []);
    if (!data)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <p>Memuat Tata Usaha…</p>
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
                    <p className="dashboard-eyebrow">TATA USAHA</p>
                    <h1>Ringkasan Tata Usaha</h1>
                    <p>Data santri dan administrasi surat.</p>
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
                    <p className="dashboard-eyebrow">PINTASAN</p>
                    <div
                        style={{
                            display: "grid",
                            gridTemplateColumns: "repeat(4, minmax(0, 1fr))",
                            gap: 8,
                        }}
                    >
                        {data.pintasan.map((p) => (
                            <a
                                key={p.key}
                                href={p.href}
                                style={{
                                    padding: 12,
                                    textAlign: "center",
                                    border: "1px solid var(--line, #e5e7eb)",
                                    borderRadius: 12,
                                }}
                            >
                                {p.label}
                            </a>
                        ))}
                    </div>
                </section>
                <section className="dashboard-panel">
                    <p className="dashboard-eyebrow">BUKU AGENDA</p>
                    <h2>Agenda terbaru</h2>
                    {data.agendaTerbaru.length === 0 ? (
                        <p>Belum ada agenda surat.</p>
                    ) : (
                        data.agendaTerbaru.map((a) => (
                            <div
                                key={a.no}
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
                                    <strong>{a.perihal}</strong>
                                    <div>
                                        {a.dari} · {a.tanggal}
                                    </div>
                                </div>
                                <span>{a.no}</span>
                            </div>
                        ))
                    )}
                </section>
            </section>
        </main>
    );
}

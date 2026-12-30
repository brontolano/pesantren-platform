"use client";
import { useEffect, useState } from "react";
type Activity = {
    nama: string;
    kelas: string;
    aksi: string;
    jam: string;
    status: string;
};
type Payload = {
    stats: { key: string; label: string; value: number; hint: string }[];
    menu: { key: string; href: string; label: string; desc: string }[];
    terkini: Activity[];
};
export default function SecurityHome() {
    const [data, setData] = useState<Payload | null>(null);
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        fetch("/keamanan/data", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
            .then((response) => {
                if (!response.ok) throw new Error(`API keamanan gagal (${response.status})`);
                return response.json() as Promise<Payload>;
            })
            .then((payload) => { if (!cancelled) setData(payload); })
            .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Data keamanan belum tersedia."); });
        return () => { cancelled = true; };
    }, [retry]);
    if (error)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <div className="dashboard-panel" role="alert">
                        <p className="dashboard-eyebrow">POS KEAMANAN</p>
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
                    <p>Memuat Pos Keamanan…</p>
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
                    <p className="dashboard-eyebrow">POS KEAMANAN</p>
                    <h1>Ringkasan Pos Keamanan</h1>
                    <p>Kondisi gerbang dan aktivitas hari ini.</p>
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
                    <p className="dashboard-eyebrow">AKSI CEPAT</p>
                    <h2>Menu Pos</h2>
                    <div
                        style={{
                            display: "grid",
                            gridTemplateColumns: "repeat(2, minmax(0, 1fr))",
                            gap: 12,
                            marginTop: 12,
                        }}
                    >
                        {data.menu.map((m) => (
                            <a
                                key={m.key}
                                href={m.href}
                                style={{
                                    padding: 16,
                                    border: "1px solid var(--line, #e5e7eb)",
                                    borderRadius: 16,
                                }}
                            >
                                <strong>{m.label}</strong>
                                <div>{m.desc}</div>
                            </a>
                        ))}
                    </div>
                </section>
                <section className="dashboard-panel">
                    <p className="dashboard-eyebrow">HARI INI</p>
                    <h2>Aktivitas terkini</h2>
                    {data.terkini.length === 0 ? (
                        <p>Belum ada aktivitas.</p>
                    ) : (
                        data.terkini.map((item, index) => (
                            <div
                                key={index}
                                style={{
                                    display: "flex",
                                    gap: 12,
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <div style={{ flex: 1 }}>
                                    <strong>{item.nama}</strong>
                                    <div>
                                        {item.aksi} · {item.kelas}
                                    </div>
                                </div>
                                <span>{item.jam}</span>
                            </div>
                        ))
                    )}
                </section>
            </section>
        </main>
    );
}

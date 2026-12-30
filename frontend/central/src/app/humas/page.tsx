"use client";
import { useEffect, useState } from "react";
type Article = {
    id: number | string;
    judul: string;
    kategori: string;
    tanggal: string | null;
    ringkasan: string | null;
};
type Payload = {
    stats: { key: string; label: string; value: number; hint: string }[];
    terbitTerbaru: Article[];
};
export default function HumasPage() {
    const [data, setData] = useState<Payload | null>(null);
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        fetch("/humas/data", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
            .then((response) => {
                if (!response.ok) throw new Error(`API Humas gagal (${response.status})`);
                return response.json() as Promise<Payload>;
            })
            .then((payload) => { if (!cancelled) setData(payload); })
            .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Data Humas belum tersedia."); });
        return () => { cancelled = true; };
    }, [retry]);
    if (error)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <div className="dashboard-panel" role="alert">
                        <p className="dashboard-eyebrow">HUMAS PESANTREN</p>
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
                    <p>Memuat publikasi humas…</p>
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
                    <p className="dashboard-eyebrow">HUMAS PESANTREN</p>
                    <h1>Ringkasan Publikasi</h1>
                    <p>Pantau konten website pesantren.</p>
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
                    <p className="dashboard-eyebrow">PUBLIKASI</p>
                    <h2>Terbit terbaru</h2>
                    {data.terbitTerbaru.length === 0 ? (
                        <p>Belum ada artikel terbit.</p>
                    ) : (
                        data.terbitTerbaru.map((article) => (
                            <a
                                key={article.id}
                                href={`/humas/berita/${article.id}`}
                                style={{
                                    display: "block",
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <strong>{article.judul}</strong>
                                <div>
                                    {article.kategori} ·{" "}
                                    {article.tanggal || "Belum bertanggal"}
                                </div>
                                {article.ringkasan && (
                                    <p>{article.ringkasan}</p>
                                )}
                            </a>
                        ))
                    )}
                </section>
            </section>
        </main>
    );
}

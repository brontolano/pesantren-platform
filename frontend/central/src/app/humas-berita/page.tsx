"use client";
import { useEffect, useMemo, useState } from "react";
type Article = {
    id: number | string;
    judul: string;
    status: string;
    tanggal: string | null;
    kategori: string;
};
export default function NewsPage() {
    const [articles, setArticles] = useState<Article[]>([]);
    const [filter, setFilter] = useState("semua");
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        fetch("/humas/berita/data", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
            .then((response) => {
                if (!response.ok) throw new Error(`API berita gagal (${response.status})`);
                return response.json() as Promise<{ artikel?: Article[] }>;
            })
            .then((payload) => { if (!cancelled) setArticles(payload.artikel ?? []); })
            .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Berita belum tersedia."); });
        return () => { cancelled = true; };
    }, [retry]);
    const visible = useMemo(
        () =>
            filter === "semua"
                ? articles
                : articles.filter((x) => x.status === filter),
        [articles, filter],
    );
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/humas"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Humas
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">KONTEN</p>
                    <h1>Berita &amp; Publikasi</h1>
                    <p>Daftar artikel dan status publikasi.</p>
                    <div style={{ display: "flex", gap: 8, marginTop: 16 }}>
                        {[
                            ["semua", "Semua"],
                            ["published", "Terbit"],
                            ["draft", "Draf"],
                        ].map(([value, label]) => (
                            <button
                                key={value}
                                onClick={() => setFilter(value)}
                                aria-pressed={filter === value}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </div>
                {error && <div className="dashboard-panel" role="alert"><p>{error}</p><button className="dashboard-button primary" type="button" onClick={() => { setArticles([]); setRetry((value) => value + 1); }}>Coba lagi</button></div>}
                <section className="dashboard-panel" aria-live="polite">
                    <h2>{visible.length} artikel</h2>
                    {visible.length === 0 ? (
                        <p>Belum ada artikel pada filter ini.</p>
                    ) : (
                        visible.map((a) => (
                            <a
                                key={a.id}
                                href={`/humas/berita/${a.id}`}
                                style={{
                                    display: "flex",
                                    justifyContent: "space-between",
                                    gap: 12,
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <div>
                                    <strong>{a.judul}</strong>
                                    <div>{a.tanggal || "Belum bertanggal"}</div>
                                </div>
                                <span>
                                    {a.status === "published"
                                        ? "Terbit"
                                        : "Draf"}
                                </span>
                            </a>
                        ))
                    )}
                </section>
            </section>
        </main>
    );
}

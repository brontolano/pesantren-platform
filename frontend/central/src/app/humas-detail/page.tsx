"use client";
import { useEffect, useState } from "react";
type Article = {
    id: number | string;
    judul: string;
    kategori: string;
    status: string;
    tanggal: string | null;
    isi: string | null;
};
export default function ArticleDetailPage() {
    const [article, setArticle] = useState<Article | null | undefined>(
        undefined,
    );
    const id =
        typeof window === "undefined"
            ? ""
            : (window.location.pathname.match(/berita\/([^/]+)/)?.[1] ?? "");
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        if (id)
            fetch(`/humas/berita/${encodeURIComponent(id)}/data`, {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                cache: "no-store",
            })
                .then((response) => {
                    if (!response.ok) throw new Error(`API artikel gagal (${response.status})`);
                    return response.json() as Promise<{ artikel?: Article | null }>;
                })
                .then((payload) => { if (!cancelled) setArticle(payload.artikel ?? null); })
                .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Artikel belum tersedia."); });
        return () => { cancelled = true; };
    }, [id, retry]);
    if (error)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <a href="/humas/berita">← Kembali ke Berita</a>
                    <div className="dashboard-panel" role="alert" style={{ marginTop: 16 }}>
                        <h1>Artikel belum dapat dimuat</h1>
                        <p>{error}</p>
                        <button className="dashboard-button primary" type="button" onClick={() => { setArticle(undefined); setRetry((value) => value + 1); }}>Coba lagi</button>
                    </div>
                </section>
            </main>
        );
    if (article === undefined)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <p>Memuat artikel…</p>
                </section>
            </main>
        );
    if (!article)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <a href="/humas/berita">← Kembali ke Berita</a>
                    <div className="dashboard-panel" style={{ marginTop: 16 }}>
                        Artikel tidak ditemukan.
                    </div>
                </section>
            </main>
        );
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 820, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/humas/berita"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Kembali ke Berita
                </a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">{article.kategori}</p>
                    <h1>{article.judul}</h1>
                    <p>
                        {article.status === "published" ? "Terbit" : "Draf"} ·{" "}
                        {article.tanggal || "Belum bertanggal"}
                    </p>
                    <article
                        style={{
                            marginTop: 20,
                            whiteSpace: "pre-wrap",
                            lineHeight: 1.8,
                        }}
                    >
                        {article.isi || "Belum ada isi artikel."}
                    </article>
                    <button
                        style={{ marginTop: 20 }}
                        onClick={() =>
                            navigator.clipboard?.writeText(window.location.href)
                        }
                    >
                        Salin tautan
                    </button>
                </div>
            </section>
        </main>
    );
}

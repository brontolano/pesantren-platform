"use client";

import { useEffect, useState } from "react";

type Article = { slug: string; title: string; excerpt?: string; category?: string; publishedAt?: string; coverUrl?: string; coverAlt?: string };
type Payload = { articlesAvailable: boolean; categories: string[]; articles: Article[]; pagination: { total: number } };

export default function BlogPage() {
  const [data, setData] = useState<Payload | null>(null);
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState("");
  const load = () => {
    const params = new URLSearchParams({ ...(query ? { q: query } : {}), ...(category ? { category } : {}) });
    fetch(`/blog?${params}`, { headers: { Accept: "application/json" }, cache: "no-store" })
      .then((response) => { if (!response.ok) throw new Error("Blog tidak dapat dimuat."); return response.json(); })
      .then(setData).catch(() => setData({ articlesAvailable: false, categories: [], articles: [], pagination: { total: 0 } }));
  };
  useEffect(() => { load(); }, []);
  return <main className="home-shell central-info-page" style={{ minHeight: "100vh" }}><section style={{ maxWidth: 1120, margin: "0 auto", padding: "64px 24px" }}>
    <a href="/">← Kembali ke Pesantren.Online</a><p className="dashboard-eyebrow" style={{ marginTop: 36 }}>CATATAN PESANTREN.ONLINE</p><h1>Blog pusat</h1><p>Gagasan, pembaruan layanan, dan catatan tentang penataan kerja digital lembaga.</p>
    <form onSubmit={(event) => { event.preventDefault(); load(); }} style={{ display: "flex", gap: 12, flexWrap: "wrap", margin: "28px 0" }}><input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Cari artikel" aria-label="Cari artikel" /><select value={category} onChange={(event) => setCategory(event.target.value)} aria-label="Filter kategori"><option value="">Semua kategori</option>{data?.categories.map((item) => <option key={item}>{item}</option>)}</select><button type="submit">Cari artikel</button></form>
    {!data ? <p>Memuat artikel…</p> : !data.articlesAvailable || !data.articles.length ? <div className="dashboard-panel"><h2>Belum ada artikel yang diterbitkan</h2><p>Coba lagi nanti.</p></div> : <div className="dashboard-grid">{data.articles.map((article) => <article className="dashboard-panel" key={article.slug}>{article.coverUrl && <img src={article.coverUrl} alt={article.coverAlt ?? ""} style={{ width: "100%", aspectRatio: "16 / 9", objectFit: "cover", borderRadius: 12 }} />}<p className="dashboard-eyebrow">{article.category || "ARTIKEL"}</p><h2><a href={`/blog/${article.slug}`}>{article.title}</a></h2><p>{article.excerpt}</p></article>)}</div>}
  </section></main>;
}

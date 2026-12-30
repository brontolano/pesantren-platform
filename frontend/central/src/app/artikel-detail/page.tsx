"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch(location.pathname + location.search, {
            headers: { Accept: "application/json" },
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setD)
            .catch(() => setD({ error: true }));
    }, []);
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/">← Beranda</a>
                <article className="dashboard-panel">
                    <p className="dashboard-eyebrow">ARTIKEL</p>
                    <h1>{d?.article?.title || "Artikel"}</h1>
                    <p>{d?.article?.publishedAt}</p>
                    <div
                        dangerouslySetInnerHTML={{
                            __html: d?.article?.contentHtml || "",
                        }}
                    />
                </article>
            </section>
        </main>
    );
}

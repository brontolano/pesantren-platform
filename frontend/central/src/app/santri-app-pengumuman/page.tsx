"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/santri-app/pengumuman", {
            headers: { Accept: "application/json" },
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
                <a href="/santri-app">← Beranda</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">INFORMASI</p>
                    <h1>Pengumuman</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : (
                        d.pengumuman?.map((x: any) => (
                            <article
                                key={x.id}
                                style={{
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.judul}</b>
                                <p>{x.ringkas}</p>
                                <small>{x.tanggal}</small>
                            </article>
                        ))
                    )}
                </div>
            </section>
        </main>
    );
}

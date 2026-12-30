"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/ppdb-panitia/hasil/data", {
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
                <a href="/ppdb-panitia">← PPDB</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">HASIL SELEKSI</p>
                    <h1>Hasil Penerimaan</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : d.hasil?.length ? (
                        d.hasil.map((x: any) => (
                            <article
                                key={x.id}
                                style={{
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.nama}</b>
                                <div>
                                    {x.no || "—"} · {x.program || "—"}
                                </div>
                                <small>
                                    {x.keputusan} · {x.tanggal}
                                </small>
                            </article>
                        ))
                    ) : (
                        <p>Belum ada keputusan.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

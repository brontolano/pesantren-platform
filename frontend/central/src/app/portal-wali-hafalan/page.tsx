"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const m = location.pathname.match(/santri\/([^/]+)\/hafalan/);
        if (m)
            fetch(`/wali/santri/${encodeURIComponent(m[1])}/hafalan`, {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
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
                <a href="/wali">← Portal Wali</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">HAFALAN SANTRI</p>
                    <h1>{d?.santri?.nama || "Hafalan"}</h1>
                    {!d ? (
                        <p>Memuat progres hafalan…</p>
                    ) : (
                        <>
                            <p>NIS: {d.santri?.nis || "—"}</p>
                            <section className="dashboard-stats">
                                {Object.entries(
                                    d.progress || d.summary || {},
                                ).map(([k, v]) => (
                                    <div key={k}>
                                        <small>{k}</small>
                                        <strong>{String(v)}</strong>
                                    </div>
                                ))}
                            </section>
                            <h2>Riwayat Setoran</h2>
                            {(d.setoran || d.records || d.hafalan || []).map(
                                (x: any, i: number) => (
                                    <article
                                        key={x.id || i}
                                        style={{
                                            padding: "14px 0",
                                            borderBottom:
                                                "1px solid var(--line,#e5e7eb)",
                                        }}
                                    >
                                        <b>
                                            {x.surah ||
                                                x.nama ||
                                                x.materi ||
                                                "Setoran"}
                                        </b>
                                        <div>
                                            {x.tanggal || "—"} ·{" "}
                                            {x.nilai || x.status || "—"}
                                        </div>
                                    </article>
                                ),
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

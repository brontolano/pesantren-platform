"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const m = location.pathname.match(/santri\/([^/]+)\/kegiatan/);
        if (m)
            fetch(`/wali/santri/${encodeURIComponent(m[1])}/kegiatan`, {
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
                    <p className="dashboard-eyebrow">KEGIATAN SANTRI</p>
                    <h1>{d?.santri?.nama || "Kegiatan"}</h1>
                    {!d ? (
                        <p>Memuat kegiatan…</p>
                    ) : (
                        <>
                            {(d.kegiatan || d.activities || []).length ? (
                                (d.kegiatan || d.activities).map(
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
                                                {x.nama ||
                                                    x.judul ||
                                                    x.name ||
                                                    "Kegiatan"}
                                            </b>
                                            <div>
                                                {x.tanggal || x.date || "—"} ·{" "}
                                                {x.status || ""}
                                            </div>
                                            <small>
                                                {x.keterangan ||
                                                    x.description ||
                                                    ""}
                                            </small>
                                        </article>
                                    ),
                                )
                            ) : (
                                <p>Belum ada data kegiatan.</p>
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

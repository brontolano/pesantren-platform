"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const m = location.pathname.match(/santri\/([^/]+)\/akademik/);
        if (m)
            fetch(`/wali/santri/${encodeURIComponent(m[1])}/akademik`, {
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
                    <p className="dashboard-eyebrow">AKADEMIK SANTRI</p>
                    <h1>{d?.child?.nama || "Akademik"}</h1>
                    {!d ? (
                        <p>Memuat data akademik…</p>
                    ) : (
                        <>
                            <p>Kelas: {d.child?.kelas || "—"}</p>
                            <h2>Nilai</h2>
                            {(d.nilai || d.grades || d.rapor || []).map(
                                (x: any, i: number) => (
                                    <article
                                        key={x.id || x.mapel || i}
                                        style={{
                                            padding: "12px 0",
                                            borderBottom:
                                                "1px solid var(--line,#e5e7eb)",
                                        }}
                                    >
                                        <b>
                                            {x.mapel ||
                                                x.mata_pelajaran ||
                                                x.nama ||
                                                "Mata pelajaran"}
                                        </b>
                                        <span style={{ float: "right" }}>
                                            {x.nilai ?? x.score ?? "—"}
                                        </span>
                                    </article>
                                ),
                            )}
                            {!(d.nilai || d.grades || d.rapor || []).length && (
                                <p>Belum ada data nilai.</p>
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

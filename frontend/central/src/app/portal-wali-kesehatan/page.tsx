"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const m = location.pathname.match(/santri\/([^/]+)\/kesehatan/);
        if (m)
            fetch(`/wali/santri/${encodeURIComponent(m[1])}/kesehatan`, {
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
                    <p className="dashboard-eyebrow">KESEHATAN SANTRI</p>
                    <h1>{d?.santri?.nama || "Riwayat Kesehatan"}</h1>
                    {!d ? (
                        <p>Memuat riwayat kesehatan…</p>
                    ) : (
                        <>
                            {(d.kunjungan || d.riwayat || d.records || [])
                                .length ? (
                                (d.kunjungan || d.riwayat || d.records).map(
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
                                                {x.keluhan ||
                                                    x.jenis ||
                                                    x.nama ||
                                                    "Catatan kesehatan"}
                                            </b>
                                            <div>
                                                {x.tanggal || "—"} ·{" "}
                                                {x.status || ""}
                                            </div>
                                            <small>
                                                {x.tindakan ||
                                                    x.keterangan ||
                                                    ""}
                                            </small>
                                        </article>
                                    ),
                                )
                            ) : (
                                <p>Belum ada riwayat kesehatan.</p>
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

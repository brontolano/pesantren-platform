"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/wali/izin", {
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
                    <p className="dashboard-eyebrow">PERIZINAN</p>
                    <h1>Pengajuan Izin</h1>
                    {!d ? (
                        <p>Memuat riwayat izin…</p>
                    ) : (
                        <>
                            {(d.riwayat || d.izin || []).length ? (
                                (d.riwayat || d.izin).map(
                                    (x: any, i: number) => (
                                        <article
                                            key={x.id || i}
                                            style={{
                                                padding: "14px 0",
                                                borderBottom:
                                                    "1px solid var(--line,#e5e7eb)",
                                            }}
                                        >
                                            <b>{x.jenis || x.type || "Izin"}</b>
                                            <div>
                                                {x.santri?.nama ||
                                                    x.child?.nama ||
                                                    ""}{" "}
                                                · {x.status || "—"}
                                            </div>
                                            <small>
                                                {x.alasan || x.reason || ""}
                                            </small>
                                        </article>
                                    ),
                                )
                            ) : (
                                <p>Belum ada pengajuan izin.</p>
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

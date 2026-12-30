"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/wali/notifikasi", {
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
                    <p className="dashboard-eyebrow">NOTIFIKASI</p>
                    <h1>Pemberitahuan</h1>
                    {!d ? (
                        <p>Memuat notifikasi…</p>
                    ) : (
                        <>
                            {(d.notifications || d.notifikasi || d.items || [])
                                .length ? (
                                (
                                    d.notifications ||
                                    d.notifikasi ||
                                    d.items
                                ).map((x: any, i: number) => (
                                    <article
                                        key={x.id || i}
                                        style={{
                                            padding: "14px 0",
                                            borderBottom:
                                                "1px solid var(--line,#e5e7eb)",
                                        }}
                                    >
                                        <b>
                                            {x.title || x.judul || "Notifikasi"}
                                        </b>
                                        <p>
                                            {x.body ||
                                                x.pesan ||
                                                x.message ||
                                                ""}
                                        </p>
                                        <small>
                                            {x.created_at || x.tanggal || ""}
                                        </small>
                                    </article>
                                ))
                            ) : (
                                <p>Tidak ada notifikasi baru.</p>
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

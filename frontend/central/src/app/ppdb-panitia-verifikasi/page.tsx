"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const m = location.pathname.match(/verifikasi\/([^/]+)/);
        if (m)
            fetch(`/ppdb-panitia/verifikasi/${encodeURIComponent(m[1])}/data`, {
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
                <a href="/ppdb-panitia/pendaftar">← Pendaftar</a>
                <div className="dashboard-panel" style={{ marginTop: 16 }}>
                    <p className="dashboard-eyebrow">VERIFIKASI BERKAS</p>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : (
                        <>
                            <h1>{d.calon?.nama}</h1>
                            <p>
                                {d.calon?.no} · {d.calon?.program || "—"}
                            </p>
                            {d.dokumen?.length ? (
                                d.dokumen.map((x: any) => (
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
                                            Status: <strong>{x.status}</strong>
                                        </div>
                                        {x.berkas && (
                                            <a
                                                href={x.berkas}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                Buka berkas →
                                            </a>
                                        )}
                                    </article>
                                ))
                            ) : (
                                <p>Belum ada dokumen.</p>
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

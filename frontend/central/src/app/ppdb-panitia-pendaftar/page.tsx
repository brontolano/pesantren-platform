"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/ppdb-panitia/pendaftar/data", {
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
                <a href="/ppdb-panitia">← PPDB</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PENDAFTAR</p>
                    <h1>Daftar Calon Santri</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : d.pendaftar?.length ? (
                        d.pendaftar.map((x: any) => (
                            <a
                                key={x.id}
                                href={`/ppdb-panitia/detail/${x.id}`}
                                style={{
                                    display: "block",
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.nama}</b>
                                <div>
                                    {x.no || "—"} · {x.program || "—"} · Gel.{" "}
                                    {x.gelombang || "—"}
                                </div>
                                <small>{x.status}</small>
                            </a>
                        ))
                    ) : (
                        <p>Belum ada pendaftar.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

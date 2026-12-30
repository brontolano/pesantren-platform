"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/guru/setoran", {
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
                <a href="/guru">← Portal Guru</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">TAHFIDZ</p>
                    <h1>Halaqah Binaan</h1>
                    {!d ? (
                        <p>Memuat halaqah…</p>
                    ) : (
                        d.halaqah?.map((x: any) => (
                            <a
                                key={x.id}
                                href={`/guru/setoran/${x.id}`}
                                style={{
                                    display: "block",
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.nama}</b>
                                <div>
                                    {x.jenis} · {x.jumlah_santri} santri
                                </div>
                            </a>
                        ))
                    )}
                </div>
            </section>
        </main>
    );
}

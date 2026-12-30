"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pengabdian/laporan", {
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
                <a href="/pengabdian">← Pengabdian</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">LAPORAN KEHADIRAN</p>
                    <h1>Riwayat kegiatan</h1>
                    {(d?.laporan || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.judul}</b>
                            <p>
                                {x.tanggal} · {x.status}
                            </p>
                            <small>{x.ringkasan}</small>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

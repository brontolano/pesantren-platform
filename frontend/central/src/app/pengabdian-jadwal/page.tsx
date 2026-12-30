"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pengabdian/jadwal", {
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
                    <p className="dashboard-eyebrow">JADWAL</p>
                    <h1>Jadwal kegiatan</h1>
                    <h2>Mendatang</h2>
                    {(d?.mendatang || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.judul}</b>
                            <p>
                                {x.waktu} · {x.lokasi}
                            </p>
                            <small>{x.catatan}</small>
                        </article>
                    ))}
                    <h2>Selesai</h2>
                    {(d?.selesai || []).map((x: any) => (
                        <p key={x.id}>
                            {x.judul} · {x.waktu}
                        </p>
                    ))}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pengabdian/presensi", {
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
                    <p className="dashboard-eyebrow">PRESENSI</p>
                    <h1>Presensi hari ini</h1>
                    {(d?.kegiatanHariIni || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.judul}</b>
                            <p>
                                {x.waktu} · {x.lokasi} · {x.status}
                            </p>
                        </article>
                    ))}
                    {d && !d.kegiatanHariIni?.length && (
                        <p>Tidak ada kegiatan hari ini.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

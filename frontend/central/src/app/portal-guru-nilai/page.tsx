"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/guru/nilai", {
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
                    <p className="dashboard-eyebrow">AKADEMIK</p>
                    <h1>Input nilai</h1>
                    {(d?.kombinasi || []).map((x: any) => (
                        <article
                            key={`${x.kelas_id}-${x.pelajaran_id}`}
                            className="dashboard-card"
                        >
                            <b>{x.pelajaran}</b>
                            <p>{x.kelas}</p>
                            <a className="button-primary" href={x.grid_url}>
                                Buka grid nilai →
                            </a>
                        </article>
                    ))}
                    {d && !d.kombinasi?.length && (
                        <p>Belum ada jadwal pelajaran yang diampu.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

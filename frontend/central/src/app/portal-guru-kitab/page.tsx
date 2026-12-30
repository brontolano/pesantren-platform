"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/guru/kitab", {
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
                    <h1>Capaian kitab</h1>
                    {(d?.kajian || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.kitab}</b>
                            <p>
                                {x.metode} · {x.kelompok || "Kelompok"}
                            </p>
                            <a className="button-primary" href={x.form_url}>
                                Catat capaian →
                            </a>
                        </article>
                    ))}
                    {d && !d.kajian?.length && (
                        <p>Belum ada kajian kitab yang diampu.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

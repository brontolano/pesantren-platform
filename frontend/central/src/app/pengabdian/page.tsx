"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pengabdian", {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
            cache: "no-store",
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
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PENGABDIAN</p>
                    <h1>Halo, {d?.userName || "Santri"}</h1>
                    <p>
                        {d?.penugasan?.nama} · {d?.penugasan?.kelas}
                    </p>
                    {(d?.stats || []).map((x: any) => (
                        <article key={x.key} className="dashboard-card">
                            <b>{x.label}</b>
                            <h2>{x.value}</h2>
                            <p>{x.hint}</p>
                        </article>
                    ))}
                    <h2>Kegiatan terdekat</h2>
                    {(d?.tugasTerdekat || []).map((x: any) => (
                        <p key={x.id}>
                            {x.judul} · {x.waktu} · {x.status}
                        </p>
                    ))}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pengasuhan", {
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
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PENGASUHAN</p>
                    <h1>Halo, {d?.userName || "Musyrif"}</h1>
                    <p>Ringkasan asrama hari ini</p>
                    <div className="dashboard-actions">
                        {Object.entries(d?.ringkasan || {}).map(
                            ([k, v]: any) => (
                                <article key={k} className="dashboard-card">
                                    <b>{k.replaceAll("_", " ")}</b>
                                    <h2>{v}</h2>
                                </article>
                            ),
                        )}
                    </div>
                    <h2>Kamar</h2>
                    {(d?.kamar || []).map((x: any) => (
                        <p key={x.id}>
                            {x.nama} · {x.hadir}/{x.jumlah} hadir · {x.status}
                        </p>
                    ))}
                </div>
            </section>
        </main>
    );
}

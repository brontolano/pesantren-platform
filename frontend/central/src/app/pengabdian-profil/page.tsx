"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pengabdian/profil", {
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
                <a href="/pengabdian">← Pengabdian</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PROFIL</p>
                    <h1>{d?.profil?.nama || "Santri"}</h1>
                    <p>
                        {d?.profil?.nis} · {d?.profil?.kelas}
                    </p>
                    {(d?.ringkasan || []).map((x: any) => (
                        <article key={x.key} className="dashboard-card">
                            <b>{x.label}</b>
                            <h2>{x.value}</h2>
                            <small>{x.hint}</small>
                        </article>
                    ))}
                    <h2>Riwayat terbaru</h2>
                    {(d?.riwayat || []).map((x: any) => (
                        <p key={x.id}>
                            {x.tanggal} · {x.judul} · {x.status}
                        </p>
                    ))}
                </div>
            </section>
        </main>
    );
}

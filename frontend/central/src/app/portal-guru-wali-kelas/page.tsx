"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/guru/wali-kelas", {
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
                    <p className="dashboard-eyebrow">WALI KELAS</p>
                    <h1>Kelas binaan</h1>
                    {(d?.kelas || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.nama}</b>
                            <p>Tingkat {x.tingkat || "-"}</p>
                            <a className="button-primary" href={x.rekap_url}>
                                Buka rekap →
                            </a>
                        </article>
                    ))}
                    {d && !d.kelas?.length && <p>Belum ada kelas binaan.</p>}
                </div>
            </section>
        </main>
    );
}

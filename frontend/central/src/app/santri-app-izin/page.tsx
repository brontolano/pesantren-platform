"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/santri-app/izin", {
            headers: { Accept: "application/json" },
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
                <a href="/santri-app">← Beranda</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PERIZINAN</p>
                    <h1>Riwayat Izin</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : (
                        d.riwayat?.map((x: any) => (
                            <p
                                key={x.id}
                                style={{
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.jenis}</b>
                                <br />
                                {x.alasan} · {x.status}
                                <br />
                                <small>{x.tanggal}</small>
                            </p>
                        ))
                    )}
                </div>
            </section>
        </main>
    );
}

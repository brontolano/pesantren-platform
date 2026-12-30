"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pengasuhan/izin", {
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
                <a href="/pengasuhan">← Pengasuhan</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">IZIN SANTRI</p>
                    <h1>Daftar izin</h1>
                    {(d?.daftar || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.santri}</b>
                            <p>
                                {x.kelas} · {x.jenis} · {x.status}
                            </p>
                            <p>
                                {x.mulai}—{x.selesai} · {x.keperluan}
                            </p>
                            <small>
                                {x.sudah_kembali
                                    ? "Sudah kembali"
                                    : "Belum kembali"}
                            </small>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

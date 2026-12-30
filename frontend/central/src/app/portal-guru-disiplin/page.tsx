"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/guru/disiplin/daftar", {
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
                    <p className="dashboard-eyebrow">DISIPLIN</p>
                    <h1>Daftar pelanggaran</h1>
                    <p>
                        {d?.hari || "Memuat"} · {d?.tanggal || ""}
                    </p>
                    <div className="dashboard-actions">
                        <a
                            className="button-primary"
                            href="/guru/disiplin/catat"
                        >
                            Catat pelanggaran
                        </a>
                        <a
                            className="button-secondary"
                            href="/guru/disiplin/poin"
                        >
                            Lihat poin santri
                        </a>
                    </div>
                    <p className="empty-state">
                        Belum ada pelanggaran yang tercatat hari ini.
                    </p>
                </div>
            </section>
        </main>
    );
}

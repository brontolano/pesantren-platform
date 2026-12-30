"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/guru/disiplin/poin", {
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
                <a href="/guru/disiplin/daftar">← Disiplin</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">DISIPLIN</p>
                    <h1>Poin santri</h1>
                    <p>{d?.tanggal || "Memuat"}</p>
                    <p className="empty-state">
                        Belum ada ringkasan poin untuk ditampilkan.
                    </p>
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/admin/keuangan/pwa", {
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
                    <p className="dashboard-eyebrow">KEUANGAN</p>
                    <h1>Keuangan lapangan</h1>
                    <p>Selamat datang, {d?.userName || "petugas"}.</p>
                    <div className="dashboard-actions">
                        <a
                            className="button-primary"
                            href="/admin/keuangan/pwa/catat-belanja"
                        >
                            Catat belanja
                        </a>
                        <a
                            className="button-secondary"
                            href="/admin/keuangan/pwa/catat-pemasukan"
                        >
                            Catat pemasukan
                        </a>
                    </div>
                </div>
            </section>
        </main>
    );
}

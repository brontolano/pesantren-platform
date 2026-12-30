"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pos-kantin", {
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
                    <p className="dashboard-eyebrow">POS KANTIN</p>
                    <h1>Beranda kasir</h1>
                    <p>
                        Omzet hari ini: Rp{" "}
                        {Number(d?.omzetHariIni || 0).toLocaleString("id-ID")}
                    </p>
                    <a className="button-primary" href="/pos-kantin/kasir">
                        Transaksi baru
                    </a>
                    <a href="/pos-kantin/riwayat">Riwayat transaksi</a>
                </div>
            </section>
        </main>
    );
}

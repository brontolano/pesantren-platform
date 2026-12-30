"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch(location.pathname, {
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
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">KEPALA KEUANGAN</p>
                    <h1>Ruang kerja keuangan</h1>
                    <p>Selamat datang, {d?.userName || "pengguna"}.</p>
                    <nav>
                        <a href="/keuangan/penerimaan/tagihan">Penerimaan</a> ·{" "}
                        <a href="/keuangan/ledger/jurnal">Ledger</a> ·{" "}
                        <a href="/keuangan/laporan">Laporan</a>
                    </nav>
                </div>
            </section>
        </main>
    );
}

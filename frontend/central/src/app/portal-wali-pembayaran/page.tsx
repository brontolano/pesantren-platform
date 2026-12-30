"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/wali/pembayaran-saya", {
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
                <a href="/wali">← Portal Wali</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">KEUANGAN</p>
                    <h1>Pembayaran saya</h1>
                    {(d?.payments || []).map((x: any, i: number) => (
                        <article key={x.id || i} className="dashboard-card">
                            <b>{x.santriNama}</b>
                            <p>
                                {x.jenis || x.keterangan || "Pembayaran"} ·{" "}
                                {x.tanggalPembayaran || x.tanggal_pembayaran} ·{" "}
                                {x.status}
                            </p>
                        </article>
                    ))}
                    {d && (!d.payments || !d.payments.length) && (
                        <p>Belum ada pembayaran.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

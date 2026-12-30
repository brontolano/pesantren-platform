"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pos-kantin/riwayat", {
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
                <a href="/pos-kantin">← POS Kantin</a>
                <div className="dashboard-panel">
                    <h1>Riwayat transaksi</h1>
                    {(d?.transaksi || []).map((x: any) => (
                        <article className="dashboard-card" key={x.id}>
                            <b>{x.item}</b>
                            <p>
                                Rp {Number(x.nominal).toLocaleString("id-ID")} ·{" "}
                                {x.waktu}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

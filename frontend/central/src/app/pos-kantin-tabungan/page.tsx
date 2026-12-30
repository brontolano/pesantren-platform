"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pos-kantin/tabungan", {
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
                    <h1>Tabungan</h1>
                    <p>
                        Total saldo: Rp{" "}
                        {Number(d?.saldoTotal || 0).toLocaleString("id-ID")}
                    </p>
                    {(d?.mutasi || []).map((x: any) => (
                        <article className="dashboard-card" key={x.id}>
                            <b>{x.santri}</b>
                            <p>
                                {x.jenis} · Rp{" "}
                                {Number(x.nominal).toLocaleString("id-ID")} ·{" "}
                                {x.waktu}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${n.toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/santri-app/keuangan", {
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
                    <p className="dashboard-eyebrow">KEUANGAN</p>
                    <h1>Keuangan Santri</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : (
                        <>
                            <h2>{money(d.saldo || 0)}</h2>
                            <h3>Tagihan</h3>
                            {d.tagihan?.map((x: any) => (
                                <p
                                    key={x.id}
                                    style={{
                                        padding: "10px 0",
                                        borderBottom:
                                            "1px solid var(--line,#e5e7eb)",
                                    }}
                                >
                                    <b>{x.nama}</b> · {money(x.jumlah)}
                                    <br />
                                    {x.status} · {x.jatuhTempo}
                                </p>
                            ))}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${Number(n || 0).toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const m = location.pathname.match(/santri\/([^/]+)\/tabungan/);
        if (m)
            fetch(`/wali/santri/${encodeURIComponent(m[1])}/tabungan`, {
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
                    <p className="dashboard-eyebrow">TABUNGAN SANTRI</p>
                    <h1>{d?.child?.nama || "Tabungan"}</h1>
                    {!d ? (
                        <p>Memuat saldo…</p>
                    ) : (
                        <>
                            <h2>
                                {money(
                                    d.savings?.saldo ?? d.savings?.balance ?? 0,
                                )}
                            </h2>
                            <p>
                                Batas belanja harian:{" "}
                                {d.batasBelanja == null
                                    ? "Ikuti default pesantren"
                                    : money(d.batasBelanja)}
                            </p>
                            <h2>Tagihan Belum Lunas</h2>
                            {(d.bills || []).map((x: any, i: number) => (
                                <article
                                    key={x.id || i}
                                    style={{
                                        padding: "14px 0",
                                        borderBottom:
                                            "1px solid var(--line,#e5e7eb)",
                                    }}
                                >
                                    <b>{x.nama || x.name || "Tagihan"}</b>
                                    <div>
                                        {money(x.sisa ?? x.jumlah ?? x.amount)}{" "}
                                        · {x.status || "—"}
                                    </div>
                                </article>
                            ))}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

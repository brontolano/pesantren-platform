"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${Number(n || 0).toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const m = location.pathname.match(/santri\/([^/]+)\/keuangan/);
        if (m)
            fetch(`/wali/santri/${encodeURIComponent(m[1])}/keuangan`, {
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
                    <p className="dashboard-eyebrow">KEUANGAN SANTRI</p>
                    <h1>{d?.child?.nama || "Keuangan"}</h1>
                    {!d ? (
                        <p>Memuat data keuangan…</p>
                    ) : (
                        <>
                            <p>Kelas: {d.child?.kelas || "—"}</p>
                            <section className="dashboard-stats">
                                {[
                                    [
                                        "Total tagihan",
                                        d.totalTagihan ??
                                            d.summary?.totalTagihan,
                                    ],
                                    [
                                        "Sudah dibayar",
                                        d.totalTerbayar ??
                                            d.summary?.totalTerbayar,
                                    ],
                                    [
                                        "Sisa",
                                        d.sisaTagihan ?? d.summary?.sisaTagihan,
                                    ],
                                ].map(([k, v]) => (
                                    <div key={String(k)}>
                                        <small>{k}</small>
                                        <strong>{money(Number(v))}</strong>
                                    </div>
                                ))}
                            </section>
                            <h2>Tagihan</h2>
                            {(d.tagihan || d.bills || []).map(
                                (x: any, i: number) => (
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
                                            {money(x.jumlah || x.amount)} ·{" "}
                                            {x.status || "—"}
                                        </div>
                                    </article>
                                ),
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

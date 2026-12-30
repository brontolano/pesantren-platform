"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${n.toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/akuntan/jurnal/data", {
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
                <a href="/akuntan">← Akuntansi</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">LEDGER</p>
                    <h1>Jurnal</h1>
                    {d?.error ? (
                        <p role="alert">
                            Data jurnal tidak tersedia. Silakan coba lagi.
                        </p>
                    ) : !d ? (
                        <p>Memuat…</p>
                    ) : d.jurnal?.length ? (
                        d.jurnal.map((j: any) => (
                            <article
                                key={j.id}
                                style={{
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{j.nomor || "Jurnal"}</b>
                                <div>
                                    {j.tanggal} · {j.deskripsi || "—"} ·{" "}
                                    {money(j.total)}
                                </div>
                                <small>{j.status}</small>
                            </article>
                        ))
                    ) : (
                        <p>Belum ada jurnal.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${Number(n || 0).toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/baitul-maal/program", {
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
                <a href="/baitul-maal">← Baitul Maal</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PROGRAM DONASI</p>
                    <h1>Program Aktif</h1>
                    {!d ? (
                        <p>Memuat program…</p>
                    ) : (
                        d.program?.map((x: any) => (
                            <article
                                key={x.id}
                                style={{
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.nama}</b>
                                <p>{x.deskripsi || ""}</p>
                                <div>
                                    {money(x.terkumpul)} /{" "}
                                    {money(x.target_nominal)} ·{" "}
                                    {x.aktif ? "Aktif" : "Nonaktif"}
                                </div>
                            </article>
                        ))
                    )}
                </div>
            </section>
        </main>
    );
}

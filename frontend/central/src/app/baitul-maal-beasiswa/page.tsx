"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${Number(n || 0).toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/baitul-maal/beasiswa", {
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
                    <p className="dashboard-eyebrow">BEASISWA</p>
                    <h1>Daftar Beasiswa</h1>
                    {!d ? (
                        <p>Memuat beasiswa…</p>
                    ) : (
                        d.beasiswa?.map((x: any) => (
                            <article
                                key={x.id}
                                style={{
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.santri}</b>
                                <div>
                                    {money(x.nominal_per_bulan)} per bulan ·{" "}
                                    {x.aktif ? "Aktif" : "Nonaktif"}
                                </div>
                                <small>
                                    {x.mulai || "—"} – {x.selesai || "berjalan"}
                                </small>
                            </article>
                        ))
                    )}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${Number(n || 0).toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/baitul-maal", {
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
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">BAITUL MAAL</p>
                    <h1>Ringkasan Baitul Maal</h1>
                    {!d ? (
                        <p>Memuat ringkasan…</p>
                    ) : (
                        <>
                            <p>Assalamu’alaikum, {d.userName || "Bendahara"}</p>
                            <section className="dashboard-stats">
                                {d.stats?.map((x: any) => (
                                    <div key={x.key}>
                                        <small>{x.label}</small>
                                        <strong>{x.value}</strong>
                                        <span>{x.hint}</span>
                                    </div>
                                ))}
                            </section>
                            <h2>Donasi bulan ini</h2>
                            <p style={{ fontSize: 28, fontWeight: 700 }}>
                                {money(d.totalDonasiBulanIni)}
                            </p>
                            <p>
                                <a href="/baitul-maal/donasi">
                                    Kelola donasi →
                                </a>{" "}
                                · <a href="/baitul-maal/program">Program →</a> ·{" "}
                                <a href="/baitul-maal/beasiswa">Beasiswa →</a>
                            </p>
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

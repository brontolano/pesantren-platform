"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/ppdb-panitia/data", {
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
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PPDB PANITIA</p>
                    <h1>Ringkasan Penerimaan</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : (
                        <>
                            {d.gelombang?.map((g: any) => (
                                <div
                                    key={g.value}
                                    style={{
                                        padding: "14px 0",
                                        borderBottom:
                                            "1px solid var(--line,#e5e7eb)",
                                    }}
                                >
                                    <b>{g.label}</b>
                                    <div>
                                        Total{" "}
                                        {d.statistik?.[g.value]?.total ?? 0} ·
                                        Menunggu{" "}
                                        {d.statistik?.[g.value]?.menunggu ?? 0}{" "}
                                        · Lulus{" "}
                                        {d.statistik?.[g.value]?.lulus ?? 0}
                                    </div>
                                </div>
                            ))}
                            <p>
                                <a href="/ppdb-panitia/pendaftar">
                                    Lihat pendaftar →
                                </a>
                            </p>
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

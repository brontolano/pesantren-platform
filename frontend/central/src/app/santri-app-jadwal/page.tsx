"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [day, setDay] = useState("senin");
    useEffect(() => {
        fetch("/santri-app/jadwal/data", {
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
                    <p className="dashboard-eyebrow">AKADEMIK</p>
                    <h1>Jadwal Pelajaran</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : (
                        <>
                            <div
                                style={{
                                    display: "flex",
                                    gap: 8,
                                    flexWrap: "wrap",
                                }}
                            >
                                {d.hari?.map((x: any) => (
                                    <button
                                        key={x.value}
                                        onClick={() => setDay(x.value)}
                                        aria-pressed={day === x.value}
                                    >
                                        {x.label}
                                    </button>
                                ))}
                            </div>
                            {d.jadwal?.[day]?.map((x: any) => (
                                <article
                                    key={x.id}
                                    style={{
                                        padding: "14px 0",
                                        borderBottom:
                                            "1px solid var(--line,#e5e7eb)",
                                    }}
                                >
                                    <b>
                                        {x.jam} · {x.pelajaran}
                                    </b>
                                    <div>
                                        {x.pengajar} · {x.ruang}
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

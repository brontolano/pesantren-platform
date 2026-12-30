"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/santri-app/data", {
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
                    <p className="dashboard-eyebrow">APLIKASI SANTRI</p>
                    <h1>Assalamu’alaikum, {d?.userName || "Santri"}</h1>
                    {!d ? (
                        <p>Memuat ringkasan…</p>
                    ) : (
                        <>
                            <section className="dashboard-stats">
                                {d.stats?.map((x: any) => (
                                    <div key={x.key}>
                                        <small>{x.label}</small>
                                        <strong>{x.value}</strong>
                                        <span>{x.hint}</span>
                                    </div>
                                ))}
                            </section>
                            <h2>Jadwal hari ini</h2>
                            {d.jadwalHariIni?.map((x: any) => (
                                <article
                                    key={x.id}
                                    style={{
                                        padding: "12px 0",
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
                            <p>
                                <a href="/santri-app/jadwal">Lihat jadwal →</a>{" "}
                                ·{" "}
                                <a href="/santri-app/pengumuman">
                                    Pengumuman →
                                </a>
                            </p>
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

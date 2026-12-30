"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/ppdb-panitia/jadwal-ujian/data", {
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
                <a href="/ppdb-panitia">← PPDB</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">JADWAL UJIAN</p>
                    <h1>Jadwal Ujian</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : d.jadwal?.length ? (
                        d.jadwal.map((x: any) => (
                            <article
                                key={x.id}
                                style={{
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.kategori_ujian}</b>
                                <div>
                                    {x.tanggal || "—"} · {x.waktu_mulai || "—"}
                                    {x.waktu_selesai
                                        ? `–${x.waktu_selesai}`
                                        : ""}
                                </div>
                                <small>
                                    {x.ruang || "Ruang belum ditentukan"}
                                </small>
                            </article>
                        ))
                    ) : (
                        <p>Belum ada jadwal ujian.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

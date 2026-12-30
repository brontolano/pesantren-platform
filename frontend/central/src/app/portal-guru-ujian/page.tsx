"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/guru/ujian", {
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
                <a href="/guru">← Portal Guru</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">AKADEMIK</p>
                    <h1>Ujian</h1>
                    <a href="/guru/ujian/koreksi">Antrean koreksi essay →</a>
                    {(d?.sesi || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.nama}</b>
                            <p>
                                {x.pelajaran} · {x.kelas}
                            </p>
                            <p>
                                {x.berlangsung
                                    ? "Sedang berlangsung"
                                    : "Belum berlangsung"}{" "}
                                · {x.jumlah_selesai}/{x.jumlah_attempt} selesai
                            </p>
                            <a
                                className="button-primary"
                                href={`/guru/ujian/${x.id}/pengawas`}
                            >
                                Buka pengawas →
                            </a>
                        </article>
                    ))}
                    {d && !d.sesi?.length && <p>Belum ada sesi ujian.</p>}
                </div>
            </section>
        </main>
    );
}

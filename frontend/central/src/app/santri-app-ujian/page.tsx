"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/app/ujian", {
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
    async function start(id: number) {
        const r = await fetch(`/app/ujian/${id}/mulai`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
        });
        const x = await r.json();
        if (r.ok) location.href = x.redirect;
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/app/">← App Santri</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">AKADEMIK</p>
                    <h1>Ujian {d?.nama && `· ${d.nama}`}</h1>
                    {(d?.sesi || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.nama}</b>
                            <p>
                                {x.pelajaran} · {x.mulai_at}—{x.selesai_at}
                            </p>
                            <p>
                                {x.status_attempt || "Belum dimulai"}
                                {x.nilai_final != null &&
                                    ` · Nilai ${x.nilai_final}`}
                            </p>
                            {x.berlangsung && !x.status_attempt && (
                                <button
                                    className="button-primary"
                                    onClick={() => start(x.id)}
                                >
                                    Mulai ujian
                                </button>
                            )}
                            {x.status_attempt === "berjalan" && (
                                <a
                                    className="button-primary"
                                    href={`/app/ujian/${x.id}`}
                                >
                                    Lanjutkan
                                </a>
                            )}
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

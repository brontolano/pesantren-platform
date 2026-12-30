"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/app/pengurus", {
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
                <a href="/app/">← App Santri</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PENGURUS SANTRI</p>
                    <h1>Halo, {d?.nama || "Pengurus"}</h1>
                    {(d?.penugasan || []).map((x: any, i: number) => (
                        <p key={i}>
                            {x.label} · {x.qism} · aktif sampai{" "}
                            {x.periode_selesai}
                        </p>
                    ))}
                    <div className="dashboard-actions">
                        <a
                            className="button-primary"
                            href="/app/pengurus/pelanggaran"
                        >
                            Catat pelanggaran
                        </a>
                        <a
                            className="button-secondary"
                            href="/app/pengurus/kegiatan"
                        >
                            Presensi kegiatan
                        </a>
                    </div>
                </div>
            </section>
        </main>
    );
}

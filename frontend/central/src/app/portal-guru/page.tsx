"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [error, setError] = useState(false);
    useEffect(() => {
        const controller = new AbortController();
        fetch("/guru", {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
            cache: "no-store",
            signal: controller.signal,
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setD)
            .catch(() => {
                if (!controller.signal.aborted) setError(true);
            });
        return () => controller.abort();
    }, []);
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PORTAL GURU</p>
                    <h1>Hari Ini</h1>
                    {error ? (
                        <p role="alert">
                            Dashboard guru tidak tersedia. Silakan coba lagi.
                        </p>
                    ) : !d ? (
                        <p>Memuat jadwal…</p>
                    ) : (
                        <>
                            <p>
                                {d.hari} · {d.tanggal}
                            </p>
                            <h2>Sesi Mengajar</h2>
                            {d.sesi?.length ? (
                                d.sesi.map((x: any) => (
                                    <article
                                        key={x.id}
                                        style={{
                                            padding: "14px 0",
                                            borderBottom:
                                                "1px solid var(--line,#e5e7eb)",
                                        }}
                                    >
                                        <b>{x.pelajaran || "Pelajaran"}</b>
                                        <div>
                                            {x.kelas || "—"} · {x.jam_mulai}–
                                            {x.jam_selesai}
                                        </div>
                                        <small>{x.ruangan || "—"}</small>
                                    </article>
                                ))
                            ) : (
                                <p>Tidak ada sesi mengajar hari ini.</p>
                            )}
                            <h2>Halaqah Binaan</h2>
                            {d.halaqah?.map((x: any) => (
                                <p key={x.id}>
                                    <b>{x.nama}</b> · {x.jumlah_santri} santri
                                </p>
                            ))}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

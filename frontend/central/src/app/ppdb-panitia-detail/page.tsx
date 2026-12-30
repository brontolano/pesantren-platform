"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [id, setId] = useState("");
    useEffect(() => {
        const m = location.pathname.match(/detail\/([^/]+)/);
        if (m) {
            setId(m[1]);
            fetch(`/ppdb-panitia/detail/${encodeURIComponent(m[1])}/data`, {
                headers: { Accept: "application/json" },
                cache: "no-store",
            })
                .then((r) => {
                    if (!r.ok) throw new Error(`HTTP ${r.status}`);
                    return r.json();
                })
                .then(setD)
                .catch(() => setD({ error: true }));
        }
    }, []);
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/ppdb-panitia/pendaftar">← Daftar Pendaftar</a>
                <div className="dashboard-panel" style={{ marginTop: 16 }}>
                    <p className="dashboard-eyebrow">DETAIL PENDAFTAR</p>
                    {!d ? (
                        <p>Memuat data {id}…</p>
                    ) : (
                        <>
                            <h1>{d.calon?.nama}</h1>
                            <p>
                                {d.calon?.no || "—"} · {d.calon?.program || "—"}{" "}
                                · <b>{d.calon?.status}</b>
                            </p>
                            <h2>Biodata</h2>
                            {d.calon?.biodata?.map((x: any) => (
                                <p key={x.label}>
                                    <strong>{x.label}:</strong> {x.value}
                                </p>
                            ))}
                            <h2>Hasil Ujian</h2>
                            {d.calon?.ujian?.length ? (
                                d.calon.ujian.map((x: any) => (
                                    <p key={x.label}>
                                        {x.label}:{" "}
                                        <b>
                                            {x.nilai}/{x.maks}
                                        </b>
                                    </p>
                                ))
                            ) : (
                                <p>Belum ada nilai.</p>
                            )}
                            <h2>Dokumen</h2>
                            {d.calon?.dokumen?.map((x: any) => (
                                <p key={x.nama}>
                                    {x.nama}: <b>{x.status}</b>
                                </p>
                            ))}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

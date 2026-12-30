"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/spmb/kartu-ujian", {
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
                <a href="/spmb">← Portal SPMB</a>
                <div className="dashboard-panel">
                    <h1>Kartu ujian</h1>
                    <p>
                        {d?.nama} · {d?.nomorPendaftaran}
                    </p>
                    {(d?.jadwal || []).map((x: any, i: number) => (
                        <article className="dashboard-card" key={i}>
                            <b>{x.kategori}</b>
                            <p>
                                {x.tanggal} · {x.waktuMulai}–{x.waktuSelesai} ·{" "}
                                {x.ruang}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/pengasuhan/disiplin", {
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
                <a href="/pengasuhan">← Pengasuhan</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">DISIPLIN</p>
                    <h1>Catatan disiplin {d?.bulan || ""}</h1>
                    <p>Total poin: {d?.totalPoin ?? 0}</p>
                    <a
                        className="button-primary"
                        href="/pengasuhan/disiplin/catat"
                    >
                        Catat pelanggaran
                    </a>
                    {(d?.pelanggaran || []).map((x: any) => (
                        <article className="dashboard-card" key={x.id}>
                            <b>{x.santri}</b>
                            <p>
                                {x.kelas} · {x.jenis} · {x.poin} poin
                            </p>
                            <small>
                                {x.tanggal} · {x.status}
                            </small>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

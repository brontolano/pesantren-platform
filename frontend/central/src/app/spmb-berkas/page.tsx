"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/spmb/berkas", {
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
                    <h1>Berkas peserta</h1>
                    {(d?.items || []).map((x: any) => (
                        <article className="dashboard-card" key={x.jenis}>
                            <b>{x.label}</b>
                            <p>
                                {x.terunggah
                                    ? "Sudah diunggah"
                                    : "Belum diunggah"}{" "}
                                · {x.statusLabel || ""}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

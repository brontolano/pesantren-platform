"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/spmb/tagihan", {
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
                    <h1>Tagihan</h1>
                    <p>
                        Total: Rp{" "}
                        {Number(d?.totalTagihan || 0).toLocaleString("id-ID")} ·
                        Lunas: Rp{" "}
                        {Number(d?.totalLunas || 0).toLocaleString("id-ID")}
                    </p>
                    {(d?.items || []).map((x: any) => (
                        <article className="dashboard-card" key={x.id}>
                            <b>{x.tipe}</b>
                            <p>
                                Rp {Number(x.nominal).toLocaleString("id-ID")} ·{" "}
                                {x.status}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

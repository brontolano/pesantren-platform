"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch(location.pathname + location.search, {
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
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">STATUS SPMB</p>
                    <h1>{d?.statusCard?.title || "Status pendaftaran"}</h1>
                    <p>
                        {d?.snapshot?.nama} · {d?.snapshot?.nomorPendaftaran}
                    </p>
                    <p>{d?.statusCard?.description}</p>
                    <a className="button-primary" href="/spmb/login">
                        Masuk portal
                    </a>
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/spmb", {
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
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PORTAL SPMB</p>
                    <h1>Dashboard peserta</h1>
                    <p>
                        {d?.candidate?.nama ||
                            d?.candidate?.name ||
                            "Memuat data peserta"}
                    </p>
                    <nav>
                        <a href="/spmb/biodata">Biodata</a> ·{" "}
                        <a href="/spmb/berkas">Berkas</a> ·{" "}
                        <a href="/spmb/tagihan">Tagihan</a> ·{" "}
                        <a href="/spmb/ujian">Ujian</a>
                    </nav>
                </div>
            </section>
        </main>
    );
}

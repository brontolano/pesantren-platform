"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/spmb/biodata", {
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
                    <h1>Biodata peserta</h1>
                    <p>
                        Nomor pendaftaran:{" "}
                        {d?.candidate?.nomor_pendaftaran ||
                            d?.candidate?.nomorPendaftaran}
                    </p>
                    <p>Lengkapi biodata melalui formulir peserta.</p>
                </div>
            </section>
        </main>
    );
}

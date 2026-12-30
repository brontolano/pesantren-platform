"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const m = location.pathname.match(/santri\/([^/]+)$/);
        if (m)
            fetch(`/wali/santri/${encodeURIComponent(m[1])}`, {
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
                <a href="/wali">← Portal Wali</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PROFIL SANTRI</p>
                    <h1>
                        {d?.santri?.nama || d?.child?.nama || "Profil Santri"}
                    </h1>
                    {!d ? (
                        <p>Memuat profil…</p>
                    ) : (
                        <>
                            <p>NIS: {d.santri?.nis || d.child?.nis || "—"}</p>
                            {Object.entries(
                                d.profile || d.biodata || d.santri || {},
                            ).map(([k, v]) => (
                                <p key={k}>
                                    <strong>{k}:</strong> {String(v ?? "—")}
                                </p>
                            ))}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

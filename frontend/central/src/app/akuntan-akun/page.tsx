"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/akuntan/akun/data", {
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
                <a href="/akuntan">← Akuntansi</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">CHART OF ACCOUNTS</p>
                    <h1>Daftar Akun</h1>
                    {d?.error ? (
                        <p role="alert">
                            Daftar akun tidak tersedia. Silakan coba lagi.
                        </p>
                    ) : !d ? (
                        <p>Memuat…</p>
                    ) : (
                        d.akun?.map((a: any) => (
                            <div
                                key={a.id}
                                style={{
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{a.kode}</b> — {a.nama}
                                <small style={{ display: "block" }}>
                                    {a.tipe} ·{" "}
                                    {a.is_active ? "Aktif" : "Nonaktif"}
                                </small>
                            </div>
                        ))
                    )}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/akuntan/data", {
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
                <a href="/platform">← Menu</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">AKUNTANSI</p>
                    <h1>Ringkasan Akuntan</h1>
                    {d?.error ? (
                        <p role="alert">
                            Data akuntansi tidak tersedia. Silakan coba lagi.
                        </p>
                    ) : !d ? (
                        <p>Memuat…</p>
                    ) : (
                        <>
                            <p>
                                Jurnal bulan ini: <b>{d.stats?.[0]?.value}</b>
                            </p>
                            <p>
                                Akun aktif: <b>{d.stats?.[1]?.value}</b>
                            </p>
                            <p>
                                Status neraca:{" "}
                                <b>
                                    {d.neracaRingkas?.seimbang
                                        ? "Seimbang"
                                        : "Perlu ditinjau"}
                                </b>
                            </p>
                            <p>
                                <a href="/akuntan/jurnal">Buka jurnal →</a> ·{" "}
                                <a href="/akuntan/akun">Daftar akun →</a>
                            </p>
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

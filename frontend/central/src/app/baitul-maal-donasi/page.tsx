"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${Number(n || 0).toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/baitul-maal/donasi", {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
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
                <a href="/baitul-maal">← Baitul Maal</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">DONASI</p>
                    <h1>Daftar Donasi</h1>
                    {!d ? (
                        <p>Memuat donasi…</p>
                    ) : d.donasi?.length ? (
                        d.donasi.map((x: any) => (
                            <article
                                key={x.id}
                                style={{
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.nama_donatur}</b>
                                <div>
                                    {x.program} · {money(x.nominal)}
                                </div>
                                <small>
                                    {x.status} · {x.tanggal}
                                </small>
                                {x.bukti_url && (
                                    <>
                                        <br />
                                        <a
                                            href={x.bukti_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            Buka bukti →
                                        </a>
                                    </>
                                )}
                            </article>
                        ))
                    ) : (
                        <p>Belum ada donasi.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
const money = (n: number) => `Rp ${Number(n || 0).toLocaleString("id-ID")}`;
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/guru/slip-saya", {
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
                <a href="/guru">← Portal Guru</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PENGGAJIAN</p>
                    <h1>Slip Gaji Saya</h1>
                    {!d ? (
                        <p>Memuat slip…</p>
                    ) : d.slip?.length ? (
                        d.slip.map((x: any) => (
                            <article
                                key={x.id}
                                style={{
                                    padding: "14px 0",
                                    borderBottom:
                                        "1px solid var(--line,#e5e7eb)",
                                }}
                            >
                                <b>{x.periode}</b>
                                <div>
                                    {x.tipe} · {x.status}
                                </div>
                                <strong>{money(x.neto)}</strong>
                                {x.print_url && (
                                    <p>
                                        <a
                                            href={x.print_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            Cetak slip final →
                                        </a>
                                    </p>
                                )}
                            </article>
                        ))
                    ) : (
                        <p>Belum ada slip gaji.</p>
                    )}
                </div>
            </section>
        </main>
    );
}

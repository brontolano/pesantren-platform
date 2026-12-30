"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const p = location.pathname.split("/");
        fetch(`/wali/santri/${p.at(-3)}/topup/${p.at(-1)}/instruksi`, {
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
    async function confirm() {
        const p = location.pathname.split("/");
        const r = await fetch(
            `/wali/santri/${p.at(-3)}/topup/${p.at(-1)}/konfirmasi`,
            {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                },
            },
        );
        const x = await r.json();
        if (r.ok) location.href = x.redirect;
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PEMBAYARAN</p>
                    <h1>Instruksi pembayaran</h1>
                    <p>
                        Rp{" "}
                        {Number(d?.topup?.nominal || 0).toLocaleString("id-ID")}{" "}
                        · {d?.topup?.metodeName}
                    </p>
                    <p>
                        {d?.payment?.instruction ||
                            d?.payment?.instructions ||
                            "Ikuti instruksi metode pembayaran yang dipilih."}
                    </p>
                    <button
                        className="button-primary"
                        onClick={confirm}
                        disabled={d?.alreadyPaid}
                    >
                        Saya sudah bayar
                    </button>
                </div>
            </section>
        </main>
    );
}

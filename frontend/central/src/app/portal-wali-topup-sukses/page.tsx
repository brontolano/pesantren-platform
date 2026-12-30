"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        const p = location.pathname.split("/");
        fetch(`/wali/santri/${p.at(-3)}/topup/${p.at(-1)}/sukses`, {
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
                    <p className="dashboard-eyebrow">BERHASIL</p>
                    <h1>Top up selesai</h1>
                    <p>{d?.child?.nama}</p>
                    <p>
                        Saldo terbaru: Rp{" "}
                        {Number(d?.saldoBaru || 0).toLocaleString("id-ID")}
                    </p>
                    <a
                        className="button-primary"
                        href={d?.tabunganUrl || "/wali"}
                    >
                        Lihat tabungan
                    </a>
                </div>
            </section>
        </main>
    );
}

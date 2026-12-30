"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [n, setN] = useState("");
    const [m, setM] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const p = location.pathname.split("/");
        fetch(`/wali/santri/${p.at(-1)}/topup`, {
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
    async function submit() {
        const id = location.pathname.split("/").pop();
        const r = await fetch(`/wali/santri/${id}/topup`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ nominal: Number(n), metode: m }),
        });
        const x = await r.json();
        if (r.ok) location.href = x.redirect;
        else setMsg(x.message || "Gagal membuat top up");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/wali">← Portal Wali</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">TABUNGAN</p>
                    <h1>Top up tabungan</h1>
                    <p>{d?.child?.nama}</p>
                    <div className="dashboard-actions">
                        {(d?.presets || []).map((x: number) => (
                            <button key={x} onClick={() => setN(String(x))}>
                                Rp {x.toLocaleString("id-ID")}
                            </button>
                        ))}
                    </div>
                    <label>
                        Nominal
                        <input
                            type="number"
                            value={n}
                            onChange={(e) => setN(e.target.value)}
                        />
                    </label>
                    <label>
                        Metode
                        <select
                            value={m}
                            onChange={(e) => setM(e.target.value)}
                        >
                            <option value="">Pilih metode</option>
                            {Object.entries(d?.paymentMethods || {}).flatMap(
                                ([k, v]: any) =>
                                    (v || []).map((x: any) => (
                                        <option
                                            key={x.code || x.id}
                                            value={x.code}
                                        >
                                            {x.name}
                                        </option>
                                    )),
                            )}
                        </select>
                    </label>
                    <button
                        className="button-primary"
                        onClick={submit}
                        disabled={!n || !m}
                    >
                        Lanjutkan pembayaran
                    </button>
                    {msg && <p role="alert">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

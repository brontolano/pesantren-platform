"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [s, setS] = useState("");
    const [k, setK] = useState("");
    const [m, setM] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/pengasuhan/penempatan", {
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
    async function save() {
        const r = await fetch("/pengasuhan/penempatan", {
            method: "POST",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            credentials: "same-origin",
            body: JSON.stringify({ santri_id: s, kamar_id: k, keterangan: m }),
        });
        setMsg((await r.json()).message || "Selesai");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/pengasuhan">← Pengasuhan</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PENEMPATAN ASRAMA</p>
                    <h1>Penempatan santri</h1>
                    <select value={s} onChange={(e) => setS(e.target.value)}>
                        <option value="">Pilih santri</option>
                        {(d?.santriOptions || []).map((x: any) => (
                            <option key={x.value} value={x.value}>
                                {x.label}
                            </option>
                        ))}
                    </select>
                    <select value={k} onChange={(e) => setK(e.target.value)}>
                        <option value="">Pilih kamar</option>
                        {(d?.kamarOptions || []).map((x: any) => (
                            <option key={x.value} value={x.value}>
                                {x.label}
                            </option>
                        ))}
                    </select>
                    <input
                        placeholder="Keterangan (opsional)"
                        value={m}
                        onChange={(e) => setM(e.target.value)}
                    />
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!s || !k}
                    >
                        Tempatkan
                    </button>
                    {msg && <p role="status">{msg}</p>}
                    {(d?.penempatan || []).map((x: any) => (
                        <article className="dashboard-card" key={x.id}>
                            <b>{x.santri}</b>
                            <p>
                                {x.kelas} · {x.kamar} · {x.tanggal_masuk}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

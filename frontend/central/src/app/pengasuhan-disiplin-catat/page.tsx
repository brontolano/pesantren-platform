"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [s, setS] = useState("");
    const [j, setJ] = useState("");
    const [k, setK] = useState("");
    const [l, setL] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/pengasuhan/disiplin/catat", {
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
        const r = await fetch("/pengasuhan/disiplin/catat", {
            method: "POST",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            credentials: "same-origin",
            body: JSON.stringify({
                santri_id: s,
                jenis_pelanggaran_id: j,
                kronologi: k,
                lokasi: l,
            }),
        });
        setMsg((await r.json()).message || "Selesai");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/pengasuhan/disiplin">← Disiplin</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">CATAT PELANGGARAN</p>
                    <h1>Catat pelanggaran</h1>
                    <select value={s} onChange={(e) => setS(e.target.value)}>
                        <option value="">Pilih santri</option>
                        {(d?.santriOptions || []).map((x: any) => (
                            <option key={x.id} value={x.id}>
                                {x.nama}
                            </option>
                        ))}
                    </select>
                    <select value={j} onChange={(e) => setJ(e.target.value)}>
                        <option value="">Pilih jenis</option>
                        {(d?.jenisOptions || []).map((x: any) => (
                            <option key={x.value} value={x.value}>
                                {x.label}
                            </option>
                        ))}
                    </select>
                    <input
                        placeholder="Lokasi"
                        value={l}
                        onChange={(e) => setL(e.target.value)}
                    />
                    <textarea
                        placeholder="Kronologi"
                        value={k}
                        onChange={(e) => setK(e.target.value)}
                    />
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!s || !j || !k}
                    >
                        Simpan
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

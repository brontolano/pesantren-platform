"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [f, setF] = useState({
        santri_id: "",
        keluhan: "",
        tindakan: "",
        status: "pulang",
    });
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/uks/kunjungan/catat", {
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
        const r = await fetch("/uks/kunjungan/catat", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ ...f, santri_id: Number(f.santri_id) }),
        });
        const x = await r.json();
        setMsg(x.message || "Selesai");
        if (r.ok)
            setF({
                santri_id: "",
                keluhan: "",
                tindakan: "",
                status: "pulang",
            });
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/uks/kunjungan">← Kunjungan UKS</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">UKS</p>
                    <h1>Catat kunjungan</h1>
                    <label>
                        Santri
                        <select
                            value={f.santri_id}
                            onChange={(e) =>
                                setF({ ...f, santri_id: e.target.value })
                            }
                        >
                            <option value="">Pilih santri</option>
                            {(d?.santriOptions || []).map((x: any) => (
                                <option key={x.value} value={x.value}>
                                    {x.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Keluhan
                        <textarea
                            rows={3}
                            value={f.keluhan}
                            onChange={(e) =>
                                setF({ ...f, keluhan: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Tindakan
                        <textarea
                            rows={3}
                            value={f.tindakan}
                            onChange={(e) =>
                                setF({ ...f, tindakan: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Status
                        <select
                            value={f.status}
                            onChange={(e) =>
                                setF({ ...f, status: e.target.value })
                            }
                        >
                            <option value="pulang">Pulang</option>
                            <option value="istirahat">Istirahat</option>
                            <option value="rujuk">Rujuk</option>
                        </select>
                    </label>
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!f.santri_id || !f.keluhan}
                    >
                        Simpan
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

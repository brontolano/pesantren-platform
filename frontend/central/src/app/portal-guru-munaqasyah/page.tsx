"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [f, setF] = useState({
        santri_id: "",
        juz_diuji: "",
        hasil: "lulus",
        nilai: "",
        tanggal: new Date().toISOString().slice(0, 10),
        periode_akademik_id: "",
    });
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/guru/munaqasyah", {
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
        const r = await fetch("/guru/munaqasyah", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ ...f, client_ref: crypto.randomUUID() }),
        });
        const x = await r.json();
        setMsg(r.ok ? x.message : x.message || "Gagal menyimpan");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru">← Portal Guru</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">TAHFIDZ</p>
                    <h1>Munaqasyah</h1>
                    <label>
                        Santri
                        <select
                            value={f.santri_id}
                            onChange={(e) =>
                                setF({ ...f, santri_id: e.target.value })
                            }
                        >
                            <option value="">Pilih santri</option>
                            {(d?.santri || []).map((x: any) => (
                                <option key={x.id} value={x.id}>
                                    {x.nama} · {x.nis}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Juz diuji
                        <input
                            value={f.juz_diuji}
                            onChange={(e) =>
                                setF({ ...f, juz_diuji: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Hasil
                        <select
                            value={f.hasil}
                            onChange={(e) =>
                                setF({ ...f, hasil: e.target.value })
                            }
                        >
                            <option value="lulus">Lulus</option>
                            <option value="mengulang">Mengulang</option>
                        </select>
                    </label>
                    <label>
                        Nilai
                        <input
                            type="number"
                            min="0"
                            max="100"
                            value={f.nilai}
                            onChange={(e) =>
                                setF({ ...f, nilai: e.target.value })
                            }
                        />
                    </label>
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!f.santri_id || !f.juz_diuji}
                    >
                        Simpan munaqasyah
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

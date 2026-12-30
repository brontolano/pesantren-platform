"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [f, setF] = useState({
        santri_id: "",
        jenis_pelanggaran_id: "",
        kronologi: "",
        lokasi: "",
    });
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/app/pengurus/pelanggaran", {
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
        const r = await fetch("/app/pengurus/pelanggaran", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                ...f,
                santri_id: Number(f.santri_id),
                jenis_pelanggaran_id: Number(f.jenis_pelanggaran_id),
            }),
        });
        const x = await r.json();
        setMsg(r.ok ? x.message : x.message || "Gagal menyimpan");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/app/pengurus">← Pengurus</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PENGURUS</p>
                    <h1>Catat pelanggaran</h1>
                    <label>
                        Santri
                        <select
                            value={f.santri_id}
                            onChange={(e) =>
                                setF({ ...f, santri_id: e.target.value })
                            }
                        >
                            <option value="">Pilih santri</option>
                            {(d?.santriList || []).map((x: any) => (
                                <option key={x.id} value={x.id}>
                                    {x.nama} · {x.nis}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Jenis
                        <select
                            value={f.jenis_pelanggaran_id}
                            onChange={(e) =>
                                setF({
                                    ...f,
                                    jenis_pelanggaran_id: e.target.value,
                                })
                            }
                        >
                            <option value="">Pilih jenis</option>
                            {(d?.jenisList || []).map((x: any) => (
                                <option key={x.id} value={x.id}>
                                    {x.nama} · {x.poin} poin
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Kronologi
                        <textarea
                            rows={4}
                            value={f.kronologi}
                            onChange={(e) =>
                                setF({ ...f, kronologi: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Lokasi
                        <input
                            value={f.lokasi}
                            onChange={(e) =>
                                setF({ ...f, lokasi: e.target.value })
                            }
                        />
                    </label>
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={
                            !f.santri_id ||
                            !f.jenis_pelanggaran_id ||
                            f.kronologi.length < 1
                        }
                    >
                        Simpan
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

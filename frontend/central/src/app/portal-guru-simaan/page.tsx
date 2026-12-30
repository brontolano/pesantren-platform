"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [f, setF] = useState({
        santri_id: "",
        rentang: "",
        nilai_kelancaran: "",
        nilai_tajwid: "",
        catatan: "",
        tanggal: new Date().toISOString().slice(0, 10),
    });
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/guru/simaan", {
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
        const r = await fetch("/guru/simaan", {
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
                    <h1>Sima'an</h1>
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
                        Rentang hafalan
                        <input
                            value={f.rentang}
                            onChange={(e) =>
                                setF({ ...f, rentang: e.target.value })
                            }
                            placeholder="Contoh: Juz 30, An-Naba 1-20"
                        />
                    </label>
                    <label>
                        Nilai kelancaran
                        <input
                            type="number"
                            min="0"
                            max="100"
                            value={f.nilai_kelancaran}
                            onChange={(e) =>
                                setF({ ...f, nilai_kelancaran: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Nilai tajwid
                        <input
                            type="number"
                            min="0"
                            max="100"
                            value={f.nilai_tajwid}
                            onChange={(e) =>
                                setF({ ...f, nilai_tajwid: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Catatan
                        <textarea
                            rows={3}
                            value={f.catatan}
                            onChange={(e) =>
                                setF({ ...f, catatan: e.target.value })
                            }
                        />
                    </label>
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!f.santri_id || !f.rentang}
                    >
                        Simpan sima'an
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

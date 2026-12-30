"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [rows, setRows] = useState<any[]>([]);
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const p = location.pathname.split("/");
        fetch(`/guru/nilai/${p.at(-2)}/${p.at(-1)}`, {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((x) => {
                setD(x);
                setRows(x.baris || []);
            })
            .catch(() => setD({ error: true }));
    }, []);
    function edit(i: number, k: string, v: string) {
        setRows((a) => a.map((x, n) => (n === i ? { ...x, [k]: v } : x)));
    }
    async function save(i: number) {
        const p = location.pathname.split("/");
        const x = rows[i];
        const r = await fetch(`/guru/nilai/${p.at(-2)}/${p.at(-1)}`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                santri_id: x.santri_id,
                nilai_harian: x.nilai_harian,
                nilai_uts: x.nilai_uts,
                nilai_uas: x.nilai_uas,
                nilai_komponen: x.nilai_komponen,
                catatan: x.catatan,
            }),
        });
        setMsg(r.ok ? "Nilai tersimpan." : "Gagal menyimpan nilai.");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru/nilai">← Daftar pelajaran</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">AKADEMIK</p>
                    <h1>{d?.pelajaran || "Grid nilai"}</h1>
                    <p>
                        {d?.kelas} · {d?.periode?.nama}
                    </p>
                    {rows.map((x, i) => (
                        <article key={x.santri_id} className="dashboard-card">
                            <b>
                                {x.nama || x.santri?.nama || `Santri ${i + 1}`}
                            </b>
                            <div className="grid-fields">
                                <label>
                                    Harian
                                    <input
                                        type="number"
                                        min="0"
                                        max="100"
                                        value={x.nilai_harian ?? ""}
                                        onChange={(e) =>
                                            edit(
                                                i,
                                                "nilai_harian",
                                                e.target.value,
                                            )
                                        }
                                    />
                                </label>
                                <label>
                                    UTS
                                    <input
                                        type="number"
                                        min="0"
                                        max="100"
                                        value={x.nilai_uts ?? ""}
                                        onChange={(e) =>
                                            edit(i, "nilai_uts", e.target.value)
                                        }
                                    />
                                </label>
                                <label>
                                    UAS
                                    <input
                                        type="number"
                                        min="0"
                                        max="100"
                                        value={x.nilai_uas ?? ""}
                                        onChange={(e) =>
                                            edit(i, "nilai_uas", e.target.value)
                                        }
                                    />
                                </label>
                                <button
                                    className="button-primary"
                                    onClick={() => save(i)}
                                >
                                    Simpan
                                </button>
                            </div>
                        </article>
                    ))}
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

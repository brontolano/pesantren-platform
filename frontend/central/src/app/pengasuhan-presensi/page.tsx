"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [rows, setRows] = useState<any[]>([]);
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/pengasuhan/presensi", {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((x) => {
                setD(x);
                setRows(x.santri || []);
            })
            .catch(() => setD({ error: true }));
    }, []);
    function edit(i: number, v: string) {
        setRows((a) => a.map((x, n) => (n === i ? { ...x, status: v } : x)));
    }
    async function save() {
        const r = await fetch("/pengasuhan/presensi", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                kamar_id: d.kamarId,
                slot: d.slot,
                santri: rows.map((x) => ({
                    santri_id: x.id,
                    status: x.status,
                })),
            }),
        });
        setMsg((await r.json()).message || "Selesai");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/pengasuhan">← Pengasuhan</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PRESENSI ASRAMA</p>
                    <h1>{d?.kamar || "Memuat kamar"}</h1>
                    <label>
                        Slot
                        <select
                            value={d?.slot || ""}
                            onChange={(e) =>
                                (location.href = `/pengasuhan/presensi?slot=${e.target.value}&kamar_id=${d?.kamarId || ""}`)
                            }
                        >
                            {(d?.slotOptions || []).map((x: any) => (
                                <option key={x.value} value={x.value}>
                                    {x.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    {rows.map((x, i) => (
                        <p key={x.id}>
                            <b>{x.nama}</b> · {x.kelas}{" "}
                            <select
                                value={x.status}
                                onChange={(e) => edit(i, e.target.value)}
                            >
                                <option value="hadir">Hadir</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="alpa">Alpa</option>
                            </select>
                        </p>
                    ))}
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!rows.length}
                    >
                        Simpan presensi
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [student, setStudent] = useState("");
    const [status, setStatus] = useState("hadir");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/app/pengurus/kegiatan", {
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
    async function save(id: number) {
        const r = await fetch(`/app/pengurus/kegiatan/${id}/presensi`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ santri_id: Number(student), status }),
        });
        setMsg((await r.json()).message || "Selesai");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/app/pengurus">← Pengurus</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PENGURUS</p>
                    <h1>Presensi kegiatan</h1>
                    <label>
                        Santri
                        <select
                            value={student}
                            onChange={(e) => setStudent(e.target.value)}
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
                        Status
                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                        >
                            <option value="hadir">Hadir</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="alpha">Alpha</option>
                        </select>
                    </label>
                    {(d?.kegiatanList || []).map((x: any) => (
                        <article key={x.id} className="dashboard-card">
                            <b>{x.nama}</b>
                            <p>
                                {x.qism} · {x.status}
                            </p>
                            <button
                                className="button-primary"
                                onClick={() => save(x.id)}
                                disabled={!student}
                            >
                                Simpan presensi
                            </button>
                        </article>
                    ))}
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

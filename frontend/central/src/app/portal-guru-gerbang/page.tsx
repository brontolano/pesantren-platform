"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [nis, setNis] = useState("");
    const [d, setD] = useState<any>();
    const [msg, setMsg] = useState("");
    async function scan() {
        const r = await fetch(`/guru/gerbang?nis=${encodeURIComponent(nis)}`, {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
        });
        setD(await r.json());
    }
    useEffect(() => {
        fetch("/guru/gerbang", {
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
    async function record(arah: string) {
        const r = await fetch("/guru/gerbang/catat", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ santri_id: d.santriCard.id, arah }),
        });
        setMsg((await r.json()).message || "Selesai");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru">← Portal Guru</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">KEAMANAN</p>
                    <h1>Pos gerbang</h1>
                    <div className="dashboard-actions">
                        <input
                            autoFocus
                            value={nis}
                            onChange={(e) => setNis(e.target.value)}
                            onKeyDown={(e) => e.key === "Enter" && scan()}
                            placeholder="Scan atau masukkan NIS"
                        />
                        <button className="button-primary" onClick={scan}>
                            Cari
                        </button>
                    </div>
                    {d?.santriCard?.tidak_ditemukan && (
                        <p role="alert">
                            Santri dengan NIS {d.nis} tidak ditemukan.
                        </p>
                    )}
                    {d?.santriCard && !d.santriCard.tidak_ditemukan && (
                        <article className="dashboard-card">
                            <h2>{d.santriCard.nama}</h2>
                            <p>
                                {d.santriCard.nis} · {d.santriCard.kelas}
                            </p>
                            <p>
                                Status: {d.santriCard.status}
                                {d.santriCard.izin &&
                                    ` · Izin ${d.santriCard.izin.jenis_izin}`}
                            </p>
                            <button
                                className="button-primary"
                                onClick={() => record("keluar")}
                            >
                                Catat keluar
                            </button>{" "}
                            <button
                                className="button-secondary"
                                onClick={() => record("masuk")}
                            >
                                Catat masuk
                            </button>
                        </article>
                    )}
                    {msg && <p role="status">{msg}</p>}
                    <h2>Log hari ini</h2>
                    {(d?.logTerbaru || []).map((x: any) => (
                        <p key={x.id}>
                            {x.waktu} · {x.nama} · {x.arah}
                        </p>
                    ))}
                </div>
            </section>
        </main>
    );
}

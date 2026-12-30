"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [s, setS] = useState("");
    const [surah, setSurah] = useState("");
    const [ref, setRef] = useState(crypto.randomUUID());
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const m = location.pathname.match(/setoran\/([^/]+)/);
        if (m)
            fetch(`/guru/setoran/${m[1]}`, {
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
    async function save(e: React.FormEvent) {
        e.preventDefault();
        const m = location.pathname.match(/setoran\/([^/]+)/);
        if (!m) return;
        const r = await fetch("/guru/setoran", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify({
                halaqah_id: m[1],
                santri_id: s,
                surah,
                jenis: "ziyadah",
                client_ref: ref,
            }),
        });
        setMsg(r.ok ? "Setoran tercatat." : "Gagal mencatat setoran.");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru/setoran">← Halaqah</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">CATAT SETORAN</p>
                    <h1>{d?.halaqah?.nama || "Setoran"}</h1>
                    {!d ? (
                        <p>Memuat santri…</p>
                    ) : (
                        <form onSubmit={save}>
                            <label>
                                Santri
                                <select
                                    value={s}
                                    onChange={(e) => setS(e.target.value)}
                                    required
                                >
                                    <option value="">Pilih santri</option>
                                    {d.santri?.map((x: any) => (
                                        <option key={x.id} value={x.id}>
                                            {x.nama} ({x.nis})
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label>
                                Surah / ayat
                                <input
                                    value={surah}
                                    onChange={(e) => setSurah(e.target.value)}
                                    required
                                />
                            </label>
                            <button type="submit">Simpan setoran</button>
                            {msg && <p role="status">{msg}</p>}
                        </form>
                    )}
                </div>
            </section>
        </main>
    );
}

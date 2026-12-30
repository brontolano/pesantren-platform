"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [s, setS] = useState("");
    const [t, setT] = useState("info");
    const [i, setI] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/guru/pesan", {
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
        const r = await fetch("/guru/pesan", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify({
                santri_id: s,
                jenis: t,
                isi: i,
                client_ref: crypto.randomUUID(),
            }),
        });
        setMsg(r.ok ? "Pesan terkirim." : "Gagal mengirim pesan.");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru">← Portal Guru</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">KOMUNIKASI</p>
                    <h1>Pesan ke Wali</h1>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : (
                        <>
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
                                    Jenis
                                    <select
                                        value={t}
                                        onChange={(e) => setT(e.target.value)}
                                    >
                                        <option value="apresiasi">
                                            Apresiasi
                                        </option>
                                        <option value="info">Info</option>
                                        <option value="perhatian">
                                            Perhatian
                                        </option>
                                    </select>
                                </label>
                                <label>
                                    Pesan
                                    <textarea
                                        value={i}
                                        onChange={(e) => setI(e.target.value)}
                                        minLength={5}
                                        required
                                    />
                                </label>
                                <button type="submit">Kirim pesan</button>
                                {msg && <p role="status">{msg}</p>}
                            </form>
                            <h2>Riwayat</h2>
                            {d.riwayat?.map((x: any) => (
                                <p
                                    key={x.id}
                                    style={{
                                        padding: "10px 0",
                                        borderBottom:
                                            "1px solid var(--line,#e5e7eb)",
                                    }}
                                >
                                    <b>{x.santri}</b> · {x.jenis} · {x.status}
                                    <br />
                                    {x.isi}
                                </p>
                            ))}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

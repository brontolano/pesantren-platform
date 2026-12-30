"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [student, setStudent] = useState("");
    const [type, setType] = useState("");
    const [alasan, setAlasan] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/guru/disiplin/catat", {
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
        const r = await fetch("/guru/disiplin/catat", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                santri_id: Number(student),
                jenis_pelanggaran_id: Number(type),
                alasan,
            }),
        });
        const x = await r.json();
        setMsg(r.ok ? x.message : x.message || "Gagal menyimpan catatan.");
        if (r.ok) {
            setStudent("");
            setType("");
            setAlasan("");
        }
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru/disiplin/daftar">← Daftar pelanggaran</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">DISIPLIN</p>
                    <h1>Catat pelanggaran</h1>
                    <p>{d?.tanggal || "Memuat"}</p>
                    <label>
                        Santri
                        <select
                            value={student}
                            onChange={(e) => setStudent(e.target.value)}
                        >
                            <option value="">Pilih santri</option>
                            {(d?.santriList || []).map((x: any) => (
                                <option key={x.id} value={x.id}>
                                    {x.nama} · {x.kelas}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Jenis pelanggaran
                        <select
                            value={type}
                            onChange={(e) => setType(e.target.value)}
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
                        Alasan
                        <textarea
                            value={alasan}
                            onChange={(e) => setAlasan(e.target.value)}
                            minLength={5}
                            rows={4}
                        />
                    </label>
                    <button
                        className="button-primary"
                        type="button"
                        onClick={save}
                        disabled={!student || !type || alasan.length < 5}
                    >
                        Simpan catatan
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

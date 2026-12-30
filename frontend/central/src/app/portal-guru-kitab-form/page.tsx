"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [student, setStudent] = useState("");
    const [pos, setPos] = useState("");
    const [status, setStatus] = useState("lanjut");
    const [catatan, setCatatan] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const id = location.pathname.split("/").pop();
        fetch(`/guru/kitab/${id}`, {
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
        const id = location.pathname.split("/").pop();
        const r = await fetch(`/guru/kitab/${id}`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                santri_id: student ? Number(student) : null,
                posisi: pos,
                status,
                catatan,
                tanggal: new Date().toISOString().slice(0, 10),
            }),
        });
        const x = await r.json();
        setMsg(r.ok ? x.message : x.message || "Gagal menyimpan.");
        if (r.ok) setCatatan("");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru/kitab">← Capaian kitab</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">AKADEMIK</p>
                    <h1>{d?.kajian?.kitab || "Capaian kitab"}</h1>
                    <p>
                        {d?.kajian?.metode} · {d?.kajian?.kelompok}
                    </p>
                    {d?.kajian?.metode === "sorogan" && (
                        <label>
                            Santri
                            <select
                                value={student}
                                onChange={(e) => setStudent(e.target.value)}
                            >
                                <option value="">Pilih santri</option>
                                {(d?.peserta || []).map((x: any) => (
                                    <option key={x.id} value={x.id}>
                                        {x.nama} · {x.nis}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                    <label>
                        Posisi/bab
                        <input
                            value={pos}
                            onChange={(e) => setPos(e.target.value)}
                            placeholder="Contoh: Bab 3, halaman 24"
                        />
                    </label>
                    <label>
                        Status
                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                        >
                            <option value="lanjut">Lanjut</option>
                            <option value="ulang">Ulang</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </label>
                    <label>
                        Catatan
                        <textarea
                            rows={3}
                            value={catatan}
                            onChange={(e) => setCatatan(e.target.value)}
                        />
                    </label>
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={
                            !pos ||
                            (!student && d?.kajian?.metode === "sorogan")
                        }
                    >
                        Simpan capaian
                    </button>
                    {msg && <p role="status">{msg}</p>}
                    <h2>Riwayat</h2>
                    {(d?.riwayatKelompok || []).map((x: any, i: number) => (
                        <p key={i}>
                            {x.tanggal} · {x.posisi} · {x.status}
                        </p>
                    ))}
                </div>
            </section>
        </main>
    );
}

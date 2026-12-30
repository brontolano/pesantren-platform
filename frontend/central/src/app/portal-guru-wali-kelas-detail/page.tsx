"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [student, setStudent] = useState("");
    const [note, setNote] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const id = location.pathname.split("/").pop();
        fetch(`/guru/wali-kelas/${id}`, {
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
        const r = await fetch(`/guru/wali-kelas/${id}/catatan`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ santri_id: Number(student), catatan: note }),
        });
        const x = await r.json();
        setMsg(r.ok ? x.message : x.message || "Gagal menyimpan catatan");
        if (r.ok) setNote("");
    }
    const rows = Array.isArray(d?.rekap) ? d.rekap : d?.rekap?.data || [];
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru/wali-kelas">← Kelas binaan</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">WALI KELAS</p>
                    <h1>{d?.kelas?.nama || "Rekap kelas"}</h1>
                    <p>{d?.periode?.nama}</p>
                    {rows.map((x: any) => (
                        <article
                            key={x.santri_id || x.id}
                            className="dashboard-card"
                        >
                            <b>{x.nama || x.santri?.nama}</b>
                            <p>
                                Kehadiran:{" "}
                                {x.kehadiran_persen ?? x.presensi ?? "-"} · Rata
                                nilai: {x.rata_nilai ?? "-"} · Poin:{" "}
                                {x.poin_disiplin ?? "-"}
                            </p>
                        </article>
                    ))}
                    <h2>Catatan wali kelas</h2>
                    <label>
                        Santri
                        <select
                            value={student}
                            onChange={(e) => setStudent(e.target.value)}
                        >
                            <option value="">Pilih santri</option>
                            {rows.map((x: any) => (
                                <option
                                    key={x.santri_id || x.id}
                                    value={x.santri_id || x.id}
                                >
                                    {x.nama || x.santri?.nama}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Catatan
                        <textarea
                            rows={4}
                            value={note}
                            onChange={(e) => setNote(e.target.value)}
                        />
                    </label>
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!student || note.length < 1}
                    >
                        Simpan catatan
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

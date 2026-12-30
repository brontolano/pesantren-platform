"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [scores, setScores] = useState<any>({});
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/guru/ujian/koreksi", {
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
    async function save(a: any) {
        const r = await fetch(`/guru/ujian/koreksi/${a.attempt_id}`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ skor: scores[a.attempt_id] || {} }),
        });
        const x = await r.json();
        setMsg(
            r.ok
                ? `Nilai akhir: ${x.nilai_final}`
                : x.pesan || "Gagal menyimpan",
        );
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru/ujian">← Ujian</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">KOREKSI</p>
                    <h1>Antrean essay</h1>
                    {(d?.antrean || []).map((a: any) => (
                        <article key={a.attempt_id} className="dashboard-card">
                            <b>{a.santri}</b>
                            <p>
                                {a.pelajaran} · nilai PG {a.nilai_pg ?? "-"}
                            </p>
                            {(a.essay || []).map((e: any) => (
                                <label key={e.soal_id}>
                                    {e.pertanyaan}
                                    <input
                                        type="number"
                                        min="0"
                                        value={
                                            scores[a.attempt_id]?.[e.soal_id] ??
                                            ""
                                        }
                                        onChange={(ev) =>
                                            setScores((s: any) => ({
                                                ...s,
                                                [a.attempt_id]: {
                                                    ...(s[a.attempt_id] || {}),
                                                    [e.soal_id]:
                                                        ev.target.value,
                                                },
                                            }))
                                        }
                                    />
                                </label>
                            ))}
                            <button
                                className="button-primary"
                                onClick={() => save(a)}
                            >
                                Simpan koreksi
                            </button>
                        </article>
                    ))}
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [answers, setAnswers] = useState<any>({});
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const id = location.pathname.split("/").pop();
        fetch(`/app/ujian/${id}`, {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((x) => {
                setD(x);
                setAnswers(x.attempt?.jawaban || {});
            })
            .catch(() => setD({ error: true }));
    }, []);
    async function answer(soal_id: number, jawaban: string) {
        const id = location.pathname.split("/").pop();
        setAnswers((a: any) => ({ ...a, [soal_id]: jawaban }));
        await fetch(`/app/ujian/${id}/jawab`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ soal_id, jawaban }),
        });
    }
    async function finish() {
        const id = location.pathname.split("/").pop();
        const r = await fetch(`/app/ujian/${id}/selesai`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
        });
        const x = await r.json();
        setMsg(x.message || "Ujian selesai");
        if (r.ok) setTimeout(() => (location.href = x.redirect), 500);
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">UJIAN</p>
                    <h1>{d?.sesi?.nama || "Memuat..."}</h1>
                    <p>Sisa waktu: {d?.attempt?.sisa_detik ?? "-"} detik</p>
                    {(d?.soal || []).map((q: any, i: number) => (
                        <article key={q.id} className="dashboard-card">
                            <b>
                                {i + 1}. {q.pertanyaan}
                            </b>
                            {q.tipe === "pg" ? (
                                <select
                                    value={answers[q.id] || ""}
                                    onChange={(e) =>
                                        answer(q.id, e.target.value)
                                    }
                                >
                                    <option value="">Pilih jawaban</option>
                                    {Object.entries(q.pilihan || {}).map(
                                        ([k, v]: any) => (
                                            <option key={k} value={k}>
                                                {k}. {v}
                                            </option>
                                        ),
                                    )}
                                </select>
                            ) : (
                                <textarea
                                    rows={4}
                                    value={answers[q.id] || ""}
                                    onChange={(e) =>
                                        answer(q.id, e.target.value)
                                    }
                                />
                            )}
                        </article>
                    ))}
                    <button className="button-primary" onClick={finish}>
                        Kumpulkan ujian
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

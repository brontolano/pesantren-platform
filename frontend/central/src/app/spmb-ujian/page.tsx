"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch("/spmb/ujian", {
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
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/spmb">← Portal SPMB</a>
                <div className="dashboard-panel">
                    <h1>Ujian online</h1>
                    {(d?.paket || []).map((x: any) => (
                        <article className="dashboard-card" key={x.id}>
                            <b>{x.nama}</b>
                            <p>
                                {x.jumlah_soal} soal · {x.durasi_menit} menit ·{" "}
                                {x.status || "Belum dimulai"}
                            </p>
                            <form
                                method="post"
                                action={`/spmb/ujian/${x.id}/mulai`}
                            >
                                <button>Mulai ujian</button>
                            </form>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

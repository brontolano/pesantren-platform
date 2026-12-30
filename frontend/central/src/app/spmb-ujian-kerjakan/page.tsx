"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    useEffect(() => {
        fetch(location.pathname + location.search, {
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
                <div className="dashboard-panel">
                    <h1>{d?.paketNama || "Ujian"}</h1>
                    {(d?.soal || []).map((x: any) => (
                        <article className="dashboard-card" key={x.id}>
                            <b>
                                {x.nomor}. {x.pertanyaan}
                            </b>
                        </article>
                    ))}
                </div>
            </section>
        </main>
    );
}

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
                    <p className="dashboard-eyebrow">PREVIEW WEBSITE</p>
                    <h1>{d?.tenant?.name || "Preview tenant"}</h1>
                    <p>Mode preview: draft website</p>
                    <div>
                        {(d?.website?.sections || []).map(
                            (x: any, i: number) => (
                                <article
                                    className="dashboard-card"
                                    key={x.id || i}
                                >
                                    <b>{x.title || x.type || "Section"}</b>
                                    <p>{x.subtitle || x.description || ""}</p>
                                </article>
                            ),
                        )}
                    </div>
                </div>
            </section>
        </main>
    );
}

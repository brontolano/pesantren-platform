"use client";
import { useEffect, useMemo, useState } from "react";
type Doc = {
    id: number | string;
    nama: string;
    kategori: string;
    nomor: string | null;
    tanggal: string;
};
export default function TuArchivePage() {
    const [data, setData] = useState<{
        dokumen: Doc[];
        kategoriOptions: { value: string; label: string }[];
    } | null>(null);
    const [category, setCategory] = useState("semua");
    useEffect(() => {
        const controller = new AbortController();
        fetch(`/tu/arsip/data?kategori=${encodeURIComponent(category)}`, {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
            signal: controller.signal,
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setData)
            .catch(() => {
                if (!controller.signal.aborted)
                    setData({ dokumen: [], kategoriOptions: [] });
            });
        return () => controller.abort();
    }, [category]);
    const docs = useMemo(() => data?.dokumen ?? [], [data]);
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/tu"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Tata Usaha
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">KEARSIPAN</p>
                    <h1>Arsip Dokumen</h1>
                    <p>Dokumen resmi pesantren.</p>
                    {data && (
                        <div
                            style={{
                                display: "flex",
                                gap: 8,
                                marginTop: 16,
                                flexWrap: "wrap",
                            }}
                        >
                            {data.kategoriOptions.map((o) => (
                                <button
                                    key={o.value}
                                    onClick={() => setCategory(o.value)}
                                    aria-pressed={category === o.value}
                                >
                                    {o.label}
                                </button>
                            ))}
                        </div>
                    )}
                </div>
                <section className="dashboard-panel" aria-live="polite">
                    <h2>{docs.length} dokumen</h2>
                    {docs.length === 0 ? (
                        <p>Arsip kosong pada kategori ini.</p>
                    ) : (
                        docs.map((doc) => (
                            <div
                                key={doc.id}
                                style={{
                                    display: "flex",
                                    justifyContent: "space-between",
                                    gap: 12,
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <div>
                                    <strong>{doc.nama}</strong>
                                    <div>
                                        {doc.nomor || "Tanpa nomor"} ·{" "}
                                        {doc.tanggal}
                                    </div>
                                </div>
                                <span>{doc.kategori}</span>
                            </div>
                        ))
                    )}
                </section>
            </section>
        </main>
    );
}

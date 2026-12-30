"use client";
import { useEffect, useMemo, useState } from "react";
type Letter = {
    id: number | string;
    no: string | null;
    perihal: string;
    dari: string;
    jenis: string;
    tanggal: string;
};
export default function TuLettersPage() {
    const [data, setData] = useState<{
        masuk: Letter[];
        keluar: Letter[];
    } | null>(null);
    const [direction, setDirection] = useState<"masuk" | "keluar">("masuk");
    useEffect(() => {
        const controller = new AbortController();
        fetch("/tu/surat/data", {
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
                    setData({ masuk: [], keluar: [] });
            });
        return () => controller.abort();
    }, []);
    const letters = useMemo(
        () => (data ? data[direction] : []),
        [data, direction],
    );
    if (!data)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <p>Memuat buku agenda…</p>
                </section>
            </main>
        );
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
                    <p className="dashboard-eyebrow">PERSURATAN</p>
                    <h1>Buku Agenda</h1>
                    <p>Catatan surat masuk dan keluar.</p>
                    <div style={{ display: "flex", gap: 8, marginTop: 16 }}>
                        <button
                            onClick={() => setDirection("masuk")}
                            aria-pressed={direction === "masuk"}
                        >
                            Surat masuk
                        </button>
                        <button
                            onClick={() => setDirection("keluar")}
                            aria-pressed={direction === "keluar"}
                        >
                            Surat keluar
                        </button>
                    </div>
                </div>
                <section className="dashboard-panel">
                    <h2>{letters.length} surat</h2>
                    {letters.length === 0 ? (
                        <p>Belum ada surat {direction} tercatat.</p>
                    ) : (
                        letters.map((letter) => (
                            <div
                                key={letter.id}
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
                                    <strong>{letter.perihal}</strong>
                                    <div>
                                        {letter.dari} · {letter.tanggal}
                                    </div>
                                    <div>{letter.jenis}</div>
                                </div>
                                <span>{letter.no || "Tanpa nomor"}</span>
                            </div>
                        ))
                    )}
                </section>
                <a
                    href="/tu/catat-surat"
                    style={{ display: "inline-block", marginTop: 16 }}
                >
                    + Catat surat
                </a>
            </section>
        </main>
    );
}

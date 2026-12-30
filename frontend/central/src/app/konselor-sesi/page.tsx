"use client";
import { useEffect, useState } from "react";
type Session = {
    id: number | string;
    santri: string | null;
    topik: string;
    tanggal: string | null;
    status: string;
};
export default function CounselorSessionsPage() {
    const [sessions, setSessions] = useState<Session[]>([]);
    const [status, setStatus] = useState("semua");
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        fetch(`/konselor/sesi/data?status=${status}`, {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
        })
            .then((response) => {
                if (!response.ok) throw new Error(`API sesi gagal (${response.status})`);
                return response.json() as Promise<{ sesi?: Session[] }>;
            })
            .then((payload) => { if (!cancelled) setSessions(payload.sesi ?? []); })
            .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Sesi belum tersedia."); });
        return () => { cancelled = true; };
    }, [status, retry]);
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/konselor"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Konselor
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">KONSELING</p>
                    <h1>Sesi Konseling</h1>
                    <p>Daftar sesi konseling santri.</p>
                    <div
                        style={{
                            display: "flex",
                            gap: 8,
                            flexWrap: "wrap",
                            marginTop: 16,
                        }}
                    >
                        {[
                            ["semua", "Semua"],
                            ["terjadwal", "Terjadwal"],
                            ["selesai", "Selesai"],
                            ["dibatalkan", "Dibatalkan"],
                        ].map(([value, label]) => (
                            <button
                                key={value}
                                onClick={() => setStatus(value)}
                                aria-pressed={status === value}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </div>
                {error && <div className="dashboard-panel" role="alert"><p>{error}</p><button className="dashboard-button primary" type="button" onClick={() => { setSessions([]); setRetry((value) => value + 1); }}>Coba lagi</button></div>}
                <section className="dashboard-panel" aria-live="polite">
                    <h2>{sessions.length} sesi</h2>
                    {sessions.length === 0 ? (
                        <p>Belum ada sesi pada filter ini.</p>
                    ) : (
                        sessions.map((s) => (
                            <div
                                key={s.id}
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
                                    <strong>{s.santri || "—"}</strong>
                                    <div>{s.topik}</div>
                                </div>
                                <div style={{ textAlign: "right" }}>
                                    <div>{s.status}</div>
                                    <span>{s.tanggal || "—"}</span>
                                </div>
                            </div>
                        ))
                    )}
                </section>
                <a
                    href="/konselor/catat"
                    style={{ display: "inline-block", marginTop: 16 }}
                >
                    + Catat sesi
                </a>
            </section>
        </main>
    );
}

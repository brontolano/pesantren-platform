"use client";
import { useEffect, useMemo, useState } from "react";
type Row = {
    id: number | string;
    nama: string;
    kelas: string;
    arah: "keluar" | "masuk";
    izin: boolean;
    jam: string;
    ket: string;
};
export default function GateLogPage() {
    const [rows, setRows] = useState<Row[]>([]);
    const [filter, setFilter] = useState("semua");
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        fetch("/keamanan/log/data", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
            .then((response) => {
                if (!response.ok) throw new Error(`API log gerbang gagal (${response.status})`);
                return response.json() as Promise<{ log?: Row[] }>;
            })
            .then((payload) => { if (!cancelled) setRows(payload.log ?? []); })
            .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Log gerbang belum tersedia."); });
        return () => { cancelled = true; };
    }, [retry]);
    const visible = useMemo(
        () =>
            filter === "semua"
                ? rows
                : filter === "tanpa-izin"
                  ? rows.filter((x) => !x.izin)
                  : rows.filter((x) => x.arah === filter),
        [filter, rows],
    );
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/keamanan"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Pos Keamanan
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">RIWAYAT</p>
                    <h1>Log Gerbang</h1>
                    <p>Aktivitas keluar-masuk hari ini.</p>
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
                            ["keluar", "Keluar"],
                            ["masuk", "Masuk"],
                            ["tanpa-izin", "Tanpa izin"],
                        ].map(([value, label]) => (
                            <button
                                key={value}
                                onClick={() => setFilter(value)}
                                aria-pressed={filter === value}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </div>
                {error && <div className="dashboard-panel" role="alert"><p>{error}</p><button className="dashboard-button primary" type="button" onClick={() => { setRows([]); setRetry((value) => value + 1); }}>Coba lagi</button></div>}
                <section className="dashboard-panel" aria-live="polite">
                    <h2>{visible.length} catatan</h2>
                    {visible.length === 0 ? (
                        <p>Belum ada aktivitas pada filter ini.</p>
                    ) : (
                        visible.map((row) => (
                            <div
                                key={row.id}
                                style={{
                                    display: "flex",
                                    gap: 12,
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <div style={{ flex: 1 }}>
                                    <strong>{row.nama}</strong>
                                    <div>
                                        {row.kelas} · {row.ket}
                                    </div>
                                </div>
                                <div style={{ textAlign: "right" }}>
                                    <div>{row.jam}</div>
                                    <span>
                                        {!row.izin
                                            ? "Tanpa izin"
                                            : row.arah === "keluar"
                                              ? "Keluar"
                                              : "Masuk"}
                                    </span>
                                </div>
                            </div>
                        ))
                    )}
                </section>
            </section>
        </main>
    );
}

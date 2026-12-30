"use client";

import { useEffect, useState } from "react";

type NotificationItem = { id: number | string; jenis: string | null; channel: string | null; target: string | null; status: string | null; errorMessage: string | null; createdAt: string | null };
type Payload = { notifications: NotificationItem[]; summary: { sentCount: number; failedCount: number } };

export default function NotificationsPage() {
    const [payload, setPayload] = useState<Payload>({ notifications: [], summary: { sentCount: 0, failedCount: 0 } });
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetch("/notifikasi/data", { credentials: "same-origin" })
            .then((response) => response.ok ? response.json() : Promise.reject(response.status))
            .then(setPayload)
            .finally(() => setLoading(false));
    }, []);

    return <main className="dashboard-shell" style={{ minHeight: "100vh" }}><section className="dashboard-content" style={{ maxWidth: 860, margin: "0 auto", width: "100%" }}>
        <a href="/" style={{ display: "inline-block", marginBottom: 16 }}>← Kembali</a>
        <section className="dashboard-panel" style={{ marginBottom: 16 }}><p className="dashboard-eyebrow">RIWAYAT NOTIFIKASI</p><h1>Notifikasi</h1><div style={{ display: "flex", gap: 28, marginTop: 16 }}><div><strong>{payload.summary.sentCount}</strong><div>Terkirim</div></div><div><strong>{payload.summary.failedCount}</strong><div>Gagal</div></div></div></section>
        <section className="dashboard-panel" aria-live="polite"><h2>Aktivitas terbaru</h2>{loading && <p>Memuat data…</p>}{!loading && payload.notifications.length === 0 && <p>Belum ada notifikasi. Riwayat notifikasi Anda akan muncul di sini.</p>}{!loading && payload.notifications.length > 0 && <div style={{ display: "grid", gap: 8, marginTop: 16 }}>{payload.notifications.map((item) => <article key={item.id} style={{ padding: "12px 0", borderBottom: "1px solid var(--line, #e5e7eb)" }}><div style={{ display: "flex", justifyContent: "space-between", gap: 12 }}><div><strong>{item.jenis || "Notifikasi"}</strong><div>{[item.channel, item.target].filter(Boolean).join(" · ")}</div></div><span>{item.status || "—"}</span></div>{item.errorMessage && <p style={{ color: "#be123c" }}>{item.errorMessage}</p>}<small>{item.createdAt}</small></article>)}</div>}</section>
    </section></main>;
}

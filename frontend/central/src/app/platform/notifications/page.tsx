"use client";
import Link from "next/link";
import { useEffect, useState } from "react";
type Broadcast = {
    id: number;
    title: string;
    status: string;
    status_label: string;
    target_label?: string;
    created_at?: string;
    delivery_count?: number;
};
export default function Notifications() {
    const [rows, setRows] = useState<Broadcast[]>([]),
        [summary, setSummary] = useState<Record<string, number>>({}),
        [q, setQ] = useState(""),
        [busy, setBusy] = useState(true);
    useEffect(() => {
        const t = setTimeout(async () => {
            const r = await fetch("/platform/api/notifications", {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                cache: "no-store",
            });
            if (r.ok) {
                const j = await r.json();
                setRows(j.data.rows);
                setSummary(j.data.summary);
            }
            setBusy(false);
        }, 0);
        return () => clearTimeout(t);
    }, []);
    const filtered = rows.filter((x) =>
        `${x.title} ${x.target_label || ""}`
            .toLowerCase()
            .includes(q.toLowerCase()),
    );
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link href="/platform">Ruang kerja pusat</Link>
                    <span>/</span>
                    <span>Notifikasi</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">AI &amp; KONTEN</p>
                        <h1>Notifikasi Pusat</h1>
                        <p>
                            Kelola broadcast dan komunikasi operasional untuk
                            lembaga.
                        </p>
                    </div>
                    <Link
                        className="dashboard-button"
                        href="/platform/notification-editor"
                    >
                        Buat broadcast
                    </Link>
                </section>
                <section className="dashboard-stats">
                    <div>
                        <small>Semua broadcast</small>
                        <strong>{summary.all ?? 0}</strong>
                    </div>
                    <div>
                        <small>Draf</small>
                        <strong>{summary.draft ?? 0}</strong>
                    </div>
                    <div>
                        <small>Terbit</small>
                        <strong>{summary.published ?? 0}</strong>
                    </div>
                    <div>
                        <small>Ditarik</small>
                        <strong>{summary.withdrawn ?? 0}</strong>
                    </div>
                </section>
                <section className="dashboard-panel">
                    <div className="dashboard-panel-header">
                        <div>
                            <p className="dashboard-eyebrow">BROADCAST PUSAT</p>
                            <h2>Daftar broadcast</h2>
                        </div>
                        <input
                            className="dashboard-search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Cari judul atau target"
                        />
                    </div>
                    {busy && !rows.length ? (
                        <p className="dashboard-muted">Memuat broadcast…</p>
                    ) : (
                        <div className="dashboard-table-wrap">
                            <table className="dashboard-table">
                                <thead>
                                    <tr>
                                        <th>Judul</th>
                                        <th>Status</th>
                                        <th>Target</th>
                                        <th>Pengiriman</th>
                                        <th>Dibuat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filtered.map((x) => (
                                        <tr key={x.id}>
                                            <td>
                                                <strong>{x.title}</strong>
                                            </td>
                                            <td>
                                                <span
                                                    className={`dashboard-status ${x.status}`}
                                                >
                                                    {x.status_label}
                                                </span>
                                            </td>
                                            <td>
                                                {x.target_label ||
                                                    "Semua lembaga"}
                                            </td>
                                            <td>{x.delivery_count ?? 0}</td>
                                            <td>
                                                {x.created_at
                                                    ? new Intl.DateTimeFormat(
                                                          "id-ID",
                                                          {
                                                              dateStyle:
                                                                  "medium",
                                                              timeStyle:
                                                                  "short",
                                                          },
                                                      ).format(
                                                          new Date(
                                                              x.created_at,
                                                          ),
                                                      )
                                                    : "-"}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>
        </main>
    );
}

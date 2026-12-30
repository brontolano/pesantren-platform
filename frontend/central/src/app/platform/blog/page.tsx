"use client";
import Link from "next/link";
import { useEffect, useState } from "react";
type Article = {
    id: number;
    title: string;
    slug: string;
    status: string;
    status_label?: string;
    excerpt?: string;
    updated_at?: string;
};
export default function Blog() {
    const [rows, setRows] = useState<Article[]>([]),
        [summary, setSummary] = useState<Record<string, number>>({}),
        [q, setQ] = useState(""),
        [busy, setBusy] = useState(true);
    useEffect(() => {
        const t = setTimeout(async () => {
            const r = await fetch("/platform/api/blog", {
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
        `${x.title} ${x.slug} ${x.excerpt || ""}`
            .toLowerCase()
            .includes(q.toLowerCase()),
    );
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link href="/platform">Ruang kerja pusat</Link>
                    <span>/</span>
                    <span>Blog Pusat</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">AI &amp; KONTEN</p>
                        <h1>Blog Pusat</h1>
                        <p>
                            Ruang editorial untuk menulis, meninjau, dan
                            menerbitkan konten.
                        </p>
                    </div>
                    <Link
                        className="dashboard-button"
                        href="/platform/blog-editor"
                    >
                        Tulis artikel
                    </Link>
                </section>
                <section className="dashboard-stats">
                    <div>
                        <small>Semua artikel</small>
                        <strong>{summary.all ?? 0}</strong>
                    </div>
                    <div>
                        <small>Draf</small>
                        <strong>{summary.draft ?? 0}</strong>
                    </div>
                    <div>
                        <small>Terjadwal</small>
                        <strong>{summary.scheduled ?? 0}</strong>
                    </div>
                    <div>
                        <small>Terbit</small>
                        <strong>{summary.published ?? 0}</strong>
                    </div>
                </section>
                <section className="dashboard-panel">
                    <div className="dashboard-panel-header">
                        <div>
                            <p className="dashboard-eyebrow">KONTEN PUSAT</p>
                            <h2>Daftar artikel</h2>
                        </div>
                        <input
                            className="dashboard-search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Cari judul, slug, atau ringkasan"
                        />
                    </div>
                    {busy && !rows.length ? (
                        <p className="dashboard-muted">Memuat artikel…</p>
                    ) : (
                        <div className="dashboard-table-wrap">
                            <table className="dashboard-table">
                                <thead>
                                    <tr>
                                        <th>Artikel</th>
                                        <th>Status</th>
                                        <th>Ringkasan</th>
                                        <th>Diperbarui</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filtered.map((x) => (
                                        <tr key={x.id}>
                                            <td>
                                                <strong>{x.title}</strong>
                                                <small>{x.slug}</small>
                                            </td>
                                            <td>
                                                <span
                                                    className={`dashboard-status ${x.status}`}
                                                >
                                                    {x.status_label || x.status}
                                                </span>
                                            </td>
                                            <td>
                                                {x.excerpt ||
                                                    "Belum ada ringkasan"}
                                            </td>
                                            <td>
                                                {x.updated_at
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
                                                              x.updated_at,
                                                          ),
                                                      )
                                                    : "-"}
                                            </td>
                                            <td>
                                                <Link
                                                    className="dashboard-link"
                                                    href={`/platform/central-articles/${x.id}/edit`}
                                                >
                                                    Edit
                                                </Link>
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

"use client";
import Link from "next/link";
import { useEffect, useState } from "react";
type Source = {
    id: number;
    title: string;
    source_key: string;
    version: string;
    status: string;
    status_label: string;
    created_by: string;
    updated_at?: string;
    content_preview: string;
};
export default function Knowledge() {
    const [rows, setRows] = useState<Source[]>([]),
        [busy, setBusy] = useState(true),
        [title, setTitle] = useState(""),
        [content, setContent] = useState(""),
        [message, setMessage] = useState("");
    async function load() {
        setBusy(true);
        const r = await fetch("/platform/api/knowledge", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
        });
        if (r.ok) setRows((await r.json()).data.sources);
        setBusy(false);
    }
    useEffect(() => {
        const t = setTimeout(() => void load(), 0);
        return () => clearTimeout(t);
    }, []);
    async function draft(e: React.FormEvent) {
        e.preventDefault();
        const token =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content || "";
        const r = await fetch("/platform/knowledge-resmi", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": token,
            },
            body: JSON.stringify({ title, content }),
        });
        setMessage(r.ok ? "Draf knowledge tersimpan." : "Draf gagal disimpan.");
        if (r.ok) {
            setTitle("");
            setContent("");
            await load();
        }
    }
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link href="/platform">Ruang kerja pusat</Link>
                    <span>/</span>
                    <span>Knowledge Resmi</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">AI &amp; KONTEN</p>
                        <h1>Knowledge Resmi</h1>
                        <p>
                            Kelola sumber pengetahuan yang dipakai Chat publik
                            melalui workflow persetujuan.
                        </p>
                    </div>
                </section>
                {message && (
                    <div className="dashboard-alert success">{message}</div>
                )}
                <section className="dashboard-panel">
                    <div className="dashboard-panel-header">
                        <div>
                            <p className="dashboard-eyebrow">
                                SUMBER PENGETAHUAN
                            </p>
                            <h2>Daftar sumber</h2>
                        </div>
                    </div>
                    {busy && !rows.length ? (
                        <p className="dashboard-muted">Memuat knowledge…</p>
                    ) : (
                        <div className="dashboard-table-wrap">
                            <table className="dashboard-table">
                                <thead>
                                    <tr>
                                        <th>Judul</th>
                                        <th>Versi</th>
                                        <th>Status</th>
                                        <th>Dibuat oleh</th>
                                        <th>Preview</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.map((x) => (
                                        <tr key={x.id}>
                                            <td>
                                                <strong>{x.title}</strong>
                                                <small>{x.source_key}</small>
                                            </td>
                                            <td>{x.version}</td>
                                            <td>
                                                <span
                                                    className={`dashboard-status ${x.status}`}
                                                >
                                                    {x.status_label}
                                                </span>
                                            </td>
                                            <td>{x.created_by}</td>
                                            <td>{x.content_preview}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
                <section className="dashboard-panel">
                    <div className="dashboard-panel-header">
                        <div>
                            <p className="dashboard-eyebrow">DRAF BARU</p>
                            <h2>Buat sumber knowledge</h2>
                        </div>
                    </div>
                    <form onSubmit={draft}>
                        <input
                            className="dashboard-search"
                            required
                            value={title}
                            onChange={(e) => setTitle(e.target.value)}
                            placeholder="Judul sumber"
                        />
                        <textarea
                            className="dashboard-textarea"
                            required
                            rows={6}
                            value={content}
                            onChange={(e) => setContent(e.target.value)}
                            placeholder="Isi knowledge resmi"
                        />
                        <button className="dashboard-button">
                            Simpan draf
                        </button>
                    </form>
                </section>
            </div>
        </main>
    );
}

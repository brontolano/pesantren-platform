"use client";
import Link from "next/link";
import { useEffect, useState } from "react";
export default function TenantDetail() {
    const [data, setData] = useState<any>(null),
        [busy, setBusy] = useState(true);
    useEffect(() => {
        const id = decodeURIComponent(location.pathname.split("/").pop() ?? "");
        fetch(`/platform/api/tenants/${encodeURIComponent(id)}`, {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((j) => setData(j.data))
            .finally(() => setBusy(false));
    }, []);
    if (busy)
        return (
            <main className="dashboard-shell">
                <div className="dashboard-content">
                    <p className="dashboard-muted">Memuat detail mitra…</p>
                </div>
            </main>
        );
    if (!data)
        return (
            <main className="dashboard-shell">
                <div className="dashboard-content">
                    <div className="dashboard-alert error">
                        Detail mitra tidak tersedia.
                    </div>
                </div>
            </main>
        );
    const t = data.tenant;
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link href="/platform/tenants">Mitra</Link>
                    <span>/</span>
                    <span>{t.name}</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">
                            MITRA &amp; ONBOARDING
                        </p>
                        <h1>{t.name}</h1>
                        <p>{t.primary_domain || "Belum ada domain utama"}</p>
                    </div>
                    <span className={`dashboard-status ${t.status}`}>
                        {t.status_label || t.status}
                    </span>
                </section>
                <section className="dashboard-stats">
                    <div>
                        <small>Status</small>
                        <strong>{t.status_label || t.status}</strong>
                    </div>
                    <div>
                        <small>Kendala aktif</small>
                        <strong>{t.issue_count ?? 0}</strong>
                    </div>
                    <div>
                        <small>Modul aktif</small>
                        <strong>{data.modules?.length ?? 0}</strong>
                    </div>
                </section>
                <div className="dashboard-form-grid">
                    <section className="dashboard-panel">
                        <p className="dashboard-eyebrow">KONTAK</p>
                        <h2>Kontak utama</h2>
                        <p>{data.contact?.person || "Belum tersedia"}</p>
                        <p>{data.contact?.email || "-"}</p>
                        <p>{data.contact?.phone || "-"}</p>
                        <p>
                            {data.contact?.address || "Alamat belum tersedia"}
                        </p>
                    </section>
                    <section className="dashboard-panel">
                        <p className="dashboard-eyebrow">MODUL</p>
                        <h2>Modul aktif</h2>
                        {(data.modules ?? []).map((m: any) => (
                            <p key={m.name}>
                                <strong>{m.name}</strong>
                                <small>{m.installed_at || ""}</small>
                            </p>
                        ))}
                    </section>
                </div>
            </div>
        </main>
    );
}

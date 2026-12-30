"use client";

import Link from "next/link";
import { ArrowLeft, ArrowRight, Search, Users } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import { AccessDenied, loadDashboard, type Tenant } from "../api";

export default function TenantsPage() {
    const [rows, setRows] = useState<Tenant[]>([]);
    const [query, setQuery] = useState("");
    const [busy, setBusy] = useState(true);
    const [error, setError] = useState("");

    useEffect(() => {
        const controller = new AbortController();
        void loadDashboard(controller.signal)
            .then((data) => setRows(data.snapshot.tenants_table))
            .catch((reason) => {
                if (!controller.signal.aborted) {
                    setError(
                        reason instanceof AccessDenied
                            ? "Sesi operator berakhir. Silakan masuk kembali."
                            : "Data mitra belum dapat dimuat.",
                    );
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) setBusy(false);
            });
        return () => controller.abort();
    }, []);

    const filtered = useMemo(() => {
        const normalized = query.trim().toLowerCase();
        if (!normalized) return rows;
        return rows.filter((row) =>
            [row.name, row.primary_domain, row.status_label]
                .filter(Boolean)
                .join(" ")
                .toLowerCase()
                .includes(normalized),
        );
    }, [query, rows]);

    return (
        <main className="dashboard-shell central-info-page">
            <section className="dashboard-content tenants-page">
                <Link className="settings-back" href="/platform">
                    <ArrowLeft size={16} /> Kembali ke ruang kerja pusat
                </Link>
                <header className="dashboard-empty-heading">
                    <p className="dashboard-eyebrow">MITRA &amp; ONBOARDING</p>
                    <h1>Mitra</h1>
                    <p>Kelola lembaga yang terhubung ke platform pusat.</p>
                </header>
                <section className="dashboard-panel registry">
                    <div className="panel-heading">
                        <div>
                            <h2>Daftar mitra</h2>
                            <p>{rows.length} mitra tercatat di pusat.</p>
                        </div>
                        <label className="central-search">
                            <Search size={16} aria-hidden="true" />
                            <input
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder="Cari mitra..."
                                aria-label="Cari mitra"
                            />
                        </label>
                    </div>
                    {busy && <p role="status">Memuat daftar mitra...</p>}
                    {error && <p role="alert">{error}</p>}
                    {!busy && !error && !filtered.length && (
                        <p role="status">Tidak ada mitra yang cocok.</p>
                    )}
                    {!busy && !error && filtered.length > 0 && (
                        <div className="table-scroll">
                            <table aria-label="Daftar mitra">
                                <thead>
                                    <tr>
                                        <th>Mitra</th>
                                        <th>Status</th>
                                        <th>Domain</th>
                                        <th>Kendala</th>
                                        <th aria-label="Aksi" />
                                    </tr>
                                </thead>
                                <tbody>
                                    {filtered.map((tenant) => (
                                        <tr key={tenant.id}>
                                            <td>
                                                <strong>{tenant.name}</strong>
                                            </td>
                                            <td>{tenant.status_label}</td>
                                            <td>{tenant.primary_domain || "Belum ada domain"}</td>
                                            <td>{tenant.issues.length || "Tidak ada"}</td>
                                            <td>
                                                <Link
                                                    href={`/platform/tenants/${encodeURIComponent(tenant.id)}`}
                                                    aria-label={`Buka ${tenant.name}`}
                                                >
                                                    <ArrowRight size={16} />
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
                <p className="central-info-icon" aria-hidden="true">
                    <Users size={18} />
                </p>
            </section>
        </main>
    );
}

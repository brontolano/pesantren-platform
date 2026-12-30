"use client";

import Link from "next/link";
import { ArrowLeft, CheckCircle2, CircleAlert, Server } from "lucide-react";
import { useEffect, useState } from "react";
import { AccessDenied, loadDashboard, type Dashboard } from "../api";

export default function ServerPage() {
    const [snapshot, setSnapshot] = useState<Dashboard["snapshot"] | null>(null);
    const [error, setError] = useState("");
    useEffect(() => {
        const controller = new AbortController();
        void loadDashboard(controller.signal)
            .then((data) => setSnapshot(data.snapshot))
            .catch((reason) => {
                if (!controller.signal.aborted) {
                    setError(reason instanceof AccessDenied ? "Sesi operator berakhir." : "Kondisi layanan belum tersedia.");
                }
            });
        return () => controller.abort();
    }, []);

    return (
        <main className="dashboard-shell central-info-page">
            <section className="dashboard-content tenants-page">
                <Link className="settings-back" href="/platform"><ArrowLeft size={16} /> Kembali ke ruang kerja pusat</Link>
                <header className="dashboard-empty-heading">
                    <p className="dashboard-eyebrow">SISTEM &amp; AKSES</p>
                    <h1>Server</h1>
                    <p>Pantau kondisi layanan yang terukur dari pusat.</p>
                </header>
                <section className="dashboard-panel service-list">
                    <div className="panel-heading"><div><h2>Kondisi layanan</h2><p>Status terakhir dari pemeriksaan platform.</p></div><Server size={20} /></div>
                    {error && <p role="alert">{error}</p>}
                    {!snapshot && !error && <p role="status">Memuat kondisi layanan...</p>}
                    {snapshot?.checks.map((check) => {
                        const healthy = check.status === "ok";
                        return <div key={check.label}><span aria-hidden="true">{healthy ? <CheckCircle2 size={18} /> : <CircleAlert size={18} />}</span><div><strong>{check.label}</strong><p>{check.detail}</p><small>{check.source || "Pemeriksaan platform"}</small></div><b>{healthy ? "Berjalan" : "Perlu ditinjau"}</b></div>;
                    })}
                </section>
            </section>
        </main>
    );
}

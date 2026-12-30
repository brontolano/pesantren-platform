"use client";
import Link from "next/link";
import { useEffect, useState } from "react";

type Config = { id: number; tenant_name: string; provider: string; endpoint: string; models: Record<string, string>; is_enabled: boolean; has_api_key: boolean; health?: { status?: string; detail?: string; last_health_at?: string } };

export default function AiProviderConfigs() {
  const [rows, setRows] = useState<Config[]>([]), [total, setTotal] = useState(0), [q, setQ] = useState(""), [busy, setBusy] = useState(true);
  const load = async (term = "") => { setBusy(true); const response = await fetch(`/platform/api/platform-ai-provider-configs?q=${encodeURIComponent(term)}`, { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" }); if (response.ok) { const json = await response.json(); setRows(json.data.data ?? []); setTotal(json.data.total ?? 0); } setBusy(false); };
  useEffect(() => { void load(); }, []);
  return <main className="dashboard-shell"><div className="dashboard-content">
    <div className="dashboard-breadcrumb"><Link href="/platform">Ruang kerja pusat</Link><span>/</span><span>Provider AI Tenant</span></div>
    <section className="dashboard-heading"><div><p className="dashboard-eyebrow">AI KHADIM DIGITAL</p><h1>Provider AI Tenant</h1><p>Kelola koneksi AI mandiri setiap pesantren melalui registry pusat.</p></div><Link className="dashboard-button primary" href="/platform/platform-ai-provider-config-editor">Tambah provider</Link></section>
    <section className="dashboard-stats"><div><small>Total konfigurasi</small><strong>{total}</strong></div><div><small>Aktif</small><strong>{rows.filter(x => x.is_enabled).length}</strong></div><div><small>API key tersedia</small><strong>{rows.filter(x => x.has_api_key).length}</strong></div></section>
    <section className="dashboard-panel"><div className="dashboard-panel-header"><div><p className="dashboard-eyebrow">REGISTRY PUSAT</p><h2>Daftar provider terdaftar</h2></div><form onSubmit={e => { e.preventDefault(); void load(q); }}><input className="dashboard-search" value={q} onChange={e => setQ(e.target.value)} placeholder="Cari nama pesantren" /></form></div>
      {busy ? <p className="dashboard-muted">Memuat konfigurasi…</p> : <div className="dashboard-table-wrap"><table className="dashboard-table"><thead><tr><th>Pesantren</th><th>Provider & endpoint</th><th>Model</th><th>Status</th><th>Health</th><th>Aksi</th></tr></thead><tbody>{rows.map(row => <tr key={row.id}><td><strong>{row.tenant_name}</strong></td><td><strong>{row.provider}</strong><small>{row.endpoint}</small></td><td>{Object.keys(row.models ?? {}).length} tier</td><td><span className={`dashboard-status ${row.is_enabled ? "ready" : "muted"}`}>{row.is_enabled ? "Aktif" : "Nonaktif"}</span></td><td>{row.health?.status ?? "Belum diperiksa"}<small>{row.health?.detail ?? ""}</small></td><td><Link href={`/platform/platform-ai-provider-config-editor?config=${row.id}`}>Edit</Link></td></tr>)}</tbody></table></div>}
    </section>
  </div></main>;
}

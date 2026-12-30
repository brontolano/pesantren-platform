"use client";

import Link from "next/link";
import { useEffect, useState } from "react";

type Module = { id: number; key: string; label: string; status: string; status_label: string; version: string; is_core: boolean; description?: string; prerequisites: string[]; affected_tenants: { count: number } };
type Status = { value: string; label: string };

export default function ModuleCatalogPage() {
  const [modules, setModules] = useState<Module[]>([]);
  const [statuses, setStatuses] = useState<Status[]>([]);
  const [query, setQuery] = useState("");
  const [busy, setBusy] = useState(true);
  const [message, setMessage] = useState("");
  const [error, setError] = useState("");
  const [editing, setEditing] = useState<number | null>(null);
  const [draft, setDraft] = useState({ status: "", version: "", availability_note: "" });

  async function load() {
    setBusy(true); setError("");
    try { const response = await fetch("/platform/api/module-catalog", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" });
      if (!response.ok) throw new Error("Katalog tidak dapat dimuat");
      const payload = await response.json(); setModules(payload.data.modules); setStatuses(payload.data.statuses);
    } catch (e) { setError(e instanceof Error ? e.message : "Katalog tidak dapat dimuat"); } finally { setBusy(false); }
  }
  useEffect(() => { const timer = window.setTimeout(() => { void load(); }, 0); return () => window.clearTimeout(timer); }, []);
  const filtered = modules.filter((item) => `${item.label} ${item.key} ${item.description ?? ""}`.toLowerCase().includes(query.toLowerCase()));
  function open(item: Module) { setEditing(item.id); setDraft({ status: item.status, version: item.version, availability_note: "" }); setMessage(""); }
  async function save(item: Module) {
    setBusy(true); setError("");
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? "";
    const response = await fetch(`/platform/katalog-modul/${item.id}`, { method: "PATCH", credentials: "same-origin", headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": token }, body: JSON.stringify({ ...draft, confirmation: "TERAPKAN" }) });
    if (!response.ok) { setError("Perubahan katalog gagal disimpan."); setBusy(false); return; }
    setEditing(null); setMessage(`Katalog ${item.label} diperbarui.`); await load();
  }
  return <main className="dashboard-shell"><div className="dashboard-content">
    <div className="dashboard-breadcrumb"><Link href="/platform">Ruang kerja pusat</Link><span>/</span><span>Katalog modul</span></div>
    <section className="dashboard-heading"><div><p className="dashboard-eyebrow">MITRA &amp; ONBOARDING</p><h1>Katalog modul</h1><p>Status, versi, prasyarat, dan tenant terdampak dikelola dari satu sumber pusat.</p></div><Link className="dashboard-button secondary" href="/platform">Kembali ke beranda</Link></section>
    {message && <div className="dashboard-alert success">{message}</div>}{error && <div className="dashboard-alert error">{error}</div>}
    <section className="dashboard-panel"><div className="dashboard-panel-header"><div><p className="dashboard-eyebrow">GOVERNANCE MODUL</p><h2>Daftar modul ({filtered.length})</h2></div><input className="dashboard-search" value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Cari modul…" /></div>
      {busy && !modules.length ? <p className="dashboard-muted">Memuat katalog modul…</p> : <div className="dashboard-table-wrap"><table className="dashboard-table"><thead><tr><th>Modul</th><th>Status</th><th>Versi</th><th>Tenant aktif</th><th>Aksi</th></tr></thead><tbody>{filtered.map((item) => <tr key={item.id}><td><strong>{item.label}</strong><small>{item.key}{item.is_core ? " · Modul inti" : ""}</small></td><td><span className={`dashboard-status ${item.status}`}>{item.status_label}</span></td><td>{item.version}</td><td>{item.affected_tenants.count}</td><td><button className="dashboard-link" onClick={() => open(item)}>Detail &amp; edit</button>{editing === item.id && <div className="dashboard-inline-editor"><select value={draft.status} disabled={item.is_core} onChange={(e) => setDraft({ ...draft, status: e.target.value })}>{statuses.map((status) => <option key={status.value} value={status.value}>{status.label}</option>)}</select><input value={draft.version} onChange={(e) => setDraft({ ...draft, version: e.target.value })} aria-label="Versi" /><button className="dashboard-button" onClick={() => void save(item)}>Terapkan</button></div>}</td></tr>)}</tbody></table></div>}
    </section>
  </div></main>;
}

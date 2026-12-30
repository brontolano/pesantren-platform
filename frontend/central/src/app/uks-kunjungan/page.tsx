"use client";

import { useEffect, useState } from "react";

type Visit = {
  id: number | string;
  nama: string;
  kelas: string;
  keluhan: string;
  tindakan: string;
  status: string;
  jam: string;
  ditutup: boolean;
};

type Payload = { can: Record<string, boolean>; kunjungan: Visit[]; meta: { total: number } };

const statusLabels: Record<string, string> = { pulang: "Pulang", istirahat: "Istirahat", rujuk: "Dirujuk" };

function csrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") ?? "";
}

export default function UksKunjunganPage() {
  const [data, setData] = useState<Payload | null>(null);
  const [busy, setBusy] = useState<number | string | null>(null);
  const [error, setError] = useState("");

  const load = () => fetch("/uks/kunjungan/data", { credentials: "same-origin", headers: { Accept: "application/json" } })
    .then((r) => { if (!r.ok) throw new Error("Data kunjungan tidak dapat dimuat."); return r.json(); })
    .then(setData).catch((e: Error) => setError(e.message));

  useEffect(() => { void load(); }, []);

  async function closeVisit(visit: Visit) {
    if (!window.confirm(`Tutup kunjungan ${visit.nama}?`)) return;
    setBusy(visit.id); setError("");
    try {
      const response = await fetch(`/uks/kunjungan/${visit.id}/tutup`, {
        method: "POST", credentials: "same-origin", headers: { Accept: "application/json", "X-CSRF-TOKEN": csrfToken() },
      });
      if (!response.ok) throw new Error("Kunjungan gagal ditutup.");
      await load();
    } catch (e) { setError(e instanceof Error ? e.message : "Terjadi kesalahan."); }
    finally { setBusy(null); }
  }

  if (!data) return <main className="dashboard-shell"><section className="dashboard-content"><p>{error || "Memuat kunjungan…"}</p></section></main>;

  return <main className="dashboard-shell" style={{ minHeight: "100vh" }}><section className="dashboard-content" style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}>
    <a href="/uks">← Kembali ke UKS</a>
    <div className="dashboard-panel" style={{ margin: "16px 0" }}><p className="dashboard-eyebrow">KESEHATAN UKS · HARI INI</p><h1>Kunjungan</h1><p>Daftar santri yang berkunjung ke UKS hari ini.</p><a href="/uks/kunjungan/catat" style={{ display: "inline-block", marginTop: 12 }}>+ Catat kunjungan baru</a></div>
    {error && <p role="alert" style={{ color: "#b42318", marginBottom: 12 }}>{error}</p>}
    <section className="dashboard-panel"><h2>{data.meta.total} kunjungan</h2>{data.kunjungan.length === 0 ? <p>Belum ada kunjungan hari ini.</p> : data.kunjungan.map((v) => <article key={v.id} style={{ padding: "16px 0", borderBottom: "1px solid var(--line, #e5e7eb)" }}><div style={{ display: "flex", justifyContent: "space-between", gap: 16 }}><div><strong>{v.nama}</strong><div>{v.kelas} · {v.keluhan}</div><small>{v.tindakan}</small></div><div style={{ textAlign: "right" }}><div>{v.ditutup ? "Selesai" : (statusLabels[v.status] ?? v.status)}</div><small>{v.jam}</small></div></div>{!v.ditutup && <button type="button" disabled={busy === v.id} onClick={() => void closeVisit(v)} style={{ marginTop: 10 }}>{busy === v.id ? "Menyimpan…" : "Tutup kunjungan"}</button>}</article>)}</section>
  </section></main>;
}

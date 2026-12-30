"use client";

import { useEffect, useMemo, useState } from "react";

type Medicine = { id: number | string; nama: string; satuan: string; stok: number; ambang_menipis: number };
type Payload = { can: Record<string, boolean>; obat: Medicine[] };

function csrfToken() { return document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") ?? ""; }

export default function UksObatPage() {
  const [data, setData] = useState<Payload | null>(null);
  const [selected, setSelected] = useState<Medicine | null>(null);
  const [jumlah, setJumlah] = useState(1);
  const [keterangan, setKeterangan] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const load = () => fetch("/uks/obat/data", { credentials: "same-origin", headers: { Accept: "application/json" } }).then((r) => { if (!r.ok) throw new Error("Stok obat tidak dapat dimuat."); return r.json(); }).then(setData).catch((e: Error) => setError(e.message));
  useEffect(() => { void load(); }, []);
  const menipis = (o: Medicine) => o.stok <= o.ambang_menipis;
  const lowCount = useMemo(() => data?.obat.filter(menipis).length ?? 0, [data]);
  async function submit() {
    if (!selected) return;
    setBusy(true); setError("");
    try { const r = await fetch(`/uks/obat/${selected.id}/pakai`, { method: "POST", credentials: "same-origin", headers: { Accept: "application/json", "Content-Type": "application/x-www-form-urlencoded", "X-CSRF-TOKEN": csrfToken() }, body: new URLSearchParams({ jumlah: String(jumlah), keterangan }) }); if (!r.ok) throw new Error("Pemakaian obat gagal dicatat."); setSelected(null); await load(); } catch (e) { setError(e instanceof Error ? e.message : "Terjadi kesalahan."); } finally { setBusy(false); }
  }
  if (!data) return <main className="dashboard-shell"><section className="dashboard-content"><p>{error || "Memuat stok obat…"}</p></section></main>;
  return <main className="dashboard-shell" style={{ minHeight: "100vh" }}><section className="dashboard-content" style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}><a href="/uks">← Kembali ke UKS</a><div className="dashboard-panel" style={{ margin: "16px 0" }}><p className="dashboard-eyebrow">APOTEK UKS</p><h1>Stok Obat</h1><p>Persediaan obat dan alat kesehatan.</p><div className="dashboard-stats"><div><small>Total item</small><strong>{data.obat.length}</strong><span>jenis obat</span></div><div><small>Perlu restock</small><strong>{lowCount}</strong><span>stok menipis</span></div></div></div>{error && <p role="alert" style={{ color: "#b42318", marginBottom: 12 }}>{error}</p>}<section className="dashboard-panel"><h2>Persediaan aktif</h2>{data.obat.length === 0 ? <p>Belum ada obat aktif.</p> : data.obat.map((o) => <article key={o.id} style={{ display: "flex", justifyContent: "space-between", gap: 16, padding: "16px 0", borderBottom: "1px solid var(--line, #e5e7eb)" }}><div><strong>{o.nama}</strong><div>{o.satuan}</div></div><div style={{ textAlign: "right" }}><strong>{o.stok}</strong>{menipis(o) && <div style={{ color: "#b54708" }}>Menipis</div>}{data.can.kelola_obat && <button type="button" onClick={() => { setSelected(o); setJumlah(1); setKeterangan(""); }} style={{ marginTop: 8 }}>Catat pakai</button>}</div></article>)}</section><p style={{ marginTop: 12, color: "#667085" }}>Obat ditandai menipis saat stok berada di bawah ambang restock.</p>{selected && <div role="dialog" aria-modal="true" aria-labelledby="obat-title" style={{ position: "fixed", inset: 0, background: "#0008", display: "grid", placeItems: "center", padding: 16 }}><div className="dashboard-panel" style={{ maxWidth: 480, width: "100%" }}><h2 id="obat-title">Catat pakai: {selected.nama}</h2><p>Sisa stok: {selected.stok} {selected.satuan}</p><label>Jumlah<input type="number" min={1} max={selected.stok} value={jumlah} onChange={(e) => setJumlah(Number(e.target.value))} /></label><label>Keterangan<input value={keterangan} onChange={(e) => setKeterangan(e.target.value)} placeholder="Opsional" /></label><div style={{ display: "flex", gap: 8, marginTop: 16 }}><button type="button" onClick={() => setSelected(null)}>Batal</button><button type="button" disabled={busy || jumlah < 1 || jumlah > selected.stok} onClick={() => void submit()}>{busy ? "Menyimpan…" : "Simpan"}</button></div></div></div>}</section></main>;
}

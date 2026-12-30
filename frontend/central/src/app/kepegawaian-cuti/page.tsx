"use client";
import { useEffect, useState } from "react";

type Cuti={id:number;nama:string;jabatan:string|null;jenis:string;tanggal_mulai:string|null;tanggal_selesai:string|null;durasi:number|null;alasan:string|null;status:string};
const tone=(status:string)=>status.toLowerCase()==="disetujui"?"#15803d":status.toLowerCase()==="ditolak"?"#b91c1c":"#a16207";

export default function KepegawaianCutiPage(){
  const [items,setItems]=useState<Cuti[]|null>(null); const [error,setError]=useState("");
  useEffect(()=>{fetch("/kepegawaian/cuti/data",{credentials:"same-origin",headers:{Accept:"application/json"}}).then(r=>{if(!r.ok)throw Error("Data pengajuan cuti tidak dapat dimuat.");return r.json()}).then(x=>setItems(x.pengajuan??[])).catch((e:Error)=>setError(e.message))},[]);
  return <main className="dashboard-shell" style={{minHeight:"100vh"}}><section className="dashboard-content" style={{maxWidth:960,margin:"0 auto",width:"100%"}}>
    <a href="/kepegawaian">← Kembali ke HRD</a><div className="dashboard-panel" style={{margin:"16px 0"}}><p className="dashboard-eyebrow">KEPEGAWAIAN</p><h1>Pengajuan Cuti</h1><p>Daftar pengajuan cuti pegawai untuk pemantauan.</p></div>
    <p className="dashboard-panel" style={{background:"var(--surface-muted,#f8fafc)"}}>Persetujuan atau penolakan dilakukan melalui panel Admin. Halaman ini hanya untuk memantau status pengajuan.</p>
    <section className="dashboard-panel">{items===null?<p>{error||"Memuat pengajuan…"}</p>:items.length===0?<p>Belum ada pengajuan cuti tercatat.</p>:items.map(c=><article key={c.id} style={{padding:"16px 0",borderBottom:"1px solid var(--line,#e5e7eb)",display:"flex",justifyContent:"space-between",gap:20,flexWrap:"wrap"}}><div><strong>{c.nama}</strong><div>{c.jenis} · {c.tanggal_mulai||"—"} – {c.tanggal_selesai||"—"}</div><small>{c.jabatan||"Pegawai"}{c.durasi?` · ${c.durasi} hari`:""}</small></div><span style={{color:tone(c.status),fontWeight:700}}>{c.status}</span></article>)}</section>
  </section></main>;
}

"use client";

import { FormEvent, useEffect, useState } from "react";

type Student = { id: number | string; nis: string | null; nama: string; kelas: string | null; jk: string | null };

export default function SantriInfoPage() {
    const [query, setQuery] = useState("");
    const [students, setStudents] = useState<Student[]>([]);
    const [loading, setLoading] = useState(true);

    const load = async (value = query) => {
        setLoading(true);
        const response = await fetch(`/santri-info/data?q=${encodeURIComponent(value)}`, { credentials: "same-origin" });
        if (response.ok) setStudents((await response.json()).daftar ?? []);
        setLoading(false);
    };

    useEffect(() => { void load(""); }, []);

    const submit = (event: FormEvent) => { event.preventDefault(); void load(); };

    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section className="dashboard-content" style={{ maxWidth: 860, margin: "0 auto", width: "100%" }}>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">SANTRI</p>
                    <h1>Data Santri</h1>
                    <p>Rujukan santri aktif dengan akses baca-saja.</p>
                </div>
                <form onSubmit={submit} className="dashboard-panel" style={{ display: "flex", gap: 10, marginBottom: 16 }}>
                    <label htmlFor="santri-search" className="sr-only">Cari nama atau NIS</label>
                    <input id="santri-search" type="search" value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Cari nama / NIS…" style={{ flex: 1 }} />
                    <button className="dashboard-button primary" type="submit">Cari</button>
                </form>
                <section className="dashboard-panel" aria-live="polite">
                    <h2>Santri Aktif</h2>
                    <p>{loading ? "Memuat data…" : `${students.length} ditampilkan`}</p>
                    {!loading && students.length === 0 && <p>Tidak ada santri. Coba kata kunci lain.</p>}
                    {!loading && students.length > 0 && <div style={{ display: "grid", gap: 8, marginTop: 16 }}>
                        {students.map((student) => <div key={student.id} style={{ display: "flex", justifyContent: "space-between", gap: 12, padding: "12px 0", borderBottom: "1px solid var(--line, #e5e7eb)" }}>
                            <div><strong>{student.nama}</strong><div>{[student.nis, student.kelas].filter(Boolean).join(" · ")}</div></div>
                            <span>{student.jk || "—"}</span>
                        </div>)}
                    </div>}
                </section>
            </section>
        </main>
    );
}

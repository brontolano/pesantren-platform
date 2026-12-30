"use client";
import { useEffect, useMemo, useState } from "react";
type Student = {
    id: number | string;
    nama: string;
    nis: string;
    nisn: string | null;
    kelas: string;
};
type Option = { value: string; label: string };
export default function TuStudentsPage() {
    const [students, setStudents] = useState<Student[]>([]);
    const [options, setOptions] = useState<Option[]>([]);
    const [kelas, setKelas] = useState("semua");
    const [q, setQ] = useState("");
    const [active, setActive] = useState<Student | null>(null);
    const [error, setError] = useState("");
    useEffect(() => {
        const controller = new AbortController();
        fetch("/tu/santri/data", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
            signal: controller.signal,
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((p) => {
                setStudents(p.santri ?? []);
                setOptions(p.kelasOptions ?? []);
            })
            .catch(() => {
                if (!controller.signal.aborted)
                    setError("Data santri gagal dimuat. Silakan coba lagi.");
            });
        return () => controller.abort();
    }, []);
    const visible = useMemo(
        () =>
            students.filter(
                (s) =>
                    (kelas === "semua" || s.kelas === kelas) &&
                    (!q ||
                        s.nama.toLowerCase().includes(q.toLowerCase()) ||
                        s.nis.includes(q)),
            ),
        [students, kelas, q],
    );
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/tu"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Tata Usaha
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">DATA INDUK</p>
                    <h1>Data Santri</h1>
                    <p>Cari dan lihat identitas santri.</p>
                    {error && (
                        <p role="alert" style={{ color: "#b42318" }}>
                            {error}
                        </p>
                    )}
                    <div
                        style={{
                            display: "flex",
                            gap: 8,
                            marginTop: 16,
                            flexWrap: "wrap",
                        }}
                    >
                        {options.map((o) => (
                            <button
                                key={o.value}
                                onClick={() => setKelas(o.value)}
                                aria-pressed={kelas === o.value}
                            >
                                {o.label}
                            </button>
                        ))}
                    </div>
                    <input
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder="Nama atau NIS…"
                        style={{ marginTop: 12, width: "100%" }}
                    />
                </div>
                <section className="dashboard-panel" aria-live="polite">
                    <h2>{visible.length} santri</h2>
                    {visible.length === 0 ? (
                        <p>Tidak ada santri pada filter ini.</p>
                    ) : (
                        visible.map((s) => (
                            <button
                                key={s.id}
                                onClick={() => setActive(s)}
                                style={{
                                    display: "flex",
                                    justifyContent: "space-between",
                                    width: "100%",
                                    textAlign: "left",
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <span>
                                    <strong>{s.nama}</strong>
                                    <br />
                                    NIS {s.nis}
                                </span>
                                <span>{s.kelas}</span>
                            </button>
                        ))
                    )}
                </section>
                {active && (
                    <div
                        role="dialog"
                        aria-modal="true"
                        className="dashboard-panel"
                        style={{ marginTop: 16 }}
                    >
                        <button onClick={() => setActive(null)}>Tutup</button>
                        <h2>{active.nama}</h2>
                        <dl>
                            <dt>NIS</dt>
                            <dd>{active.nis}</dd>
                            <dt>NISN</dt>
                            <dd>{active.nisn || "—"}</dd>
                            <dt>Kelas</dt>
                            <dd>{active.kelas}</dd>
                        </dl>
                    </div>
                )}
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [rows, setRows] = useState<any[]>([]);
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const m = location.pathname.match(/presensi\/([^/]+)/);
        if (m)
            fetch(`/guru/presensi/${encodeURIComponent(m[1])}`, {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            })
                .then((r) => {
                    if (!r.ok) throw new Error(`HTTP ${r.status}`);
                    return r.json();
                })
                .then((x) => {
                    setD(x);
                    setRows(x.santri || []);
                })
                .catch(() => setD({ error: true }));
    }, []);
    function status(i: number, s: string) {
        setRows((a) => a.map((x, n) => (n === i ? { ...x, status: s } : x)));
    }
    async function save() {
        const m = location.pathname.match(/presensi\/([^/]+)/);
        if (!m) return;
        const r = await fetch(`/guru/presensi/${m[1]}`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify({
                tanggal: d.tanggal,
                presensi: rows.map((x) => ({
                    santri_id: x.id,
                    status: x.status,
                })),
            }),
        });
        setMsg(r.ok ? "Presensi tersimpan." : "Gagal menyimpan presensi.");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/guru">← Portal Guru</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">PRESENSI KELAS</p>
                    <h1>{d?.sesi?.pelajaran || "Presensi"}</h1>
                    {!d ? (
                        <p>Memuat santri…</p>
                    ) : (
                        <>
                            <p>
                                {d.sesi?.kelas} · {d.tanggal}
                            </p>
                            {rows.map((x, i) => (
                                <div
                                    key={x.id}
                                    style={{
                                        padding: "12px 0",
                                        borderBottom:
                                            "1px solid var(--line,#e5e7eb)",
                                        display: "flex",
                                        justifyContent: "space-between",
                                        gap: 8,
                                    }}
                                >
                                    <span>
                                        <b>{x.nama}</b>
                                        <small style={{ display: "block" }}>
                                            {x.nis}
                                        </small>
                                    </span>
                                    <select
                                        value={x.status}
                                        onChange={(e) =>
                                            status(i, e.target.value)
                                        }
                                    >
                                        {(
                                            d.statusOptions || [
                                                "hadir",
                                                "izin",
                                                "sakit",
                                                "alpa",
                                            ]
                                        ).map((s: string) => (
                                            <option key={s} value={s}>
                                                {s}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            ))}
                            <button type="button" onClick={save}>
                                Simpan presensi
                            </button>
                            {msg && <p role="status">{msg}</p>}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

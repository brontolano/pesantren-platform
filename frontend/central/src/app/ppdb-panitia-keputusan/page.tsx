"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [status, setStatus] = useState("");
    const [catatan, setCatatan] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const m = location.pathname.match(/keputusan\/([^/]+)/);
        if (m)
            fetch(`/ppdb-panitia/keputusan/${encodeURIComponent(m[1])}/data`, {
                headers: { Accept: "application/json" },
            })
                .then((r) => {
                    if (!r.ok) throw new Error(`HTTP ${r.status}`);
                    return r.json();
                })
                .then((x) => {
                    setD(x);
                    setStatus(x.calon?.statusSaatIni || "");
                })
                .catch(() => setD({ error: true }));
    }, []);
    async function save() {
        const m = location.pathname.match(/keputusan\/([^/]+)/);
        if (!m) return;
        const r = await fetch(`/ppdb-panitia/keputusan/${m[1]}`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN":
                    document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute("content") || "",
            },
            body: JSON.stringify({
                status_pendaftaran: status,
                catatan_keputusan: catatan,
            }),
        });
        setMsg(
            r.ok ? "Keputusan tersimpan." : `Gagal menyimpan (${r.status}).`,
        );
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/ppdb-panitia/pendaftar">← Pendaftar</a>
                <div className="dashboard-panel" style={{ marginTop: 16 }}>
                    <p className="dashboard-eyebrow">KEPUTUSAN PPDB</p>
                    {!d ? (
                        <p>Memuat…</p>
                    ) : (
                        <>
                            <h1>{d.calon?.nama}</h1>
                            <p>
                                {d.calon?.no} · Rata-rata:{" "}
                                <b>
                                    {Number(d.calon?.rataRata || 0).toFixed(1)}
                                </b>
                            </p>
                            <p>
                                Dokumen:{" "}
                                <b>
                                    {d.calon?.dokumenLengkap
                                        ? "Lengkap"
                                        : "Belum lengkap"}
                                </b>
                            </p>
                            {d.calon?.terkunci ? (
                                <p>
                                    Keputusan terkunci karena calon sudah daftar
                                    ulang.
                                </p>
                            ) : (
                                <>
                                    <label>
                                        Status keputusan
                                        <select
                                            value={status}
                                            onChange={(e) =>
                                                setStatus(e.target.value)
                                            }
                                        >
                                            <option value="">
                                                Pilih status
                                            </option>
                                            {d.opsiKeputusan?.map((x: any) => (
                                                <option
                                                    key={x.value}
                                                    value={x.value}
                                                >
                                                    {x.label}
                                                </option>
                                            ))}
                                        </select>
                                    </label>
                                    <label>
                                        Catatan
                                        <textarea
                                            value={catatan}
                                            onChange={(e) =>
                                                setCatatan(e.target.value)
                                            }
                                        />
                                    </label>
                                    <button
                                        type="button"
                                        onClick={save}
                                        disabled={!status}
                                    >
                                        Simpan keputusan
                                    </button>
                                    {msg && <p role="status">{msg}</p>}
                                </>
                            )}
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [f, setF] = useState({
        uraian: "",
        jenis: "barang",
        dpp: "",
        sumber_dana_id: "",
        divisi_id: "",
        akun_beban_id: "",
        akun_kas_id: "",
    });
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/admin/keuangan/pwa/catat-belanja", {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setD);
    }, []);
    async function save() {
        const r = await fetch("/api/keuangan/belanja", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                ...f,
                dpp: Number(f.dpp),
                sumber_dana_id: Number(f.sumber_dana_id),
                divisi_id: f.divisi_id ? Number(f.divisi_id) : null,
                akun_beban_id: f.akun_beban_id ? Number(f.akun_beban_id) : null,
                akun_kas_id: f.akun_kas_id ? Number(f.akun_kas_id) : null,
                client_ref: crypto.randomUUID(),
            }),
        });
        const x = await r.json().catch(() => ({}));
        setMsg(
            r.ok
                ? `Belanja tersimpan. Total Rp ${Number(x.total || 0).toLocaleString("id-ID")}`
                : x.message || "Gagal menyimpan",
        );
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/admin/keuangan/pwa">← Keuangan</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">KEUANGAN</p>
                    <h1>Catat belanja</h1>
                    <label>
                        Uraian
                        <input
                            value={f.uraian}
                            onChange={(e) =>
                                setF({ ...f, uraian: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Jenis
                        <select
                            value={f.jenis}
                            onChange={(e) =>
                                setF({ ...f, jenis: e.target.value })
                            }
                        >
                            <option value="barang">Barang</option>
                            <option value="jasa">Jasa</option>
                            <option value="sewa">Sewa</option>
                        </select>
                    </label>
                    <label>
                        DPP
                        <input
                            type="number"
                            value={f.dpp}
                            onChange={(e) =>
                                setF({ ...f, dpp: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Sumber dana
                        <select
                            value={f.sumber_dana_id}
                            onChange={(e) =>
                                setF({ ...f, sumber_dana_id: e.target.value })
                            }
                        >
                            <option value="">Pilih</option>
                            {(d?.sumberDana || []).map((x: any) => (
                                <option key={x.id} value={x.id}>
                                    {x.kode_dana} · {x.nama_sumber}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Divisi
                        <select
                            value={f.divisi_id}
                            onChange={(e) =>
                                setF({ ...f, divisi_id: e.target.value })
                            }
                        >
                            <option value="">Opsional</option>
                            {(d?.divisi || []).map((x: any) => (
                                <option key={x.id} value={x.id}>
                                    {x.nama_divisi}
                                </option>
                            ))}
                        </select>
                    </label>
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!f.uraian || !f.dpp || !f.sumber_dana_id}
                    >
                        Simpan belanja
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

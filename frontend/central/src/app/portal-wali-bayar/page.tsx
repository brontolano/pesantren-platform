"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [file, setFile] = useState<File>();
    const [f, setF] = useState({
        nominal: "",
        metode: "",
        tanggal_pembayaran: "",
        nomor_bukti: "",
        catatan: "",
    });
    const [msg, setMsg] = useState("");
    useEffect(() => {
        const p = location.pathname.split("/");
        const santri = p.at(-3),
            tagihan = p.at(-1);
        fetch(`/wali/santri/${santri}/tagihan/${tagihan}/bayar`, {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setD)
            .catch(() => setD({ error: true }));
    }, []);
    async function submit() {
        const p = location.pathname.split("/");
        const form = new FormData();
        Object.entries(f).forEach(([k, v]) => form.append(k, v));
        if (file) form.append("bukti_pembayaran", file);
        const r = await fetch(
            `/wali/santri/${p.at(-3)}/tagihan/${p.at(-1)}/bayar`,
            {
                method: "POST",
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                body: form,
            },
        );
        const x = await r.json();
        setMsg(x.message || "Selesai");
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/wali/pembayaran-saya">← Pembayaran saya</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">KEUANGAN</p>
                    <h1>Upload bukti pembayaran</h1>
                    <p>
                        {d?.child?.nama} · {d?.bill?.jenisTagihan}
                    </p>
                    <p>
                        Sisa tagihan: Rp{" "}
                        {Number(d?.bill?.sisaTagihan || 0).toLocaleString(
                            "id-ID",
                        )}
                    </p>
                    <label>
                        Nominal
                        <input
                            type="number"
                            value={f.nominal}
                            onChange={(e) =>
                                setF({ ...f, nominal: e.target.value })
                            }
                        />
                    </label>
                    <label>
                        Metode
                        <select
                            value={f.metode}
                            onChange={(e) =>
                                setF({ ...f, metode: e.target.value })
                            }
                        >
                            <option value="">Pilih metode</option>
                            {(d?.metodePembayaran || []).map((x: any) => (
                                <option key={x.id} value={x.id}>
                                    {x.nama}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Tanggal
                        <input
                            type="date"
                            value={f.tanggal_pembayaran}
                            onChange={(e) =>
                                setF({
                                    ...f,
                                    tanggal_pembayaran: e.target.value,
                                })
                            }
                        />
                    </label>
                    <label>
                        Bukti
                        <input
                            type="file"
                            accept="image/*,.pdf"
                            onChange={(e) => setFile(e.target.files?.[0])}
                        />
                    </label>
                    <button
                        className="button-primary"
                        onClick={submit}
                        disabled={
                            !f.nominal ||
                            !f.metode ||
                            !f.tanggal_pembayaran ||
                            !file
                        }
                    >
                        Kirim bukti
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

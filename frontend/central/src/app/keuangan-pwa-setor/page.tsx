"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [kamar, setKamar] = useState("");
    const [santri, setSantri] = useState("");
    const [nominal, setNominal] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/api/keuangan/setor-keliling/kamar", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setD);
    }, []);
    async function choose(id: string) {
        setKamar(id);
        const r = await fetch(
            `/api/keuangan/setor-keliling/kamar/${id}/santri`,
            {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                cache: "no-store",
            },
        );
        if (!r.ok) return;
        const x = await r.json().catch(() => ({}));
        setD((old: any) => ({ ...old, santri: x.santri }));
    }
    async function save() {
        const r = await fetch("/api/keuangan/setor-keliling/setoran", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                client_ref: crypto.randomUUID(),
                santri_id: Number(santri),
                nominal: Number(nominal),
            }),
        });
        const x = await r.json();
        setMsg(
            r.ok ? "Setoran draft tersimpan." : x.message || "Gagal menyimpan",
        );
    }
    return (
        <main className="dashboard-shell">
            <section className="dashboard-content">
                <a href="/admin/keuangan/pwa">← Keuangan</a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">TABUNGAN</p>
                    <h1>Setor keliling</h1>
                    <label>
                        Kamar
                        <select
                            value={kamar}
                            onChange={(e) => choose(e.target.value)}
                        >
                            <option value="">Pilih kamar</option>
                            {(d?.blok || []).flatMap((b: any) =>
                                (b.kamar || []).map((x: any) => (
                                    <option key={x.id} value={x.id}>
                                        {b.nama_blok} · {x.nomor_kamar}
                                    </option>
                                )),
                            )}
                        </select>
                    </label>
                    <label>
                        Santri
                        <select
                            value={santri}
                            onChange={(e) => setSantri(e.target.value)}
                        >
                            <option value="">Pilih santri</option>
                            {(d?.santri || []).map((x: any) => (
                                <option key={x.id} value={x.id}>
                                    {x.nama} · {x.nis}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Nominal
                        <input
                            type="number"
                            value={nominal}
                            onChange={(e) => setNominal(e.target.value)}
                        />
                    </label>
                    <button
                        className="button-primary"
                        onClick={save}
                        disabled={!santri || !nominal}
                    >
                        Simpan setoran
                    </button>
                    {msg && <p role="status">{msg}</p>}
                </div>
            </section>
        </main>
    );
}

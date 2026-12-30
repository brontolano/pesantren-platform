"use client";
import { useEffect, useState } from "react";
type Item = {
    id: number | string;
    santri: string;
    kelas: string;
    jenis: string;
    alasan: string | null;
    mulai: string | null;
    selesai: string | null;
    sudah_kembali: boolean;
};
type Payload = {
    daftar: Item[];
    bolehTulis: boolean;
    opsiJenis: string[];
    santriOptions: { id: number | string; label: string }[];
};
const csrf = () =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? "";
export default function PermissionsPage() {
    const [data, setData] = useState<Payload | null>(null);
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [form, setForm] = useState({
        santri_id: "",
        jenis_izin: "pulang",
        tanggal_mulai: "",
        tanggal_selesai: "",
        alasan: "",
    });
    const load = () =>
        fetch("/perizinan-app/data", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setData)
            .catch(() =>
                setError("Data perizinan gagal dimuat. Silakan coba lagi."),
            );
    useEffect(() => {
        load();
    }, []);
    const submit = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setError("");
        const r = await fetch("/perizinan-app", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "X-CSRF-TOKEN": csrf(),
                "Content-Type": "application/x-www-form-urlencoded",
                Accept: "application/json",
            },
            body: new URLSearchParams(form),
        });
        if (r.ok || r.redirected) {
            setOpen(false);
            await load();
        } else setError("Izin gagal disimpan. Silakan periksa data.");
        setBusy(false);
    };
    const kembali = async (id: Item["id"]) => {
        const response = await fetch(`/perizinan-app/${id}/kembali`, {
            method: "POST",
            credentials: "same-origin",
            headers: { "X-CSRF-TOKEN": csrf(), Accept: "application/json" },
        });
        if (!response.ok) setError("Status kepulangan gagal diperbarui.");
        else await load();
    };
    if (!data)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <p>Memuat izin…</p>
                </section>
            </main>
        );
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Kembali
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">
                        PERIZINAN &amp; KUNJUNGAN
                    </p>
                    <h1>Izin Santri</h1>
                    <p>Catat izin dan tandai santri yang sudah kembali.</p>
                    {error && (
                        <p role="alert" style={{ color: "#b42318" }}>
                            {error}
                        </p>
                    )}
                    {data.bolehTulis && (
                        <button
                            onClick={() => setOpen(!open)}
                            style={{ marginTop: 12 }}
                        >
                            + Catat izin baru
                        </button>
                    )}
                    {open && (
                        <form
                            onSubmit={submit}
                            style={{ display: "grid", gap: 8, marginTop: 12 }}
                        >
                            <select
                                required
                                value={form.santri_id}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        santri_id: e.target.value,
                                    })
                                }
                            >
                                <option value="">Pilih santri…</option>
                                {data.santriOptions.map((x) => (
                                    <option key={x.id} value={x.id}>
                                        {x.label}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={form.jenis_izin}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        jenis_izin: e.target.value,
                                    })
                                }
                            >
                                {data.opsiJenis.map((x) => (
                                    <option key={x}>{x}</option>
                                ))}
                            </select>
                            <input
                                required
                                type="date"
                                value={form.tanggal_mulai}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        tanggal_mulai: e.target.value,
                                    })
                                }
                            />
                            <input
                                required
                                type="date"
                                value={form.tanggal_selesai}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        tanggal_selesai: e.target.value,
                                    })
                                }
                            />
                            <textarea
                                required
                                maxLength={500}
                                placeholder="Alasan izin"
                                value={form.alasan}
                                onChange={(e) =>
                                    setForm({ ...form, alasan: e.target.value })
                                }
                            />
                            <button disabled={busy}>
                                {busy ? "Menyimpan…" : "Simpan izin"}
                            </button>
                        </form>
                    )}
                </div>
                <section className="dashboard-panel" aria-live="polite">
                    <h2>{data.daftar.length} izin terbaru</h2>
                    {data.daftar.length === 0 && <p>Belum ada izin.</p>}
                    {data.daftar.map((item) => (
                        <div
                            key={item.id}
                            style={{
                                padding: "14px 0",
                                borderBottom: "1px solid var(--line, #e5e7eb)",
                            }}
                        >
                            <div style={{ display: "flex", gap: 12 }}>
                                <div style={{ flex: 1 }}>
                                    <strong>{item.santri}</strong>
                                    <div>
                                        {item.kelas} · {item.mulai} –{" "}
                                        {item.selesai}
                                    </div>
                                    <div>{item.alasan}</div>
                                </div>
                                <span>{item.jenis.replace("_", " ")}</span>
                            </div>
                            {item.sudah_kembali ? (
                                <small>✓ Sudah kembali</small>
                            ) : data.bolehTulis ? (
                                <button
                                    onClick={() => kembali(item.id)}
                                    style={{ marginTop: 8 }}
                                >
                                    Tandai kembali
                                </button>
                            ) : (
                                <small>Belum kembali</small>
                            )}
                        </div>
                    ))}
                </section>
            </section>
        </main>
    );
}

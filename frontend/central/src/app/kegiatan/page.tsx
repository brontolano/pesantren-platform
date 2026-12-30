"use client";
import { useEffect, useState } from "react";
type Item = {
    id: number | string;
    nama: string;
    jenis: string;
    status: string;
    lokasi: string | null;
    mulai: string | null;
    selesai: string | null;
    pj: string | null;
};
type Payload = {
    daftar: Item[];
    q: string;
    bolehTulis: boolean;
    opsiJenis: string[];
    opsiStatus: string[];
    pjOptions: { id: number | string; name: string }[];
};
const token = () =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? "";
export default function ActivitiesPage() {
    const [q, setQ] = useState("");
    const [data, setData] = useState<Payload | null>(null);
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [form, setForm] = useState({
        nama: "",
        jenis: "umum",
        mulai: "",
        selesai: "",
        lokasi: "",
        status: "terjadwal",
        penanggung_jawab_id: "",
        deskripsi: "",
    });
    const load = (query = q) =>
        fetch(`/kegiatan-app/data?q=${encodeURIComponent(query)}`, {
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
                setError("Data kegiatan gagal dimuat. Silakan coba lagi."),
            );
    useEffect(() => {
        load("");
    }, []);
    const submit = async (event: React.FormEvent) => {
        event.preventDefault();
        setBusy(true);
        setError("");
        const body = new URLSearchParams(
            Object.entries(form).filter(([, value]) => value !== ""),
        );
        const r = await fetch("/kegiatan-app", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "X-CSRF-TOKEN": token(),
                "Content-Type": "application/x-www-form-urlencoded",
                Accept: "application/json",
            },
            body,
        });
        if (r.ok || r.redirected) {
            setOpen(false);
            setForm({
                nama: "",
                jenis: "umum",
                mulai: "",
                selesai: "",
                lokasi: "",
                status: "terjadwal",
                penanggung_jawab_id: "",
                deskripsi: "",
            });
            await load();
        } else setError("Kegiatan gagal disimpan. Silakan periksa data.");
        setBusy(false);
    };
    const status = async (id: Item["id"], value: string) => {
        const response = await fetch(`/kegiatan-app/${id}/status`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "X-CSRF-TOKEN": token(),
                "Content-Type": "application/x-www-form-urlencoded",
                Accept: "application/json",
            },
            body: new URLSearchParams({ status: value }),
        });
        if (!response.ok) setError("Status kegiatan gagal diperbarui.");
        else await load();
    };
    if (!data)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <p>Memuat kegiatan…</p>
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
                    <p className="dashboard-eyebrow">KEGIATAN</p>
                    <h1>Agenda Pesantren</h1>
                    <p>Kelola jadwal, status, dan penanggung jawab.</p>
                    {error && (
                        <p role="alert" style={{ color: "#b42318" }}>
                            {error}
                        </p>
                    )}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            load(q);
                        }}
                        style={{ display: "flex", gap: 8, marginTop: 16 }}
                    >
                        <input
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Cari kegiatan…"
                        />
                        <button type="submit">Cari</button>
                    </form>
                    {data?.bolehTulis && (
                        <button
                            onClick={() => setOpen(!open)}
                            style={{ marginTop: 12 }}
                        >
                            + Catat kegiatan
                        </button>
                    )}
                    {open && (
                        <form
                            onSubmit={submit}
                            style={{ display: "grid", gap: 8, marginTop: 12 }}
                        >
                            <input
                                required
                                placeholder="Nama kegiatan"
                                value={form.nama}
                                onChange={(e) =>
                                    setForm({ ...form, nama: e.target.value })
                                }
                            />
                            <select
                                value={form.jenis}
                                onChange={(e) =>
                                    setForm({ ...form, jenis: e.target.value })
                                }
                            >
                                {data.opsiJenis.map((x) => (
                                    <option key={x}>{x}</option>
                                ))}
                            </select>
                            <input
                                required
                                type="datetime-local"
                                value={form.mulai}
                                onChange={(e) =>
                                    setForm({ ...form, mulai: e.target.value })
                                }
                            />
                            <input
                                type="datetime-local"
                                value={form.selesai}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        selesai: e.target.value,
                                    })
                                }
                            />
                            <input
                                placeholder="Lokasi"
                                value={form.lokasi}
                                onChange={(e) =>
                                    setForm({ ...form, lokasi: e.target.value })
                                }
                            />
                            <select
                                value={form.status}
                                onChange={(e) =>
                                    setForm({ ...form, status: e.target.value })
                                }
                            >
                                {data.opsiStatus.map((x) => (
                                    <option key={x}>{x}</option>
                                ))}
                            </select>
                            <select
                                value={form.penanggung_jawab_id}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        penanggung_jawab_id: e.target.value,
                                    })
                                }
                            >
                                <option value="">Penanggung jawab</option>
                                {data.pjOptions.map((x) => (
                                    <option key={x.id} value={x.id}>
                                        {x.name}
                                    </option>
                                ))}
                            </select>
                            <textarea
                                placeholder="Deskripsi"
                                value={form.deskripsi}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        deskripsi: e.target.value,
                                    })
                                }
                            />
                            <button disabled={busy}>
                                {busy ? "Menyimpan…" : "Simpan"}
                            </button>
                        </form>
                    )}
                </div>
                <section className="dashboard-panel" aria-live="polite">
                    <h2>
                        {data
                            ? `${data.daftar.length} kegiatan terbaru`
                            : "Memuat…"}
                    </h2>
                    {data?.daftar.map((item) => (
                        <div
                            key={item.id}
                            style={{
                                padding: "14px 0",
                                borderBottom: "1px solid var(--line, #e5e7eb)",
                            }}
                        >
                            <div style={{ display: "flex", gap: 12 }}>
                                <div style={{ flex: 1 }}>
                                    <strong>{item.nama}</strong>
                                    <div>
                                        {[item.jenis, item.mulai, item.lokasi]
                                            .filter(Boolean)
                                            .join(" · ")}
                                    </div>
                                    {item.pj && <div>PJ: {item.pj}</div>}
                                </div>
                                <span>{item.status}</span>
                            </div>
                            {data.bolehTulis &&
                                !["selesai", "dibatalkan"].includes(
                                    item.status,
                                ) && (
                                    <div
                                        style={{
                                            display: "flex",
                                            gap: 8,
                                            marginTop: 8,
                                        }}
                                    >
                                        <button
                                            onClick={() =>
                                                status(item.id, "berlangsung")
                                            }
                                        >
                                            Mulai
                                        </button>
                                        <button
                                            onClick={() =>
                                                status(item.id, "selesai")
                                            }
                                        >
                                            Selesai
                                        </button>
                                        <button
                                            onClick={() =>
                                                status(item.id, "dibatalkan")
                                            }
                                        >
                                            Batalkan
                                        </button>
                                    </div>
                                )}
                        </div>
                    ))}
                </section>
            </section>
        </main>
    );
}

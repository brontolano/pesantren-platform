"use client";
import { useEffect, useState } from "react";
const csrf = () =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? "";
export default function RecordCounselingPage() {
    const [options, setOptions] = useState<
        { value: number | string; label: string }[]
    >([]);
    const [form, setForm] = useState({
        santri_id: "",
        tanggal: new Date().toISOString().slice(0, 10),
        topik: "",
        deskripsi: "",
        rekomendasi: "",
    });
    const [error, setError] = useState("");
    const [busy, setBusy] = useState(false);
    useEffect(() => {
        const controller = new AbortController();
        fetch("/konselor/catat/data", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
            signal: controller.signal,
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((p) => setOptions(p.santriOptions ?? []))
            .catch((cause) => {
                if ((cause as Error).name !== "AbortError") {
                    setError("Daftar santri gagal dimuat. Silakan coba lagi.");
                }
            });
        return () => controller.abort();
    }, []);
    const submit = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setError("");
        try {
            const r = await fetch("/konselor/catat", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "X-CSRF-TOKEN": csrf(),
                    "Content-Type": "application/x-www-form-urlencoded",
                    Accept: "application/json",
                },
                body: new URLSearchParams(form),
            });
            if (r.ok || r.redirected) window.location.href = "/konselor/sesi";
            else throw new Error(`HTTP ${r.status}`);
        } catch {
            setError("Sesi gagal disimpan. Silakan periksa data dan coba lagi.");
        } finally {
            setBusy(false);
        }
    };
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 760, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/konselor/sesi"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Sesi Konselor
                </a>
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">KONSELING</p>
                    <h1>Catat Sesi Baru</h1>
                    <p>Jadwalkan sesi konseling santri.</p>
                    <form
                        onSubmit={submit}
                        style={{ display: "grid", gap: 12, marginTop: 20 }}
                    >
                        <label>
                            Santri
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
                                <option value="">— Pilih Santri —</option>
                                {options.map((x) => (
                                    <option key={x.value} value={x.value}>
                                        {x.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label>
                            Tanggal
                            <input
                                required
                                type="date"
                                value={form.tanggal}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        tanggal: e.target.value,
                                    })
                                }
                            />
                        </label>
                        <label>
                            Topik
                            <input
                                required
                                value={form.topik}
                                onChange={(e) =>
                                    setForm({ ...form, topik: e.target.value })
                                }
                                placeholder="Kesulitan penyesuaian asrama"
                            />
                        </label>
                        <label>
                            Deskripsi
                            <textarea
                                value={form.deskripsi}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        deskripsi: e.target.value,
                                    })
                                }
                            />
                        </label>
                        <label>
                            Rekomendasi
                            <textarea
                                value={form.rekomendasi}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        rekomendasi: e.target.value,
                                    })
                                }
                            />
                        </label>
                        {error && <p role="alert">{error}</p>}
                        <button disabled={busy}>
                            {busy ? "Menyimpan…" : "Simpan sesi"}
                        </button>
                    </form>
                </div>
            </section>
        </main>
    );
}

"use client";
import Link from "next/link";
import { useEffect, useState } from "react";

export default function NotificationEditor() {
    const [kind, setKind] = useState("broadcasts"),
        [record, setRecord] = useState<any>(null),
        [tenants, setTenants] = useState<any[]>([]),
        [form, setForm] = useState<any>({
            title: "",
            body: "",
            description: "",
            service_key: "",
            service_label: "",
            category: "informasi",
            priority: "normal",
            target_scope: "all",
            tenant_id: "",
            channels: ["inbox"],
        }),
        [busy, setBusy] = useState(false),
        [error, setError] = useState("");
    useEffect(() => {
        const query = new URLSearchParams(location.search);
        const nextKind =
            query.get("kind") === "maintenance" ? "maintenance" : "broadcasts";
        const id = query.get("id");
        setKind(nextKind);
        fetch(
            `/platform/api/notification-editor?kind=${nextKind}${id ? `&id=${id}` : ""}`,
            {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                cache: "no-store",
            },
        )
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((j) => {
                setTenants(j.data?.tenants ?? []);
                if (j.data?.record) {
                    setRecord(j.data.record);
                    setForm((f: any) => ({ ...f, ...j.data.record }));
                }
            })
            .catch(() => setError("Data notifikasi gagal dimuat."));
    }, []);
    const save = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setError("");
        const token =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content ?? "";
        const base =
            kind === "maintenance"
                ? "/platform/platform-maintenance-windows"
                : "/platform/platform-broadcasts";
        const r = await fetch(`${base}${record ? `/${record.id}` : ""}`, {
            method: record ? "PATCH" : "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": token,
                Accept: "application/json",
            },
            body: JSON.stringify(form),
        });
        if (r.ok || r.redirected)
            location.href =
                kind === "maintenance"
                    ? "/platform/notifications?tab=maintenance"
                    : "/platform/notifications";
        else {
            setError("Notifikasi gagal disimpan.");
            setBusy(false);
        }
    };
    const set = (key: string, value: string) =>
        setForm((f: any) => ({ ...f, [key]: value }));
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link href="/platform/notifications">Notifikasi</Link>
                    <span>/</span>
                    <span>
                        {record ? "Edit" : "Buat"}{" "}
                        {kind === "maintenance" ? "pemeliharaan" : "broadcast"}
                    </span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        {error && (
                            <p role="alert" style={{ color: "#b42318" }}>
                                {error}
                            </p>
                        )}
                        <p className="dashboard-eyebrow">AI &amp; KONTEN</p>
                        <h1>
                            {record ? "Edit" : "Buat"}{" "}
                            {kind === "maintenance"
                                ? "jadwal pemeliharaan"
                                : "broadcast"}
                        </h1>
                        <p>Draft divalidasi Laravel sebelum diterbitkan.</p>
                    </div>
                </section>
                <form
                    className="dashboard-panel dashboard-form"
                    onSubmit={save}
                >
                    {kind === "maintenance" && (
                        <div className="dashboard-form-grid">
                            <label>
                                Kunci layanan
                                <input
                                    required
                                    value={form.service_key}
                                    onChange={(e) =>
                                        set("service_key", e.target.value)
                                    }
                                />
                            </label>
                            <label>
                                Nama layanan
                                <input
                                    required
                                    value={form.service_label}
                                    onChange={(e) =>
                                        set("service_label", e.target.value)
                                    }
                                />
                            </label>
                        </div>
                    )}
                    <label>
                        Judul
                        <input
                            required
                            value={form.title}
                            onChange={(e) => set("title", e.target.value)}
                        />
                    </label>
                    <label>
                        {kind === "maintenance" ? "Deskripsi" : "Isi pesan"}
                        <textarea
                            required
                            rows={8}
                            value={
                                kind === "maintenance"
                                    ? form.description
                                    : form.body
                            }
                            onChange={(e) =>
                                set(
                                    kind === "maintenance"
                                        ? "description"
                                        : "body",
                                    e.target.value,
                                )
                            }
                        />
                    </label>
                    {kind === "maintenance" && (
                        <label>
                            Catatan perubahan
                            <textarea
                                rows={4}
                                value={form.change_note ?? ""}
                                onChange={(e) =>
                                    set("change_note", e.target.value)
                                }
                            />
                        </label>
                    )}
                    {kind === "broadcasts" && (
                        <div className="dashboard-form-grid">
                            <label>
                                Kategori
                                <select
                                    value={form.category}
                                    onChange={(e) =>
                                        set("category", e.target.value)
                                    }
                                >
                                    <option value="informasi">Informasi</option>
                                    <option value="teknis">Teknis</option>
                                    <option value="pembaruan">Pembaruan</option>
                                </select>
                            </label>
                            <label>
                                Prioritas
                                <select
                                    value={form.priority}
                                    onChange={(e) =>
                                        set("priority", e.target.value)
                                    }
                                >
                                    <option value="normal">Normal</option>
                                    <option value="penting">Penting</option>
                                    <option value="mendesak">Mendesak</option>
                                </select>
                            </label>
                        </div>
                    )}
                    <label>
                        Target
                        <select
                            value={form.target_scope}
                            onChange={(e) =>
                                set("target_scope", e.target.value)
                            }
                        >
                            <option value="all">Semua lembaga</option>
                            <option value="tenant">Satu lembaga</option>
                        </select>
                    </label>
                    {form.target_scope === "tenant" && (
                        <label>
                            Pesantren
                            <select
                                required
                                value={form.tenant_id ?? ""}
                                onChange={(e) =>
                                    set("tenant_id", e.target.value)
                                }
                            >
                                <option value="">Pilih pesantren</option>
                                {tenants.map((t) => (
                                    <option key={t.id} value={t.id}>
                                        {t.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                    <label>
                        Channel
                        <input
                            value={(form.channels ?? []).join(",")}
                            onChange={(e) =>
                                set(
                                    "channels",
                                    e.target.value
                                        .split(",")
                                        .map((x: string) => x.trim())
                                        .filter(Boolean) as any,
                                )
                            }
                        />
                    </label>
                    {kind === "maintenance" && (
                        <div className="dashboard-form-grid">
                            <label>
                                Mulai
                                <input
                                    type="datetime-local"
                                    value={form.starts_at ?? ""}
                                    onChange={(e) =>
                                        set("starts_at", e.target.value)
                                    }
                                />
                            </label>
                            <label>
                                Selesai
                                <input
                                    type="datetime-local"
                                    value={form.ends_at ?? ""}
                                    onChange={(e) =>
                                        set("ends_at", e.target.value)
                                    }
                                />
                            </label>
                        </div>
                    )}
                    <button
                        className="dashboard-button primary"
                        disabled={busy}
                    >
                        {busy ? "Menyimpan…" : "Simpan draft"}
                    </button>
                </form>
            </div>
        </main>
    );
}

"use client";
import Link from "next/link";
import { useEffect, useState } from "react";
export default function TenantEditor() {
    const [id, setId] = useState<string | null>(null);
    const [form, setForm] = useState<any>({
        name: "",
        public_name: "",
        admin_email: "",
        contact_person: "",
        contact_email: "",
        contact_phone: "",
        primary_domain: "",
    });
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    useEffect(() => {
        const currentId = new URLSearchParams(location.search).get("id");
        setId(currentId);
        fetch(
            `/platform/api/tenant-editor${currentId ? `/${currentId}` : ""}`,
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
                if (j.data?.tenant)
                    setForm((f: any) => ({ ...f, ...j.data.tenant }));
            })
            .catch(() => setError("Data tenant gagal dimuat."));
    }, []);
    const set = (key: string, value: string) =>
        setForm((f: any) => ({ ...f, [key]: value }));
    const save = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        const token =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content ?? "";
        const r = await fetch(`/platform/tenants${id ? `/${id}` : ""}`, {
            method: id ? "PATCH" : "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": token,
                Accept: "application/json",
            },
            body: JSON.stringify(form),
        });
        if (r.ok || r.redirected) location.href = "/platform/tenants";
        else setBusy(false);
    };
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link href="/platform/tenants">Mitra</Link>
                    <span>/</span>
                    <span>{id ? "Edit" : "Tambah"}</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">
                            MITRA &amp; ONBOARDING
                        </p>
                        <h1>{id ? "Edit mitra" : "Tambah mitra"}</h1>
                        <p>
                            Profil mitra divalidasi dan disimpan oleh Laravel.
                        </p>
                    </div>
                </section>
                <form
                    className="dashboard-panel dashboard-form"
                    onSubmit={save}
                >
                    <label>
                        Nama pesantren
                        <input
                            required
                            value={form.name}
                            onChange={(e) => set("name", e.target.value)}
                        />
                    </label>
                    <label>
                        Nama publik
                        <input
                            value={form.public_name ?? ""}
                            onChange={(e) => set("public_name", e.target.value)}
                        />
                    </label>
                    <label>
                        Email admin
                        <input
                            required
                            type="email"
                            value={form.admin_email ?? form.email ?? ""}
                            onChange={(e) => set("admin_email", e.target.value)}
                        />
                    </label>
                    <label>
                        Nama kontak
                        <input
                            value={form.contact_person ?? ""}
                            onChange={(e) =>
                                set("contact_person", e.target.value)
                            }
                        />
                    </label>
                    <label>
                        Email kontak
                        <input
                            type="email"
                            value={form.contact_email ?? ""}
                            onChange={(e) =>
                                set("contact_email", e.target.value)
                            }
                        />
                    </label>
                    <label>
                        Telepon
                        <input
                            value={form.contact_phone ?? ""}
                            onChange={(e) =>
                                set("contact_phone", e.target.value)
                            }
                        />
                    </label>
                    <label>
                        Domain utama
                        <input
                            value={form.primary_domain ?? ""}
                            onChange={(e) =>
                                set("primary_domain", e.target.value)
                            }
                        />
                    </label>
                    <button
                        className="dashboard-button primary"
                        disabled={busy}
                    >
                        {busy ? "Menyimpan…" : "Simpan mitra"}
                    </button>
                </form>
            </div>
        </main>
    );
}

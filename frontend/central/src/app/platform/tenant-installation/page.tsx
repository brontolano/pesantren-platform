"use client";
import Link from "next/link";
import { useEffect, useState } from "react";
export default function TenantInstallation() {
    const [form, setForm] = useState<any>({
            name: "",
            public_name: "",
            slug: "",
            admin_email: "",
            contact_person: "",
            contact_email: "",
            contact_phone: "",
            website_domain: "",
            sistem_domain: "",
            primary_color: "",
            secondary_color: "",
            latitude: "",
            longitude: "",
        }),
        [busy, setBusy] = useState(false),
        [error, setError] = useState(""),
        [suffix, setSuffix] = useState(".pesantren.online");
    useEffect(() => {
        fetch("/platform/api/tenant-installation", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((j) => {
                setSuffix(j.data?.subdomain_suffix ?? suffix);
                setForm((f: any) => ({ ...f, ...(j.data?.draft ?? {}) }));
            })
            .catch(() => setError("Data instalasi tenant gagal dimuat."));
    }, []);
    const set = (k: string, v: string) =>
        setForm((f: any) => ({ ...f, [k]: v }));
    const submit = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setError("");
        const token =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content ?? "";
        const r = await fetch("/platform/instalasi-tenant", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": token,
                Accept: "application/json",
            },
            body: JSON.stringify(form),
        });
        if (r.ok || r.redirected) location.href = "/platform/tenants";
        else {
            setError("Instalasi tenant gagal disimpan.");
            setBusy(false);
        }
    };
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                {error && (
                    <p role="alert" style={{ color: "#b42318" }}>
                        {error}
                    </p>
                )}
                <div className="dashboard-breadcrumb">
                    <Link href="/platform/tenants">Mitra</Link>
                    <span>/</span>
                    <span>Instalasi tenant</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">
                            MITRA &amp; ONBOARDING
                        </p>
                        <h1>Instalasi tenant baru</h1>
                        <p>
                            Siapkan ruang kerja tenant dengan pemeriksaan server
                            Laravel.
                        </p>
                    </div>
                </section>
                <form
                    className="dashboard-panel dashboard-form"
                    onSubmit={submit}
                >
                    <h2>Identitas tenant</h2>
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
                            value={form.public_name}
                            onChange={(e) => set("public_name", e.target.value)}
                        />
                    </label>
                    <label>
                        Slug subdomain
                        <input
                            required
                            pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                            value={form.slug}
                            onChange={(e) => set("slug", e.target.value)}
                        />
                        <small>
                            {form.slug || "slug"}
                            {suffix}
                        </small>
                    </label>
                    <label>
                        Email admin awal
                        <input
                            required
                            type="email"
                            value={form.admin_email}
                            onChange={(e) => set("admin_email", e.target.value)}
                        />
                    </label>
                    <h2>Kontak</h2>
                    <div className="dashboard-form-grid">
                        <label>
                            Nama kontak
                            <input
                                value={form.contact_person}
                                onChange={(e) =>
                                    set("contact_person", e.target.value)
                                }
                            />
                        </label>
                        <label>
                            Email kontak
                            <input
                                type="email"
                                value={form.contact_email}
                                onChange={(e) =>
                                    set("contact_email", e.target.value)
                                }
                            />
                        </label>
                    </div>
                    <label>
                        Telepon
                        <input
                            value={form.contact_phone}
                            onChange={(e) =>
                                set("contact_phone", e.target.value)
                            }
                        />
                    </label>
                    <h2>Domain</h2>
                    <div className="dashboard-form-grid">
                        <label>
                            Website domain
                            <input
                                value={form.website_domain}
                                onChange={(e) =>
                                    set("website_domain", e.target.value)
                                }
                            />
                        </label>
                        <label>
                            System domain
                            <input
                                value={form.sistem_domain}
                                onChange={(e) =>
                                    set("sistem_domain", e.target.value)
                                }
                            />
                        </label>
                    </div>
                    <h2>Profil awal</h2>
                    <div className="dashboard-form-grid">
                        <label>
                            Primary color
                            <input
                                placeholder="#0F766E"
                                value={form.primary_color}
                                onChange={(e) =>
                                    set("primary_color", e.target.value)
                                }
                            />
                        </label>
                        <label>
                            Secondary color
                            <input
                                placeholder="#F59E0B"
                                value={form.secondary_color}
                                onChange={(e) =>
                                    set("secondary_color", e.target.value)
                                }
                            />
                        </label>
                    </div>
                    <button
                        className="dashboard-button primary"
                        disabled={busy}
                    >
                        {busy ? "Memproses…" : "Instal tenant"}
                    </button>
                </form>
            </div>
        </main>
    );
}

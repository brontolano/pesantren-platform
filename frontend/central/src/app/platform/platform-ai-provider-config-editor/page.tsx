"use client";
import Link from "next/link";
import { useEffect, useState } from "react";

export default function ProviderEditor() {
    const [form, setForm] = useState({
            tenant_id: "",
            endpoint: "",
            api_key: "",
            ekonomis: "",
            standar: "",
            premium: "",
            embedding: "",
            is_enabled: true,
        }),
        [tenants, setTenants] = useState<{ id: string; name: string }[]>([]),
        [record, setRecord] = useState<any>(null),
        [busy, setBusy] = useState(false),
        [error, setError] = useState("");
    useEffect(() => {
        const id = new URLSearchParams(location.search).get("config");
        fetch(
            `/platform/api/platform-ai-provider-configs${id ? `?config=${id}` : ""}`,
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
                const x = j.data?.record;
                if (x) {
                    setRecord(x);
                    setForm((f) => ({
                        ...f,
                        tenant_id: x.tenant_id,
                        endpoint: x.endpoint,
                        ekonomis: x.models?.ekonomis ?? "",
                        standar: x.models?.standar ?? "",
                        premium: x.models?.premium ?? "",
                        embedding: x.models?.embedding ?? "",
                        is_enabled: x.is_enabled,
                    }));
                }
            })
            .catch(() => setError("Data provider AI gagal dimuat."));
    }, []);
    const save = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        const id = record?.id;
        const token =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content ?? "";
        const body = {
            tenant_id: form.tenant_id,
            provider: "compatible",
            endpoint: form.endpoint,
            api_key: form.api_key || undefined,
            models: {
                ekonomis: form.ekonomis,
                standar: form.standar,
                premium: form.premium,
                embedding: form.embedding,
            },
            is_enabled: form.is_enabled,
        };
        const r = await fetch(
            `/platform/platform-ai-provider-configs${id ? `/${id}` : ""}`,
            {
                method: id ? "PATCH" : "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                    Accept: "application/json",
                },
                body: JSON.stringify(body),
            },
        );
        if (r.ok || r.redirected)
            location.href = "/platform/platform-ai-provider-configs";
        else setBusy(false);
    };
    const set = (key: string, value: string | boolean) =>
        setForm((f) => ({ ...f, [key]: value }));
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link href="/platform/platform-ai-provider-configs">
                        Provider AI Tenant
                    </Link>
                    <span>/</span>
                    <span>{record ? "Edit" : "Konfigurasi baru"}</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">AI KHADIM DIGITAL</p>
                        <h1>
                            {record ? "Edit provider AI" : "Tambah provider AI"}
                        </h1>
                        <p>
                            Endpoint dan model divalidasi oleh Laravel sebelum
                            disimpan.
                        </p>
                    </div>
                </section>
                <form
                    className="dashboard-panel dashboard-form"
                    onSubmit={save}
                >
                    <label>
                        Pesantren
                        <select
                            value={form.tenant_id}
                            disabled={!!record}
                            onChange={(e) => set("tenant_id", e.target.value)}
                        >
                            <option value="">Pilih pesantren</option>
                            {tenants.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Endpoint
                        <input
                            required
                            type="url"
                            value={form.endpoint}
                            onChange={(e) => set("endpoint", e.target.value)}
                            placeholder="https://ai.example.test/v1"
                        />
                    </label>
                    <label>
                        API key
                        <input
                            type="password"
                            value={form.api_key}
                            onChange={(e) => set("api_key", e.target.value)}
                            placeholder={
                                record?.has_api_key
                                    ? "Kosongkan untuk mempertahankan key"
                                    : "API key provider"
                            }
                        />
                    </label>
                    <div className="dashboard-form-grid">
                        {(
                            [
                                "ekonomis",
                                "standar",
                                "premium",
                                "embedding",
                            ] as const
                        ).map((k) => (
                            <label key={k}>
                                {k}
                                <input
                                    value={form[k]}
                                    onChange={(e) => set(k, e.target.value)}
                                />
                            </label>
                        ))}
                    </div>
                    <label>
                        <input
                            type="checkbox"
                            checked={form.is_enabled}
                            onChange={(e) =>
                                set("is_enabled", e.target.checked)
                            }
                        />{" "}
                        Provider aktif
                    </label>
                    <div>
                        <button
                            className="dashboard-button primary"
                            disabled={busy}
                        >
                            {busy ? "Menyimpan…" : "Simpan konfigurasi"}
                        </button>{" "}
                        <Link
                            className="dashboard-button"
                            href="/platform/platform-ai-provider-configs"
                        >
                            Batal
                        </Link>
                    </div>
                </form>
            </div>
        </main>
    );
}

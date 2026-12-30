"use client";
import Link from "next/link";
import { useEffect, useState } from "react";
export default function BlogEditor() {
    const [record, setRecord] = useState<any>(null),
        [form, setForm] = useState<any>({
            title: "",
            slug: "",
            excerpt: "",
            content: "",
            category: "",
            tags: [],
            meta_title: "",
            meta_description: "",
            featured_image_url: "",
            featured_alt_text: "",
            featured_media_id: null,
        }),
        [busy, setBusy] = useState(false),
        [error, setError] = useState("");
    useEffect(() => {
        const id = new URLSearchParams(location.search).get("id");
        fetch(`/platform/api/blog-editor${id ? `?id=${id}` : ""}`, {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((j) => {
                setRecord(j.data?.article);
                setForm((f: any) => ({ ...f, ...(j.data?.form ?? {}) }));
            })
            .catch(() => setError("Data artikel gagal dimuat."));
    }, []);
    const set = (k: string, v: any) => setForm((f: any) => ({ ...f, [k]: v }));
    const save = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        const token =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content ?? "";
        const r = await fetch(
            `/platform/central-articles${record ? `/${record.id}` : ""}`,
            {
                method: record ? "PATCH" : "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                    Accept: "application/json",
                },
                body: JSON.stringify({
                    ...form,
                    status: "draft",
                    editor_loaded_at: record?.editor_loaded_at,
                }),
            },
        );
        if (r.ok || r.redirected) location.href = "/platform/blog";
        else setBusy(false);
    };
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link href="/platform/blog">Blog Pusat</Link>
                    <span>/</span>
                    <span>{record ? "Edit artikel" : "Artikel baru"}</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">AI &amp; KONTEN</p>
                        <h1>{record ? "Edit artikel" : "Tulis artikel"}</h1>
                        <p>Konten disimpan sebagai draf melalui Laravel.</p>
                    </div>
                </section>
                <form
                    className="dashboard-panel dashboard-form"
                    onSubmit={save}
                >
                    <label>
                        Judul
                        <input
                            required
                            value={form.title}
                            onChange={(e) => set("title", e.target.value)}
                        />
                    </label>
                    <label>
                        Slug
                        <input
                            value={form.slug}
                            onChange={(e) => set("slug", e.target.value)}
                        />
                    </label>
                    <label>
                        Ringkasan
                        <textarea
                            rows={3}
                            value={form.excerpt ?? ""}
                            onChange={(e) => set("excerpt", e.target.value)}
                        />
                    </label>
                    <label>
                        Konten
                        <textarea
                            required
                            rows={14}
                            value={form.content ?? ""}
                            onChange={(e) => set("content", e.target.value)}
                        />
                    </label>
                    <div className="dashboard-form-grid">
                        <label>
                            Kategori
                            <input
                                value={form.category ?? ""}
                                onChange={(e) =>
                                    set("category", e.target.value)
                                }
                            />
                        </label>
                        <label>
                            Tag
                            <input
                                value={(form.tags ?? []).join(",")}
                                onChange={(e) =>
                                    set(
                                        "tags",
                                        e.target.value
                                            .split(",")
                                            .map((x: string) => x.trim())
                                            .filter(Boolean),
                                    )
                                }
                            />
                        </label>
                    </div>
                    <button
                        className="dashboard-button primary"
                        disabled={busy}
                    >
                        {busy ? "Menyimpan…" : "Simpan draf"}
                    </button>
                </form>
            </div>
        </main>
    );
}

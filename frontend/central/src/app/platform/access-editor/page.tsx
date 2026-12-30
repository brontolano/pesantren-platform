"use client";
import Link from "next/link";
import { useEffect, useState } from "react";

export default function AccessEditor() {
    const [type, setType] = useState<"user" | "role">("user"),
        [record, setRecord] = useState<any>(null),
        [options, setOptions] = useState<any[]>([]),
        [name, setName] = useState(""),
        [email, setEmail] = useState(""),
        [password, setPassword] = useState(""),
        [selected, setSelected] = useState<string[]>([]),
        [busy, setBusy] = useState(false),
        [error, setError] = useState("");
    useEffect(() => {
        const p = new URLSearchParams(location.search);
        const t = p.get("type") === "role" ? "role" : "user";
        setType(t);
        const id = p.get("id");
        fetch(`/platform/api/access-editor?type=${t}${id ? `&id=${id}` : ""}`, {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((j) => {
                const d = j.data ?? {};
                setRecord(d.record);
                setOptions(
                    t === "role" ? (d.permissions ?? []) : (d.roles ?? []),
                );
                if (d.record) {
                    setName(d.record.name);
                    setEmail(d.record.email ?? "");
                    setSelected(d.record.permissions ?? d.record.roles ?? []);
                }
            })
            .catch(() => setError("Data akses gagal dimuat."));
    }, []);
    const save = async (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        const id = record?.id;
        const token =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content ?? "";
        const body =
            type === "role"
                ? { name, permissions: selected }
                : {
                      name,
                      email,
                      password: password || undefined,
                      roles: selected,
                  };
        const url =
            type === "role"
                ? `/platform/roles${id ? `/${id}` : ""}`
                : `/platform/users${id ? `/${id}` : ""}`;
        const r = await fetch(url, {
            method: id ? "PATCH" : "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": token,
                Accept: "application/json",
            },
            body: JSON.stringify(body),
        });
        if (r.ok || r.redirected)
            location.href =
                type === "role" ? "/platform/roles" : "/platform/users";
        else setBusy(false);
    };
    const toggle = (value: string) =>
        setSelected((x) =>
            x.includes(value) ? x.filter((y) => y !== value) : [...x, value],
        );
    return (
        <main className="dashboard-shell">
            <div className="dashboard-content">
                <div className="dashboard-breadcrumb">
                    <Link
                        href={
                            type === "role"
                                ? "/platform/roles"
                                : "/platform/users"
                        }
                    >
                        Sistem &amp; akses
                    </Link>
                    <span>/</span>
                    <span>{record ? "Edit" : "Baru"}</span>
                </div>
                <section className="dashboard-heading">
                    <div>
                        <p className="dashboard-eyebrow">SISTEM &amp; AKSES</p>
                        <h1>
                            {record ? "Edit" : "Tambah"}{" "}
                            {type === "role" ? "peran" : "pengguna"}
                        </h1>
                        <p>
                            Perubahan dikirim dan divalidasi langsung oleh
                            Laravel.
                        </p>
                    </div>
                </section>
                <form
                    className="dashboard-panel dashboard-form"
                    onSubmit={save}
                >
                    <label>
                        Nama
                        <input
                            required
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                        />
                    </label>
                    {type === "user" && (
                        <>
                            <label>
                                Email
                                <input
                                    required
                                    type="email"
                                    value={email}
                                    onChange={(e) => setEmail(e.target.value)}
                                />
                            </label>
                            <label>
                                Password
                                <input
                                    type="password"
                                    required={!record}
                                    value={password}
                                    onChange={(e) =>
                                        setPassword(e.target.value)
                                    }
                                    placeholder={
                                        record
                                            ? "Kosongkan untuk mempertahankan"
                                            : "Minimal 8 karakter"
                                    }
                                />
                            </label>
                        </>
                    )}
                    <fieldset>
                        <legend>{type === "role" ? "Izin" : "Peran"}</legend>
                        {options.map((x) => {
                            const value = x.name;
                            return (
                                <label key={value}>
                                    <input
                                        type="checkbox"
                                        checked={selected.includes(value)}
                                        onChange={() => toggle(value)}
                                    />{" "}
                                    {x.label ?? value}
                                </label>
                            );
                        })}
                    </fieldset>
                    <button
                        className="dashboard-button primary"
                        disabled={busy}
                    >
                        {busy ? "Menyimpan…" : "Simpan"}
                    </button>
                </form>
            </div>
        </main>
    );
}

"use client";
import { useEffect, useState } from "react";
export default function Page() {
    const [d, setD] = useState<any>();
    const [cur, setCur] = useState("");
    const [p, setP] = useState("");
    const [c, setC] = useState("");
    const [msg, setMsg] = useState("");
    useEffect(() => {
        fetch("/akun", {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
            cache: "no-store",
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(setD)
            .catch(() => setD({ error: true }));
    }, []);
    async function save(e: React.FormEvent) {
        e.preventDefault();
        const r = await fetch("/akun/password", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify({
                current_password: cur,
                password: p,
                password_confirmation: c,
            }),
        });
        setMsg(
            r.ok
                ? "Kata sandi berhasil diperbarui."
                : "Kata sandi gagal diperbarui.",
        );
    }
    return (
        <main className="dashboard-shell">
            <section
                className="dashboard-content"
                style={{ maxWidth: 700, margin: "0 auto" }}
            >
                <div className="dashboard-panel">
                    <p className="dashboard-eyebrow">AKUN</p>
                    <h1>Profil & Keamanan</h1>
                    {!d ? (
                        <p>Memuat profil…</p>
                    ) : (
                        <>
                            <p>
                                <strong>Nama:</strong> {d.user?.name}
                            </p>
                            <p>
                                <strong>Email:</strong> {d.user?.email}
                            </p>
                            <p>
                                <strong>Telepon:</strong> {d.user?.phone || "—"}
                            </p>
                            <h2>Ubah password</h2>
                            <form onSubmit={save}>
                                <label>
                                    Password saat ini
                                    <input
                                        type="password"
                                        value={cur}
                                        onChange={(e) => setCur(e.target.value)}
                                        required
                                    />
                                </label>
                                <label>
                                    Password baru
                                    <input
                                        type="password"
                                        value={p}
                                        onChange={(e) => setP(e.target.value)}
                                        required
                                    />
                                </label>
                                <label>
                                    Ulangi password
                                    <input
                                        type="password"
                                        value={c}
                                        onChange={(e) => setC(e.target.value)}
                                        required
                                    />
                                </label>
                                <button type="submit">Simpan</button>
                                {msg && <p role="status">{msg}</p>}
                            </form>
                        </>
                    )}
                </div>
            </section>
        </main>
    );
}

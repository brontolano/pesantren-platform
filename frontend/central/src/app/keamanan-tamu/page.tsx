"use client";
import { useEffect, useState } from "react";
type Guest = {
    id: number | string;
    nama: string;
    asal: string;
    dijenguk: string;
    jam: string;
    keperluan: string;
    hadir: boolean;
};
type Appointment = {
    id: number | string;
    pengaju: string | null;
    santri: string | null;
};
const csrf = () =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? "";
export default function GuestBookPage() {
    const [data, setData] = useState<{
        tamu: Guest[];
        jengukHariIni: Appointment[];
    } | null>(null);
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    const load = () => {
        setError("");
        return fetch("/keamanan/tamu/data", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
            .then((response) => {
                if (!response.ok) throw new Error(`API buku tamu gagal (${response.status})`);
                return response.json();
            })
            .then((payload) => setData(payload))
            .catch((cause: unknown) => setError(cause instanceof Error ? cause.message : "Buku tamu belum tersedia."));
    };
    useEffect(() => {
        load();
    }, [retry]);
    const hadir = async (id: Appointment["id"]) => {
        if (!window.confirm("Tandai tamu hadir sekarang?")) return;
        const response = await fetch(`/keamanan/tamu/${id}/hadir`, {
            method: "POST",
            credentials: "same-origin",
            headers: { "X-CSRF-TOKEN": csrf(), Accept: "application/json" },
        });
        if (!response.ok) { setError(`Tanda hadir gagal (${response.status})`); return; }
        await load();
    };
    if (error)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <div className="dashboard-panel" role="alert">
                        <p className="dashboard-eyebrow">KUNJUNGAN</p>
                        <h1>Data belum dapat dimuat</h1>
                        <p>{error}</p>
                        <button className="dashboard-button primary" type="button" onClick={() => { setData(null); setRetry((value) => value + 1); }}>Coba lagi</button>
                    </div>
                </section>
            </main>
        );
    if (!data)
        return (
            <main className="dashboard-shell">
                <section className="dashboard-content">
                    <p>Memuat buku tamu…</p>
                </section>
            </main>
        );
    const count = data.tamu.filter((x) => x.hadir).length;
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/keamanan"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Pos Keamanan
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">KUNJUNGAN</p>
                    <h1>Buku Tamu</h1>
                    <p>
                        {count} dari {data.tamu.length} tamu hadir hari ini.
                    </p>
                </div>
                {data.jengukHariIni.length > 0 && (
                    <section
                        className="dashboard-panel"
                        style={{ marginBottom: 16 }}
                    >
                        <h2>Jenguk terjadwal — belum hadir</h2>
                        {data.jengukHariIni.map((x) => (
                            <div
                                key={x.id}
                                style={{
                                    display: "flex",
                                    justifyContent: "space-between",
                                    gap: 12,
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <div>
                                    <strong>{x.pengaju || "-"}</strong>
                                    <div>Menjenguk: {x.santri || "-"}</div>
                                </div>
                                <button onClick={() => hadir(x.id)}>
                                    Tandai hadir
                                </button>
                            </div>
                        ))}
                    </section>
                )}
                {data.tamu.length === 0 ? (
                    <div className="dashboard-panel">
                        Belum ada tamu hari ini.
                    </div>
                ) : (
                    <section className="dashboard-panel">
                        <h2>Log kunjungan hari ini</h2>
                        {data.tamu.map((x) => (
                            <div
                                key={x.id}
                                style={{
                                    padding: "12px 0",
                                    borderBottom:
                                        "1px solid var(--line, #e5e7eb)",
                                }}
                            >
                                <div
                                    style={{
                                        display: "flex",
                                        justifyContent: "space-between",
                                        gap: 12,
                                    }}
                                >
                                    <div>
                                        <strong>{x.nama}</strong>
                                        <div>
                                            {x.asal} · {x.keperluan}
                                        </div>
                                        <div>Menjenguk: {x.dijenguk}</div>
                                    </div>
                                    <span>
                                        {x.hadir
                                            ? `Hadir · ${x.jam}`
                                            : "Belum hadir"}
                                    </span>
                                </div>
                            </div>
                        ))}
                    </section>
                )}
            </section>
        </main>
    );
}

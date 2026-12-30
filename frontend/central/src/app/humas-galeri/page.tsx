"use client";
import { useEffect, useState } from "react";
type Photo = {
    id: number | string;
    caption: string | null;
    url: string | null;
};
type Album = {
    id: number | string;
    judul: string;
    jumlah: number;
    tanggal: string | null;
    cover: string | null;
    foto: Photo[];
};
export default function GalleryPage() {
    const [albums, setAlbums] = useState<Album[]>([]);
    const [active, setActive] = useState<Album | null>(null);
    const [error, setError] = useState("");
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let cancelled = false;
        setError("");
        fetch("/humas/galeri/data", { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
            .then((response) => {
                if (!response.ok) throw new Error(`API galeri gagal (${response.status})`);
                return response.json() as Promise<{ album?: Album[] }>;
            })
            .then((payload) => { if (!cancelled) setAlbums(payload.album ?? []); })
            .catch((cause: unknown) => { if (!cancelled) setError(cause instanceof Error ? cause.message : "Galeri belum tersedia."); });
        return () => { cancelled = true; };
    }, [retry]);
    return (
        <main className="dashboard-shell" style={{ minHeight: "100vh" }}>
            <section
                className="dashboard-content"
                style={{ maxWidth: 960, margin: "0 auto", width: "100%" }}
            >
                <a
                    href="/humas"
                    style={{ display: "inline-block", marginBottom: 16 }}
                >
                    ← Humas
                </a>
                <div className="dashboard-panel" style={{ marginBottom: 16 }}>
                    <p className="dashboard-eyebrow">DOKUMENTASI</p>
                    <h1>Galeri Album</h1>
                    <p>Kumpulan foto kegiatan pesantren.</p>
                </div>
                {error && <div className="dashboard-panel" role="alert"><p>{error}</p><button className="dashboard-button primary" type="button" onClick={() => { setAlbums([]); setRetry((value) => value + 1); }}>Coba lagi</button></div>}
                {albums.length === 0 ? (
                    <div className="dashboard-panel">Belum ada album foto.</div>
                ) : (
                    <div
                        style={{
                            display: "grid",
                            gridTemplateColumns: "repeat(2, minmax(0, 1fr))",
                            gap: 12,
                        }}
                    >
                        {albums.map((album) => (
                            <button
                                key={album.id}
                                onClick={() => setActive(album)}
                                style={{
                                    textAlign: "left",
                                    padding: 16,
                                    border: "1px solid var(--line, #e5e7eb)",
                                    borderRadius: 16,
                                }}
                            >
                                <strong>{album.judul}</strong>
                                <div>
                                    {album.jumlah} foto ·{" "}
                                    {album.tanggal || "Belum bertanggal"}
                                </div>
                            </button>
                        ))}
                    </div>
                )}
                {active && (
                    <div
                        role="dialog"
                        aria-modal="true"
                        className="dashboard-panel"
                        style={{ marginTop: 16 }}
                    >
                        <button onClick={() => setActive(null)}>Tutup</button>
                        <h2>{active.judul}</h2>
                        <p>
                            {active.jumlah} foto ·{" "}
                            {active.tanggal || "Belum bertanggal"}
                        </p>
                        {active.foto.length === 0 ? (
                            <p>Belum ada foto di album ini.</p>
                        ) : (
                            <div
                                style={{
                                    display: "grid",
                                    gridTemplateColumns:
                                        "repeat(3, minmax(0, 1fr))",
                                    gap: 8,
                                }}
                            >
                                {active.foto.map((photo) =>
                                    photo.url ? (
                                        <img
                                            key={photo.id}
                                            src={photo.url}
                                            alt={photo.caption || active.judul}
                                            style={{
                                                width: "100%",
                                                aspectRatio: "1",
                                                objectFit: "cover",
                                                borderRadius: 12,
                                            }}
                                        />
                                    ) : (
                                        <div
                                            key={photo.id}
                                            title={photo.caption || "Foto"}
                                            style={{
                                                aspectRatio: "1",
                                                borderRadius: 12,
                                                background:
                                                    "var(--line, #e5e7eb)",
                                            }}
                                        />
                                    ),
                                )}
                            </div>
                        )}
                    </div>
                )}
            </section>
        </main>
    );
}

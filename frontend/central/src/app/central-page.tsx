import { ArrowUpRight, Check, ShieldCheck, Users, Workflow } from "lucide-react";
import Link from "next/link";

const content = {
    explore: {
        eyebrow: "Peta platform",
        title: "Mulai dari kebutuhan yang paling nyata.",
        intro: "Pilih ruang kerja yang sesuai untuk mengelola layanan pesantren secara bertahap dan terukur.",
        points: [
            ["Ruang kerja pusat", "Pantau mitra, layanan, pendaftaran, dan kondisi sistem dari satu dashboard."],
            ["Modul lembaga", "Aktifkan modul sesuai kebutuhan pesantren tanpa kehilangan kendali data."],
            ["Situs publik", "Hadirkan informasi dan layanan digital yang mudah diakses wali santri."],
        ],
    },
    tentang: {
        eyebrow: "Tentang pesantren.online",
        title: "Teknologi yang membantu pengurus bekerja lebih terarah.",
        intro: "Pesantren Online mendampingi pesantren dan lembaga Islam menata pekerjaan digital secara bertahap, dengan data yang terjaga dan layanan yang mudah dipahami.",
        points: [
            ["Berangkat dari pekerjaan nyata", "Kami mulai dari alur kerja yang benar-benar dijalankan pengurus setiap hari."],
            ["Bertumbuh sesuai kesiapan", "Lembaga dapat memulai dari satu kebutuhan, lalu menambah modul saat tim sudah siap."],
            ["Dibangun untuk kolaborasi", "Peran, tugas, dan informasi dapat dibagikan dengan batas akses yang jelas."],
        ],
    },
    kontak: {
        eyebrow: "Langkah pertama",
        title: "Ceritakan pekerjaan yang ingin dibuat lebih rapi.",
        intro: "Kirim gambaran singkat kebutuhan lembaga. Tim kami membantu memetakan prioritas awal tanpa meminta data santri.",
        points: [
            ["Konsultasi kebutuhan", "Bahas pekerjaan yang paling sering tertunda dan informasi yang paling sulit dicari."],
            ["Peta langkah awal", "Dapatkan usulan tahapan yang sesuai dengan kondisi dan kesiapan tim."],
            ["Mulai dengan tenang", "Aktivasi dilakukan bertahap dengan pendampingan yang jelas."],
        ],
    },
    keamanan: {
        eyebrow: "Keamanan & privasi",
        title: "Batas data dan akses yang dapat dipahami.",
        intro: "Setiap lembaga memiliki ruang data sendiri. Akses diberikan sesuai peran dan pemeriksaan dilakukan di server, bukan hanya melalui tampilan tombol.",
        points: [
            ["Isolasi tenant", "Data operasional lembaga diproses dalam konteks lembaga yang sesuai."],
            ["Izin server-side", "Permintaan halaman, ekspor, lampiran, dan tindakan penting diperiksa di backend."],
            ["Transparansi bertahap", "Dokumentasi dan pengaturan akses dibuat agar dapat ditinjau pengelola."],
        ],
    },
} as const;

export default function CentralPage({ kind }: { kind: keyof typeof content }) {
    const page = content[kind];
    return (
        <main className="home-shell central-info-page">
            <header className="home-nav">
                <Link className="home-nav-brand" href="/">
                    <img src="/logo/logo-primary.png" alt="Pesantren Online" width={180} height={45} />
                </Link>
                <nav aria-label="Navigasi utama">
                    <Link href="/">Beranda</Link>
                    <a href="/jelajahi-platform">Platform</a>
                    <a href="/blog">Blog</a>
                </nav>
                <div className="home-nav-actions">
                    <a className="home-nav-login" href="/platform/login">Masuk</a>
                    <a className="home-nav-register" href="/daftar">Daftar</a>
                </div>
            </header>
            <section className="central-info-hero">
                <div>
                    <span className="sh-badge sh-badge-muted">{page.eyebrow}</span>
                    <h1>{page.title}</h1>
                    <p>{page.intro}</p>
                    <a className="sh-button sh-button-primary" href="/daftar">Konsultasikan kebutuhan <ArrowUpRight size={17} /></a>
                </div>
            </section>
            <section className="home-section central-info-grid" aria-label={page.eyebrow}>
                {page.points.map(([title, text], index) => (
                    <article className="sh-card" key={title}>
                        <span className="central-info-icon">{index === 0 ? <Workflow size={20} /> : index === 1 ? <ShieldCheck size={20} /> : <Users size={20} />}</span>
                        <small>0{index + 1}</small>
                        <h2>{title}</h2>
                        <p>{text}</p>
                        <Check className="central-info-check" size={18} aria-hidden="true" />
                    </article>
                ))}
            </section>
            <footer className="reference-footer">
                <div className="reference-footer-main">
                    <div className="reference-footer-brand"><img src="/logo/logo-icon.png" alt="Pesantren Online" width={58} height={58} /><p>Platform dan pendamping digital untuk pesantren serta lembaga Islam dan sosial.</p><a href="mailto:admin@pesantren.online">admin@pesantren.online</a></div>
                    <div className="reference-footer-links"><a href="/tentang">Tentang</a><a href="/keamanan-privasi">Keamanan &amp; privasi</a><a href="/kontak">Kontak</a><a href="/blog">Blog pusat</a></div>
                </div>
            </footer>
        </main>
    );
}
